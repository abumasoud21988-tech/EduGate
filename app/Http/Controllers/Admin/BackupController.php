<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function __construct(protected BackupService $backups) {}

    /** صفحة النسخ الاحتياطي: إنشاء + قائمة النسخ + رفع نسخة للاستعادة. */
    public function index()
    {
        $this->cleanupStaleUploads();

        return view('admin.backups.index', [
            'backups' => $this->backups->list(),
            'driver' => config('database.default'),
            'maxBackups' => BackupService::MAX_BACKUPS,
        ]);
    }

    /** إنشاء نسخة احتياطية جديدة. */
    public function store()
    {
        try {
            $info = $this->backups->create();
        } catch (\RuntimeException $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }
        ActivityLog::record(auth()->user(), 'backup.create', null, 'إنشاء نسخة احتياطية: '.$info['name']);

        return redirect()->route('admin.backups.index')
            ->with('success', 'تم إنشاء النسخة الاحتياطية «'.$info['name'].'» ('.$info['size_human'].').');
    }

    /** تنزيل نسخة احتياطية. */
    public function download(string $backup)
    {
        $path = $this->backups->backupsPath().'/'.basename($backup);
        abort_unless(is_file($path) && str_ends_with($path, '.zip'), 404);

        return response()->download($path, basename($backup));
    }

    /** حذف نسخة احتياطية. */
    public function destroy(string $backup)
    {
        $path = $this->backups->backupsPath().'/'.basename($backup);
        abort_unless(is_file($path) && str_ends_with($path, '.zip'), 404);
        @unlink($path);
        ActivityLog::record(auth()->user(), 'backup.delete', null, 'حذف نسخة احتياطية: '.basename($backup));

        return back()->with('success', 'تم حذف النسخة الاحتياطية.');
    }

    /**
     * الخطوة 1 من الاستعادة: رفع ملف ZIP والتحقق منه وعرض بياناته
     * للتأكيد قبل أي استبدال.
     */
    public function uploadRestore(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|mimes:zip|max:102400',
        ], [
            'backup_file.required' => 'اختر ملف النسخة الاحتياطية أولاً.',
            'backup_file.mimes' => 'ملف الاستعادة يجب أن يكون بصيغة ZIP.',
            'backup_file.max' => 'حجم ملف النسخة الاحتياطية أكبر من 100MB.',
        ]);

        $name = '.restore-upload-'.uniqid().'.zip';
        $request->file('backup_file')->move($this->backups->backupsPath(), $name);
        $stored = $name;
        $path = $this->backups->backupsPath().'/'.$stored;
        try {
            $manifest = $this->backups->validateZip($path);
        } catch (\InvalidArgumentException $e) {
            @unlink($path);

            return back()->withErrors(['backup_file' => $e->getMessage()]);
        }

        session([
            'restore_upload' => $stored,
            'restore_manifest' => $manifest,
        ]);

        return view('admin.backups.restore-confirm', [
            'manifest' => $manifest,
            'file' => $stored,
        ]);
    }

    /** الخطوة 2 من الاستعادة: التأكيد ثم تنفيذ الاستعادة. */
    public function confirmRestore(Request $request)
    {
        $request->validate([
            'confirm_restore' => 'accepted',
        ], [
            'confirm_restore.accepted' => 'يجب تأكيد أنك تدرك أن الاستعادة ستستبدل جميع البيانات الحالية.',
        ]);

        $stored = session('restore_upload');
        $manifest = session('restore_manifest');
        $path = $stored ? $this->backups->backupsPath().'/'.$stored : null;
        if (! $stored || ! $path || ! is_file($path)) {
            return redirect()->route('admin.backups.index')
                ->withErrors(['backup_file' => 'انتهت صلاحية طلب الاستعادة، أعد رفع ملف النسخة الاحتياطية.']);
        }

        try {
            $result = $this->backups->restoreFromZip($path);
        } catch (\Throwable $e) {
            return back()->withErrors(['backup_file' => 'فشلت الاستعادة: '.$e->getMessage()]);
        }
        @unlink($path);
        session()->forget(['restore_upload', 'restore_manifest']);

        ActivityLog::record(
            auth()->user(),
            'backup.restore',
            null,
            'استعادة نسخة احتياطية بتاريخ '.($manifest['created_at'] ?? '؟').' — نسخة أمان: '.$result['safety']['name']
        );

        return redirect()->route('admin.backups.index')
            ->with('success', 'تمت الاستعادة بنجاح. تم حفظ نسخة أمان من الحالة السابقة باسم «'.$result['safety']['name'].'».');
    }

    /** حذف ملفات الرفع المؤقتة القديمة (أكثر من ساعة). */
    protected function cleanupStaleUploads(): void
    {
        foreach (glob($this->backups->backupsPath().'/.restore-upload-*.zip') ?: [] as $file) {
            if (filemtime($file) < time() - 3600) {
                @unlink($file);
            }
        }
    }
}

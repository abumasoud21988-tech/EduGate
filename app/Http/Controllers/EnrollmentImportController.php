<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CourseSection;
use App\Support\EnrollmentImport;
use App\Support\SpreadsheetReader;
use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use App\Support\SupervisorScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EnrollmentImportController extends Controller
{
    /** الشعب التي يحق للمستخدم الحالي الاستيراد إليها. */
    protected function allowedSections()
    {
        $user = auth()->user();
        if ($user->hasRole('admin')) {
            return CourseSection::with(['course', 'semester', 'instructor'])->withCount('enrollments')->orderBy('id')->get();
        }
        return SupervisorScope::sectionsQuery($user)->with(['course', 'semester', 'instructor'])->withCount('enrollments')->orderBy('id')->get();
    }

    protected function sectionInScope(int $sectionId): ?CourseSection
    {
        $user = auth()->user();
        $section = CourseSection::with(['course.department', 'semester'])->find($sectionId);
        if (! $section) {
            return null;
        }
        if ($user->hasRole('admin')) {
            return $section;
        }
        return SupervisorScope::inScope($user, $section) ? $section : null;
    }

    protected function importDir(): string
    {
        $dir = storage_path('app/imports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        // تنظيف ملفات معاينة قديمة (أقدم من يوم)
        foreach (glob($dir.'/*.json') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
        return $dir;
    }

    public function create()
    {
        return view('import.create', ['sections' => $this->allowedSections()]);
    }

    /** رفع الملف وتحليله وعرض المعاينة. */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:'.EnrollmentImport::MAX_FILE_KB,
            'section_id' => 'required|integer|exists:course_sections,id',
        ]);
        $section = $this->sectionInScope((int) $request->section_id);
        abort_unless($section, 403, 'الشعبة خارج نطاق صلاحيتك.');
        if ($section->status !== 'active') {
            return back()->withErrors(['section_id' => 'الشعبة مغلقة — لا يمكن الاستيراد إليها.']);
        }
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'xlsx'], true)) {
            return back()->withErrors(['file' => 'نوع الملف غير مدعوم. المسموح: CSV و xlsx فقط.']);
        }
        try {
            $parsed = SpreadsheetReader::parse($file->getRealPath(), $ext);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        $mapping = EnrollmentImport::detectMapping($parsed['headers']);
        if ($mapping['name'] === null || $mapping['email'] === null) {
            return back()->withErrors(['file' => 'تعذّر التعرف على عمودي الاسم والبريد في الصف الأول. تأكد أن الصف الأول ترويسات (مثل: الاسم، البريد الإلكتروني) أو نزّل القالب الجاهز.']);
        }
        $uuid = bin2hex(random_bytes(16));
        file_put_contents($this->importDir().'/'.$uuid.'.json', json_encode([
            'user_id' => auth()->id(),
            'file_name' => $file->getClientOriginalName(),
            'section_id' => $section->id,
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
        ], JSON_UNESCAPED_UNICODE));
        session()->put('import_uuid', $uuid);

        $classified = EnrollmentImport::classifyRows($parsed['rows'], $mapping, $section);
        return view('import.preview', [
            'section' => $section,
            'uuid' => $uuid,
            'fileName' => $file->getClientOriginalName(),
            'headers' => $parsed['headers'],
            'mapping' => $mapping,
            'classified' => $classified,
            'counts' => array_count_values(array_column($classified, 'status')),
            'remaining' => max(0, (int) $section->capacity - (int) $section->enrollments()->where('status', 'active')->count()),
        ]);
    }

    /** إعادة المعاينة بتعيين مختلف، أو تأكيد الاستيراد. */
    public function confirm(Request $request)
    {
        $request->validate([
            'uuid' => 'required|string|size:32',
            'action' => 'required|in:preview,confirm',
            'mapping' => 'nullable|array',
        ]);
        $path = $this->importDir().'/'.$request->uuid.'.json';
        if (! file_exists($path)) {
            return redirect()->route('import.create')->withErrors(['file' => 'انتهت جلسة المعاينة — ارفع الملف من جديد.']);
        }
        $data = json_decode(file_get_contents($path), true);
        if (! is_array($data) || (int) ($data['user_id'] ?? 0) !== (int) auth()->id()) {
            return redirect()->route('import.create')->withErrors(['file' => 'جلسة المعاينة لا تخصك — ارفع الملف من جديد.']);
        }
        $section = $this->sectionInScope((int) $data['section_id']);
        abort_unless($section, 403, 'الشعبة خارج نطاق صلاحيتك.');
        if ($section->status !== 'active') {
            return back()->withErrors(['section_id' => 'الشعبة مغلقة — لا يمكن الاستيراد إليها.']);
        }
        $headers = $data['headers'];
        $mapping = EnrollmentImport::detectMapping($headers);
        foreach (['name', 'email', 'university_id', 'password'] as $field) {
            $v = $request->input('mapping.'.$field);
            if ($v === '' || $v === null) {
                $mapping[$field] = null;
            } elseif (is_numeric($v) && isset($headers[(int) $v])) {
                $mapping[$field] = (int) $v;
            }
        }
        if ($mapping['name'] === null || $mapping['email'] === null) {
            return back()->withErrors(['mapping' => 'يجب تعيين عمودي الاسم والبريد قبل التأكيد.']);
        }

        if ($request->action === 'preview') {
            $classified = EnrollmentImport::classifyRows($data['rows'], $mapping, $section);
            return view('import.preview', [
                'section' => $section,
                'uuid' => $request->uuid,
                'fileName' => $data['file_name'],
                'headers' => $headers,
                'mapping' => $mapping,
                'classified' => $classified,
                'counts' => array_count_values(array_column($classified, 'status')),
                'remaining' => max(0, (int) $section->capacity - (int) $section->enrollments()->where('status', 'active')->count()),
            ]);
        }

        // تأكيد الاستيراد
        $classified = EnrollmentImport::classifyRows($data['rows'], $mapping, $section);
        // التطبيق 6: الأسطر الخاطئة/المكررة تُتخطى ويُستكمل الباقي،
        // وتُسجَّل في الـ Logs للمراجعة (دون كلمات مرور أبداً)
        foreach ($classified as $i => $row) {
            if (in_array($row['status'], ['invalid', 'duplicate'], true)) {
                Log::warning('Import row skipped', [
                    'file' => $data['file_name'],
                    'section_id' => $section->id,
                    'row' => $i + 2, // +1 للترويسة و+1 لأن العد يبدأ من 1
                    'status' => $row['status'],
                    'reason' => $row['reason'] ?? '',
                    'email' => $row['email'] ?? null,
                ]);
            }
        }
        $summary = EnrollmentImport::importRows($classified, $section);
        Log::info('Enrollment import completed', [
            'file' => $data['file_name'],
            'section_id' => $section->id,
            'user_id' => auth()->id(),
            'created' => $summary['created'],
            'enrolled' => $summary['enrolled'],
            'already_enrolled' => $summary['already_enrolled'],
            'skipped' => $summary['skipped'],
        ]);
        // التطبيق 6: إشعار جرس بعد الاستيراد بعدد السجلات الناجحة
        $imported = $summary['created'] + $summary['enrolled'];
        SafeNotify::send(auth()->user(), new UserNotification(
            'اكتمل الاستيراد',
            'تم استيراد '.$imported.' سجل بنجاح من الملف '.$data['file_name'].' إلى شعبة '.$section->displayName().'.'
        ));
        @unlink($path);
        session()->forget('import_uuid');
        ActivityLog::record(auth()->user(), 'enrollment.import', $section,
            'استيراد طلاب من ملف '.$data['file_name'].' إلى شعبة '.$section->displayName().
            ': أُنشئ '.$summary['created'].'، سُجّل '.$summary['enrolled'].
            '، مسجل مسبقاً '.$summary['already_enrolled'].'، تم تخطيه '.$summary['skipped'].'.');
        return view('import.result', [
            'section' => $section,
            'fileName' => $data['file_name'],
            'summary' => $summary,
        ]);
    }

    public function cancel(Request $request)
    {
        $uuid = $request->input('uuid', session('import_uuid'));
        if (is_string($uuid)) {
            @unlink($this->importDir().'/'.$uuid.'.json');
        }
        session()->forget('import_uuid');
        return redirect()->route('import.create')->with('success', 'تم إلغاء الاستيراد ولم يُحفظ أي شيء.');
    }

    public function templateCsv()
    {
        return response(SpreadsheetReader::sampleCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="students-template.csv"',
        ]);
    }

    public function templateXlsx()
    {
        return response(SpreadsheetReader::sampleXlsx(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="students-template.xlsx"',
        ]);
    }
}

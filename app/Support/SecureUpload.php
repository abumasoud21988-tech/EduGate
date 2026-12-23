<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * التطبيق العملي 2 — رفع الملفات الآمن:
 * - الحفظ حصرياً عبر Storage Facade داخل storage/app/public.
 * - إعادة تسمية كل ملف بـ UUID قبل الحفظ (حماية من الاستبدال والتخريب
 *   ومن تنفيذ ملفات متنكرة بامتداد مزدوج).
 * - حذف الملف القديم عند الاستبدال، وحذف المرفق عند الحذف النهائي.
 * - تسجيل WARNING في الـ Logs عند فشل التحقق من ملف مرفوع.
 *
 * التحقق الصارم من النوع والحجم يتم في المتحكمات بقواعد mimes/max
 * قبل استدعاء هذه الخدمة.
 */
class SecureUpload
{
    /** حفظ ملف باسم UUID داخل مجلده الخاص، وإرجاع المسار النسبي. */
    public static function store(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $name = Str::uuid().($extension !== '' ? '.'.$extension : '');

        return $file->storeAs($directory, $name, 'public');
    }

    /** استبدال ملف قديم بجديد: حذف القديم من القرص أولاً ثم حفظ الجديد. */
    public static function replace(?string $oldPath, UploadedFile $file, string $directory): string
    {
        self::delete($oldPath);

        return self::store($file, $directory);
    }

    /** حذف ملف من التخزين إن وُجد (عند الاستبدال أو الحذف النهائي). */
    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** رابط الملف العام ديناميكياً عبر Storage::url(). */
    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * تسجيل فشل رفع/تحقق ملف في الـ Logs (دون أي بيانات حساسة).
     * تُستدعى عند التقاط ValidationException في متحكمات الرفع.
     */
    public static function logFailure(ValidationException $e, string $context): void
    {
        Log::warning('File upload validation failed', [
            'context' => $context,
            'user_id' => auth()->id(),
            'errors' => collect($e->errors())->flatten()->all(),
        ]);
    }
}

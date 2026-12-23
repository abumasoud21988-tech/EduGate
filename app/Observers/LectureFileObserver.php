<?php

namespace App\Observers;

use App\Models\LectureFile;
use App\Support\SecureUpload;

/**
 * التطبيق العملي 7 — Model Observer:
 * حذف ملف المحاضرة من Storage تلقائياً عند حذف سجله، من أي مكان
 * (Controller أو API أو tinker) دون كتابة كود الحذف في كل متحكم.
 * LectureFile بلا SoftDeletes، فحدث deleted هو الحذف الفعلي.
 */
class LectureFileObserver
{
    public function deleted(LectureFile $lectureFile): void
    {
        SecureUpload::delete($lectureFile->file_path);
    }
}

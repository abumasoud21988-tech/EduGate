<?php

namespace App\Observers;

use App\Models\Assignment;
use App\Support\SecureUpload;

/**
 * التطبيق العملي 7 — Model Observer مع Soft Delete:
 * الحذف المؤقت (deleted) يُبقي المرفق والتسليمات للاستعادة من الأرشيف،
 * والحذف النهائي وحده (forceDeleting) يمسح المرفق وملفات التسليمات.
 * حذف التسليمات عبر الموديل قبل الحذف النهائي حتى يطلق كل تسليم
 * الـ Observer الخاص به، بدل أن يمسحها cascade قاعدة البيانات بصمت
 * وتضل ملفاتها يتيمة على القرص.
 */
class AssignmentObserver
{
    public function forceDeleting(Assignment $assignment): void
    {
        foreach ($assignment->submissions as $submission) {
            $submission->delete();
        }
        SecureUpload::delete($assignment->attachment_path);
    }
}

<?php

namespace App\Observers;

use App\Models\Lecture;
use App\Support\SecureUpload;

/**
 * التطبيق العملي 7 — Model Observer مع Soft Delete:
 * الحذف المؤقت يُبقي الفيديو والملفات للاستعادة، والحذف النهائي وحده
 * يمسحها. ملفات المحاضرة تُحذف عبر الموديل حتى يطلق كل ملف
 * الـ Observer الخاص به بدل cascade صامت يترك ملفات يتيمة.
 */
class LectureObserver
{
    public function forceDeleting(Lecture $lecture): void
    {
        foreach ($lecture->files as $file) {
            $file->delete();
        }
        SecureUpload::delete($lecture->video_path);
    }
}

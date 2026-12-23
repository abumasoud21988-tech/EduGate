<?php

namespace App\Observers;

use App\Models\AssignmentSubmission;
use App\Support\SecureUpload;

/** التطبيق العملي 7: حذف ملف التسليم تلقائياً عند حذف سجله من أي مكان. */
class AssignmentSubmissionObserver
{
    public function deleted(AssignmentSubmission $submission): void
    {
        SecureUpload::delete($submission->file_path);
    }
}

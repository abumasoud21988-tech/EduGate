<?php

namespace App\Observers;

use App\Models\User;
use App\Support\SecureUpload;

/** التطبيق العملي 7: حذف الصورة الشخصية تلقائياً عند حذف حساب المستخدم. */
class UserObserver
{
    public function deleted(User $user): void
    {
        SecureUpload::delete($user->avatar_path);
    }
}

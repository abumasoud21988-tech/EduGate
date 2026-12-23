<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LecturePolicy
{
    public function view(User $user, Lecture $lecture): bool|Response
    {
        if ($user->hasAnyRole(['admin', 'supervisor'])) {
            return true;
        }
        if ($user->hasRole('instructor')) {
            return $user->isInstructorOf($lecture->section);
        }
        if ($user->hasRole('student')) {
            if ($user->isBlockedIn($lecture->section)) {
                return Response::deny(Enrollment::BLOCKED_MESSAGE);
            }
            return $user->isEnrolledIn($lecture->section) && $lecture->isPublished();
        }
        return false;
    }

    public function manage(User $user, Lecture $lecture): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('instructor') && $user->isInstructorOf($lecture->section));
    }
}

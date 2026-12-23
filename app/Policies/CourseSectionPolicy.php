<?php

namespace App\Policies;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\SupervisorScope;
use Illuminate\Auth\Access\Response;

class CourseSectionPolicy
{
    public function view(User $user, CourseSection $section): bool|Response
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        // المشرف يرى شعب كليته كاملة (كل الأقسام)
        if ($user->hasRole('supervisor')) {
            return SupervisorScope::inScope($user, $section);
        }
        if ($user->hasRole('instructor')) {
            return $user->isInstructorOf($section);
        }
        if ($user->hasRole('student')) {
            if ($user->isBlockedIn($section)) {
                return Response::deny(Enrollment::BLOCKED_MESSAGE);
            }
            return $user->isEnrolledIn($section);
        }
        return false;
    }

    public function manage(User $user, CourseSection $section): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        return $user->hasRole('instructor') && $user->isInstructorOf($section);
    }
}

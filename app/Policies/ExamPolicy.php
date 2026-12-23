<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ExamPolicy
{
    // الطالب لا يرى الاختبار إلا إذا كان مسجلاً في الشعبة، ولا يرى is_correct أبداً
    // (يُفرض ذلك أيضاً في Exam::safeQuestionsForStudent وفي الـ Controller).
    public function view(User $user, Exam $exam): bool|Response
    {
        if ($user->hasAnyRole(['admin', 'supervisor'])) {
            return true;
        }
        if ($user->hasRole('instructor')) {
            return $user->isInstructorOf($exam->section);
        }
        if ($user->hasRole('student')) {
            if ($user->isBlockedIn($exam->section)) {
                return Response::deny(Enrollment::BLOCKED_MESSAGE);
            }
            return $user->isEnrolledIn($exam->section);
        }
        return false;
    }

    public function take(User $user, Exam $exam): bool|Response
    {
        if ($user->hasRole('student') && $user->isBlockedIn($exam->section)) {
            return Response::deny(Enrollment::BLOCKED_MESSAGE);
        }
        return $user->hasRole('student') && $user->isEnrolledIn($exam->section) && $exam->isAvailable();
    }

    public function manage(User $user, Exam $exam): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('instructor') && $user->isInstructorOf($exam->section));
    }
}

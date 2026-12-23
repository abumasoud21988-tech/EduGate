<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SupervisorScope
{
    // نطاق المشرف: كليته كاملة — college_id إن وُجد، وإلا كلية قسمه
    public static function collegeId(User $supervisor): ?int
    {
        if ($supervisor->college_id) {
            return (int) $supervisor->college_id;
        }
        $supervisor->loadMissing('department');
        return $supervisor->department ? (int) $supervisor->department->college_id : null;
    }

    public static function sectionsQuery(User $supervisor): Builder
    {
        $query = CourseSection::query();
        $collegeId = static::collegeId($supervisor);
        if (! $collegeId) {
            return $query->whereRaw('1 = 0');
        }
        return $query->whereHas('course.department', fn ($q) => $q->where('college_id', $collegeId));
    }

    public static function studentsQuery(User $supervisor): Builder
    {
        $query = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'));
        $collegeId = static::collegeId($supervisor);
        if (! $collegeId) {
            return $query->whereRaw('1 = 0');
        }
        return $query->where(function ($q) use ($collegeId) {
            $q->where('college_id', $collegeId)
                ->orWhereHas('department', fn ($dq) => $dq->where('college_id', $collegeId));
        });
    }

    public static function inScope(User $supervisor, CourseSection $section): bool
    {
        $collegeId = static::collegeId($supervisor);
        if (! $collegeId) {
            return false;
        }
        $section->loadMissing('course.department');
        return $section->course && $section->course->department
            && (int) $section->course->department->college_id === $collegeId;
    }

    // طلاب نطاق المشرف غير المسجلين في الشعبة (لإدارة التسجيل)
    public static function availableStudents(User $supervisor, CourseSection $section): Collection
    {
        $enrolledIds = $section->enrollments()->pluck('student_id');
        return static::studentsQuery($supervisor)->whereNotIn('id', $enrolledIds)->orderBy('name')->get();
    }
}

<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\CalendarEvent;
use App\Models\CourseSection;
use App\Models\Exam;
use App\Models\Lecture;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * مصدر واحد لكل ما يظهر في التقويم و"الأحداث القادمة":
 * أحداث مخزّنة (شخصية + أحداث الشعب) + أحداث مشتقة من جداولها الأصلية
 * (مواعيد تسليم الواجبات، نوافذ الاختبارات، تواريخ نشر المحاضرات)
 * فلا تُنسخ ولا تتعارض مع مصدرها أبداً.
 *
 * شكل الحدث الموحّد:
 * ['id','kind' => stored|derived,'type','title','description','section_id',
 *  'section_name','start' => Carbon,'end' => ?Carbon,'url','event_id','editable']
 */
class CalendarFeed
{
    /** الشعب التي يحق للمستخدم رؤية أحداثها */
    public static function visibleSectionIds(User $user): array
    {
        if ($user->hasRole('admin')) {
            return CourseSection::pluck('id')->all();
        }
        if ($user->hasRole('supervisor')) {
            return SupervisorScope::sectionsQuery($user)->pluck('id')->all();
        }
        if ($user->hasRole('instructor')) {
            return $user->taughtSections()->pluck('id')->all();
        }
        return $user->enrolledSections()->wherePivot('status', 'active')->pluck('course_sections.id')->all();
    }

    /** كل الأحداث في نافذة زمنية، مرتبة حسب التاريخ */
    public static function forUser(User $user, Carbon $from, Carbon $to): Collection
    {
        $sectionIds = static::visibleSectionIds($user);
        $events = collect();

        // 1) أحداث مخزّنة: شخصية (للمستخدم فقط) + أحداث الشعب المرئية
        $stored = CalendarEvent::with('section.course')
            ->where(function ($q) use ($user, $sectionIds) {
                $q->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)->whereNull('section_id');
                })->orWhereIn('section_id', $sectionIds);
            })
            ->whereBetween('start_at', [$from, $to])
            ->orderBy('start_at')
            ->get();

        foreach ($stored as $e) {
            $events->push([
                'id' => 'ev' . $e->id,
                'kind' => 'stored',
                'type' => $e->type,
                'title' => $e->title,
                'description' => $e->description,
                'section_id' => $e->section_id,
                'section_name' => $e->section ? $e->section->displayName() : null,
                'start' => $e->start_at,
                'end' => $e->end_at,
                'url' => null,
                'event_id' => $e->id,
                'editable' => $e->isPersonal()
                    ? $e->user_id === $user->id
                    : ($e->section && $user->hasRole('instructor') && $user->isInstructorOf($e->section)),
            ]);
        }

        if (! empty($sectionIds)) {
            // 2) مواعيد تسليم الواجبات (النشطة)
            $assignments = Assignment::with('section.course')
                ->whereIn('course_section_id', $sectionIds)
                ->where('status', 'active')
                ->whereNotNull('due_at')
                ->whereBetween('due_at', [$from, $to])
                ->orderBy('due_at')
                ->get();
            foreach ($assignments as $a) {
                $events->push([
                    'id' => 'a' . $a->id,
                    'kind' => 'derived',
                    'type' => 'assignment_due',
                    'title' => 'تسليم: ' . $a->title,
                    'description' => 'آخر موعد لتسليم الواجب (' . $a->max_score . ' علامة)',
                    'section_id' => $a->course_section_id,
                    'section_name' => $a->section?->displayName(),
                    'start' => $a->due_at,
                    'end' => null,
                    'url' => route('assignments.show', [$a->section, $a]),
                    'event_id' => null,
                    'editable' => false,
                ]);
            }

            // 3) نوافذ الاختبارات المنشورة (تبدأ في النافذة أو تتداخل معها)
            $exams = Exam::with('section.course')
                ->whereIn('course_section_id', $sectionIds)
                ->where('status', 'published')
                ->where('start_at', '<=', $to)
                ->where('end_at', '>=', $from)
                ->orderBy('start_at')
                ->get();
            foreach ($exams as $ex) {
                $events->push([
                    'id' => 'e' . $ex->id,
                    'kind' => 'derived',
                    'type' => 'exam',
                    'title' => 'اختبار: ' . $ex->title,
                    'description' => 'مدة الاختبار ' . $ex->duration_minutes . ' دقيقة',
                    'section_id' => $ex->course_section_id,
                    'section_name' => $ex->section?->displayName(),
                    'start' => $ex->start_at,
                    'end' => $ex->end_at,
                    'url' => null,
                    'event_id' => null,
                    'editable' => false,
                ]);
            }

            // 4) تواريخ نشر المحاضرات المنشورة
            $lectures = Lecture::with('section.course')
                ->whereIn('course_section_id', $sectionIds)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->whereBetween('published_at', [$from, $to])
                ->orderBy('published_at')
                ->get();
            foreach ($lectures as $l) {
                $events->push([
                    'id' => 'l' . $l->id,
                    'kind' => 'derived',
                    'type' => 'lecture',
                    'title' => 'محاضرة: ' . $l->title,
                    'description' => $l->description,
                    'section_id' => $l->course_section_id,
                    'section_name' => $l->section?->displayName(),
                    'start' => $l->published_at,
                    'end' => null,
                    'url' => $user->hasRole('student')
                        ? route('student.lectures.show', [$l->section, $l])
                        : null,
                    'event_id' => null,
                    'editable' => false,
                ]);
            }
        }

        return $events->sortBy(fn ($e) => $e['start']->timestamp)->values();
    }

    /** الأحداث القادمة (من الآن وحتى N يوماً)، بحد أقصى limit — وتشمل الجارية الآن (كاختبار بدأ ولم ينتهِ) */
    public static function upcomingFor(User $user, int $days = 14, int $limit = 5): Collection
    {
        $now = now();
        return static::forUser($user, $now->copy()->subDay()->startOfDay(), $now->copy()->addDays($days)->endOfDay())
            ->filter(fn ($e) => $e['start']->gte($now) || ($e['end'] && $e['end']->gte($now)))
            ->sortBy(fn ($e) => $e['start']->timestamp)
            ->take($limit)
            ->values();
    }
}

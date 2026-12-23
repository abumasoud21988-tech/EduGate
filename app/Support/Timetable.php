<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\TimetableSlot;
use Illuminate\Support\Collection;

class Timetable
{
    // يوم الأسبوع الحالي بنظام الجدول: 0 = السبت ... 6 = الجمعة
    public static function todayDayOfWeek(): int
    {
        // date('w'): 0 = الأحد ... 6 = السبت
        return ((int) date('w') + 1) % 7;
    }

    // هل تتداخل حصة جديدة مع حصص الشعبة نفسها في نفس اليوم؟
    public static function sectionOverlap(int $sectionId, int $day, string $start, string $end, ?int $ignoreId = null): ?TimetableSlot
    {
        $startMin = TimetableSlot::timeToMinutes($start);
        $endMin = TimetableSlot::timeToMinutes($end);

        return TimetableSlot::where('section_id', $sectionId)
            ->where('day_of_week', $day)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get()
            ->first(fn (TimetableSlot $s) => $startMin < $s->endMinutes() && $endMin > $s->startMinutes());
    }

    // تعارضات الدكتور نفسه في شعب أخرى بنفس اليوم (تحذير لا منع)
    public static function instructorConflicts(int $instructorId, int $day, string $start, string $end, ?int $ignoreId = null, ?int $ignoreSectionId = null): Collection
    {
        $startMin = TimetableSlot::timeToMinutes($start);
        $endMin = TimetableSlot::timeToMinutes($end);

        return TimetableSlot::with('section.course')
            ->where('instructor_id', $instructorId)
            ->where('day_of_week', $day)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($ignoreSectionId, fn ($q) => $q->where('section_id', '!=', $ignoreSectionId))
            ->get()
            ->filter(fn (TimetableSlot $s) => $startMin < $s->endMinutes() && $endMin > $s->startMinutes())
            ->values();
    }

    /**
     * بناء بيانات شبكة الجدول الأسبوعي من مجموعة حصص.
     * الصفوف تُشتق من أوقات الحصص الفعلية (من أقرب ساعة بداية إلى أقرب ساعة نهاية،
     * وتُقيَّد افتراضياً بين 08:00 و 20:00 عند غياب الحصص).
     */
    public static function buildGrid(Collection $slots): array
    {
        $slots = $slots->values();
        $byDay = [];
        foreach (TimetableSlot::DAYS as $i => $name) {
            $byDay[$i] = collect();
        }
        foreach ($slots as $slot) {
            $byDay[$slot->day_of_week]->push($slot);
        }
        foreach ($byDay as $i => $list) {
            $byDay[$i] = $list->sortBy('start_time')->values();
        }

        if ($slots->isEmpty()) {
            $startHour = 8;
            $endHour = 20;
        } else {
            $startHour = (int) floor($slots->min(fn ($s) => $s->startMinutes()) / 60);
            $endHour = (int) ceil($slots->max(fn ($s) => $s->endMinutes()) / 60);
            $startHour = max(7, min($startHour, 19));
            $endHour = min(22, max($endHour, $startHour + 1));
        }

        $pxPerHour = 64;
        $todayDow = self::todayDayOfWeek();
        $nowMinutes = ((int) date('H')) * 60 + (int) date('i');
        $nowTop = null;
        if ($nowMinutes >= $startHour * 60 && $nowMinutes <= $endHour * 60) {
            $nowTop = ($nowMinutes - $startHour * 60) * ($pxPerHour / 60);
        }

        return [
            'days' => TimetableSlot::DAYS,
            'byDay' => $byDay,
            'startHour' => $startHour,
            'endHour' => $endHour,
            'pxPerHour' => $pxPerHour,
            'todayDow' => $todayDow,
            'nowTop' => $nowTop,
            'totalSlots' => $slots->count(),
        ];
    }

    // حصص شعبة واحدة (مع علاقات العرض)
    public static function sectionSlots(CourseSection $section): Collection
    {
        return TimetableSlot::with('section.course', 'instructor')
            ->where('section_id', $section->id)
            ->orderBy('day_of_week')->orderBy('start_time')->get();
    }
}

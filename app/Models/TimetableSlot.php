<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableSlot extends Model
{
    protected $fillable = ['section_id', 'day_of_week', 'start_time', 'end_time', 'room', 'title', 'instructor_id'];

    protected $casts = [
        'day_of_week' => 'integer',
    ];

    public const DAYS = ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];

    // لوحة ألوان حسب المساق (تُستخدم في شبكة الجدول)
    public const PALETTE = [
        ['bg' => '#dbeafe', 'border' => '#2563eb', 'text' => '#1e40af', 'chip' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300'],
        ['bg' => '#d1fae5', 'border' => '#059669', 'text' => '#065f46', 'chip' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'],
        ['bg' => '#fef3c7', 'border' => '#d97706', 'text' => '#92400e', 'chip' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'],
        ['bg' => '#fce7f3', 'border' => '#db2777', 'text' => '#9d174d', 'chip' => 'bg-pink-100 text-pink-700 dark:bg-pink-900/40 dark:text-pink-300'],
        ['bg' => '#e0e7ff', 'border' => '#4f46e5', 'text' => '#3730a3', 'chip' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300'],
        ['bg' => '#cffafe', 'border' => '#0891b2', 'text' => '#155e75', 'chip' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300'],
    ];

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week] ?? '—';
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->section?->course?->name ?? 'حصة دراسية');
    }

    public function timeRange(): string
    {
        return mb_substr($this->start_time, 0, 5) . ' – ' . mb_substr($this->end_time, 0, 5);
    }

    public function startMinutes(): int
    {
        return self::timeToMinutes($this->start_time);
    }

    public function endMinutes(): int
    {
        return self::timeToMinutes($this->end_time);
    }

    public static function timeToMinutes(string $time): int
    {
        [$h, $m] = explode(':', $time);
        return ((int) $h) * 60 + (int) $m;
    }

    // لون المساق في الشبكة (حسب course_id)
    public function color(): array
    {
        $courseId = (int) ($this->section?->course_id ?? $this->section_id);
        return self::PALETTE[$courseId % count(self::PALETTE)];
    }
}

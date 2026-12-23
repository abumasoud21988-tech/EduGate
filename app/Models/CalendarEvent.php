<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    protected $fillable = ['user_id', 'section_id', 'type', 'title', 'description', 'start_at', 'end_at'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    /** الأنواع المخزّنة في الجدول (الأحداث المشتقة من الواجبات/الاختبارات/المحاضرات لا تُخزَّن) */
    public const STORED_TYPES = ['personal', 'announcement', 'lecture'];

    /**
     * بيانات العرض لكل نوع: التسمية، أيقونة Lucide، لون النقطة،
     * وكلاسات Tailwind للشارة (نفس لوحة ألوان EduGate).
     */
    public static function typeMeta(string $type): array
    {
        return match ($type) {
            'assignment_due' => ['label' => 'تسليم واجب', 'icon' => 'clipboard-list', 'hex' => '#e11d48', 'dot' => 'bg-rose-500', 'chip' => 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300'],
            'exam' => ['label' => 'اختبار', 'icon' => 'file-check-2', 'hex' => '#d97706', 'dot' => 'bg-amber-500', 'chip' => 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300'],
            'lecture' => ['label' => 'محاضرة', 'icon' => 'video', 'hex' => '#176da8', 'dot' => 'bg-brand-500', 'chip' => 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300'],
            'personal' => ['label' => 'حدث شخصي', 'icon' => 'user', 'hex' => '#19a98b', 'dot' => 'bg-tealx-500', 'chip' => 'bg-tealx-50 text-tealx-700 dark:bg-tealx-950 dark:text-tealx-300'],
            'announcement' => ['label' => 'إعلان', 'icon' => 'megaphone', 'hex' => '#7c3aed', 'dot' => 'bg-violet-500', 'chip' => 'bg-violet-50 text-violet-700 dark:bg-violet-950 dark:text-violet-300'],
            default => ['label' => 'حدث', 'icon' => 'calendar', 'hex' => '#64748b', 'dot' => 'bg-slate-400', 'chip' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'],
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    /** حدث شخصي: بلا شعبة وملكه مستخدم واحد */
    public function isPersonal(): bool
    {
        return is_null($this->section_id);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    /** رسالة الحجب الموحدة — تظهر للطالب الموقوف أينما حاول الدخول. */
    public const BLOCKED_MESSAGE = 'تم إيقاف وصولك إلى هذه الشعبة لعدم سداد الرسوم — تواصل مع المشرف الأكاديمي.';

    protected $fillable = ['course_section_id', 'student_id', 'enrolled_at', 'status', 'is_blocked', 'blocked_reason', 'blocked_at', 'blocked_by'];

    protected function casts(): array
    {
        return ['enrolled_at' => 'datetime', 'is_blocked' => 'boolean', 'blocked_at' => 'datetime'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function blockedBy()
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeCharge extends Model
{
    protected $fillable = ['student_id', 'semester_id', 'course_section_id', 'title', 'source', 'amount', 'due_at', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_at' => 'date'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    /** هل هذا الرسم محسوب تلقائياً من الساعات × سعر الساعة؟ */
    public function isAuto(): bool
    {
        return $this->source === 'auto';
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(FeePayment::class, 'fee_charge_id');
    }

    /** المبلغ المدفوع على هذا الرسم تحديداً */
    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /** المتبقي على هذا الرسم تحديداً */
    public function remaining(): float
    {
        return max(0, (float) $this->amount - $this->paidAmount());
    }

    /** هل الرسم متأخر؟ (تجاوز موعد الاستحقاق وبقي عليه مبلغ) */
    public function isOverdue(): bool
    {
        return $this->due_at && $this->due_at->isPast() && $this->remaining() > 0;
    }
}

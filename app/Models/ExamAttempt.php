<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

class ExamAttempt extends Model
{
    protected $fillable = ['exam_id', 'student_id', 'started_at', 'question_order_seed', 'submitted_at', 'received_at', 'score', 'status'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'submitted_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function answers()
    {
        return $this->hasMany(StudentAnswer::class, 'attempt_id');
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('attempt', $this->status);
    }
}

<?php

namespace App\Models;

use App\Observers\AssignmentSubmissionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

// التطبيق العملي 7: Observer يحذف الملفات المرفقة تلقائياً عند حذف السجل
#[ObservedBy(AssignmentSubmissionObserver::class)]
class AssignmentSubmission extends Model
{
    protected $fillable = ['assignment_id', 'student_id', 'file_path', 'answer_text', 'submitted_at', 'score', 'feedback', 'status'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('submission', $this->status);
    }
}

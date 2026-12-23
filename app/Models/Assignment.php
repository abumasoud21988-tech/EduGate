<?php

namespace App\Models;

use App\Observers\AssignmentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// التطبيق العملي 7: Observer يحذف الملفات المرفقة تلقائياً عند حذف السجل
#[ObservedBy(AssignmentObserver::class)]
class Assignment extends Model
{
    // التطبيق العملي 1: حذف مؤقت + أرشيف قابل للاستعادة
    use SoftDeletes;

    protected $fillable = ['course_section_id', 'grade_category_id', 'title', 'description', 'attachment_path', 'start_at', 'due_at', 'max_score', 'status', 'week_number'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'due_at' => 'datetime'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function category()
    {
        return $this->belongsTo(GradeCategory::class, 'grade_category_id');
    }

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function submissionFor(User $student)
    {
        return $this->submissions()->where('student_id', $student->id)->first();
    }
}

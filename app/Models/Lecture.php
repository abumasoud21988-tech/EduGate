<?php

namespace App\Models;

use App\Observers\LectureObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\StatusLabels;

// التطبيق العملي 7: Observer يحذف الملفات المرفقة تلقائياً عند حذف السجل
#[ObservedBy(LectureObserver::class)]
class Lecture extends Model
{
    // التطبيق العملي 1: حذف مؤقت + أرشيف قابل للاستعادة
    use SoftDeletes;

    protected $fillable = ['course_section_id', 'title', 'description', 'video_path', 'duration_seconds', 'order', 'week_number', 'published_at', 'status'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function files()
    {
        return $this->hasMany(LectureFile::class);
    }

    public function progress()
    {
        return $this->hasMany(LectureProgress::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function progressFor(User $student)
    {
        return $this->progress()->where('student_id', $student->id)->first();
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->isPast();
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('content', $this->status);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

class CourseSection extends Model
{
    protected $fillable = ['course_id', 'semester_id', 'instructor_id', 'section_number', 'capacity', 'status'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_section_id', 'student_id')->withPivot('status', 'enrolled_at', 'is_blocked')->withTimestamps();
    }

    public function lectures()
    {
        return $this->hasMany(Lecture::class)->orderBy('order');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'section_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }

    public function gradeCategories()
    {
        return $this->hasMany(GradeCategory::class, 'section_id')->orderBy('name');
    }

    public function forumTopics()
    {
        return $this->hasMany(ForumTopic::class, 'section_id');
    }

    public function timetableSlots()
    {
        return $this->hasMany(TimetableSlot::class, 'section_id')->orderBy('day_of_week')->orderBy('start_time');
    }

    public function displayName(): string
    {
        return ($this->course ? $this->course->name : 'مساق') . ' — شعبة ' . $this->section_number;
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('section', $this->status);
    }
}

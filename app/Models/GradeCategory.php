<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeCategory extends Model
{
    protected $fillable = ['section_id', 'name', 'weight_percent'];

    protected function casts(): array
    {
        return ['weight_percent' => 'float'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'grade_category_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'grade_category_id');
    }
}

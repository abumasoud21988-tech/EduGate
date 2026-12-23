<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LectureProgress extends Model
{
    protected $table = 'lecture_progress';
    protected $fillable = ['lecture_id', 'student_id', 'last_position_seconds', 'progress_percent', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'progress_percent' => 'decimal:2'];
    }

    public function lecture()
    {
        return $this->belongsTo(Lecture::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}

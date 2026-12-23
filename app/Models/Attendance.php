<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const STATUSES = [
        'present' => 'حاضر',
        'absent' => 'غائب',
        'late' => 'متأخر',
        'excused' => 'معذور',
    ];

    protected $fillable = ['section_id', 'lecture_id', 'student_id', 'status', 'marked_by', 'date'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function lecture()
    {
        return $this->belongsTo(Lecture::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function marker()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public static function label(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }
}

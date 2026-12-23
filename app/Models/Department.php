<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

class Department extends Model
{
    protected $fillable = ['college_id', 'name', 'code', 'description', 'status'];

    public function college()
    {
        return $this->belongsTo(College::class);
    }

    public function programs()
    {
        return $this->hasMany(Program::class);
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('active', $this->status);
    }
}

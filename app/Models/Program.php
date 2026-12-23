<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

class Program extends Model
{
    protected $fillable = ['department_id', 'name', 'code', 'description', 'status'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('active', $this->status);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Semester extends Model
{
    protected $fillable = ['academic_year_id', 'name', 'start_date', 'end_date', 'status'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function courseSections()
    {
        return $this->hasMany(CourseSection::class);
    }

    /** الفصل النشط حالياً (واحد فقط في كل وقت). */
    public static function active(): ?self
    {
        return static::with('academicYear')->where('status', 'active')->orderBy('start_date')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * تفعيل هذا الفصل وإغلاق باقي الفصول النشطة،
     * وتفعيل سنته الدراسية أيضاً (سنة نشطة واحدة في كل وقت).
     */
    public function activate(): void
    {
        DB::transaction(function () {
            static::where('id', '!=', $this->id)->where('status', 'active')->update(['status' => 'closed']);
            if ($this->status !== 'active') {
                $this->update(['status' => 'active']);
            }
            $this->academicYear?->activate();
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return ['planned' => 'مخطط', 'active' => 'نشط', 'closed' => 'منتهي'][$this->status] ?? $this->status;
    }
}

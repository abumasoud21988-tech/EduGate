<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'status'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function semesters()
    {
        return $this->hasMany(Semester::class);
    }

    /** السنة النشطة حالياً (واحدة فقط في كل وقت). */
    public static function active(): ?self
    {
        return static::where('status', 'active')->orderByDesc('start_date')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** تفعيل هذه السنة وإلغاء تفعيل باقي السنوات. */
    public function activate(): void
    {
        DB::transaction(function () {
            static::where('id', '!=', $this->id)->where('status', 'active')->update(['status' => 'inactive']);
            if ($this->status !== 'active') {
                $this->update(['status' => 'active']);
            }
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return ['active' => 'نشطة', 'inactive' => 'غير نشطة'][$this->status] ?? $this->status;
    }
}

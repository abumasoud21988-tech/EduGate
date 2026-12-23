<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    // التطبيق العملي 1: حذف مؤقت + أرشيف قابل للاستعادة
    use SoftDeletes;

    protected $fillable = ['course_code', 'name', 'description', 'credit_hours', 'department_id', 'status'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function sections()
    {
        return $this->hasMany(CourseSection::class);
    }

    /*
    |--------------------------------------------------------------------------
    | التطبيق العملي 8 — بحث وفلترة ديناميكية (Query Scopes)
    |--------------------------------------------------------------------------
    | كل شرط فلترة يعيش هنا كـ Scope صغير قابل لإعادة الاستخدام والاختبار،
    | بدل تكديس شروط if داخل الـ Controller وتكرارها في العرض والتصدير.
    | الـ Controller يمرر الفلاتر المتحقق منها فقط إلى scopeFilter.
    */

    /** بحث نصي بكلمة مفتاحية في الاسم والرمز والوصف (مع تحييد % و_ حتى لا تصبحا Wildcards). */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }
        $like = '%'.addcslashes($keyword, '%_\\').'%';

        return $query->where(fn (Builder $w) => $w
            ->whereLike('name', $like)
            ->orWhereLike('course_code', $like)
            ->orWhereLike('description', $like));
    }

    public function scopeInDepartment(Builder $query, mixed $departmentId): Builder
    {
        return $query->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId));
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(in_array($status, ['active', 'inactive'], true),
            fn (Builder $q) => $q->where('status', $status));
    }

    /** نطاق الساعات المعتمدة من/إلى (أي طرف اختياري). */
    public function scopeCreditHoursBetween(Builder $query, mixed $from, mixed $to): Builder
    {
        return $query
            ->when(is_numeric($from), fn (Builder $q) => $q->where('credit_hours', '>=', (int) $from))
            ->when(is_numeric($to), fn (Builder $q) => $q->where('credit_hours', '<=', (int) $to));
    }

    /** نطاق تاريخ الإنشاء من/إلى (أي طرف اختياري). */
    public function scopeCreatedBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));
    }

    /** ترتيب من قائمة بيضاء فقط — لا يُمرَّر اسم عمود حر من المستخدم إلى SQL. */
    public function scopeSortBy(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            'name' => $query->orderBy('name'),
            'code' => $query->orderBy('course_code'),
            default => $query->latest()->orderByDesc('id'), // الأحدث أولاً
        };
    }

    /** تجميع كل الفلاتر في مكان واحد: العرض والتصدير والبحث اللحظي يستخدمونه نفسه. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->search($filters['q'] ?? null)
            ->inDepartment($filters['department_id'] ?? null)
            ->withStatus($filters['status'] ?? null)
            ->creditHoursBetween($filters['hours_from'] ?? null, $filters['hours_to'] ?? null)
            ->createdBetween($filters['date_from'] ?? null, $filters['date_to'] ?? null)
            ->sortBy($filters['sort'] ?? null);
    }
}

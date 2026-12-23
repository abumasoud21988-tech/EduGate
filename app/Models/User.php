<?php

namespace App\Models;

use App\Observers\UserObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Support\StatusLabels;

// التطبيق العملي 7: Observer يحذف الملفات المرفقة تلقائياً عند حذف السجل
#[ObservedBy(UserObserver::class)]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * التطبيق العملي 5: قناة البث الخاصة بهذا المستخدم فقط.
     * الإشعارات اللحظية تصل إلى users.{id} وتُحمى في routes/channels.php.
     */
    public function routeNotificationForBroadcast(): string
    {
        return 'users.'.$this->id;
    }

    protected $fillable = ['name', 'email', 'password', 'university_id', 'college_id', 'department_id', 'status', 'is_platform_owner', 'avatar_path'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_platform_owner' => 'boolean'];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function taughtSections()
    {
        return $this->hasMany(CourseSection::class, 'instructor_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function enrolledSections()
    {
        return $this->belongsToMany(CourseSection::class, 'enrollments', 'student_id', 'course_section_id')->withPivot('status', 'enrolled_at', 'is_blocked')->withTimestamps();
    }

    public function lectureProgress()
    {
        return $this->hasMany(LectureProgress::class, 'student_id');
    }

    public function assignmentSubmissions()
    {
        return $this->hasMany(AssignmentSubmission::class, 'student_id');
    }

    public function feeCharges()
    {
        return $this->hasMany(FeeCharge::class, 'student_id');
    }

    public function feePayments()
    {
        return $this->hasMany(FeePayment::class, 'student_id');
    }

    public function attendanceRecords()
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function examAttempts()
    {
        return $this->hasMany(ExamAttempt::class, 'student_id');
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')->withPivot('last_read_at')->withTimestamps();
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    public function isInstructorOf(CourseSection $section): bool
    {
        return $section->instructor_id === $this->id;
    }

    public function isEnrolledIn(CourseSection $section): bool
    {
        return $this->enrollments()->where('course_section_id', $section->id)->where('status', 'active')->exists();
    }

    /** هل هذا الطالب موقوف عن هذه الشعبة لعدم سداد الرسوم؟ */
    public function isBlockedIn(CourseSection $section): bool
    {
        return (bool) $this->blockedEnrollment($section);
    }

    /** تسجيل الطالب الموقوف في هذه الشعبة (إن وُجد). */
    public function blockedEnrollment(CourseSection $section): ?Enrollment
    {
        return $this->enrollments()->where('course_section_id', $section->id)
            ->where('status', 'active')->where('is_blocked', true)->first();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** هل هذا الحساب هو حساب مالك المنصة؟ (الحساب الوحيد الذي لا يُحجب بانتهاء اشتراك المنصة). */
    public function isPlatformOwner(): bool
    {
        return (bool) ($this->is_platform_owner ?? false);
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('user', $this->status);
    }
}

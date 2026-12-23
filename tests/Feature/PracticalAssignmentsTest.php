<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lecture;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Notifications\LoginAlertNotification;
use App\Notifications\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * اختبارات التطبيقات العملية الستة على EduGate الكاملة:
 * 1 Soft Delete وأرشيف، 2 رفع آمن، 3 Logs، 4 إشعارات،
 * 5 بث لحظي آمن عند غياب Reverb، 6 استيراد وتصدير.
 */
class PracticalAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $instructor;

    private User $student;

    private CourseSection $section;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $roles = [];
        foreach (['admin', 'supervisor', 'instructor', 'student'] as $slug) {
            $roles[$slug] = Role::create(['name' => $slug, 'slug' => $slug]);
        }
        $college = College::create(['name' => 'كلية الهندسة', 'code' => 'ENG', 'status' => 'active']);
        $dept = Department::create(['college_id' => $college->id, 'name' => 'قسم الحاسوب', 'code' => 'CS', 'status' => 'active']);
        $year = AcademicYear::create(['name' => '2026 / 2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active']);
        $semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'الفصل الأول', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'status' => 'active']);

        $mk = function (string $name, string $email, string $role) use ($roles, $college, $dept) {
            $u = User::create([
                'name' => $name, 'email' => $email, 'password' => Hash::make('password123'),
                'college_id' => $college->id, 'department_id' => $dept->id, 'status' => 'active',
            ]);
            $u->roles()->attach($roles[$role]);

            return $u;
        };
        $this->admin = $mk('المدير', 'admin@test.edu', 'admin');
        $this->instructor = $mk('الدكتور', 'dr@test.edu', 'instructor');
        $this->student = $mk('الطالب', 'student@test.edu', 'student');

        $this->course = Course::create([
            'course_code' => 'CS101', 'name' => 'مقدمة حاسوب', 'credit_hours' => 3,
            'department_id' => $dept->id, 'status' => 'active',
        ]);
        $this->section = CourseSection::create([
            'course_id' => $this->course->id, 'semester_id' => $semester->id,
            'instructor_id' => $this->instructor->id, 'section_number' => 1,
            'capacity' => 40, 'status' => 'active',
        ]);
        Enrollment::create([
            'course_section_id' => $this->section->id, 'student_id' => $this->student->id,
            'status' => 'active', 'enrolled_at' => now(),
        ]);
    }

    private function makeLecture(array $attrs = []): Lecture
    {
        return Lecture::create(array_merge([
            'course_section_id' => $this->section->id, 'title' => 'محاضرة 1',
            'status' => 'published', 'published_at' => now()->subHour(), 'order' => 1,
        ], $attrs));
    }

    private function makeAssignment(array $attrs = []): Assignment
    {
        return Assignment::create(array_merge([
            'course_section_id' => $this->section->id, 'title' => 'واجب 1',
            'description' => 'وصف', 'due_at' => now()->addWeek(), 'max_score' => 10, 'status' => 'active',
        ], $attrs));
    }

    // 1) Soft Delete + أرشيف + استعادة + حذف نهائي
    public function test_lecture_soft_delete_archive_restore_and_force_delete(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('lectures/files/a.pdf', 'x');
        $lecture = $this->makeLecture();
        $lecture->files()->create(['file_name' => 'a.pdf', 'file_path' => 'lectures/files/a.pdf', 'file_type' => 'pdf', 'file_size' => 1]);

        $this->actingAs($this->instructor)
            ->delete(route('instructor.lectures.destroy', [$this->section, $lecture]))
            ->assertRedirect();

        $this->assertSoftDeleted('lectures', ['id' => $lecture->id]);
        $this->assertSame(0, Lecture::count());
        $this->assertSame(1, Lecture::onlyTrashed()->count());
        Storage::disk('public')->assertExists('lectures/files/a.pdf'); // الملف يبقى للاستعادة

        $this->actingAs($this->instructor)
            ->get(route('instructor.lectures.archive', $this->section))
            ->assertOk()->assertSee('محاضرة 1');

        $this->actingAs($this->instructor)
            ->post(route('instructor.lectures.restore', [$this->section, $lecture->id]))
            ->assertRedirect(route('instructor.lectures.archive', $this->section));
        $this->assertSame(1, Lecture::count());

        $lecture->delete();
        $this->actingAs($this->instructor)
            ->delete(route('instructor.lectures.force-delete', [$this->section, $lecture->id]))
            ->assertRedirect(route('instructor.lectures.archive', $this->section));
        $this->assertDatabaseMissing('lectures', ['id' => $lecture->id]);
        Storage::disk('public')->assertMissing('lectures/files/a.pdf'); // الحذف النهائي يمسح الملف
    }

    public function test_assignment_force_delete_blocked_when_graded_submissions_exist(): void
    {
        $assignment = $this->makeAssignment();
        AssignmentSubmission::create([
            'assignment_id' => $assignment->id, 'student_id' => $this->student->id,
            'submitted_at' => now(), 'score' => 9, 'status' => 'graded',
        ]);
        $assignment->delete();

        $this->actingAs($this->instructor)
            ->delete(route('instructor.assignments.force-delete', [$this->section, $assignment->id]))
            ->assertSessionHasErrors('assignment');
        $this->assertSame(1, Assignment::onlyTrashed()->count());
    }

    public function test_exam_and_course_soft_delete_with_archive(): void
    {
        $exam = Exam::create([
            'course_section_id' => $this->section->id, 'title' => 'اختبار 1',
            'start_at' => now()->addDay(), 'end_at' => now()->addDays(2),
            'duration_minutes' => 60, 'total_marks' => 100, 'status' => 'published',
        ]);
        $this->actingAs($this->instructor)
            ->delete(route('instructor.exams.destroy', [$this->section, $exam]))->assertRedirect();
        $this->assertSoftDeleted('exams', ['id' => $exam->id]);
        $this->actingAs($this->instructor)
            ->post(route('instructor.exams.restore', [$this->section, $exam->id]))->assertRedirect();
        $this->assertSame(1, Exam::count());

        $empty = Course::create([
            'course_code' => 'CS999', 'name' => 'مساق فارغ', 'credit_hours' => 2,
            'department_id' => $this->course->department_id, 'status' => 'active',
        ]);
        $this->actingAs($this->admin)
            ->delete(route('admin.courses.destroy', $empty))->assertRedirect();
        $this->assertSoftDeleted('courses', ['id' => $empty->id]);
        $this->actingAs($this->admin)->get(route('admin.courses.archive'))
            ->assertOk()->assertSee('مساق فارغ');
        $this->actingAs($this->admin)
            ->delete(route('admin.courses.force-delete', $empty->id))->assertRedirect();
        $this->assertDatabaseMissing('courses', ['id' => $empty->id]);

        // طالب لا يصل لأرشيف الأدمن
        $this->actingAs($this->student)->get(route('admin.courses.archive'))->assertForbidden();
    }

    // 2) رفع آمن: صورة شخصية UUID + استبدال يحذف القديمة + رفض نوع خبيث
    public function test_avatar_upload_uuid_replace_and_validation(): void
    {
        Storage::fake('public');

        $this->actingAs($this->student)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('me.png', 100, 100),
        ])->assertRedirect();

        $first = $this->student->fresh()->avatar_path;
        $this->assertNotNull($first);
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.png$#', $first);
        Storage::disk('public')->assertExists($first);
        $this->assertSame(1, $this->student->fresh()->notifications()->count());

        $this->actingAs($this->student)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('new.jpg', 100, 100),
        ])->assertRedirect();
        Storage::disk('public')->assertMissing($first); // القديمة حُذفت
        Storage::disk('public')->assertExists($this->student->fresh()->avatar_path);

        $this->actingAs($this->student)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('avatar');
    }

    // 3+4) Logs موجودة وإيميل دخول وإشعار واجب جديد للطلاب
    public function test_login_sends_mail_alert_and_assignment_notifies_students(): void
    {
        Notification::fake();

        $this->post(route('login.post'), [
            'email' => 'student@test.edu', 'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        Notification::assertSentTo($this->student, LoginAlertNotification::class);

        $this->actingAs($this->instructor)->post(route('instructor.assignments.store', $this->section), [
            'title' => 'واجب جديد', 'description' => 'وصف',
            'due_at' => now()->addWeek()->format('Y-m-d H:i:s'), 'max_score' => 10,
        ])->assertRedirect();
        Notification::assertSentTo($this->student, UserNotification::class);
    }

    public function test_grade_notifies_student_and_bell_mark_read(): void
    {
        $assignment = $this->makeAssignment();
        $submission = AssignmentSubmission::create([
            'assignment_id' => $assignment->id, 'student_id' => $this->student->id,
            'submitted_at' => now(), 'status' => 'submitted',
        ]);

        $this->actingAs($this->instructor)
            ->post(route('instructor.assignments.grade', [$assignment, $submission]), ['score' => 8])
            ->assertRedirect();

        $this->assertSame(1, $this->student->fresh()->unreadNotifications()->count());
        $notification = $this->student->fresh()->notifications()->first();

        $this->actingAs($this->student)->get(route('notifications'))
            ->assertOk()->assertSee('صدرت علامة واجب');
        $this->actingAs($this->student)
            ->post(route('notifications.read', $notification->id))->assertRedirect();
        $this->assertSame(0, $this->student->fresh()->unreadNotifications()->count());
    }

    // 5) البث اللحظي: بلا Reverb لا ينكسر شيء، والقناة خاصة بصاحبها
    public function test_broadcast_disabled_by_default_and_private_channel_route(): void
    {
        config(['broadcasting.default' => 'log']);
        $notification = new UserNotification('عنوان', 'نص');
        $this->assertSame(['database'], $notification->via($this->student));
        $this->assertSame('users.'.$this->student->id, $this->student->routeNotificationForBroadcast());

        // إرسال فعلي بلا خادم WebSocket: يصل للجرس ولا يرمي استثناء
        \App\Support\SafeNotify::send($this->student, $notification);
        $this->assertSame(1, $this->student->fresh()->notifications()->count());

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
        ]);
        $this->assertSame(['database', 'broadcast'], (new UserNotification('ع', 'ن'))->via($this->student));
    }

    // 6) تصدير مفلتر + استيراد يتخطى الخاطئ ويسجل ويُشعر
    public function test_courses_and_users_export_filtered(): void
    {
        Course::create([
            'course_code' => 'EE101', 'name' => 'دوائر كهربائية', 'credit_hours' => 3,
            'department_id' => $this->course->department_id, 'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.courses.export', ['status' => 'active']))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('CS101', $csv);
        $this->assertStringNotContainsString('EE101', $csv);

        $this->actingAs($this->admin)->get(route('admin.courses.index'))->assertOk()->assertSee('الأرشيف');
        $this->actingAs($this->admin)->get(route('admin.users'))->assertOk()->assertSee('تصدير CSV');
        $this->actingAs($this->student)->get(route('profile.show'))->assertOk()->assertSee('الملف الشخصي');

        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.export', ['role' => 'student']))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('student@test.edu', $csv);
        $this->assertStringNotContainsString('admin@test.edu', $csv);
    }

    public function test_import_skips_bad_rows_logs_and_notifies(): void
    {
        $csv = "الاسم,البريد الإلكتروني\nطالب جديد,new@test.edu\n,missing-name@test.edu\nطالب مكرر,new@test.edu\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

        $preview = $this->actingAs($this->admin)->post(route('import.preview'), [
            'file' => $file, 'section_id' => $this->section->id,
        ])->assertOk();
        $uuid = session('import_uuid');
        $this->assertNotEmpty($uuid);

        $this->actingAs($this->admin)->post(route('import.confirm'), [
            'uuid' => $uuid, 'action' => 'confirm', 'mapping' => ['name' => 0, 'email' => 1],
        ])->assertOk();

        $this->assertDatabaseHas('users', ['email' => 'new@test.edu']);
        $this->assertDatabaseMissing('users', ['email' => 'missing-name@test.edu']);
        $titles = $this->admin->fresh()->notifications()->pluck('data')->map(fn ($d) => $d['title'] ?? '');
        $this->assertContains('اكتمل الاستيراد', $titles->all());
    }
}

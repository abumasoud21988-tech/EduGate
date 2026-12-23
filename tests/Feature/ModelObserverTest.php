<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Lecture;
use App\Models\LectureFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * التطبيق العملي 7 — Model Observer:
 * حذف السجل من الموديل مباشرة (بلا Controller) يحذف ملفه من Storage،
 * والحذف المؤقت يُبقي الملف للاستعادة والحذف النهائي يمسحه.
 */
class ModelObserverTest extends TestCase
{
    use RefreshDatabase;

    private int $sectionId;

    private int $studentId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        // هيكل أكاديمي أدنى مباشرة بالجداول (الاختبار عن الـ Observers فقط)
        $collegeId = DB::table('colleges')->insertGetId(['name' => 'هندسة', 'code' => 'ENG', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $deptId = DB::table('departments')->insertGetId(['college_id' => $collegeId, 'name' => 'حاسوب', 'code' => 'CS', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $yearId = DB::table('academic_years')->insertGetId(['name' => '2026/2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $semesterId = DB::table('semesters')->insertGetId(['academic_year_id' => $yearId, 'name' => 'الأول', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $courseId = DB::table('courses')->insertGetId(['course_code' => 'CS101', 'name' => 'مقدمة', 'credit_hours' => 3, 'department_id' => $deptId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $instructorId = DB::table('users')->insertGetId(['name' => 'دكتور', 'email' => 'dr@test.edu', 'password' => bcrypt('password123'), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->studentId = DB::table('users')->insertGetId(['name' => 'طالب', 'email' => 'st@test.edu', 'password' => bcrypt('password123'), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->sectionId = DB::table('course_sections')->insertGetId(['course_id' => $courseId, 'semester_id' => $semesterId, 'instructor_id' => $instructorId, 'section_number' => 1, 'capacity' => 40, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_deleting_lecture_file_model_deletes_its_file(): void
    {
        $lecture = Lecture::create(['course_section_id' => $this->sectionId, 'title' => 'محاضرة', 'status' => 'published']);
        Storage::disk('public')->put('lectures/files/a.pdf', 'x');
        $file = LectureFile::create(['lecture_id' => $lecture->id, 'file_name' => 'a.pdf', 'file_path' => 'lectures/files/a.pdf', 'file_type' => 'pdf', 'file_size' => 1]);

        $file->delete(); // من الموديل مباشرة، بلا أي Controller

        Storage::disk('public')->assertMissing('lectures/files/a.pdf');
    }

    public function test_lecture_soft_delete_keeps_files_and_force_delete_removes_them(): void
    {
        Storage::disk('public')->put('lectures/videos/v.mp4', 'x');
        Storage::disk('public')->put('lectures/files/b.pdf', 'x');
        $lecture = Lecture::create(['course_section_id' => $this->sectionId, 'title' => 'محاضرة', 'status' => 'published', 'video_path' => 'lectures/videos/v.mp4']);
        $lecture->files()->create(['file_name' => 'b.pdf', 'file_path' => 'lectures/files/b.pdf', 'file_type' => 'pdf', 'file_size' => 1]);

        $lecture->delete(); // مؤقت: الملفات تبقى للاستعادة
        Storage::disk('public')->assertExists('lectures/videos/v.mp4');
        Storage::disk('public')->assertExists('lectures/files/b.pdf');

        $lecture->restore();
        $lecture->delete();
        $lecture->forceDelete(); // نهائي: كل الملفات تُمسح
        Storage::disk('public')->assertMissing('lectures/videos/v.mp4');
        Storage::disk('public')->assertMissing('lectures/files/b.pdf');
        $this->assertSame(0, LectureFile::count());
    }

    public function test_assignment_force_delete_removes_attachment_and_submission_files(): void
    {
        Storage::disk('public')->put('assignments/att.pdf', 'x');
        Storage::disk('public')->put('submissions/s.pdf', 'x');
        $assignment = Assignment::create(['course_section_id' => $this->sectionId, 'title' => 'واجب', 'description' => 'وصف', 'due_at' => now()->addWeek(), 'max_score' => 10, 'status' => 'active', 'attachment_path' => 'assignments/att.pdf']);
        AssignmentSubmission::create(['assignment_id' => $assignment->id, 'student_id' => $this->studentId, 'file_path' => 'submissions/s.pdf', 'submitted_at' => now(), 'status' => 'submitted']);

        $assignment->delete(); // مؤقت
        Storage::disk('public')->assertExists('assignments/att.pdf');
        Storage::disk('public')->assertExists('submissions/s.pdf');

        $assignment->forceDelete(); // نهائي
        Storage::disk('public')->assertMissing('assignments/att.pdf');
        Storage::disk('public')->assertMissing('submissions/s.pdf');
        $this->assertSame(0, AssignmentSubmission::count());
    }

    public function test_deleting_submission_and_user_models_deletes_their_files(): void
    {
        Storage::disk('public')->put('submissions/x.pdf', 'x');
        Storage::disk('public')->put('avatars/me.png', 'x');
        $assignment = Assignment::create(['course_section_id' => $this->sectionId, 'title' => 'واجب', 'description' => 'وصف', 'due_at' => now()->addWeek(), 'max_score' => 10, 'status' => 'active']);
        $submission = AssignmentSubmission::create(['assignment_id' => $assignment->id, 'student_id' => $this->studentId, 'file_path' => 'submissions/x.pdf', 'submitted_at' => now(), 'status' => 'submitted']);
        $user = User::create(['name' => 'مستخدم', 'email' => 'u@test.edu', 'password' => 'password123', 'status' => 'active', 'avatar_path' => 'avatars/me.png']);

        $submission->delete();
        $user->delete();

        Storage::disk('public')->assertMissing('submissions/x.pdf');
        Storage::disk('public')->assertMissing('avatars/me.png');
    }
}

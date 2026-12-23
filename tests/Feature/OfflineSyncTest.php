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
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * مزامنة الأوفلاين (localStorage في المتصفح -> API):
 * محاولة اختبار تُصحح خادمياً مرة واحدة، التكرار والتأخير مرفوضان،
 * وتسليم الواجب لا يتكرر.
 */
class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private CourseSection $section;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $roles = [];
        foreach (['instructor', 'student'] as $slug) {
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
        $instructor = $mk('الدكتور', 'dr@test.edu', 'instructor');
        $this->student = $mk('الطالب', 'student@test.edu', 'student');

        $course = Course::create([
            'course_code' => 'CS101', 'name' => 'مقدمة حاسوب', 'credit_hours' => 3,
            'department_id' => $dept->id, 'status' => 'active',
        ]);
        $this->section = CourseSection::create([
            'course_id' => $course->id, 'semester_id' => $semester->id,
            'instructor_id' => $instructor->id, 'section_number' => 1,
            'capacity' => 40, 'status' => 'active',
        ]);
        Enrollment::create([
            'course_section_id' => $this->section->id, 'student_id' => $this->student->id,
            'status' => 'active', 'enrolled_at' => now(),
        ]);
        $this->token = $this->student->createToken('edugate-offline-test')->plainTextToken;
    }

    private function makeExam(array $attrs = []): array
    {
        $exam = Exam::create(array_merge([
            'course_section_id' => $this->section->id, 'title' => 'اختبار 1',
            'instructions' => '', 'start_at' => now()->subHour(), 'end_at' => now()->addHours(3),
            'duration_minutes' => 60, 'shuffle_questions' => false, 'total_marks' => 10,
            'status' => 'published',
        ], $attrs));
        $q = Question::create([
            'exam_id' => $exam->id, 'question_text' => '2+2؟',
            'question_type' => 'multiple_choice', 'marks' => 10, 'order' => 1,
        ]);
        $wrong = $q->options()->create(['option_text' => '3', 'is_correct' => false]);
        $right = $q->options()->create(['option_text' => '4', 'is_correct' => true]);

        return [$exam, $q, $right, $wrong];
    }

    private function syncHeaders(): array
    {
        return ['Authorization' => 'Bearer '.$this->token, 'Accept' => 'application/json'];
    }

    public function test_offline_attempt_is_graded_on_server_once_and_duplicate_rejected(): void
    {
        [$exam, $q, $right] = $this->makeExam();
        $payload = [
            'exam_id' => $exam->id,
            'started_at' => now()->subMinutes(20)->toIso8601String(),
            'submitted_at' => now()->subMinutes(5)->toIso8601String(),
            'answers' => [(string) $q->id => ['option_id' => $right->id]],
        ];

        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/attempts', $payload)
            ->assertOk()
            ->assertJsonPath('attempt.status', 'graded')
            ->assertJsonPath('attempt.score', 10);

        // إعادة إرسال نفس المحاولة من الطابور لا تنشئ محاولة ثانية
        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/attempts', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'duplicate_attempt');

        $this->assertSame(1, ExamAttempt::where('exam_id', $exam->id)->count());
    }

    public function test_offline_attempt_over_duration_is_rejected(): void
    {
        [$exam, $q, $right] = $this->makeExam(['duration_minutes' => 30]);

        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/attempts', [
                'exam_id' => $exam->id,
                'started_at' => now()->subMinutes(90)->toIso8601String(),
                'submitted_at' => now()->subMinutes(10)->toIso8601String(),
                'answers' => [(string) $q->id => ['option_id' => $right->id]],
            ])
            ->assertStatus(422);

        $this->assertSame(0, ExamAttempt::where('exam_id', $exam->id)->whereIn('status', ['submitted', 'graded'])->count());
    }

    public function test_offline_submission_syncs_without_duplication(): void
    {
        $assignment = Assignment::create([
            'course_section_id' => $this->section->id, 'title' => 'واجب 1',
            'description' => 'وصف', 'due_at' => now()->addWeek(), 'max_score' => 10, 'status' => 'active',
        ]);
        $payload = ['assignment_id' => $assignment->id, 'answer_text' => 'إجابتي أوفلاين'];

        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/submissions', $payload)->assertOk();
        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/submissions', $payload)->assertOk();

        $this->assertSame(1, AssignmentSubmission::where('assignment_id', $assignment->id)->count());
        $this->assertSame('إجابتي أوفلاين', AssignmentSubmission::first()->answer_text);
    }

    public function test_offline_submission_after_due_date_is_rejected(): void
    {
        $assignment = Assignment::create([
            'course_section_id' => $this->section->id, 'title' => 'واجب منتهٍ',
            'description' => 'وصف', 'due_at' => now()->subDay(), 'max_score' => 10, 'status' => 'active',
        ]);

        $this->withHeaders($this->syncHeaders())
            ->postJson('/api/sync/submissions', ['assignment_id' => $assignment->id, 'answer_text' => 'متأخر'])
            ->assertStatus(422);

        $this->assertSame(0, AssignmentSubmission::count());
    }
}

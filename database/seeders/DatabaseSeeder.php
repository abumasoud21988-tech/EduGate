<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\CalendarEvent;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\ForumPost;
use App\Models\ForumTopic;
use App\Models\GradeCategory;
use App\Models\Message;
use App\Notifications\NewMessage;
use App\Support\Messaging;
use App\Models\Lecture;
use App\Models\LectureFile;
use App\Models\LectureProgress;
use App\Models\Program;
use App\Models\Question;
use App\Models\QuestionBankItem;
use App\Models\QuestionOption;
use App\Models\Role;
use App\Models\Semester;
use App\Models\StudentAnswer;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pass = Hash::make(env('SEED_PASSWORD') ?: 'password123');

        $roles = [];
        foreach ([
            'admin' => 'مدير النظام', 'supervisor' => 'المشرف الأكاديمي',
            'instructor' => 'الدكتور', 'student' => 'الطالب',
        ] as $slug => $name) {
            $roles[$slug] = Role::create(['name' => $name, 'slug' => $slug]);
        }

        $college = College::create(['name' => 'كلية الهندسة', 'code' => 'ENG', 'description' => 'كلية الهندسة والتكنولوجيا', 'status' => 'active']);
        $deptCs = Department::create(['college_id' => $college->id, 'name' => 'قسم هندسة الحاسوب', 'code' => 'CS', 'description' => 'هندسة الحاسوب والبرمجيات', 'status' => 'active']);
        $deptEe = Department::create(['college_id' => $college->id, 'name' => 'قسم الهندسة الكهربائية', 'code' => 'EE', 'description' => 'الهندسة الكهربائية والإلكترونيات', 'status' => 'active']);
        Program::create(['department_id' => $deptCs->id, 'name' => 'بكالوريوس هندسة الحاسوب', 'code' => 'BSC-CS', 'status' => 'active']);
        Program::create(['department_id' => $deptEe->id, 'name' => 'بكالوريوس الهندسة الكهربائية', 'code' => 'BSC-EE', 'status' => 'active']);

        $year = AcademicYear::create(['name' => '2026 / 2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active']);
        $semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'الفصل الدراسي الأول', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'status' => 'active']);
        $semester2 = Semester::create(['academic_year_id' => $year->id, 'name' => 'الفصل الدراسي الثاني', 'start_date' => '2027-02-01', 'end_date' => '2027-06-30', 'status' => 'planned']);

        $mkUser = function (string $name, string $email, string $uid, string $role, $collegeId, $deptId) use ($pass, $roles) {
            $u = User::create(['name' => $name, 'email' => $email, 'password' => $pass, 'university_id' => $uid, 'college_id' => $collegeId, 'department_id' => $deptId, 'status' => 'active']);
            $u->roles()->attach($roles[$role]);
            return $u;
        };

        $demoAdmin = $mkUser('أحمد المدير', 'admin@edugate.edu', 'ADM001', 'admin', $college->id, $deptCs->id);
        // مدير النظام التجريبي هو مالك المنصة (عمر) — لا يُحجب بانتهاء اشتراك المنصة.
        $demoAdmin->update(['is_platform_owner' => true]);
        $mkUser('سارة المشرفة', 'supervisor@edugate.edu', 'SUP001', 'supervisor', $college->id, $deptCs->id);
        $dr1 = $mkUser('د. محمد الخالدي', 'm.khalidi@edugate.edu', 'INS001', 'instructor', $college->id, $deptCs->id);
        $dr2 = $mkUser('د. ليلى الحسيني', 'l.husseini@edugate.edu', 'INS002', 'instructor', $college->id, $deptEe->id);

        $students = [];
        foreach ([
            ['عمر أحمد', 'omar@edugate.edu', '2025001'],
            ['رنا سعيد', 'rana@edugate.edu', '2025002'],
            ['خالد يوسف', 'khaled@edugate.edu', '2025003'],
            ['مريم علي', 'mariam@edugate.edu', '2025004'],
            ['يوسف حسن', 'yousef@edugate.edu', '2025005'],
            ['نور عبد الله', 'nour@edugate.edu', '2025006'],
        ] as [$name, $email, $uid]) {
            $students[] = $mkUser($name, $email, $uid, 'student', $college->id, $deptCs->id);
        }

        $c1 = Course::create(['course_code' => 'CS101', 'name' => 'مقدمة في البرمجة', 'description' => 'أساسيات البرمجة بلغة بايثون', 'credit_hours' => 3, 'department_id' => $deptCs->id]);
        $c2 = Course::create(['course_code' => 'CS201', 'name' => 'قواعد البيانات', 'description' => 'تصميم قواعد البيانات ولغة SQL', 'credit_hours' => 3, 'department_id' => $deptCs->id]);
        $c3 = Course::create(['course_code' => 'EE101', 'name' => 'أساسيات الدوائر الكهربائية', 'description' => 'مبادئ الدوائر والتيار والجهد', 'credit_hours' => 3, 'department_id' => $deptEe->id]);

        $s1 = CourseSection::create(['course_id' => $c1->id, 'semester_id' => $semester->id, 'instructor_id' => $dr1->id, 'section_number' => '1', 'capacity' => 40, 'status' => 'active']);
        $s2 = CourseSection::create(['course_id' => $c2->id, 'semester_id' => $semester->id, 'instructor_id' => $dr1->id, 'section_number' => '1', 'capacity' => 40, 'status' => 'active']);
        $s3 = CourseSection::create(['course_id' => $c3->id, 'semester_id' => $semester2->id, 'instructor_id' => $dr2->id, 'section_number' => '2', 'capacity' => 30, 'status' => 'active']);

        foreach ($students as $st) {
            Enrollment::create(['course_section_id' => $s1->id, 'student_id' => $st->id, 'enrolled_at' => now(), 'status' => 'active']);
            Enrollment::create(['course_section_id' => $s2->id, 'student_id' => $st->id, 'enrolled_at' => now(), 'status' => 'active']);
        }
        Enrollment::create(['course_section_id' => $s3->id, 'student_id' => $students[0]->id, 'enrolled_at' => now(), 'status' => 'active']);
        Enrollment::create(['course_section_id' => $s3->id, 'student_id' => $students[1]->id, 'enrolled_at' => now(), 'status' => 'active']);

        $l1 = Lecture::create(['course_section_id' => $s1->id, 'title' => 'مقدمة عن البرمجة والخوارزميات', 'description' => 'تعريف البرمجة وأنواع لغات البرمجة', 'order' => 1, 'week_number' => 1, 'published_at' => now()->subDays(5), 'status' => 'published', 'duration_seconds' => 2700]);
        LectureFile::create(['lecture_id' => $l1->id, 'file_name' => 'شرائح المحاضرة الأولى.pdf', 'file_path' => 'lectures/files/lecture1.pdf', 'file_type' => 'pdf', 'file_size' => 102400]);
        $l2 = Lecture::create(['course_section_id' => $s1->id, 'title' => 'المتغيرات وأنواع البيانات', 'description' => 'المتغيرات والثوابت وأنواع البيانات', 'order' => 2, 'week_number' => 2, 'published_at' => now()->subDays(2), 'status' => 'published', 'duration_seconds' => 2400]);
        $l3 = Lecture::create(['course_section_id' => $s2->id, 'title' => 'مقدمة في قواعد البيانات العلائقية', 'description' => 'الجداول والمفاتيح والعلاقات', 'order' => 1, 'week_number' => 1, 'published_at' => now()->subDays(3), 'status' => 'published', 'duration_seconds' => 3000]);
        $l4 = Lecture::create(['course_section_id' => $s3->id, 'title' => 'قانون أوم والدوائر البسيطة', 'description' => 'التيار والجهد والمقاومة', 'order' => 1, 'week_number' => 2, 'published_at' => now()->subDays(4), 'status' => 'published', 'duration_seconds' => 2100]);

        // حضور تجريبي: جلسة لكل محاضرة منشورة، للطلاب المسجلين فقط
        $markAttendance = function ($section, $lecture, array $statuses) use ($students) {
            foreach ($statuses as $i => $status) {
                Attendance::create([
                    'section_id' => $section->id, 'lecture_id' => $lecture->id,
                    'student_id' => $students[$i]->id, 'status' => $status,
                    'marked_by' => $section->instructor_id, 'date' => $lecture->published_at->format('Y-m-d'),
                ]);
            }
        };
        $markAttendance($s1, $l1, ['present', 'present', 'late', 'present', 'absent', 'excused']);
        $markAttendance($s1, $l2, ['present', 'late', 'present', 'present', 'present', 'absent']);
        $markAttendance($s2, $l3, ['present', 'present', 'absent', 'late', 'present', 'present']);
        $markAttendance($s3, $l4, ['present', 'absent']);

        LectureProgress::create(['lecture_id' => $l1->id, 'student_id' => $students[0]->id, 'last_position_seconds' => 1200, 'progress_percent' => 44.44]);

        $a1 = Assignment::create(['course_section_id' => $s1->id, 'title' => 'الواجب الأول: برنامج حاسبة بسيطة', 'description' => 'اكتب برنامجاً يحسب مجموع عددين ويطبع النتيجة.', 'start_at' => now()->subDays(5), 'due_at' => now()->addDays(5), 'max_score' => 20, 'week_number' => 2]);
        $a2 = Assignment::create(['course_section_id' => $s2->id, 'title' => 'الواجب الأول: تصميم مخطط قاعدة بيانات', 'description' => 'صمم مخطط ER لمكتبة جامعية.', 'start_at' => now()->subDays(3), 'due_at' => now()->addDays(7), 'max_score' => 20, 'week_number' => 3]);
        $a3 = Assignment::create(['course_section_id' => $s3->id, 'title' => 'الواجب الأول: حسابات قانون أوم', 'description' => 'احسب التيار والجهد والمقاومة لثلاث دوائر بسيطة.', 'start_at' => now()->subDays(2), 'due_at' => now()->addDays(6), 'max_score' => 20, 'week_number' => 3]);
        AssignmentSubmission::create(['assignment_id' => $a1->id, 'student_id' => $students[0]->id, 'answer_text' => 'تم تنفيذ البرنامج ورفع الملف.', 'submitted_at' => now()->subDay(), 'status' => 'submitted']);

        $exam = Exam::create(['course_section_id' => $s1->id, 'title' => 'الاختبار القصير الأول', 'instructions' => 'أجب عن جميع الأسئلة خلال الوقت المحدد.', 'start_at' => now()->subHour(), 'end_at' => now()->addDays(2), 'duration_minutes' => 30, 'total_marks' => 20, 'status' => 'published', 'week_number' => 4]);
        $q1 = Question::create(['exam_id' => $exam->id, 'question_text' => 'أي مما يلي يُعد لغة برمجة؟', 'question_type' => 'multiple_choice', 'marks' => 5, 'order' => 1]);
        foreach (['بايثون' => true, 'مايكروسوفت وورد' => false, 'ويندوز' => false, 'جوجل كروم' => false] as $text => $correct) {
            QuestionOption::create(['question_id' => $q1->id, 'option_text' => $text, 'is_correct' => $correct]);
        }
        $q2 = Question::create(['exam_id' => $exam->id, 'question_text' => 'لغة بايثون لغة مفسَّرة.', 'question_type' => 'true_false', 'marks' => 5, 'order' => 2]);
        QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'صح', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'خطأ', 'is_correct' => false]);
        $q3 = Question::create(['exam_id' => $exam->id, 'question_text' => 'اشرح الفرق بين المتغير والثابت مع مثال لكل منهما.', 'question_type' => 'essay', 'marks' => 10, 'order' => 3]);

        // سجل الدرجات: تصنيفان لكل شعبة (واجبات 40% + امتحانات 60%) + بيانات مصححة تجريبية
        $mkCategories = function ($section) {
            return [
                'hw' => GradeCategory::create(['section_id' => $section->id, 'name' => 'واجبات', 'weight_percent' => 40]),
                'exam' => GradeCategory::create(['section_id' => $section->id, 'name' => 'امتحانات', 'weight_percent' => 60]),
            ];
        };
        $cats1 = $mkCategories($s1);
        $cats2 = $mkCategories($s2);
        $cats3 = $mkCategories($s3);
        $a1->update(['grade_category_id' => $cats1['hw']->id]);
        $a2->update(['grade_category_id' => $cats2['hw']->id]);
        $a3->update(['grade_category_id' => $cats3['hw']->id]);
        $exam->update(['grade_category_id' => $cats1['exam']->id]);

        // بنك أسئلة تجريبي: 12 سؤالاً بكل الأنواع الستة عبر المساقات الثلاثة
        $mkBank = function ($course, $instructor, $type, $text, $options, $correct, $marks, $difficulty, $tags = null) {
            return QuestionBankItem::create([
                'course_id' => $course->id, 'instructor_id' => $instructor->id, 'type' => $type,
                'question_text' => $text, 'options' => $options, 'correct_answer' => $correct,
                'marks' => $marks, 'difficulty' => $difficulty, 'tags' => $tags,
            ]);
        };
        $b1 = $mkBank($c1, $dr1, 'multiple_choice', 'ما ناتج 2 + 3 في بايثون؟',
            [['text' => '5', 'correct' => true], ['text' => '23', 'correct' => false], ['text' => '6', 'correct' => false], ['text' => '2+3', 'correct' => false]], null, 5, 'easy', 'بايثون,أساسيات');
        $b2 = $mkBank($c1, $dr1, 'multiple_choice', 'أي مما يلي يُستخدم لتعريف دالة في بايثون؟',
            [['text' => 'def', 'correct' => true], ['text' => 'function', 'correct' => false], ['text' => 'func', 'correct' => false], ['text' => 'define', 'correct' => false]], null, 5, 'medium', 'دوال');
        $b3 = $mkBank($c1, $dr1, 'true_false', 'القائمة (List) في بايثون قابلة للتعديل.', ['صح', 'خطأ'], 'صح', 5, 'easy', 'بايثون');
        $b4 = $mkBank($c1, $dr1, 'short_answer', 'اكتب اسم الدالة المستخدمة لطباعة نص في بايثون.', null, ['print', 'print()'], 5, 'easy', 'بايثون,دوال');
        $b5 = $mkBank($c1, $dr1, 'matching', 'طابق كل نوع بيانات مع مثال له.',
            ['pairs' => [
                ['left' => 'عدد صحيح', 'right' => '5'],
                ['left' => 'نص', 'right' => 'مرحبا'],
                ['left' => 'قيمة منطقية', 'right' => 'True'],
                ['left' => 'عدد عشري', 'right' => '3.14'],
            ]], null, 5, 'medium', 'أنواع البيانات');
        $b6 = $mkBank($c1, $dr1, 'numerical', 'ما ناتج 7 × 8؟', null, ['value' => 56, 'tolerance' => 0], 5, 'easy', 'حساب');
        $b7 = $mkBank($c1, $dr1, 'essay', 'اشرح مفهوم الحلقة التكرارية for مع مثال.', null, null, 10, 'medium', 'حلقات');
        $mkBank($c2, $dr1, 'multiple_choice', 'أي عبارة SQL تُستخدم لاسترجاع البيانات من جدول؟',
            [['text' => 'SELECT', 'correct' => true], ['text' => 'INSERT', 'correct' => false], ['text' => 'UPDATE', 'correct' => false], ['text' => 'DELETE', 'correct' => false]], null, 5, 'easy', 'SQL');
        $mkBank($c2, $dr1, 'short_answer', 'ما اسم العمود الذي يعرّف كل صف بشكل فريد في الجدول؟',
            null, ['المفتاح الأساسي', 'primary key', 'PRIMARY KEY'], 5, 'medium', 'مفاتيح');
        $mkBank($c2, $dr1, 'numerical', 'إذا كان لدينا 3 كيانات وعلاقتان كثير-إلى-كثير، فكم عدد الجداول في قاعدة البيانات العلائقية؟',
            null, ['value' => 5, 'tolerance' => 0], 5, 'hard', 'مخطط ER');
        $mkBank($c3, $dr2, 'multiple_choice', 'ما وحدة قياس المقاومة الكهربائية؟',
            [['text' => 'أوم', 'correct' => true], ['text' => 'فولت', 'correct' => false], ['text' => 'أمبير', 'correct' => false], ['text' => 'واط', 'correct' => false]], null, 5, 'easy', 'دوائر');
        $mkBank($c3, $dr2, 'true_false', 'قانون أوم ينص على أن الجهد يساوي التيار مضروباً في المقاومة.', ['صح', 'خطأ'], 'صح', 5, 'easy', 'قانون أوم');

        // اختبار تجريبي مبني من بنك الأسئلة (بخلط ترتيب الأسئلة) — لا يمس الاختبار الأول ومحاولاته المصححة
        $bankExam = Exam::create(['course_section_id' => $s1->id, 'title' => 'اختبار تجريبي من بنك الأسئلة', 'instructions' => 'اختبار تجريبي يوضح أسئلة بنك الأسئلة بكل أنواعها.', 'start_at' => now()->subHour(), 'end_at' => now()->addDays(2), 'duration_minutes' => 30, 'shuffle_questions' => true, 'total_marks' => 30, 'status' => 'published', 'week_number' => 5, 'grade_category_id' => $cats1['exam']->id]);
        foreach ([$b1, $b3, $b4, $b5, $b7] as $i => $item) {
            $bankExam->bankItems()->attach($item->id, ['order' => $i + 1]);
        }

        // تصحيح تسليم عمر + تسليمات مصححة لرنا وخالد + تسليم قيد التصحيح لمريم
        AssignmentSubmission::where('assignment_id', $a1->id)->where('student_id', $students[0]->id)
            ->update(['score' => 18, 'status' => 'graded', 'feedback' => 'عمل ممتاز، انتبه لتنسيق المخرجات.']);
        AssignmentSubmission::create(['assignment_id' => $a1->id, 'student_id' => $students[1]->id, 'answer_text' => 'تم التنفيذ.', 'submitted_at' => now()->subDay(), 'score' => 16, 'status' => 'graded']);
        AssignmentSubmission::create(['assignment_id' => $a1->id, 'student_id' => $students[2]->id, 'answer_text' => 'تم التنفيذ.', 'submitted_at' => now()->subDay(), 'score' => 14, 'status' => 'graded']);
        AssignmentSubmission::create(['assignment_id' => $a1->id, 'student_id' => $students[3]->id, 'answer_text' => 'تم التنفيذ.', 'submitted_at' => now()->subHours(3), 'status' => 'submitted']);
        AssignmentSubmission::create(['assignment_id' => $a2->id, 'student_id' => $students[0]->id, 'answer_text' => 'مخطط ER مرفق.', 'submitted_at' => now()->subDay(), 'score' => 17, 'status' => 'graded']);
        // واجب مصحح في الفصل الثاني (شعبة الدوائر): عمر 16 ورنا 18 من 20
        AssignmentSubmission::create(['assignment_id' => $a3->id, 'student_id' => $students[0]->id, 'answer_text' => 'الحسابات مرفقة.', 'submitted_at' => now()->subDay(), 'score' => 16, 'status' => 'graded']);
        AssignmentSubmission::create(['assignment_id' => $a3->id, 'student_id' => $students[1]->id, 'answer_text' => 'الحسابات مرفقة.', 'submitted_at' => now()->subDay(), 'score' => 18, 'status' => 'graded']);

        // محاولات اختبار مصححة (عمر 15، رنا 17، خالد 12 من 20) مع إجابات مطابقة للعلامات
        $correctQ1 = QuestionOption::where('question_id', $q1->id)->where('is_correct', true)->first();
        $correctQ2 = QuestionOption::where('question_id', $q2->id)->where('is_correct', true)->first();
        $mkAttempt = function ($student, $essayMarks) use ($exam, $q1, $q2, $q3, $correctQ1, $correctQ2) {
            $total = 5 + 5 + $essayMarks;
            $att = ExamAttempt::create(['exam_id' => $exam->id, 'student_id' => $student->id, 'started_at' => now()->subHours(2), 'submitted_at' => now()->subHours(1), 'score' => $total, 'status' => 'graded']);
            StudentAnswer::create(['attempt_id' => $att->id, 'question_id' => $q1->id, 'selected_option_id' => $correctQ1->id, 'awarded_marks' => 5]);
            StudentAnswer::create(['attempt_id' => $att->id, 'question_id' => $q2->id, 'selected_option_id' => $correctQ2->id, 'awarded_marks' => 5]);
            StudentAnswer::create(['attempt_id' => $att->id, 'question_id' => $q3->id, 'answer_text' => 'المتغير تتغير قيمته أثناء التنفيذ، أما الثابت فلا.', 'awarded_marks' => $essayMarks]);
            return $att;
        };
        $mkAttempt($students[0], 5);
        $mkAttempt($students[1], 7);
        $mkAttempt($students[2], 2);

        // منتدى تجريبي: 3 مواضيع واقعية مع ردود (الكاتبون طلاب مسجلون أو دكتور الشعبة فقط)
        $t1 = ForumTopic::create([
            'section_id' => $s1->id, 'user_id' => $students[0]->id,
            'title' => 'سؤال عن المتغيرات في بايثون',
            'body' => 'مرحباً جميعاً، هل يمكن لأحد أن يشرح الفرق بين المتغير والثابت بمثال عملي؟ حاولت تنفيذ المثال من المحاضرة ولم يظهر الناتج كما توقعت.',
            'views_count' => 12, 'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(2),
        ]);
        ForumPost::create(['topic_id' => $t1->id, 'user_id' => $students[1]->id, 'body' => 'المتغير قيمته تتغير أثناء تنفيذ البرنامج، مثل x = 5 ثم x = 10. أما الثابت فهو قيمة لا تتغير بعد تعريفها، وفي بايثون نكتبه بأحرف كبيرة مثل PI = 3.14.', 'created_at' => now()->subDays(3)]);
        ForumPost::create(['topic_id' => $t1->id, 'user_id' => $dr1->id, 'body' => 'إجابة صحيحة يا رنا. تذكير: بايثون لا يفرض الثوابت فعلياً، بل هو اتفاق بين المبرمجين على كتابتها بأحرف كبيرة.', 'created_at' => now()->subDays(2)]);

        $t2 = ForumTopic::create([
            'section_id' => $s1->id, 'user_id' => $dr1->id,
            'title' => 'تعليمات الواجب الأول وأسئلة شائعة',
            'body' => 'تذكير: آخر موعد لتسليم الواجب الأول بعد خمسة أيام. اكتبوا برنامج حاسبة بسيطة يجمع عددين ويطبع النتيجة، ويمكنكم تسليم ملف أو نص. أي سؤال عن الواجب اكتبوه هنا في هذا الموضوع.',
            'is_pinned' => true, 'views_count' => 25, 'created_at' => now()->subDays(5), 'updated_at' => now()->subDay(),
        ]);
        ForumPost::create(['topic_id' => $t2->id, 'user_id' => $students[2]->id, 'body' => 'دكتور، هل يمكن تسليم الواجب بصيغة نص فقط بدون ملف؟', 'created_at' => now()->subDay()]);
        ForumPost::create(['topic_id' => $t2->id, 'user_id' => $dr1->id, 'body' => 'نعم يا خالد، التسليم بالنص مقبول، ويمكنك أيضاً إرفاق ملف إن أردت.', 'created_at' => now()->subHours(20)]);

        $t3 = ForumTopic::create([
            'section_id' => $s2->id, 'user_id' => $students[2]->id,
            'title' => 'كيف أرسم مخطط ER للمكتبة؟',
            'body' => 'أعمل على واجب تصميم مخطط قاعدة بيانات لمكتبة جامعية. ما الكيانات الأساسية التي يجب أن أبدأ بها؟ هل أبدأ بالكتاب والعضو والاستعارة؟',
            'views_count' => 8, 'created_at' => now()->subDays(2), 'updated_at' => now()->subDay(),
        ]);
        ForumPost::create(['topic_id' => $t3->id, 'user_id' => $students[0]->id, 'body' => 'نعم، ابدأ بهذه الكيانات الثلاثة: كتاب، عضو، استعارة. ثم أضف العلاقات: العضو يستعير كتاباً، والاستعارة تربط بينهما مع تاريخ الاستعارة والإرجاع.', 'created_at' => now()->subDay()]);

        // تقويم تجريبي: حدثان شخصيان لعمر + حدثا شعبة من الدكتور (تواريخ قادمة نسبةً لليوم)
        CalendarEvent::create(['user_id' => $students[0]->id, 'section_id' => null, 'type' => 'personal', 'title' => 'مراجعة محاضرات البرمجة', 'description' => 'مراجعة شاملة لمحاضرات الأسبوعين الأول والثاني قبل الاختبار القصير.', 'start_at' => now()->addDays(2)->setTime(18, 0), 'end_at' => now()->addDays(2)->setTime(20, 0)]);
        CalendarEvent::create(['user_id' => $students[0]->id, 'section_id' => null, 'type' => 'personal', 'title' => 'موعد تسليم مشروع التخرج', 'description' => 'تذكير بموعد تسليم مسودة مشروع التخرج للمشرف.', 'start_at' => now()->addDays(5)->setTime(12, 0)]);
        CalendarEvent::create(['user_id' => $dr1->id, 'section_id' => $s1->id, 'type' => 'announcement', 'title' => 'جلسة مراجعة قبل الاختبار القصير', 'description' => 'جلسة مراجعة جماعية لأهم مواضيع الاختبار القصير الأول، الحضور اختياري.', 'start_at' => now()->addDays(3)->setTime(11, 0), 'end_at' => now()->addDays(3)->setTime(12, 30)]);
        CalendarEvent::create(['user_id' => $dr1->id, 'section_id' => $s2->id, 'type' => 'lecture', 'title' => 'محاضرة تعويضية: الجداول والعلاقات', 'description' => 'محاضرة تعويضية عن الجداول والعلاقات في قواعد البيانات.', 'start_at' => now()->addDays(6)->setTime(10, 0), 'end_at' => now()->addDays(6)->setTime(11, 30)]);

        // مراسلات تجريبية: 3 محادثات واقعية (واحدة فيها رسالة غير مقروءة لعمر لعرض الشارة)
        $mkMessage = function ($conv, $sender, $body, $read, $when) {
            return Message::create([
                'conversation_id' => $conv->id, 'sender_id' => $sender->id, 'body' => $body,
                'read_at' => $read ? $when : null, 'created_at' => $when, 'updated_at' => $when,
            ]);
        };
        $supervisor = User::where('email', 'supervisor@edugate.edu')->first();

        $cOmarDr1 = Messaging::findOrCreateConversation($students[0], $dr1);
        $mkMessage($cOmarDr1, $students[0], 'دكتور، هل يمكن تمديد موعد تسليم الواجب الأول يوماً إضافياً؟ لدي اختبار في مساق آخر بنفس الأسبوع.', true, now()->subDays(2));
        $unreadMsg = $mkMessage($cOmarDr1, $dr1, 'أهلاً عمر، سأمدد الموعد يومين للجميع وسأعلن ذلك في الشعبة. بالتوفيق في اختبارك.', false, now()->subDays(1)->setTime(10, 30));
        $students[0]->notify(new NewMessage($dr1, $cOmarDr1, mb_substr($unreadMsg->body, 0, 100)));

        $cRanaSup = Messaging::findOrCreateConversation($students[1], $supervisor);
        $mkMessage($cRanaSup, $students[1], 'مرحباً أستاذة سارة، أريد الاستفسار عن كشف العلامات للفصل الحالي، متى يصبح متاحاً؟', true, now()->subDays(3));
        $mkMessage($cRanaSup, $supervisor, 'أهلاً رنا، كشف العلامات يصدر بعد انتهاء فترة التصحيح، وسأعلمكم فور صدوره.', true, now()->subDays(2));

        $cKhaledDr1 = Messaging::findOrCreateConversation($students[2], $dr1);
        $mkMessage($cKhaledDr1, $students[2], 'دكتور، هل مادة الاختبار القصير تشمل المحاضرة الثانية؟', true, now()->subDay());
        $mkMessage($cKhaledDr1, $dr1, 'نعم يا خالد، تشمل المحاضرتين الأولى والثانية.', true, now()->subHours(5));

        // رسوم تجريبية: رسوم فصل لكل طالب بحالات متنوعة (مسدد / جزئي / متأخر / بلا رسوم)
        // الأرقام المتوقعة: مفروض 6150، محصّل 2800، مستحق 3350، متأخران (عمر وخالد)
        $admin = User::where('email', 'admin@edugate.edu')->first();
        $mkCharge = function ($student, $title, $amount, $due, $sem = null) use ($admin) {
            return FeeCharge::create([
                'student_id' => $student->id, 'semester_id' => $sem, 'title' => $title,
                'amount' => $amount, 'due_at' => $due, 'created_by' => $admin->id,
            ]);
        };
        $mkPay = function ($student, $amount, $method, $ref, $when, $charge = null) use ($admin) {
            return FeePayment::create([
                'fee_charge_id' => $charge?->id, 'student_id' => $student->id, 'amount' => $amount,
                'method' => $method, 'reference' => $ref, 'received_by' => $admin->id, 'paid_at' => $when,
            ]);
        };
        // عمر: رسم فصل 1200 (دفع 800 نقداً عليه) + رسم مختبر 150 بلا دفع → مفروض 1350، مدفوع 800، مستحق 550، متأخر
        $chOmar = $mkCharge($students[0], 'رسوم الفصل الدراسي الأول', 1200, now()->subDays(20)->format('Y-m-d'), $semester->id);
        $mkPay($students[0], 800, 'cash', 'إيصال رقم 101', now()->subDays(15), $chOmar);
        $mkCharge($students[0], 'رسوم مختبر الحاسوب', 150, now()->subDays(10)->format('Y-m-d'), $semester->id);
        // رنا: مسددة بالكامل (1200 تحويل بنكي)
        $chRana = $mkCharge($students[1], 'رسوم الفصل الدراسي الأول', 1200, now()->subDays(20)->format('Y-m-d'), $semester->id);
        $mkPay($students[1], 1200, 'bank_transfer', 'تحويل رقم TR-5521', now()->subDays(18), $chRana);
        // خالد: دفع جزئي 500 من 1200 → مستحق 700، متأخر
        $chKhaled = $mkCharge($students[2], 'رسوم الفصل الدراسي الأول', 1200, now()->subDays(20)->format('Y-m-d'), $semester->id);
        $mkPay($students[2], 500, 'cash', 'إيصال رقم 118', now()->subDays(12), $chKhaled);
        // مريم: رسم 1200 بلا دفع وموعد استحقاق قادم → مستحق 1200، غير متأخرة
        $mkCharge($students[3], 'رسوم الفصل الدراسي الأول', 1200, now()->addDays(30)->format('Y-m-d'), $semester->id);
        // يوسف: دفع عام 300 من رسم 1200 → مستحق 900، غير متأخر
        $mkCharge($students[4], 'رسوم الفصل الدراسي الأول', 1200, now()->addDays(30)->format('Y-m-d'), $semester->id);
        $mkPay($students[4], 300, 'card', null, now()->subDays(5));
        // نور: بلا رسوم إطلاقاً

        // جدول أسبوعي تجريبي: حصص واقعية للشعب الثلاث (اليوم: 0=السبت ... 6=الجمعة)
        $mkSlot = function ($section, $day, $start, $end, $room) {
            return TimetableSlot::create([
                'section_id' => $section->id, 'day_of_week' => $day,
                'start_time' => $start, 'end_time' => $end, 'room' => $room,
                'instructor_id' => $section->instructor_id,
            ]);
        };
        $mkSlot($s1, 0, '10:00', '12:00', 'قاعة 301');
        $mkSlot($s1, 2, '10:00', '12:00', 'قاعة 301');
        $mkSlot($s2, 1, '12:00', '14:00', 'قاعة 302');
        $mkSlot($s2, 3, '12:00', '14:00', 'قاعة 302');
        $mkSlot($s3, 2, '08:00', '10:00', 'قاعة 205');
        $mkSlot($s3, 4, '08:00', '10:00', 'قاعة 205');
    }
}

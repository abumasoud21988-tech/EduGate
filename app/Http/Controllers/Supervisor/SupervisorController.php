<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Lecture;
use App\Models\User;
use App\Support\AttendanceStats;
use App\Support\CalendarFeed;
use App\Support\FeeBook;
use App\Support\Gradebook;
use App\Support\SupervisorScope;
use App\Support\TuitionFees;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupervisorController extends Controller
{
    public function dashboard()
    {
        $supervisor = auth()->user();
        $sectionsQuery = SupervisorScope::sectionsQuery($supervisor);
        $studentsQuery = SupervisorScope::studentsQuery($supervisor);
        $sectionIds = (clone $sectionsQuery)->pluck('id');
        return view('supervisor.dashboard', [
            'sectionsCount' => (clone $sectionsQuery)->count(),
            'instructorsCount' => User::whereHas('roles', fn ($q) => $q->where('slug', 'instructor'))
                ->whereHas('taughtSections', fn ($q) => $q->whereIn('id', $sectionIds))->count(),
            'studentsCount' => (clone $studentsQuery)->count(),
            'lecturesCount' => Lecture::whereIn('course_section_id', $sectionIds)->count(),
            'sections' => (clone $sectionsQuery)->with(['course', 'semester', 'instructor'])->withCount(['enrollments', 'lectures', 'assignments', 'exams'])->paginate(10),
            'upcoming' => CalendarFeed::upcomingFor($supervisor, 14, 5),
        ]);
    }

    public function reports()
    {
        $supervisor = auth()->user();
        $sectionIds = SupervisorScope::sectionsQuery($supervisor)->pluck('id');
        $attempts = ExamAttempt::whereHas('exam', fn ($q) => $q->whereIn('course_section_id', $sectionIds));
        return view('supervisor.reports', [
            'sections' => SupervisorScope::sectionsQuery($supervisor)->with(['course', 'instructor'])->withCount('enrollments')->get(),
            'avgScores' => (clone $attempts)->where('status', 'graded')->avg('score'),
            'attemptsCount' => (clone $attempts)->count(),
        ]);
    }

    // شعب الكلية كاملة
    public function sections()
    {
        $sections = SupervisorScope::sectionsQuery(auth()->user())
            ->with(['course', 'semester', 'instructor'])->withCount(['enrollments', 'lectures', 'assignments', 'exams'])->paginate(10);
        return view('supervisor.sections', compact('sections'));
    }

    // طلاب الكلية كاملة (مع بحث بالاسم أو الرقم الجامعي)
    public function students(Request $request)
    {
        $students = SupervisorScope::studentsQuery(auth()->user())
            ->when($request->q, fn ($q) => $q->where(function ($qq) use ($request) {
                $qq->whereLike('name', '%'.$request->q.'%')->orWhereLike('university_id', '%'.$request->q.'%');
            }))
            ->with(['college', 'department'])->withCount('enrollments')->paginate(15)->withQueryString();
        return view('supervisor.students', compact('students'));
    }

    // علامات طلاب النطاق: محاولات اختبارات + تسليمات واجبات + نظرة سجل الدرجات لكل شعبة
    public function grades()
    {
        $supervisor = auth()->user();
        $sectionIds = SupervisorScope::sectionsQuery($supervisor)->pluck('id');
        $attempts = ExamAttempt::with(['exam.section.course', 'student'])->whereHas('exam', fn ($q) => $q->whereIn('course_section_id', $sectionIds))
            ->latest()->paginate(15, ['*'], 'attempts_page');
        $submissions = AssignmentSubmission::with(['assignment.section.course', 'student'])->whereHas('assignment', fn ($q) => $q->whereIn('course_section_id', $sectionIds))
            ->latest()->paginate(15, ['*'], 'submissions_page');
        $gradebookOverview = Gradebook::sectionsOverview($sectionIds->all());
        return view('supervisor.grades', compact('attempts', 'submissions', 'gradebookOverview'));
    }

    // سجل درجات شعبة — قراءة فقط ضمن نطاق الكلية
    public function gradebookSection(CourseSection $section)
    {
        abort_unless(SupervisorScope::inScope(auth()->user(), $section), 403);
        $data = Gradebook::sectionData($section->id);
        return view('gradebook.index', array_merge($data, ['readOnly' => true]));
    }

    // الحضور والغياب في نطاق الكلية: جدول الشعب مع الجلسات ومتوسط الحضور
    public function attendance()
    {
        $sections = SupervisorScope::sectionsQuery(auth()->user())
            ->with(['course', 'semester', 'instructor'])->withCount('enrollments')->get();
        $stats = AttendanceStats::statsForSections($sections->pluck('id')->all());
        return view('supervisor.attendance', compact('sections', 'stats'));
    }

    // تفاصيل حضور شعبة: كل طالب ونسبته
    public function attendanceSection(CourseSection $section)
    {
        abort_unless(SupervisorScope::inScope(auth()->user(), $section), 403);
        $section->load(['course', 'semester', 'instructor', 'enrollments.student']);
        $data = AttendanceStats::sectionData($section->id);
        return view('supervisor.attendance-section', compact('section', 'data'));
    }

    // تسجيل طالب في شعبة (من صفحة الشعبة)
    public function enroll(Request $request, CourseSection $section)
    {
        $supervisor = auth()->user();
        abort_unless(SupervisorScope::inScope($supervisor, $section), 403);
        $data = $request->validate(['student_id' => 'required|exists:users,id']);
        $student = User::findOrFail($data['student_id']);
        if (! $student->hasRole('student')) {
            return back()->withErrors(['student_id' => 'المستخدم المختار ليس طالباً.']);
        }
        if (! SupervisorScope::studentsQuery($supervisor)->where('id', $student->id)->exists()) {
            return back()->withErrors(['student_id' => 'الطالب خارج نطاق إشرافك.']);
        }
        if ($section->enrollments()->where('status', 'active')->count() >= $section->capacity) {
            return back()->withErrors(['student_id' => 'الشعبة ممتلئة (وصلت إلى سعتها).']);
        }
        // تسجيل مكرر: أبلغ دون ادعاء نجاح ودون إنشاء صف جديد
        if (Enrollment::where('course_section_id', $section->id)->where('student_id', $student->id)->exists()) {
            return back()->with('info', 'الطالب مسجل في الشعبة مسبقاً.');
        }
        DB::transaction(function () use ($section, $student) {
            Enrollment::firstOrCreate(
                ['course_section_id' => $section->id, 'student_id' => $student->id],
                ['status' => 'active', 'enrolled_at' => now()]
            );
        });
        return back()->with('success', 'تم تسجيل الطالب في الشعبة.');
    }

    // حذف تسجيل طالب من شعبة
    public function unenroll(CourseSection $section, User $student)
    {
        $supervisor = auth()->user();
        abort_unless(SupervisorScope::inScope($supervisor, $section), 403);
        $section->enrollments()->where('student_id', $student->id)->delete();
        return back()->with('success', 'تم حذف تسجيل الطالب من الشعبة.');
    }

    // اشتراك الكليات — المشرف يتحكم في تاريخ انتهاء اشتراك أي كلية
    // (جميع الكليات بلا قيد نطاق، بقرار المستخدم). اشتراك المنصة كاملة
    // يبقى لمالك المنصة فقط ولا يظهر هنا.
    public function subscription()
    {
        $colleges = College::withCount('departments')->orderBy('name')->paginate(15);
        return view('supervisor.subscription', compact('colleges'));
    }

    public function updateSubscription(Request $request, College $college)
    {
        $data = $request->validate(['subscription_ends_at' => 'nullable|date']);
        $college->update(['subscription_ends_at' => $data['subscription_ends_at'] ?: null]);
        return back()->with('success', 'تم تحديث تاريخ انتهاء اشتراك كلية «'.$college->name.'».');
    }

    // إعدادات الرسوم — سعر الساعة لكل كلية وعدد ساعات كل مساق
    // (جميع الكليات والمساقات بلا قيد نطاق، بقرار المستخدم).
    public function feeSettings()
    {
        $colleges = College::orderBy('name')->get();
        $courses = Course::with('department.college')->orderBy('name')->get();
        return view('supervisor.fee-settings', compact('colleges', 'courses'));
    }

    public function updateCollegeRate(Request $request, College $college)
    {
        $data = $request->validate(['price_per_hour' => 'nullable|numeric|min:0|max:99999.99']);
        $college->update(['price_per_hour' => $data['price_per_hour'] ?? null]);
        return back()->with('success', 'تم تحديث سعر الساعة لكلية «'.$college->name.'».');
    }

    public function updateCourseHours(Request $request, Course $course)
    {
        $data = $request->validate(['credit_hours' => 'required|integer|min:1|max:6']);
        $course->update(['credit_hours' => $data['credit_hours']]);
        return back()->with('success', 'تم تحديث عدد ساعات مساق «'.$course->name.'».');
    }

    // الرسوم — إدارة رسوم طلاب جميع الكليات (بلا قيد نطاق، بقرار المستخدم):
    // الأرصدة + الرسوم المحسوبة تلقائياً + إيقاف الشعب للمتأخرين.
    public function fees(Request $request)
    {
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
            ->when($request->q, fn ($q) => $q->where(function ($qq) use ($request) {
                $qq->whereLike('name', '%'.$request->q.'%')->orWhereLike('university_id', '%'.$request->q.'%');
            }))
            ->with(['college', 'department'])->orderBy('name')->paginate(15)->withQueryString();
        $summaries = FeeBook::summariesFor($students->pluck('id')->all());
        $allIds = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->pluck('id')->all();
        $overdueStudents = User::whereIn('id', $allIds)
            ->whereHas('feeCharges', fn ($q) => $q->whereNotNull('due_at')->where('due_at', '<', now()->toDateString()))
            ->get()->filter(fn ($s) => (FeeBook::studentSummary($s->id))['overdue'])->values();
        return view('fees.supervisor.index', [
            'students' => $students,
            'summaries' => $summaries,
            'totals' => FeeBook::totalsFor($allIds),
            'overdueStudents' => $overdueStudents,
        ]);
    }

    // تفاصيل رسوم طالب — جميع الكليات، مع التفصيل المحسوب والإيقاف
    public function feesStudent(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $enrollments = $student->enrollments()->with(['section.course', 'section.semester'])->orderByDesc('id')->get();
        return view('fees.supervisor.show', [
            'student' => $student->load(['college', 'department']),
            'summary' => FeeBook::studentSummary($student->id),
            'charges' => FeeBook::chargesFor($student->id),
            'payments' => FeeBook::paymentsFor($student->id),
            'computed' => TuitionFees::breakdownFor($student->id),
            'enrollments' => $enrollments,
        ]);
    }

    // تسجيل الرسوم المحسوبة تلقائياً كمستندات رسوم (متكرر بأمان — بلا تكرار).
    public function computeCharges(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $result = TuitionFees::postComputedCharges($student, auth()->id());
        return back()->with('success', 'تم تسجيل '.$result['created'].' رسماً محسوباً للطالب «'.$student->name.'»'
            .($result['skipped'] ? ' (تم تخطي '.$result['skipped'].' مسجلة مسبقاً)' : '')
            .($result['uncomputed'] ? ' — '.$result['uncomputed'].' مساق غير محسوب (ينقصه سعر الساعة أو عدد الساعات).' : '.'));
    }
}

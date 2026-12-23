<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\CourseSection;
use App\Models\Exam;
use App\Models\Lecture;
use App\Support\AttendanceStats;
use App\Support\CalendarFeed;
use App\Support\FeeBook;
use App\Support\Gradebook;
use App\Support\SupervisorScope;
use App\Support\TuitionFees;

class StudentController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();
        $sections = $user->enrolledSections()->with(['course', 'semester', 'instructor'])->paginate(10);
        return view('student.dashboard', [
            'sections' => $sections,
            'notifications' => $user->notifications()->latest()->take(8)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
            'upcoming' => CalendarFeed::upcomingFor($user, 14, 5),
        ]);
    }

    public function showSection(CourseSection $section)
    {
        $this->authorize('view', $section);
        // للطالب: عدد محاولاته المسلَّمة لكل اختبار (لإخفاء زر «أداء الاختبار» بعد التسليم)
        $examsLoad = auth()->user()->hasRole('student')
            ? fn ($q) => $q->withCount(['attempts as has_attempt' => fn ($qq) => $qq->where('student_id', auth()->id())->whereIn('status', ['submitted', 'graded'])])
            : fn ($q) => $q;
        $section->load(['course', 'semester', 'instructor', 'lectures' => fn ($q) => $q->where('status', 'published'), 'assignments', 'exams' => $examsLoad, 'enrollments.student']);
        // المشرف يدير التسجيل من صفحة الشعبة: الطلاب المتاحون للإضافة
        $availableStudents = collect();
        if (auth()->user()->hasRole('supervisor')) {
            $availableStudents = SupervisorScope::availableStudents(auth()->user(), $section);
        }
        return view('sections.show', compact('section', 'availableStudents'));
    }

    // الشعب المسجلة (صفحة مستقلة سطراً سطراً)
    public function sections()
    {
        $user = auth()->user();
        $sections = $user->enrolledSections()->with(['course', 'semester', 'instructor'])->paginate(10);
        return view('student.sections', compact('sections'));
    }

    // محاضرات شعب الطالب المسجلة (المنشورة فقط)
    public function lectures()
    {
        $user = auth()->user();
        $sectionIds = $user->enrolledSections()->pluck('course_sections.id');
        $lectures = Lecture::with('section.course')->whereIn('course_section_id', $sectionIds)
            ->where('status', 'published')
            ->orderBy('course_section_id')->orderByRaw('week_number IS NULL')->orderBy('week_number')->orderBy('order')
            ->paginate(15);
        return view('student.lectures', compact('lectures'));
    }

    // مهامي: واجباتي مع مواعيد التسليم وحالة التسليم + اختباراتي القادمة
    public function tasks()
    {
        $user = auth()->user();
        $sectionIds = $user->enrolledSections()->pluck('course_sections.id');
        $assignments = Assignment::with(['section.course', 'submissions' => fn ($q) => $q->where('student_id', $user->id)])
            ->whereIn('course_section_id', $sectionIds)->orderBy('due_at')->get();
        $exams = Exam::with('section.course')
            ->withCount(['attempts as has_attempt' => fn ($q) => $q->where('student_id', $user->id)->whereIn('status', ['submitted', 'graded'])])
            ->whereIn('course_section_id', $sectionIds)
            ->where('status', 'published')->where('end_at', '>=', now())->orderBy('start_at')->get();
        return view('student.tasks', compact('assignments', 'exams'));
    }

    // درجاتي: سجل الدرجات الموزون لكل شعبة + قوائم العناصر المصححة
    public function grades()
    {
        $user = auth()->user();
        $sections = $user->enrolledSections()->with(['course', 'semester'])->get();
        $gradebook = [];
        foreach ($sections as $s) {
            $gradebook[$s->id] = Gradebook::studentSectionData($s->id, $user->id);
        }
        return view('student.grades', [
            'sections' => $sections,
            'gradebook' => $gradebook,
            'submissions' => $user->assignmentSubmissions()->with('assignment.section.course')->whereNotNull('score')->paginate(15),
            'attempts' => $user->examAttempts()->with('exam.section.course')->whereNotNull('score')->paginate(15),
        ]);
    }

    // حضوري: نسبة الحضور لكل شعبة مسجل فيها
    public function attendance()
    {
        $user = auth()->user();
        $sections = $user->enrolledSections()->with(['course', 'semester', 'instructor'])->get();
        $perSection = [];
        foreach ($sections as $s) {
            $perSection[$s->id] = AttendanceStats::studentStats($s->id, $user->id);
        }
        return view('student.attendance', compact('sections', 'perSection'));
    }

    public function notifications()
    {
        $user = auth()->user();
        $user->unreadNotifications->markAsRead();
        return view('student.notifications', ['notifications' => $user->notifications()->latest()->paginate(15)]);
    }

    // رسومي: الرسوم المفروضة + الدفعات + الرصيد + التفصيل المحسوب (قراءة فقط — الدفع نقداً والإدارة تسجله)
    public function fees()
    {
        $user = auth()->user();
        return view('fees.student.index', [
            'summary' => FeeBook::studentSummary($user->id),
            'charges' => FeeBook::chargesFor($user->id),
            'payments' => FeeBook::paymentsFor($user->id),
            'computed' => TuitionFees::breakdownFor($user->id),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseSection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lecture;
use App\Support\CalendarFeed;

class InstructorController extends Controller
{
    public function dashboard()
    {
        $sections = CourseSection::with(['course', 'semester'])->withCount(['enrollments', 'lectures', 'assignments', 'exams'])
            ->where('instructor_id', auth()->id())->paginate(10);
        // مهام التصحيح المعلقة: تسليمات واجبات ومحاولات اختبارات بانتظار التصحيح
        $sectionIds = CourseSection::where('instructor_id', auth()->id())->pluck('id');
        $assignmentIds = Assignment::whereIn('course_section_id', $sectionIds)->pluck('id');
        $examIds = Exam::whereIn('course_section_id', $sectionIds)->pluck('id');
        $ungradedSubmissions = AssignmentSubmission::whereIn('assignment_id', $assignmentIds)->where('status', 'submitted')->count();
        $ungradedAttempts = ExamAttempt::whereIn('exam_id', $examIds)->where('status', 'submitted')->count();
        return view('instructor.dashboard', [
            'sections' => $sections,
            'upcoming' => CalendarFeed::upcomingFor(auth()->user(), 14, 5),
            'ungradedSubmissions' => $ungradedSubmissions,
            'ungradedAttempts' => $ungradedAttempts,
        ]);
    }

    public function showSection(CourseSection $section)
    {
        $this->authorize('view', $section);
        $section->load(['course', 'semester', 'lectures', 'assignments', 'exams', 'enrollments.student']);
        return view('sections.show', compact('section'));
    }

    // مهامي: كل محاضرات الدكتور عبر شعبه
    public function lectures()
    {
        $sectionIds = CourseSection::where('instructor_id', auth()->id())->pluck('id');
        $lectures = Lecture::with('section.course')->whereIn('course_section_id', $sectionIds)
            ->orderByRaw('week_number IS NULL')->orderBy('week_number')->orderBy('order')->paginate(15);
        return view('instructor.lectures', compact('lectures'));
    }

    // مهامي: كل واجبات الدكتور مع عدد التسليمات غير المصححة
    public function assignments()
    {
        $sectionIds = CourseSection::where('instructor_id', auth()->id())->pluck('id');
        $assignments = Assignment::with('section.course')->whereIn('course_section_id', $sectionIds)
            ->withCount('submissions')
            ->withCount(['submissions as ungraded_count' => fn ($q) => $q->whereNull('score')])
            ->orderByRaw('week_number IS NULL')->orderBy('week_number')->orderBy('due_at')->paginate(15);
        return view('instructor.assignments', compact('assignments'));
    }

    // مهامي: كل اختبارات الدكتور عبر شعبه
    public function exams()
    {
        $sectionIds = CourseSection::where('instructor_id', auth()->id())->pluck('id');
        $exams = Exam::with('section.course')->whereIn('course_section_id', $sectionIds)
            ->withCount(['questions', 'attempts'])
            ->orderByRaw('week_number IS NULL')->orderBy('week_number')->orderBy('start_at')->paginate(15);
        return view('instructor.exams', compact('exams'));
    }
}

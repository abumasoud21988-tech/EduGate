<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseSectionController extends Controller
{
    public function index()
    {
        return view('admin.sections.index', ['sections' => CourseSection::with(['course', 'semester', 'instructor'])->withCount('enrollments')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.sections.form', ['section' => new CourseSection, 'courses' => Course::all(), 'semesters' => Semester::all(), 'instructors' => User::whereHas('roles', fn ($q) => $q->where('slug', 'instructor'))->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['course_id' => 'required|exists:courses,id', 'semester_id' => 'required|exists:semesters,id', 'instructor_id' => 'nullable|exists:users,id', 'section_number' => 'required|string|max:20', 'capacity' => 'required|integer|min:1', 'status' => 'required|in:active,closed']);
        CourseSection::create($data);
        return redirect()->route('admin.sections.index')->with('success', 'تم إنشاء الشعبة.');
    }

    public function edit(CourseSection $section)
    {
        return view('admin.sections.form', ['section' => $section, 'courses' => Course::all(), 'semesters' => Semester::all(), 'instructors' => User::whereHas('roles', fn ($q) => $q->where('slug', 'instructor'))->get()]);
    }

    public function update(Request $request, CourseSection $section)
    {
        $data = $request->validate(['course_id' => 'required|exists:courses,id', 'semester_id' => 'required|exists:semesters,id', 'instructor_id' => 'nullable|exists:users,id', 'section_number' => 'required|string|max:20', 'capacity' => 'required|integer|min:1', 'status' => 'required|in:active,closed']);
        $section->update($data);
        return redirect()->route('admin.sections.index')->with('success', 'تم تحديث الشعبة.');
    }

    public function destroy(CourseSection $section)
    {
        $blocks = [];
        $counts = [
            'enrollments' => ['تسجيل طالب', $section->enrollments()->count()],
            'lectures' => ['محاضرة', $section->lectures()->count()],
            'assignments' => ['واجب', $section->assignments()->count()],
            'exams' => ['اختبار', $section->exams()->count()],
            'forumTopics' => ['موضوع منتدى', $section->forumTopics()->count()],
        ];
        foreach ($counts as [$label, $n]) {
            if ($n > 0) {
                $blocks[] = $n.' '.$label;
            }
        }
        if ($blocks) {
            return back()->withErrors(['section' => 'لا يمكن حذف الشعبة «'.$section->course->name.' — شعبة '.$section->section_number.'» لوجود '.implode('، ', $blocks).' بها. احذف محتواها وتسجيلاتها أولاً.']);
        }
        $section->delete();
        return back()->with('success', 'تم حذف الشعبة.');
    }

    // تسجيل طالب في شعبة مع منع التكرار (القيد الفريد + معاملة)
    public function enroll(Request $request, CourseSection $section)
    {
        $data = $request->validate(['student_id' => 'required|exists:users,id']);
        $student = User::findOrFail($data['student_id']);
        if (! $student->hasRole('student')) {
            return back()->withErrors(['student_id' => 'المستخدم المختار ليس طالباً.']);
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
}

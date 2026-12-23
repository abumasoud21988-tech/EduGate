<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    /**
     * التطبيق العملي 8: فلاتر متحقق منها تمر إلى Query Scopes في الموديل
     * (Course::filter) — لا شروط if مكدسة هنا، والعرض والتصدير والبحث
     * اللحظي AJAX يستخدمون الاستعلام نفسه دون تكرار.
     */
    protected function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:100',
            'department_id' => 'nullable|integer|exists:departments,id',
            'status' => 'nullable|in:active,inactive',
            'hours_from' => 'nullable|integer|min:1|max:6',
            'hours_to' => 'nullable|integer|min:1|max:6',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'sort' => 'nullable|in:latest,oldest,name,code',
        ]);
    }

    protected function filteredQuery(Request $request)
    {
        return Course::with('department')->filter($this->filters($request));
    }

    public function index(Request $request)
    {
        $courses = $this->filteredQuery($request)->paginate(15)->withQueryString();

        // بحث لحظي AJAX: نرجع جدول النتائج فقط دون إعادة تحميل الصفحة
        if ($request->ajax()) {
            return view('admin.courses._results', compact('courses'));
        }

        return view('admin.courses.index', [
            'courses' => $courses,
            'departments' => Department::all(),
            'filters' => $this->filters($request),
        ]);
    }

    /**
     * التطبيق العملي 6: تصدير المساقات المفلترة فقط إلى CSV
     * (نفس فلاتر الشاشة: بحث/قسم/حالة) بكود Native بلا حزم خارجية.
     */
    public function export(Request $request): StreamedResponse
    {
        $courses = $this->filteredQuery($request)->get();

        return response()->streamDownload(function () use ($courses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM لقراءة العربية في Excel
            fputcsv($out, ['رمز المساق', 'اسم المساق', 'القسم', 'الساعات المعتمدة', 'الحالة']);
            foreach ($courses as $c) {
                fputcsv($out, [$c->course_code, $c->name, $c->department?->name, $c->credit_hours, $c->status]);
            }
            fclose($out);
        }, 'courses-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** التطبيق العملي 1: أرشيف المساقات المحذوفة مؤقتاً (onlyTrashed). */
    public function archive()
    {
        $items = Course::onlyTrashed()->with('department')->latest('deleted_at')->get()
            ->map(fn (Course $c) => [
                'title' => $c->course_code.' — '.$c->name,
                'meta' => $c->department?->name,
                'deleted_at' => $c->deleted_at?->format('Y-m-d H:i'),
                'restore_url' => route('admin.courses.restore', $c->id),
                'force_url' => route('admin.courses.force-delete', $c->id),
            ]);

        return view('archive.index', [
            'title' => 'أرشيف المساقات',
            'items' => $items,
            'backUrl' => route('admin.courses.index'),
        ]);
    }

    public function restore(int $id)
    {
        $course = Course::onlyTrashed()->findOrFail($id);
        $course->restore();
        ActivityLog::record(auth()->user(), 'course.restore', $course, 'استعادة مساق من الأرشيف: '.$course->name);

        return redirect()->route('admin.courses.archive')->with('success', 'تمت استعادة المساق.');
    }

    public function forceDelete(int $id)
    {
        $course = Course::onlyTrashed()->findOrFail($id);
        if ($course->sections()->count() > 0) {
            return back()->withErrors(['course' => 'لا يمكن الحذف النهائي للمساق «'.$course->name.'» لوجود شعب دراسية مرتبطة به.']);
        }
        $name = $course->name;
        $course->forceDelete();
        ActivityLog::record(auth()->user(), 'course.force_delete', null, 'حذف نهائي لمساق من الأرشيف: '.$name);

        return redirect()->route('admin.courses.archive')->with('success', 'تم حذف المساق نهائياً.');
    }

    public function create()
    {
        return view('admin.courses.form', ['course' => new Course, 'departments' => Department::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['course_code' => 'required|string|max:30|unique:courses,course_code', 'name' => 'required|string|max:150', 'description' => 'nullable|string', 'credit_hours' => 'required|integer|min:1|max:6', 'department_id' => 'required|exists:departments,id', 'status' => 'required|in:active,inactive']);
        Course::create($data);
        return redirect()->route('admin.courses.index')->with('success', 'تمت إضافة المساق.');
    }

    public function edit(Course $course)
    {
        return view('admin.courses.form', ['course' => $course, 'departments' => Department::all()]);
    }

    public function update(Request $request, Course $course)
    {
        $data = $request->validate(['course_code' => 'required|string|max:30|unique:courses,course_code,'.$course->id, 'name' => 'required|string|max:150', 'description' => 'nullable|string', 'credit_hours' => 'required|integer|min:1|max:6', 'department_id' => 'required|exists:departments,id', 'status' => 'required|in:active,inactive']);
        $course->update($data);
        return redirect()->route('admin.courses.index')->with('success', 'تم تحديث المساق.');
    }

    public function destroy(Course $course)
    {
        $sectionsCount = $course->sections()->count();
        if ($sectionsCount > 0) {
            return back()->withErrors(['course' => 'لا يمكن حذف المساق «'.$course->name.'» لوجود '.$sectionsCount.' شعبة دراسية به. احذف شعبها أولاً.']);
        }
        // حذف مؤقت (Soft Delete): ينتقل للأرشيف ولا يُمسح من قاعدة البيانات
        $course->delete();
        ActivityLog::record(auth()->user(), 'course.delete', $course, 'حذف مؤقت لمساق: '.$course->name);
        return back()->with('success', 'تم نقل المساق إلى الأرشيف. يمكن استعادته من صفحة الأرشيف.');
    }
}

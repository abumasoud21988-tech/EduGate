<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseSection;
use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function index(CourseSection $section)
    {
        $this->authorize('view', $section);
        return view('assignments.index', ['section' => $section, 'assignments' => $section->assignments()->withCount('submissions')->paginate(15)]);
    }

    public function create(CourseSection $section)
    {
        $this->authorize('manage', $section);
        return view('assignments.form', ['section' => $section, 'assignment' => new Assignment, 'categories' => $section->gradeCategories()->get()]);
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        try {
            $data = $request->validate([
                'title' => 'required|string|max:200', 'description' => 'required|string',
                'start_at' => 'nullable|date', 'due_at' => 'required|date|after:start_at',
                'max_score' => 'required|numeric|min:1', 'week_number' => 'nullable|integer|min:1|max:16',
                'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')->where('section_id', $section->id)],
                'attachment' => 'nullable|file|mimes:jpeg,png,pdf,doc,docx,ppt,pptx,zip|max:51200',
            ]);
        } catch (ValidationException $e) {
            SecureUpload::logFailure($e, 'assignment.store');
            throw $e;
        }
        $assignment = $section->assignments()->create([
            'title' => $data['title'], 'description' => $data['description'],
            'start_at' => $data['start_at'] ?? now(), 'due_at' => $data['due_at'], 'max_score' => $data['max_score'], 'week_number' => $data['week_number'] ?? null,
            'grade_category_id' => $data['grade_category_id'] ?? null,
            'attachment_path' => $request->hasFile('attachment') ? SecureUpload::store($request->file('attachment'), 'assignments') : null,
        ]);
        ActivityLog::record(auth()->user(), 'assignment.create', $assignment, 'إنشاء واجب: '.$assignment->title);
        if ($request->hasFile('attachment')) {
            SafeNotify::send(auth()->user(), new UserNotification('تم تحديث المرفق بنجاح', 'تم رفع مرفق الواجب «'.$assignment->title.'» بنجاح.'));
        }
        // التطبيق 4: إشعار الطلاب بواجب جديد
        SafeNotify::sectionStudents($section, new UserNotification(
            'واجب جديد',
            'أُضيف واجب «'.$assignment->title.'» في '.$section->displayName().'، آخر موعد للتسليم '.$assignment->due_at?->format('Y-m-d H:i').'.',
            route('assignments.show', [$section, $assignment])
        ));
        return redirect()->route('instructor.assignments.index', $section)->with('success', 'تم إنشاء الواجب.');
    }

    public function edit(CourseSection $section, Assignment $assignment)
    {
        $this->authorize('manage', $section);
        abort_if($assignment->course_section_id !== $section->id, 404);
        return view('assignments.form', ['section' => $section, 'assignment' => $assignment, 'categories' => $section->gradeCategories()->get()]);
    }

    public function update(Request $request, CourseSection $section, Assignment $assignment)
    {
        $this->authorize('manage', $section);
        abort_if($assignment->course_section_id !== $section->id, 404);
        $data = $request->validate([
            'title' => 'required|string|max:200', 'description' => 'required|string',
            'start_at' => 'nullable|date', 'due_at' => 'required|date|after:start_at',
            'max_score' => 'required|numeric|min:1', 'week_number' => 'nullable|integer|min:1|max:16',
            'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')->where('section_id', $section->id)],
            'status' => 'required|in:active,draft,closed',
            'attachment' => 'nullable|file|mimes:jpeg,png,pdf,doc,docx,ppt,pptx,zip|max:51200',
        ]);
        $updates = [
            'title' => $data['title'], 'description' => $data['description'],
            'start_at' => $data['start_at'] ?? $assignment->start_at, 'due_at' => $data['due_at'],
            'max_score' => $data['max_score'], 'status' => $data['status'], 'week_number' => $data['week_number'] ?? null,
            'grade_category_id' => $data['grade_category_id'] ?? null,
        ];
        if ($request->hasFile('attachment')) {
            // استبدال آمن: حذف المرفق القديم وحفظ الجديد باسم UUID
            $updates['attachment_path'] = SecureUpload::replace($assignment->attachment_path, $request->file('attachment'), 'assignments');
        }
        $assignment->update($updates);
        if ($request->hasFile('attachment')) {
            SafeNotify::send(auth()->user(), new UserNotification('تم تحديث المرفق بنجاح', 'تم تحديث مرفق الواجب «'.$assignment->title.'» بنجاح.'));
        }
        return redirect()->route('instructor.assignments.index', $section)->with('success', 'تم تحديث الواجب.');
    }

    public function destroy(CourseSection $section, Assignment $assignment)
    {
        $this->authorize('manage', $section);
        abort_if($assignment->course_section_id !== $section->id, 404);
        // التطبيق 1: حذف مؤقت — يختفي عن الطلاب ويبقى في الأرشيف بتسليماته
        // وملفاته حتى يمكن استعادته؛ الحذف النهائي وحده يمسح الملفات.
        $assignment->delete();
        ActivityLog::record(auth()->user(), 'assignment.delete', $assignment, 'حذف مؤقت لواجب: '.$assignment->title);
        return back()->with('success', 'تم نقل الواجب إلى الأرشيف. يمكن استعادته من صفحة الأرشيف.');
    }

    /** أرشيف واجبات الشعبة المحذوفة مؤقتاً (onlyTrashed). */
    public function archive(CourseSection $section)
    {
        $this->authorize('manage', $section);
        $items = $section->assignments()->onlyTrashed()->latest('deleted_at')->get()
            ->map(fn (Assignment $a) => [
                'title' => $a->title,
                'meta' => $section->displayName(),
                'deleted_at' => $a->deleted_at?->format('Y-m-d H:i'),
                'restore_url' => route('instructor.assignments.restore', [$section, $a->id]),
                'force_url' => route('instructor.assignments.force-delete', [$section, $a->id]),
            ]);

        return view('archive.index', [
            'title' => 'أرشيف الواجبات',
            'items' => $items,
            'backUrl' => route('instructor.assignments.index', $section),
        ]);
    }

    public function restore(CourseSection $section, int $assignmentId)
    {
        $this->authorize('manage', $section);
        $assignment = $section->assignments()->onlyTrashed()->findOrFail($assignmentId);
        $assignment->restore();
        ActivityLog::record(auth()->user(), 'assignment.restore', $assignment, 'استعادة واجب من الأرشيف: '.$assignment->title);

        return redirect()->route('instructor.assignments.archive', $section)->with('success', 'تمت استعادة الواجب.');
    }

    public function forceDelete(CourseSection $section, int $assignmentId)
    {
        $this->authorize('manage', $section);
        $assignment = $section->assignments()->onlyTrashed()->with('submissions')->findOrFail($assignmentId);
        if ($assignment->submissions->whereNotNull('score')->count() > 0) {
            return back()->withErrors(['assignment' => 'لا يمكن الحذف النهائي للواجب «'.$assignment->title.'» لوجود تسليمات مصححة بعلامات.']);
        }
        // التطبيق 7: حذف المرفق وملفات التسليمات صار تلقائياً عبر AssignmentObserver
        $title = $assignment->title;
        $assignment->forceDelete();
        ActivityLog::record(auth()->user(), 'assignment.force_delete', null, 'حذف نهائي لواجب من الأرشيف: '.$title);

        return redirect()->route('instructor.assignments.archive', $section)->with('success', 'تم حذف الواجب نهائياً.');
    }

    public function show(CourseSection $section, Assignment $assignment)
    {
        $this->authorize('view', $section);
        abort_if($assignment->course_section_id !== $section->id, 404);
        $assignment->load('submissions.student');
        return view('assignments.show', compact('section', 'assignment'));
    }

    // تصحيح تسليم: إدخال العلامة والتغذية الراجعة
    public function grade(Request $request, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('manage', $assignment->section);
        abort_if($submission->assignment_id !== $assignment->id, 404);
        $data = $request->validate(['score' => 'required|numeric|min:0|max:'.$assignment->max_score, 'feedback' => 'nullable|string']);
        $submission->update(['score' => $data['score'], 'feedback' => $data['feedback'] ?? null, 'status' => 'graded']);
        // التطبيق 4: إشعار الطالب بصدور علامته
        if ($submission->student) {
            SafeNotify::send($submission->student, new UserNotification(
                'صدرت علامة واجب',
                'علامتك في واجب «'.$assignment->title.'»: '.$data['score'].' من '.$assignment->max_score.'.'
            ));
        }
        return back()->with('success', 'تم حفظ العلامة.');
    }
}

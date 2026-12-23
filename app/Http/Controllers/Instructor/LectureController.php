<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CourseSection;
use App\Models\Lecture;
use App\Models\LectureFile;
use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LectureController extends Controller
{
    public function index(CourseSection $section)
    {
        $this->authorize('view', $section);
        return view('lectures.index', ['section' => $section, 'lectures' => $section->lectures()->with('files')->paginate(15)]);
    }

    public function create(CourseSection $section)
    {
        $this->authorize('manage', $section);
        return view('lectures.form', ['section' => $section, 'lecture' => new Lecture]);
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        try {
            $data = $request->validate([
                'title' => 'required|string|max:200', 'description' => 'nullable|string',
                'order' => 'nullable|integer|min:1', 'published_at' => 'nullable|date',
                'status' => 'required|in:draft,published,hidden', 'week_number' => 'nullable|integer|min:1|max:16',
                'video' => 'nullable|file|mimes:mp4,webm,mov|max:512000', // حتى 500MB
                'files.*' => 'nullable|file|mimes:pdf,ppt,pptx,doc,docx,mp4,webm,jpeg,png|max:102400',
            ]);
        } catch (ValidationException $e) {
            SecureUpload::logFailure($e, 'lecture.store');
            throw $e;
        }
        $lecture = $section->lectures()->create([
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'order' => $data['order'] ?? 1, 'published_at' => $data['published_at'] ?? now(), 'status' => $data['status'], 'week_number' => $data['week_number'] ?? null,
            // يُحفظ المسار فقط في قاعدة البيانات، والملف نفسه في التخزين
            'video_path' => $request->hasFile('video') ? SecureUpload::store($request->file('video'), 'lectures/videos') : null,
        ]);
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                LectureFile::create(['lecture_id' => $lecture->id, 'file_name' => $file->getClientOriginalName(), 'file_path' => SecureUpload::store($file, 'lectures/files'), 'file_type' => $file->getClientOriginalExtension(), 'file_size' => $file->getSize()]);
            }
        }
        ActivityLog::record(auth()->user(), 'lecture.create', $lecture, 'إنشاء محاضرة: '.$lecture->title);
        if ($request->hasFile('video') || $request->hasFile('files')) {
            SafeNotify::send(auth()->user(), new UserNotification('تم تحديث المرفق بنجاح', 'تم رفع مرفقات المحاضرة «'.$lecture->title.'» بنجاح.'));
        }
        // التطبيق 4: إشعار الطلاب بمحاضرة جديدة منشورة
        if ($lecture->status === 'published') {
            SafeNotify::sectionStudents($section, new UserNotification(
                'محاضرة جديدة',
                'نُشرت محاضرة «'.$lecture->title.'» في '.$section->displayName().'.',
                route('sections.show', $section)
            ));
        }
        return redirect()->route('instructor.lectures.index', $section)->with('success', 'تمت إضافة المحاضرة.');
    }

    public function edit(CourseSection $section, Lecture $lecture)
    {
        $this->authorize('manage', $section);
        abort_if($lecture->course_section_id !== $section->id, 404);
        return view('lectures.form', ['section' => $section, 'lecture' => $lecture]);
    }

    public function update(Request $request, CourseSection $section, Lecture $lecture)
    {
        $this->authorize('manage', $section);
        abort_if($lecture->course_section_id !== $section->id, 404);
        try {
            $data = $request->validate([
                'title' => 'required|string|max:200', 'description' => 'nullable|string',
                'order' => 'nullable|integer|min:1', 'published_at' => 'nullable|date',
                'status' => 'required|in:draft,published,hidden', 'week_number' => 'nullable|integer|min:1|max:16',
                'video' => 'nullable|file|mimes:mp4,webm,mov|max:512000',
                'files.*' => 'nullable|file|mimes:pdf,ppt,pptx,doc,docx,mp4,webm,jpeg,png|max:102400',
            ]);
        } catch (ValidationException $e) {
            SecureUpload::logFailure($e, 'lecture.update');
            throw $e;
        }
        $updates = [
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'order' => $data['order'] ?? 1, 'published_at' => $data['published_at'] ?? $lecture->published_at,
            'status' => $data['status'], 'week_number' => $data['week_number'] ?? null,
        ];
        if ($request->hasFile('video')) {
            // استبدال آمن: حذف الفيديو القديم من القرص وحفظ الجديد باسم UUID
            $updates['video_path'] = SecureUpload::replace($lecture->video_path, $request->file('video'), 'lectures/videos');
        }
        $lecture->update($updates);
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                LectureFile::create(['lecture_id' => $lecture->id, 'file_name' => $file->getClientOriginalName(), 'file_path' => SecureUpload::store($file, 'lectures/files'), 'file_type' => $file->getClientOriginalExtension(), 'file_size' => $file->getSize()]);
            }
        }
        ActivityLog::record(auth()->user(), 'lecture.update', $lecture, 'تعديل محاضرة: '.$lecture->title);
        if ($request->hasFile('video') || $request->hasFile('files')) {
            SafeNotify::send(auth()->user(), new UserNotification('تم تحديث المرفق بنجاح', 'تم تحديث مرفقات المحاضرة «'.$lecture->title.'» بنجاح.'));
        }
        return redirect()->route('instructor.lectures.index', $section)->with('success', 'تم تحديث المحاضرة.');
    }

    public function show(CourseSection $section, Lecture $lecture)
    {
        $this->authorize('view', $lecture);
        $progress = auth()->user()->hasRole('student') ? $lecture->progressFor(auth()->user()) : null;
        return view('lectures.show', compact('section', 'lecture', 'progress'));
    }

    public function destroy(CourseSection $section, Lecture $lecture)
    {
        $this->authorize('manage', $lecture);
        // التطبيق 1: حذف مؤقت — تختفي من الشاشة وتبقى في الأرشيف بملفاتها
        // حتى يمكن استعادتها؛ الحذف النهائي وحده يمسح الملفات من القرص.
        $lecture->delete();
        ActivityLog::record(auth()->user(), 'lecture.delete', $lecture, 'حذف مؤقت لمحاضرة: '.$lecture->title);
        return back()->with('success', 'تم نقل المحاضرة إلى الأرشيف. يمكن استعادتها من صفحة الأرشيف.');
    }

    /** أرشيف محاضرات الشعبة المحذوفة مؤقتاً (onlyTrashed). */
    public function archive(CourseSection $section)
    {
        $this->authorize('manage', $section);
        $items = $section->lectures()->onlyTrashed()->latest('deleted_at')->get()
            ->map(fn (Lecture $l) => [
                'title' => $l->title,
                'meta' => $section->displayName(),
                'deleted_at' => $l->deleted_at?->format('Y-m-d H:i'),
                'restore_url' => route('instructor.lectures.restore', [$section, $l->id]),
                'force_url' => route('instructor.lectures.force-delete', [$section, $l->id]),
            ]);

        return view('archive.index', [
            'title' => 'أرشيف المحاضرات',
            'items' => $items,
            'backUrl' => route('instructor.lectures.index', $section),
        ]);
    }

    public function restore(CourseSection $section, int $lectureId)
    {
        $this->authorize('manage', $section);
        $lecture = $section->lectures()->onlyTrashed()->findOrFail($lectureId);
        $lecture->restore();
        ActivityLog::record(auth()->user(), 'lecture.restore', $lecture, 'استعادة محاضرة من الأرشيف: '.$lecture->title);

        return redirect()->route('instructor.lectures.archive', $section)->with('success', 'تمت استعادة المحاضرة.');
    }

    public function forceDelete(CourseSection $section, int $lectureId)
    {
        $this->authorize('manage', $section);
        $lecture = $section->lectures()->onlyTrashed()->with('files')->findOrFail($lectureId);
        if ($lecture->attendances()->count() > 0) {
            return back()->withErrors(['lecture' => 'لا يمكن الحذف النهائي للمحاضرة «'.$lecture->title.'» لوجود سجلات حضور مرتبطة بها.']);
        }
        // التطبيق 7: حذف ملفات المحاضرة والفيديو صار تلقائياً عبر LectureObserver
        $title = $lecture->title;
        $lecture->forceDelete();
        ActivityLog::record(auth()->user(), 'lecture.force_delete', null, 'حذف نهائي لمحاضرة من الأرشيف: '.$title);

        return redirect()->route('instructor.lectures.archive', $section)->with('success', 'تم حذف المحاضرة نهائياً.');
    }

    public function downloadFile(Lecture $lecture, LectureFile $file)
    {
        $this->authorize('view', $lecture);
        abort_if($file->lecture_id !== $lecture->id, 404);
        abort_if(! $file->file_path || ! Storage::disk('public')->exists($file->file_path), 404);
        return Storage::disk('public')->download($file->file_path, $file->file_name);
    }
}

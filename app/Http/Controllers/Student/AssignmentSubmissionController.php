<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssignmentSubmissionController extends Controller
{
    public function store(Request $request, Assignment $assignment)
    {
        $user = $request->user();
        abort_unless($user->isEnrolledIn($assignment->section), 403, 'لست مسجلاً في هذه الشعبة.');
        abort_if($user->isBlockedIn($assignment->section), 403, Enrollment::BLOCKED_MESSAGE);
        if (now()->greaterThan($assignment->due_at)) {
            return back()->withErrors(['file' => 'انتهى موعد تسليم هذا الواجب.']);
        }
        // تسليم مصحّح لا يُحدَّث: إعادة التسليم بعد التصحيح كانت تفسد الحالة (تبقي العلامة مع status=مسلَّم)
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $user->id)->first();
        if ($existing && $existing->status === 'graded') {
            return back()->withErrors(['file' => 'تم تصحيح هذا الواجب، لا يمكن إعادة تسليمه.']);
        }
        try {
            $data = $request->validate([
                'file' => 'nullable|file|mimes:jpeg,png,pdf,doc,docx,ppt,pptx,zip|max:51200',
                'answer_text' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            SecureUpload::logFailure($e, 'assignment.submission');
            throw $e;
        }
        if (! $request->hasFile('file') && empty($data['answer_text'])) {
            return back()->withErrors(['file' => 'أرفق ملفاً أو اكتب إجابة نصية.']);
        }
        // إعادة تسليم نصية دون ملف جديد تُبقي الملف السابق؛ وملف بديل يحذف القديم من القرص (لا يُترك يتيماً)
        $oldFile = $existing?->file_path;
        $newFile = $request->hasFile('file')
            ? SecureUpload::store($request->file('file'), 'submissions')
            : $oldFile;
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $user->id],
            [
                'file_path' => $newFile,
                'answer_text' => $data['answer_text'] ?? null,
                'submitted_at' => now(), 'status' => 'submitted',
            ]
        );
        if ($request->hasFile('file') && $oldFile && $oldFile !== $newFile) {
            SecureUpload::delete($oldFile);
        }
        if ($request->hasFile('file')) {
            SafeNotify::send($user, new UserNotification('تم تحديث المرفق بنجاح', 'تم رفع ملف تسليم واجب «'.$assignment->title.'» بنجاح.'));
        }
        return back()->with('success', 'تم تسليم الواجب بنجاح.');
    }
}

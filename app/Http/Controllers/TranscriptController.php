<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SupervisorScope;
use App\Support\Transcript;

class TranscriptController extends Controller
{
    /** كشف علامات الطالب نفسه. */
    public function student()
    {
        $user = auth()->user();
        return view('transcript.show', $this->data($user, 'student'));
    }

    /** نسخة الطباعة للطالب نفسه. */
    public function studentPrint()
    {
        $user = auth()->user();
        return view('transcript.print', $this->data($user, 'student'));
    }

    /** كشف علامات طالب — المشرف الأكاديمي (قراءة فقط ضمن كليته). */
    public function supervisor(User $student)
    {
        $this->authorizeStudentInScope($student);
        return view('transcript.show', $this->data($student, 'supervisor'));
    }

    public function supervisorPrint(User $student)
    {
        $this->authorizeStudentInScope($student);
        return view('transcript.print', $this->data($student, 'supervisor'));
    }

    /** كشف علامات أي طالب — مدير النظام. */
    public function admin(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        return view('transcript.show', $this->data($student, 'admin'));
    }

    public function adminPrint(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        return view('transcript.print', $this->data($student, 'admin'));
    }

    private function authorizeStudentInScope(User $student): void
    {
        if (! $student->hasRole('student')) {
            abort(404);
        }
        $inScope = SupervisorScope::studentsQuery(auth()->user())->where('id', $student->id)->exists();
        abort_unless($inScope, 403);
    }

    private function data(User $student, string $viewer): array
    {
        return array_merge(Transcript::forStudent($student), [
            'viewer' => $viewer,
            'scale' => \App\Support\Gradebook::SCALE,
        ]);
    }
}

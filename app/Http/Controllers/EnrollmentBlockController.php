<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * إيقاف/فك إيقاف تسجيل طالب في شعبة لعدم سداد الرسوم.
 *
 * يستخدمه مدير النظام والمشرف الأكاديمي معاً (الصلاحية تُفرض في الروتات).
 * المشرف يتحكم في جميع الكليات في هذه الميزة — بلا قيد نطاق — بقرار المستخدم.
 * الفك يدوي من المشرف/الأدمن بعد السداد؛ لا يوجد فك تلقائي.
 */
class EnrollmentBlockController extends Controller
{
    /** إيقاف تسجيل واحد في شعبة. */
    public function block(Request $request, CourseSection $section, User $student)
    {
        $enrollment = $this->findEnrollment($section, $student);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $enrollment->update([
            'is_blocked' => true,
            'blocked_reason' => $data['reason'] ?? 'عدم سداد الرسوم',
            'blocked_at' => now(),
            'blocked_by' => auth()->id(),
        ]);
        return back()->with('success', 'تم إيقاف وصول الطالب «'.$student->name.'» إلى شعبة «'.$section->displayName().'».');
    }

    /** فك إيقاف تسجيل واحد في شعبة. */
    public function unblock(CourseSection $section, User $student)
    {
        $enrollment = $this->findEnrollment($section, $student);
        $enrollment->update([
            'is_blocked' => false,
            'blocked_reason' => null,
            'blocked_at' => null,
            'blocked_by' => null,
        ]);
        return back()->with('success', 'تم فك إيقاف الطالب «'.$student->name.'» عن شعبة «'.$section->displayName().'» وعاد وصوله فوراً.');
    }

    /** إيقاف كل شعب الطالب دفعة واحدة (من صفحة الرسوم). */
    public function blockAll(Request $request, User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $count = $student->enrollments()->where('status', 'active')->where('is_blocked', false)->update([
            'is_blocked' => true,
            'blocked_reason' => $data['reason'] ?? 'عدم سداد الرسوم',
            'blocked_at' => now(),
            'blocked_by' => auth()->id(),
        ]);
        return back()->with('success', 'تم إيقاف وصول الطالب «'.$student->name.'» إلى '.$count.' شعبة.');
    }

    /** فك إيقاف كل شعب الطالب دفعة واحدة. */
    public function unblockAll(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $count = $student->enrollments()->where('status', 'active')->where('is_blocked', true)->update([
            'is_blocked' => false,
            'blocked_reason' => null,
            'blocked_at' => null,
            'blocked_by' => null,
        ]);
        return back()->with('success', 'تم فك إيقاف الطالب «'.$student->name.'» عن '.$count.' شعبة وعاد وصوله فوراً.');
    }

    private function findEnrollment(CourseSection $section, User $student): Enrollment
    {
        abort_unless($student->hasRole('student'), 404);
        return Enrollment::where('course_section_id', $section->id)
            ->where('student_id', $student->id)->firstOrFail();
    }
}

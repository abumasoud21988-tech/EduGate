<?php

namespace App\Support;

use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * الرسوم الدراسية المحسوبة تلقائياً: عدد ساعات المساق × سعر الساعة الخاص بكليته.
 *
 * القواعد:
 * - تُحسب الرسوم لكل تسجيل فعّال (status = active) للطالب، حتى الموقوف منها
 *   (الإيقاف يمنع الدخول، لا يُسقط الدين).
 * - كل مساق يُحسب بسعر ساعة كليته هو؛ فإن كان الطالب مسجلاً في مساقات من
 *   كليات مختلفة، يُحسب كل مساق بسعر كليته.
 * - المساق الذي ينقصه عدد الساعات أو سعر الساعة يُستثنى من المجموع ويُعرض
 *   كـ «غير محسوب» مع السبب.
 * - تسجيل الرسوم المحسوبة كمستندات رسوم (FeeCharge) متكررٌ بأمان: رسم واحد
 *   لكل طالب + شعبة + فصل دراسي، وإعادة التشغيل لا تكرر الرسم.
 */
class TuitionFees
{
    /** تفصيل الرسوم المحسوبة لطالب واحد. */
    public static function breakdownFor(int $studentId): array
    {
        $enrollments = Enrollment::with(['section.course.department.college', 'section.semester'])
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        $rows = [];
        $total = 0.0;
        $uncomputed = 0;

        foreach ($enrollments as $enrollment) {
            $section = $enrollment->section;
            $course = $section?->course;
            $college = $course?->department?->college;
            $hours = $course?->credit_hours;
            $rate = $college?->price_per_hour;

            $row = [
                'enrollment_id' => $enrollment->id,
                'section_id' => $section?->id,
                'course_name' => $course?->name ?? '—',
                'course_code' => $course?->course_code ?? '—',
                'section_number' => $section?->section_number ?? '—',
                'semester_name' => $section?->semester?->name ?? '—',
                'college_name' => $college?->name ?? '—',
                'credit_hours' => $hours !== null ? (float) $hours : null,
                'price_per_hour' => $rate !== null ? (float) $rate : null,
                'amount' => null,
                'uncomputed_reason' => null,
                'is_blocked' => $enrollment->isBlocked(),
            ];

            if ($hours === null || (float) $hours <= 0) {
                $row['uncomputed_reason'] = 'hours';
                $uncomputed++;
            } elseif ($rate === null) {
                $row['uncomputed_reason'] = 'rate';
                $uncomputed++;
            } else {
                $row['amount'] = round((float) $hours * (float) $rate, 2);
                $total += $row['amount'];
            }

            $rows[] = $row;
        }

        return [
            'rows' => $rows,
            'total' => round($total, 2),
            'uncomputed' => $uncomputed,
            'hasEnrollments' => $enrollments->isNotEmpty(),
        ];
    }

    /**
     * تسجيل الرسوم المحسوبة كمستندات رسوم — متكرر بأمان (idempotent).
     * يرجع عدد ما أُنشئ وما تم تخطيه لأنه موجود مسبقاً وما لم يُحسب.
     */
    public static function postComputedCharges(User $student, int $actorId): array
    {
        $breakdown = static::breakdownFor($student->id);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($student, $actorId, $breakdown, &$created, &$skipped) {
            foreach ($breakdown['rows'] as $row) {
                if ($row['amount'] === null) {
                    continue;
                }
                $enrollment = Enrollment::find($row['enrollment_id']);
                if (! $enrollment) {
                    continue;
                }
                $exists = FeeCharge::where('student_id', $student->id)
                    ->where('course_section_id', $enrollment->course_section_id)
                    ->where('semester_id', $enrollment->section->semester_id)
                    ->where('source', 'auto')
                    ->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }
                FeeCharge::create([
                    'student_id' => $student->id,
                    'semester_id' => $enrollment->section->semester_id,
                    'course_section_id' => $enrollment->course_section_id,
                    'title' => 'رسوم مساق '.$row['course_name'].' — شعبة '.$row['section_number'],
                    'source' => 'auto',
                    'amount' => $row['amount'],
                    'due_at' => null,
                    'created_by' => $actorId,
                ]);
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped, 'uncomputed' => $breakdown['uncomputed']];
    }
}

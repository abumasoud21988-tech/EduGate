<?php

namespace App\Support;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\User;

/**
 * الرسوم والدفع: كل الأرصدة تُحسب ولا تُخزَّن.
 *
 * قواعد الحساب:
 * - رصيد الطالب المستحق = مجموع الرسوم المفروضة − مجموع الدفعات المسجلة.
 * - المتبقي على رسم معين = مبلغ الرسم − الدفعات المرتبطة بذلك الرسم تحديداً.
 * - الدفعة العامة (بلا رسم مرتبط) تخفّض الرصيد الإجمالي فقط.
 * - الدفعة مرفوضة إن تجاوزت الرصيد المستحق للطالب، أو تجاوزت المتبقي على الرسم المرتبط.
 * - الرسم متأخر إن تجاوز موعد استحقاقه (due_at) وبقي عليه مبلغ.
 * - العملة: الشيكل (₪).
 */
class FeeBook
{
    public const CURRENCY = '₪';

    public static function format(float $amount): string
    {
        return number_format($amount, 2).' '.self::CURRENCY;
    }

    /** ملخص طالب واحد: مفروض / مدفوع / مستحق / متأخر؟ */
    public static function studentSummary(int $studentId): array
    {
        $charged = (float) FeeCharge::where('student_id', $studentId)->sum('amount');
        $paid = (float) FeePayment::where('student_id', $studentId)->sum('amount');
        $overdue = FeeCharge::where('student_id', $studentId)
            ->whereNotNull('due_at')->where('due_at', '<', now()->toDateString())
            ->get()->filter(fn ($c) => $c->remaining() > 0)->count() > 0;

        return [
            'charged' => round($charged, 2),
            'paid' => round($paid, 2),
            'balance' => round(max(0, $charged - $paid), 2),
            'overdue' => $overdue,
            'status' => $charged <= 0 ? 'none' : ($overdue ? 'overdue' : (($charged - $paid) <= 0 ? 'paid' : 'pending')),
        ];
    }

    public static function statusLabel(string $status): string
    {
        return [
            'none' => 'لا توجد رسوم',
            'paid' => 'مسدد بالكامل',
            'pending' => 'متبقٍ',
            'overdue' => 'متأخر',
        ][$status] ?? $status;
    }

    /** ملخصات مجموعة طلاب دفعة واحدة (بلا N+1) */
    public static function summariesFor(array $studentIds): array
    {
        if (! $studentIds) {
            return [];
        }
        $charged = FeeCharge::whereIn('student_id', $studentIds)->selectRaw('student_id, SUM(amount) as total')->groupBy('student_id')->pluck('total', 'student_id');
        $paid = FeePayment::whereIn('student_id', $studentIds)->selectRaw('student_id, SUM(amount) as total')->groupBy('student_id')->pluck('total', 'student_id');
        $overdueIds = FeeCharge::whereIn('student_id', $studentIds)
            ->whereNotNull('due_at')->where('due_at', '<', now()->toDateString())
            ->get()->filter(fn ($c) => $c->remaining() > 0)->pluck('student_id')->unique()->all();

        $out = [];
        foreach ($studentIds as $id) {
            $c = round((float) ($charged[$id] ?? 0), 2);
            $p = round((float) ($paid[$id] ?? 0), 2);
            $overdue = in_array($id, $overdueIds, true);
            $out[$id] = [
                'charged' => $c,
                'paid' => $p,
                'balance' => round(max(0, $c - $p), 2),
                'overdue' => $overdue,
                'status' => $c <= 0 ? 'none' : ($overdue ? 'overdue' : (($c - $p) <= 0 ? 'paid' : 'pending')),
            ];
        }
        return $out;
    }

    /** إجماليات كلية/مجموعة طلاب: مفروض / محصّل / مستحق / عدد المتأخرين */
    public static function totalsFor(array $studentIds): array
    {
        $sums = static::summariesFor($studentIds);
        return [
            'charged' => round(array_sum(array_column($sums, 'charged')), 2),
            'paid' => round(array_sum(array_column($sums, 'paid')), 2),
            'balance' => round(array_sum(array_column($sums, 'balance')), 2),
            'overdueCount' => count(array_filter($sums, fn ($s) => $s['overdue'])),
            'studentsCount' => count($sums),
        ];
    }

    /** كل رسوم طالب مع المتبقي على كل رسم (لصفحة التفاصيل) */
    public static function chargesFor(int $studentId)
    {
        return FeeCharge::with(['semester', 'payments'])
            ->where('student_id', $studentId)->orderBy('due_at')->orderBy('created_at')->get()
            ->map(function ($charge) {
                $charge->paid_amount = (float) $charge->payments->sum('amount');
                $charge->remaining_amount = max(0, (float) $charge->amount - $charge->paid_amount);
                return $charge;
            });
    }

    /** كل دفعات طالب مرتبة من الأحدث */
    public static function paymentsFor(int $studentId)
    {
        return FeePayment::with(['charge', 'receiver'])
            ->where('student_id', $studentId)->latest('paid_at')->latest('id')->get();
    }
}

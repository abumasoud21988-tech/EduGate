<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\Semester;
use App\Models\User;
use App\Support\FeeBook;
use App\Support\TuitionFees;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    /** قائمة الطلاب مع أرصدتهم (بحث + تصفية) */
    public function index(Request $request)
    {
        $studentsQuery = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
            ->with(['college', 'department'])
            ->when($request->q, fn ($q) => $q->where(function ($qq) use ($request) {
                $qq->whereLike('name', '%'.$request->q.'%')->orWhereLike('university_id', '%'.$request->q.'%');
            }));

        $filter = $request->input('filter', 'all');

        // التصفية حسب الرصيد تُحسب (ليست عموداً) — نحدد الطلاب المطابقين أولاً ثم نرقّم
        $baseIds = (clone $studentsQuery)->pluck('id')->all();
        $allSummaries = FeeBook::summariesFor($baseIds);
        if (in_array($filter, ['with_balance', 'paid', 'overdue'], true)) {
            $baseIds = array_values(array_filter($baseIds, function ($id) use ($allSummaries, $filter) {
                $sum = $allSummaries[$id] ?? ['balance' => 0, 'status' => 'none'];
                return $filter === 'with_balance' ? $sum['balance'] > 0
                    : ($filter === 'paid' ? $sum['status'] === 'paid' : $sum['status'] === 'overdue');
            }));
        }
        $students = $studentsQuery->whereIn('id', $baseIds)->orderBy('name')->paginate(15)->withQueryString();
        $summaries = FeeBook::summariesFor($students->pluck('id')->all());

        $allStudentIds = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->pluck('id')->all();
        return view('fees.admin.index', [
            'students' => $students,
            'summaries' => $summaries,
            'filter' => $filter,
            'totals' => FeeBook::totalsFor($allStudentIds),
        ]);
    }

    /** تفاصيل طالب: الرسوم + الدفعات + الرصيد + التفصيل المحسوب (قراءة فقط) */
    public function show(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        return view('fees.admin.show', [
            'student' => $student->load(['college', 'department']),
            'summary' => FeeBook::studentSummary($student->id),
            'charges' => FeeBook::chargesFor($student->id),
            'payments' => FeeBook::paymentsFor($student->id),
            'computed' => TuitionFees::breakdownFor($student->id),
        ]);
    }

    public function createCharge(User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        return view('fees.admin.charge-form', [
            'student' => $student, 'charge' => null,
            'semesters' => Semester::with('academicYear')->orderByDesc('id')->get(),
        ]);
    }

    public function storeCharge(Request $request, User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:0.01|regex:/^\d+(\.\d{1,2})?$/',
            'semester_id' => 'nullable|exists:semesters,id',
            'due_at' => 'nullable|date',
        ]);
        FeeCharge::create([
            'student_id' => $student->id, 'semester_id' => $data['semester_id'] ?? null,
            'title' => $data['title'], 'amount' => $data['amount'], 'due_at' => $data['due_at'] ?? null,
            'created_by' => auth()->id(),
        ]);
        return redirect()->route('admin.fees.show', $student)->with('success', 'تم فرض الرسم على الطالب.');
    }

    public function editCharge(User $student, FeeCharge $charge)
    {
        abort_unless($student->hasRole('student') && $charge->student_id === $student->id, 404);
        if ($charge->payments()->exists()) {
            return back()->withErrors(['charge' => 'لا يمكن تعديل هذا الرسم لأنه تم تسجيل دفعات عليه.']);
        }
        return view('fees.admin.charge-form', [
            'student' => $student, 'charge' => $charge,
            'semesters' => Semester::with('academicYear')->orderByDesc('id')->get(),
        ]);
    }

    public function updateCharge(Request $request, User $student, FeeCharge $charge)
    {
        abort_unless($student->hasRole('student') && $charge->student_id === $student->id, 404);
        if ($charge->payments()->exists()) {
            return back()->withErrors(['charge' => 'لا يمكن تعديل هذا الرسم لأنه تم تسجيل دفعات عليه.']);
        }
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:0.01|regex:/^\d+(\.\d{1,2})?$/',
            'semester_id' => 'nullable|exists:semesters,id',
            'due_at' => 'nullable|date',
        ]);
        $charge->update([
            'title' => $data['title'], 'amount' => $data['amount'],
            'semester_id' => $data['semester_id'] ?? null, 'due_at' => $data['due_at'] ?? null,
        ]);
        return redirect()->route('admin.fees.show', $student)->with('success', 'تم تحديث الرسم.');
    }

    public function destroyCharge(User $student, FeeCharge $charge)
    {
        abort_unless($student->hasRole('student') && $charge->student_id === $student->id, 404);
        if ($charge->payments()->exists()) {
            return back()->withErrors(['charge' => 'لا يمكن حذف هذا الرسم لأنه تم تسجيل دفعات عليه. احذف الدفعات أولاً إن كان ذلك مقصوداً.']);
        }
        $charge->delete();
        return redirect()->route('admin.fees.show', $student)->with('success', 'تم حذف الرسم.');
    }

    public function createPayment(Request $request, User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        return view('fees.admin.payment-form', [
            'student' => $student,
            'summary' => FeeBook::studentSummary($student->id),
            'charges' => FeeBook::chargesFor($student->id),
            'preselectedCharge' => $request->integer('charge_id') ?: null,
        ]);
    }

    public function storePayment(Request $request, User $student)
    {
        abort_unless($student->hasRole('student'), 404);
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|regex:/^\d+(\.\d{1,2})?$/',
            'method' => 'required|in:cash,bank_transfer,card,other',
            'reference' => 'nullable|string|max:100',
            'paid_at' => 'required|date',
            'fee_charge_id' => 'nullable|exists:fee_charges,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        $summary = FeeBook::studentSummary($student->id);
        if ((float) $data['amount'] > $summary['balance']) {
            return back()->withInput()->withErrors(['amount' => 'المبلغ يتجاوز الرصيد المستحق على الطالب ('.FeeBook::format($summary['balance']).'). لا يُقبل دفع زائد.']);
        }

        $charge = null;
        if (! empty($data['fee_charge_id'])) {
            $charge = FeeCharge::findOrFail($data['fee_charge_id']);
            if ($charge->student_id !== $student->id) {
                return back()->withInput()->withErrors(['fee_charge_id' => 'الرسم المختار لا يخص هذا الطالب.']);
            }
            if ((float) $data['amount'] > $charge->remaining()) {
                return back()->withInput()->withErrors(['amount' => 'المبلغ يتجاوز المتبقي على هذا الرسم ('.FeeBook::format($charge->remaining()).').']);
            }
        }

        FeePayment::create([
            'fee_charge_id' => $charge?->id, 'student_id' => $student->id,
            'amount' => $data['amount'], 'method' => $data['method'],
            'reference' => $data['reference'] ?? null, 'received_by' => auth()->id(),
            'paid_at' => $data['paid_at'], 'notes' => $data['notes'] ?? null,
        ]);
        return redirect()->route('admin.fees.show', $student)->with('success', 'تم تسجيل الدفعة.');
    }

    public function destroyPayment(User $student, FeePayment $payment)
    {
        abort_unless($student->hasRole('student') && $payment->student_id === $student->id, 404);
        $payment->delete();
        return redirect()->route('admin.fees.show', $student)->with('success', 'تم حذف الدفعة وعاد المبلغ إلى الرصيد المستحق.');
    }
}

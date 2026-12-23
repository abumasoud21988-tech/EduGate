@extends('layouts.app')
@section('title', 'تسجيل دفعة')
@section('content')
<div class="max-w-2xl mx-auto">
<div class="card p-6">
  <h2 class="text-lg font-extrabold dark:text-white mb-1">تسجيل دفعة — {{ $student->name }}</h2>
  <p class="text-xs text-slate-400 mb-5">الرصيد المستحق الحالي: <b class="text-rose-600">{{ \App\Support\FeeBook::format($summary['balance']) }}</b> — لا يُقبل دفع زائد عن الرصيد المستحق. الدفع يتم خارج المنصة (نقداً أو تحويلاً) ويُسجَّل هنا فقط.</p>
  <form method="POST" action="{{ route('admin.fees.payments.store', $student) }}" class="space-y-4">
    @csrf
    <div><label>المبلغ (₪) *</label><input name="amount" type="number" step="0.01" min="0.01" max="{{ $summary['balance'] }}" value="{{ old('amount') }}" class="field" placeholder="0.00" required></div>
    <div><label>على رسم محدد (اختياري)</label><select name="fee_charge_id" class="field">
      <option value="">— دفعة عامة على الرصيد —</option>
      @foreach($charges as $c)
        @if($c->remaining_amount > 0)<option value="{{ $c->id }}" @selected((string) old('fee_charge_id', $preselectedCharge) === (string) $c->id)>{{ $c->title }} — متبقٍ {{ \App\Support\FeeBook::format($c->remaining_amount) }}</option>@endif
      @endforeach
    </select></div>
    <div><label>طريقة الدفع *</label><select name="method" class="field" required>
      @foreach(\App\Models\FeePayment::METHODS as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach
    </select></div>
    <div><label>المرجع (رقم إيصال / رقم تحويل)</label><input name="reference" value="{{ old('reference') }}" class="field" placeholder="مثال: إيصال رقم 1234"></div>
    <div><label>تاريخ الدفع *</label><input name="paid_at" type="date" value="{{ old('paid_at', now()->format('Y-m-d')) }}" class="field" required></div>
    <div><label>ملاحظات</label><textarea name="notes" rows="2" class="field">{{ old('notes') }}</textarea></div>
    <div class="flex gap-2"><button class="btn btn-primary">تسجيل الدفعة</button><a href="{{ route('admin.fees.show', $student) }}" class="btn btn-light">إلغاء</a></div>
  </form>
</div>
</div>
@endsection

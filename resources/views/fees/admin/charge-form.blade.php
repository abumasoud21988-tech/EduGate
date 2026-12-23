@extends('layouts.app')
@section('title', $charge ? 'تعديل رسم' : 'فرض رسم جديد')
@section('content')
<div class="max-w-2xl mx-auto">
<div class="card p-6">
  <h2 class="text-lg font-extrabold dark:text-white mb-1">{{ $charge ? 'تعديل رسم' : 'فرض رسم جديد' }} — {{ $student->name }}</h2>
  <p class="text-xs text-slate-400 mb-5">العملة: الشيكل (₪). المبالغ برقمين عشريين كحد أقصى.</p>
  <form method="POST" action="{{ $charge ? route('admin.fees.charges.update', [$student, $charge]) : route('admin.fees.charges.store', $student) }}" class="space-y-4">
    @csrf @if($charge) @method('PUT') @endif
    <div><label>بيان الرسم *</label><input name="title" value="{{ old('title', $charge?->title) }}" class="field" placeholder="مثال: رسوم الفصل الدراسي الأول" required></div>
    <div><label>المبلغ (₪) *</label><input name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $charge?->amount) }}" class="field" placeholder="0.00" required></div>
    <div><label>الفصل الدراسي</label><select name="semester_id" class="field">
      <option value="">— بدون فصل محدد —</option>
      @foreach($semesters as $sem)<option value="{{ $sem->id }}" @selected((string) old('semester_id', $charge?->semester_id) === (string) $sem->id)>{{ $sem->name }} ({{ $sem->academicYear?->name }})</option>@endforeach
    </select></div>
    <div><label>موعد الاستحقاق</label><input name="due_at" type="date" value="{{ old('due_at', $charge?->due_at?->format('Y-m-d')) }}" class="field"><p class="text-[10px] text-slate-400 mt-1">إن تجاوز هذا التاريخ وبقي على الرسم مبلغ، يُعتبر الرسم متأخراً.</p></div>
    <div class="flex gap-2"><button class="btn btn-primary">{{ $charge ? 'حفظ التعديلات' : 'فرض الرسم' }}</button><a href="{{ route('admin.fees.show', $student) }}" class="btn btn-light">إلغاء</a></div>
  </form>
</div>
</div>
@endsection

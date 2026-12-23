@extends('layouts.app')
@section('title', $year->exists ? 'تعديل سنة دراسية' : 'إضافة سنة دراسية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $year->exists ? 'تعديل سنة دراسية' : 'إضافة سنة دراسية' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات السنة الدراسية — تفعيل سنة يلغي تفعيل باقي السنوات</p></div></div>
<form method="POST" action="{{ $year->exists ? route('admin.academic-years.update', $year) : route('admin.academic-years.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($year->exists) @method('PUT') @endif
<div><label>اسم السنة الدراسية</label><input name="name" value="{{ old('name', $year->name) }}" placeholder="مثال: 2026 / 2027" class="field" required></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>تاريخ البدء</label><input type="date" name="start_date" value="{{ old('start_date', $year->start_date?->format('Y-m-d')) }}" class="field" required></div>
  <div><label>تاريخ الانتهاء</label><input type="date" name="end_date" value="{{ old('end_date', $year->end_date?->format('Y-m-d')) }}" class="field" required></div>
</div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $year->status==='active'?'selected':'' }}>نشطة</option><option value="inactive" {{ $year->status==='inactive'?'selected':'' }}>غير نشطة</option></select></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

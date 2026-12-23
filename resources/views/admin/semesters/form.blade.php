@extends('layouts.app')
@section('title', $semester->exists ? 'تعديل فصل دراسي' : 'إضافة فصل دراسي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $semester->exists ? 'تعديل فصل دراسي' : 'إضافة فصل دراسي' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات الفصل الدراسي — تفعيل فصل يغلق الفصول النشطة الأخرى ويفعّل سنته</p></div></div>
<form method="POST" action="{{ $semester->exists ? route('admin.semesters.update', $semester) : route('admin.semesters.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($semester->exists) @method('PUT') @endif
<div><label>السنة الدراسية</label><select name="academic_year_id" class="field" required>@foreach($years as $y)<option value="{{ $y->id }}" {{ (int)old('academic_year_id', $semester->academic_year_id)===$y->id?'selected':'' }}>{{ $y->name }}</option>@endforeach</select></div>
<div><label>اسم الفصل الدراسي</label><input name="name" value="{{ old('name', $semester->name) }}" placeholder="مثال: الفصل الدراسي الأول" class="field" required></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>تاريخ البدء</label><input type="date" name="start_date" value="{{ old('start_date', $semester->start_date?->format('Y-m-d')) }}" class="field" required></div>
  <div><label>تاريخ الانتهاء</label><input type="date" name="end_date" value="{{ old('end_date', $semester->end_date?->format('Y-m-d')) }}" class="field" required></div>
</div>
<div><label>الحالة</label><select name="status" class="field"><option value="planned" {{ $semester->status==='planned'?'selected':'' }}>مخطط</option><option value="active" {{ $semester->status==='active'?'selected':'' }}>نشط</option><option value="closed" {{ $semester->status==='closed'?'selected':'' }}>منتهي</option></select></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

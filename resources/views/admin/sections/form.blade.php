@extends('layouts.app')
@section('title', $section->exists ? 'تعديل شعبة' : 'إنشاء شعبة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $section->exists ? 'تعديل شعبة' : 'إنشاء شعبة' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات الشعبة الدراسية</p></div></div>
<form method="POST" action="{{ $section->exists ? route('admin.sections.update', $section) : route('admin.sections.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($section->exists) @method('PUT') @endif
<div><label>المساق</label><select name="course_id" class="field">@foreach($courses as $c)<option value="{{ $c->id }}" {{ $section->course_id==$c->id?'selected':'' }}>{{ $c->name }} ({{ $c->course_code }})</option>@endforeach</select></div>
<div><label>الفصل الدراسي</label><select name="semester_id" class="field">@foreach($semesters as $sm)<option value="{{ $sm->id }}" {{ $section->semester_id==$sm->id?'selected':'' }}>{{ $sm->name }}</option>@endforeach</select></div>
<div><label>الدكتور</label><select name="instructor_id" class="field"><option value="">— بدون دكتور —</option>@foreach($instructors as $i)<option value="{{ $i->id }}" {{ $section->instructor_id==$i->id?'selected':'' }}>{{ $i->name }}</option>@endforeach</select></div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div><label>رقم الشعبة</label><input name="section_number" value="{{ old('section_number', $section->section_number) }}" class="field" required></div>
  <div><label>السعة</label><input type="number" name="capacity" value="{{ old('capacity', $section->capacity ?? 40) }}" class="field" required></div>
  <div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $section->status==='active'?'selected':'' }}>نشطة</option><option value="closed" {{ $section->status==='closed'?'selected':'' }}>مغلقة</option></select></div>
</div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

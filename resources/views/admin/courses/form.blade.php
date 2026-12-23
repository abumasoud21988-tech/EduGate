@extends('layouts.app')
@section('title', $course->exists ? 'تعديل مساق' : 'إضافة مساق')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $course->exists ? 'تعديل مساق' : 'إضافة مساق' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات المساق الدراسي</p></div></div>
<form method="POST" action="{{ $course->exists ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($course->exists) @method('PUT') @endif
<div><label>رمز المساق</label><input name="course_code" value="{{ old('course_code', $course->course_code) }}" class="field" required></div>
<div><label>الاسم</label><input name="name" value="{{ old('name', $course->name) }}" class="field" required></div>
<div><label>القسم</label><select name="department_id" class="field">@foreach($departments as $d)<option value="{{ $d->id }}" {{ $course->department_id==$d->id?'selected':'' }}>{{ $d->name }}</option>@endforeach</select></div>
<div><label>الساعات المعتمدة</label><input type="number" name="credit_hours" value="{{ old('credit_hours', $course->credit_hours ?? 3) }}" min="1" max="6" class="field" required></div>
<div><label>الوصف</label><textarea name="description" class="field" rows="3">{{ old('description', $course->description) }}</textarea></div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $course->status==='active'?'selected':'' }}>مفعّل</option><option value="inactive" {{ $course->status==='inactive'?'selected':'' }}>غير مفعّل</option></select></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

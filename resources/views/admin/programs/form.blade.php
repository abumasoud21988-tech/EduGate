@extends('layouts.app')
@section('title', $program->exists ? 'تعديل برنامج' : 'إضافة برنامج')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $program->exists ? 'تعديل برنامج' : 'إضافة برنامج' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات البرنامج الدراسي</p></div></div>
<form method="POST" action="{{ $program->exists ? route('admin.programs.update', $program) : route('admin.programs.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($program->exists) @method('PUT') @endif
<div><label>القسم</label><select name="department_id" class="field">@foreach($departments as $d)<option value="{{ $d->id }}" {{ $program->department_id==$d->id?'selected':'' }}>{{ $d->name }}</option>@endforeach</select></div>
<div><label>الاسم</label><input name="name" value="{{ old('name', $program->name) }}" class="field" required></div>
<div><label>الرمز</label><input name="code" value="{{ old('code', $program->code) }}" class="field" required></div>
<div><label>الوصف</label><textarea name="description" class="field" rows="3">{{ old('description', $program->description) }}</textarea></div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $program->status==='active'?'selected':'' }}>مفعّل</option><option value="inactive" {{ $program->status==='inactive'?'selected':'' }}>غير مفعّل</option></select></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

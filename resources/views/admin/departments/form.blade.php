@extends('layouts.app')
@section('title', $department->exists ? 'تعديل قسم' : 'إضافة قسم')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $department->exists ? 'تعديل قسم' : 'إضافة قسم' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات القسم الأكاديمي</p></div></div>
<form method="POST" action="{{ $department->exists ? route('admin.departments.update', $department) : route('admin.departments.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($department->exists) @method('PUT') @endif
<div><label>الكلية</label><select name="college_id" class="field">@foreach($colleges as $c)<option value="{{ $c->id }}" {{ $department->college_id==$c->id?'selected':'' }}>{{ $c->name }}</option>@endforeach</select></div>
<div><label>الاسم</label><input name="name" value="{{ old('name', $department->name) }}" class="field" required></div>
<div><label>الرمز</label><input name="code" value="{{ old('code', $department->code) }}" class="field" required></div>
<div><label>الوصف</label><textarea name="description" class="field" rows="3">{{ old('description', $department->description) }}</textarea></div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $department->status==='active'?'selected':'' }}>مفعّل</option><option value="inactive" {{ $department->status==='inactive'?'selected':'' }}>غير مفعّل</option></select></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection

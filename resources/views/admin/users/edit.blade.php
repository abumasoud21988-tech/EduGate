@extends('layouts.app')
@section('title', 'تعديل مستخدم')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تعديل مستخدم: {{ $user->name }}</h2><p class="text-xs text-slate-400 mt-1">تعديل بيانات الحساب والدور والحالة — اترك كلمة المرور فارغة للإبقاء عليها كما هي</p></div><a class="btn btn-light" href="{{ route('admin.users') }}">عودة للقائمة</a></div>
<form method="POST" action="{{ route('admin.users.update', $user) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @method('PUT')
<div><label>الاسم الكامل</label><input name="name" class="field" value="{{ old('name', $user->name) }}" required></div>
<div><label>البريد الإلكتروني</label><input type="email" name="email" class="field" value="{{ old('email', $user->email) }}" required></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>كلمة المرور الجديدة</label><input type="password" name="password" class="field" placeholder="اتركها فارغة للإبقاء على الحالية"></div>
  <div><label>تأكيد كلمة المرور</label><input type="password" name="password_confirmation" class="field"></div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>الرقم الجامعي / الوظيفي</label><input name="university_id" class="field" value="{{ old('university_id', $user->university_id) }}"></div>
  <div><label>الدور</label><select name="role" class="field">@foreach($roles as $r)<option value="{{ $r->slug }}" {{ old('role', $currentRole) === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach</select></div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>الكلية</label><select name="college_id" class="field"><option value="">—</option>@foreach($colleges as $c)<option value="{{ $c->id }}" {{ (string) old('college_id', $user->college_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
  <div><label>القسم</label><select name="department_id" class="field"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" {{ (string) old('department_id', $user->department_id) === (string) $d->id ? 'selected' : '' }}>{{ $d->name }} ({{ $d->college->name ?? '' }})</option>@endforeach</select></div>
</div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>نشط</option><option value="suspended" {{ old('status', $user->status) === 'suspended' ? 'selected' : '' }}>موقوف</option></select></div>
<button class="btn btn-primary">حفظ التعديلات</button>
</form>
@endsection

@extends('layouts.app')
@section('title', 'إضافة مستخدم')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">إضافة مستخدم</h2><p class="text-xs text-slate-400 mt-1">إنشاء حساب جديد في المنصة</p></div></div>
<form method="POST" action="{{ route('admin.users.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf
<div><label>الاسم الكامل</label><input name="name" class="field" required></div>
<div><label>البريد الإلكتروني</label><input type="email" name="email" class="field" required></div>
<div><label>كلمة المرور</label><input type="password" name="password" class="field" required></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>الرقم الجامعي / الوظيفي</label><input name="university_id" class="field"></div>
  <div><label>الدور</label><select name="role" class="field">@foreach($roles as $r)<option value="{{ $r->slug }}">{{ $r->name }}</option>@endforeach</select></div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>الكلية</label><select name="college_id" class="field"><option value="">—</option>@foreach($colleges as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
  <div><label>الحالة</label><select name="status" class="field"><option value="active">نشط</option><option value="suspended">موقوف</option></select></div>
</div>
<button class="btn btn-primary">إنشاء المستخدم</button>
</form>
@endsection

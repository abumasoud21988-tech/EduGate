@extends('layouts.app')
@section('title', 'تعيين كلمة مرور جديدة')
@section('content')
<div class="w-full max-w-md">
  <div class="text-center mb-6">
    <div class="w-14 h-14 bg-brand-600 text-white rounded-2xl mx-auto flex items-center justify-center shadow-lift"><i data-lucide="key-round" class="w-8 h-8"></i></div>
    <div class="text-2xl font-black mt-4 dark:text-white">Edu<span class="text-tealx-500">Gate</span></div>
    <p class="text-xs text-slate-400 mt-1">تعيين كلمة مرور جديدة</p>
  </div>
  <div class="card p-6">
    <h5 class="font-extrabold text-base dark:text-white mb-5">كلمة مرور جديدة</h5>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', $email) }}" class="field" required autofocus></div>
      <div><label>كلمة المرور الجديدة</label><input type="password" name="password" class="field" required autocomplete="new-password"><p class="text-[11px] text-slate-400 mt-1">8 أحرف على الأقل.</p></div>
      <div><label>تأكيد كلمة المرور الجديدة</label><input type="password" name="password_confirmation" class="field" required autocomplete="new-password"></div>
      <button class="btn btn-primary w-full">تغيير كلمة المرور</button>
    </form>
    <div class="border-t border-slate-100 dark:border-slate-800 mt-5 pt-4 text-center">
      <a href="{{ route('login') }}" class="text-xs font-bold text-brand-600 dark:text-brand-300">العودة إلى تسجيل الدخول</a>
    </div>
  </div>
</div>
@endsection

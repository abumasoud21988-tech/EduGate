@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="w-full max-w-md">
  <div class="text-center mb-6">
    <div class="w-14 h-14 bg-brand-600 text-white rounded-2xl mx-auto flex items-center justify-center shadow-lift"><i data-lucide="graduation-cap" class="w-8 h-8"></i></div>
    <div class="text-2xl font-black mt-4 dark:text-white">Edu<span class="text-tealx-500">Gate</span></div>
    <p class="text-xs text-slate-400 mt-1">بوابتك نحو تعلم أفضل — سجّل الدخول للمتابعة</p>
  </div>
  <div class="card p-6">
    <h5 class="font-extrabold text-base dark:text-white mb-5">تسجيل الدخول إلى منصة إديو غيت</h5>
    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
      @csrf
      <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" class="field" required autofocus></div>
      <div><label>كلمة المرور</label><input type="password" name="password" class="field" required></div>
      <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 text-xs font-bold text-slate-500 dark:text-slate-400 cursor-pointer"><input type="checkbox" name="remember" id="rem"> تذكرني</label>
        <a href="{{ route('password.request') }}" class="text-xs font-bold text-brand-600 dark:text-brand-300">نسيت كلمة المرور؟</a>
      </div>
      <button class="btn btn-primary w-full">دخول</button>
    </form>
    <div class="border-t border-slate-100 dark:border-slate-800 mt-5 pt-4">
      @unless(app()->isProduction())
      <p class="text-[11px] text-slate-400 leading-6">حساب تجريبي: admin@edugate.edu — كلمة المرور: password123 (تفاصيل كل الحسابات في ملف README).</p>
      @endunless
    </div>
  </div>
</div>
@endsection

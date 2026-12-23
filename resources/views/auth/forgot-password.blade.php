@extends('layouts.app')
@section('title', 'استعادة كلمة المرور')
@section('content')
<div class="w-full max-w-md">
  <div class="text-center mb-6">
    <div class="w-14 h-14 bg-brand-600 text-white rounded-2xl mx-auto flex items-center justify-center shadow-lift"><i data-lucide="key-round" class="w-8 h-8"></i></div>
    <div class="text-2xl font-black mt-4 dark:text-white">Edu<span class="text-tealx-500">Gate</span></div>
    <p class="text-xs text-slate-400 mt-1">استعادة كلمة المرور</p>
  </div>
  <div class="card p-6">
    <h5 class="font-extrabold text-base dark:text-white mb-2">نسيت كلمة المرور؟</h5>
    <p class="text-xs text-slate-400 leading-6 mb-5">أدخل البريد الإلكتروني المسجل في حسابك، وسنرسل لك رابطًا لتعيين كلمة مرور جديدة.</p>
    @if(session('status'))
      <div class="p-3 mb-4 rounded-xl bg-teal-50 dark:bg-teal-900/30 border border-teal-200 dark:border-teal-900 text-xs font-bold text-teal-700 dark:text-teal-300 leading-6">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
      @csrf
      <div><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" class="field" required autofocus></div>
      <button class="btn btn-primary w-full">إرسال رابط الاستعادة</button>
    </form>
    <div class="border-t border-slate-100 dark:border-slate-800 mt-5 pt-4 text-center">
      <a href="{{ route('login') }}" class="text-xs font-bold text-brand-600 dark:text-brand-300">العودة إلى تسجيل الدخول</a>
    </div>
  </div>
</div>
@endsection

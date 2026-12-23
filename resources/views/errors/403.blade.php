@extends('layouts.app')
@section('title', 'ممنوع الوصول')
@section('content')
@php
    // رسالة الخطأ الفعلية إن وُجدت (مثل رسالة إيقاف الشعبة لعدم سداد الرسوم)،
    // وإلا رسالة عامة. الرسالة الافتراضية للارافيل لا تُعرض حرفياً.
    $msg = $exception?->getMessage();
    if (! $msg || in_array($msg, ['This action is unauthorized.', 'Forbidden', 'User is not logged in.'], true)) {
        $msg = 'لا تملك صلاحية الوصول إلى هذه الصفحة.';
    }
@endphp
<div class="card p-8 max-w-xl mx-auto text-center space-y-4">
    <div class="flex justify-center"><i data-lucide="shield-alert" class="w-12 h-12 text-rose-500"></i></div>
    <h2 class="text-xl font-extrabold dark:text-white">ممنوع الوصول</h2>
    <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">{{ $msg }}</p>
    <div class="flex justify-center gap-2 pt-2">
        <a href="{{ url()->previous() }}" class="btn btn-light">عودة للصفحة السابقة</a>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">لوحة التحكم</a>
    </div>
</div>
@endsection

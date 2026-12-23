@extends('layouts.app')
@section('title', 'انتهى الاشتراك')
@section('content')
@php $platformExpired = \App\Models\Setting::platformSubscriptionExpired(); @endphp
<div class="card p-8 max-w-xl mx-auto text-center space-y-4">
    <div class="flex justify-center"><i data-lucide="clock-alert" class="w-12 h-12 text-amber-500"></i></div>
    @if($platformExpired)
    <h2 class="text-xl font-extrabold dark:text-white">انتهى اشتراك المنصة</h2>
    <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
        انتهى اشتراك منصة EduGate
        @if(\App\Models\Setting::platformSubscriptionEndsAt())
            بتاريخ <strong class="text-slate-700 dark:text-slate-200">{{ \App\Models\Setting::platformSubscriptionEndsAt()->format('Y-m-d') }}</strong>
        @endif
        ، لذلك تم إيقاف الوصول مؤقتاً حتى يتم تجديد الاشتراك.
    </p>
    <p class="text-sm text-slate-500 dark:text-slate-400">يرجى التواصل مع مالك المنصة لتجديد الاشتراك واستعادة الوصول.</p>
    @else
    <h2 class="text-xl font-extrabold dark:text-white">انتهى اشتراك الكلية</h2>
    <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
        انتهى اشتراك
        @if(auth()->user()?->college)
            <strong class="text-slate-700 dark:text-slate-200">{{ auth()->user()->college->name }}</strong>
            @if(auth()->user()->college->subscription_ends_at)
                بتاريخ <strong class="text-slate-700 dark:text-slate-200">{{ auth()->user()->college->subscription_ends_at->format('Y-m-d') }}</strong>
            @endif
        @endif
        في منصة EduGate، لذلك تم إيقاف الوصول مؤقتاً حتى يتم تجديد الاشتراك.
    </p>
    <p class="text-sm text-slate-500 dark:text-slate-400">يرجى التواصل مع إدارة المنصة لتجديد الاشتراك واستعادة الوصول.</p>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="pt-2">
        @csrf
        <button class="btn btn-primary">تسجيل الخروج</button>
    </form>
</div>
@endsection

@extends('layouts.app')
@section('title', 'اشتراك المنصة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">اشتراك المنصة</h2><p class="text-xs text-slate-400 mt-1">تاريخ انتهاء اشتراك المنصة كاملة — يحجب المنصة عن الجميع عند انتهائه، ما عدا مالك المنصة</p></div></div>

<div class="card p-5 max-w-2xl space-y-4">
    <div class="flex flex-wrap items-center gap-3">
        <span class="tag {{ $status === 'expired' ? 'bg-rose-50 dark:bg-rose-950 text-rose-600 dark:text-rose-300' : ($status === 'expiring' ? 'bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-300' : 'bg-tealx-50 dark:bg-tealx-950 text-tealx-700 dark:text-tealx-300') }}">{{ $statusLabel }}</span>
        <span class="text-sm text-slate-500 dark:text-slate-400">
            @if($endsAt)
                تاريخ الانتهاء: <strong class="text-slate-700 dark:text-slate-200">{{ $endsAt->format('Y-m-d') }}</strong>
            @else
                لا يوجد تاريخ انتهاء — الاشتراك مفتوح.
            @endif
        </span>
    </div>

    <form method="POST" action="{{ route('admin.subscription.update') }}" class="space-y-4">
        @csrf @method('PUT')
        <div><label>تاريخ انتهاء الاشتراك</label><input type="date" name="subscription_ends_at" value="{{ old('subscription_ends_at', $endsAt ? $endsAt->format('Y-m-d') : '') }}" class="field"><p class="text-xs text-slate-400 mt-1">اتركه فارغاً لاشتراك بلا انتهاء. عند انتهاء التاريخ تُحجب المنصة كاملة عن جميع المستخدمين (بمن فيهم مدير النظام الخاص بالعميل) حتى يجدّد مالك المنصة التاريخ من هذه الصفحة.</p></div>
        <button class="btn btn-primary">حفظ</button>
    </form>
</div>
@endsection

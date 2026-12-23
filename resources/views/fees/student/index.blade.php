@extends('layouts.app')
@section('title', 'رسومي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">رسومي</h2><p class="text-xs text-slate-400 mt-1">الرسوم المفروضة عليك والدفعات المسجلة ورصيدك الحالي</p></div>
</div>

@php $status = $summary['status']; @endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المفروض</p><b class="text-lg dark:text-white">{{ \App\Support\FeeBook::format($summary['charged']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المدفوع</p><b class="text-lg text-tealx-600">{{ \App\Support\FeeBook::format($summary['paid']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">الرصيد المستحق</p><b class="text-lg {{ $summary['balance'] > 0 ? 'text-rose-600' : 'text-tealx-600' }}">{{ \App\Support\FeeBook::format($summary['balance']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">الحالة</p><b class="text-base dark:text-white">{{ \App\Support\FeeBook::statusLabel($status) }}</b></div>
</div>

<p class="text-[11px] text-slate-400 mb-5 leading-6">ملاحظة: الدفع يتم خارج المنصة (نقداً في الجامعة أو بتحويل بنكي) ويسجّله مدير النظام هنا. إن رأيت خطأ في رصيدك فتواصل مع الإدارة.</p>

<div class="space-y-5">
  @include('fees.partials.computed-table', ['computed' => $computed])
  @include('fees.partials.charges-table', ['charges' => $charges, 'editable' => false])
  @include('fees.partials.payments-table', ['payments' => $payments, 'editable' => false])
</div>
@endsection

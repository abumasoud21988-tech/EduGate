@extends('layouts.app')
@section('title', 'رسوم الطالب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">رسوم الطالب: {{ $student->name }}</h2><p class="text-xs text-slate-400 mt-1">{{ $student->university_id ?? '' }} — {{ $student->college?->name ?? '' }} / {{ $student->department?->name ?? '' }}</p></div>
  <div class="flex gap-2">
    <a href="{{ route('admin.fees.charges.create', $student) }}" class="btn btn-primary">+ فرض رسم جديد</a>
    <a href="{{ route('admin.fees.payments.create', $student) }}" class="btn btn-light">+ تسجيل دفعة</a>
    <a href="{{ route('admin.fees.index') }}" class="btn btn-light">عودة للقائمة</a>
  </div>
</div>

@php $status = $summary['status']; @endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المفروض</p><b class="text-lg dark:text-white">{{ \App\Support\FeeBook::format($summary['charged']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المدفوع</p><b class="text-lg text-tealx-600">{{ \App\Support\FeeBook::format($summary['paid']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">الرصيد المستحق</p><b class="text-lg {{ $summary['balance'] > 0 ? 'text-rose-600' : 'text-tealx-600' }}">{{ \App\Support\FeeBook::format($summary['balance']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">الحالة</p><b class="text-base dark:text-white">{{ \App\Support\FeeBook::statusLabel($status) }}</b></div>
</div>

<div class="space-y-5">
  @include('fees.partials.computed-table', ['computed' => $computed])
  @include('fees.partials.charges-table', ['charges' => $charges, 'editable' => true, 'student' => $student])
  @include('fees.partials.payments-table', ['payments' => $payments, 'editable' => true, 'student' => $student])
</div>
@endsection

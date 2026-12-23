@extends('layouts.app')
@section('title', 'رسوم الطالب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">رسوم الطالب: {{ $student->name }}</h2><p class="text-xs text-slate-400 mt-1">{{ $student->university_id ?? '' }} — {{ $student->college?->name ?? '' }} / {{ $student->department?->name ?? '' }}</p></div>
  <div class="flex gap-2 flex-wrap">
    <form method="POST" action="{{ route('supervisor.fees.compute-charges', $student) }}">@csrf<button class="btn btn-primary">تسجيل الرسوم المحسوبة</button></form>
    <a href="{{ route('supervisor.fees.index') }}" class="btn btn-light">عودة للقائمة</a>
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
  @include('fees.partials.charges-table', ['charges' => $charges, 'editable' => false])
  @include('fees.partials.payments-table', ['payments' => $payments, 'editable' => false])

  {{-- تسجيلات الطالب وإيقاف الشعب لعدم السداد --}}
  <div class="card p-5">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
      <h3 class="font-extrabold dark:text-white">تسجيلات الطالب وإيقاف الشعب</h3>
      <div class="flex gap-2">
        <form method="POST" action="{{ route('supervisor.fees.block-all', $student) }}" onsubmit="return confirm('إيقاف وصول الطالب إلى كل شعبه لعدم سداد الرسوم؟')">@csrf<button class="btn btn-sm btn-danger">إيقاف كل الشعب</button></form>
        <form method="POST" action="{{ route('supervisor.fees.unblock-all', $student) }}">@csrf<button class="btn btn-sm btn-light">فك إيقاف كل الشعب</button></form>
      </div>
    </div>
    @if($enrollments->isEmpty())
      <p class="text-xs text-slate-400">الطالب غير مسجل في أي شعبة.</p>
    @else
    <div class="table-wrap"><table><thead><tr><th>الشعبة</th><th>الفصل</th><th>الحالة</th><th>سبب الإيقاف</th><th>إجراءات</th></tr></thead>
    <tbody>
    @foreach($enrollments as $en)
      <tr>
        <td class="font-bold dark:text-white">{{ $en->section->course->name ?? '—' }} — شعبة {{ $en->section->section_number ?? '—' }}</td>
        <td>{{ $en->section->semester?->name ?? '—' }}</td>
        <td>@if($en->isBlocked())<span class="tag bg-rose-100 text-rose-700">موقوف</span>@else<span class="tag bg-tealx-100 text-tealx-700">فعّال</span>@endif</td>
        <td>{{ $en->blocked_reason ?? '—' }}</td>
        <td>
          @if($en->isBlocked())
            <form method="POST" action="{{ route('supervisor.enrollments.unblock', [$en->section, $student]) }}">@csrf<button class="btn btn-sm btn-light">فك الإيقاف</button></form>
          @else
            <form method="POST" action="{{ route('supervisor.enrollments.block', [$en->section, $student]) }}" onsubmit="return confirm('إيقاف وصول الطالب إلى هذه الشعبة لعدم سداد الرسوم؟')">@csrf<button class="btn btn-sm btn-danger">إيقاف الشعبة</button></form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody></table></div>
    @endif
    <p class="text-[11px] text-slate-400 mt-3">الطالب الموقوف لا يستطيع فتح الشعبة ولا محاضراتها ولا واجباتها ولا اختباراتها حتى يُفك إيقافه يدوياً بعد السداد.</p>
  </div>
</div>
@endsection

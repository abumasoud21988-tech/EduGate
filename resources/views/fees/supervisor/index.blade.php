@extends('layouts.app')
@section('title', 'رسوم الكلية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">رسوم الطلاب</h2><p class="text-xs text-slate-400 mt-1">رسوم طلاب جميع الكليات — الرسوم المحسوبة تلقائياً من عدد ساعات المساق × سعر ساعة الكلية، وإيقاف الشعب للمتأخرين عن السداد</p></div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المفروض</p><b class="text-lg dark:text-white">{{ \App\Support\FeeBook::format($totals['charged']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المحصّل</p><b class="text-lg text-tealx-600">{{ \App\Support\FeeBook::format($totals['paid']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المستحق</p><b class="text-lg text-rose-600">{{ \App\Support\FeeBook::format($totals['balance']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">طلاب متأخرون</p><b class="text-lg dark:text-white">{{ $totals['overdueCount'] }}</b></div>
</div>

@if($overdueStudents->isNotEmpty())
<div class="card p-5 mb-5 border-rose-200 dark:border-rose-900">
  <h3 class="font-extrabold text-rose-600 mb-3">طلاب متأخرون عن السداد ({{ $overdueStudents->count() }})</h3>
  <div class="flex flex-wrap gap-2">
    @foreach($overdueStudents as $s)<a href="{{ route('supervisor.fees.show', $s) }}" class="tag bg-rose-100 text-rose-700 hover:underline">{{ $s->name }} ({{ $s->university_id }})</a>@endforeach
  </div>
</div>
@endif

<div class="card p-5">
  <form method="GET" class="flex flex-wrap gap-3 items-end mb-4">
    <div class="flex-1 min-w-[200px]"><label>بحث بالاسم أو الرقم الجامعي</label><input name="q" value="{{ request('q') }}" class="field" placeholder="مثال: عمر أو 2025001"></div>
    <button class="btn btn-primary">بحث</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الطالب</th><th>الرقم الجامعي</th><th>المفروض</th><th>المدفوع</th><th>المستحق</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      @forelse($students as $s)
        @php $sum = $summaries[$s->id] ?? ['charged' => 0, 'paid' => 0, 'balance' => 0, 'status' => 'none']; @endphp
        <tr>
          <td class="font-bold dark:text-white">{{ $s->name }}</td>
          <td>{{ $s->university_id ?? '—' }}</td>
          <td>{{ \App\Support\FeeBook::format($sum['charged']) }}</td>
          <td>{{ \App\Support\FeeBook::format($sum['paid']) }}</td>
          <td class="font-bold {{ $sum['balance'] > 0 ? 'text-rose-600' : 'text-tealx-600' }}">{{ \App\Support\FeeBook::format($sum['balance']) }}</td>
          <td>
            @if($sum['status'] === 'paid')<span class="tag bg-tealx-100 text-tealx-700">مسدد بالكامل</span>
            @elseif($sum['status'] === 'overdue')<span class="tag bg-rose-100 text-rose-700">متأخر</span>
            @elseif($sum['status'] === 'pending')<span class="tag bg-amber-100 text-amber-700">متبقٍ</span>
            @else<span class="tag bg-slate-100 text-slate-500">لا توجد رسوم</span>@endif
          </td>
          <td><a href="{{ route('supervisor.fees.show', $s) }}" class="btn btn-light btn-sm">التفاصيل</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-slate-400">لا يوجد طلاب مطابقون.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $students->links() }}</div>
</div>
@endsection

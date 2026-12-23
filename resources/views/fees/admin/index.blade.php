@extends('layouts.app')
@section('title', 'الرسوم والدفع')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">الرسوم والدفع</h2><p class="text-xs text-slate-400 mt-1">تسجيل الرسوم والدفعات يدوياً — لا يوجد دفع إلكتروني في هذه النسخة، الدفع يتم خارج المنصة ويسجَّل هنا</p></div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المفروض</p><b class="text-lg dark:text-white">{{ \App\Support\FeeBook::format($totals['charged']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المحصّل</p><b class="text-lg text-tealx-600">{{ \App\Support\FeeBook::format($totals['paid']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">إجمالي المستحق</p><b class="text-lg text-rose-600">{{ \App\Support\FeeBook::format($totals['balance']) }}</b></div>
  <div class="card p-4 text-center"><p class="text-[10px] text-slate-400">طلاب متأخرون</p><b class="text-lg dark:text-white">{{ $totals['overdueCount'] }}</b></div>
</div>

<div class="card p-5 mb-5">
  <form method="GET" class="flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[200px]"><label>بحث بالاسم أو الرقم الجامعي</label><input name="q" value="{{ request('q') }}" class="field" placeholder="مثال: عمر أو 2025001"></div>
    <div><label>التصفية</label><select name="filter" class="field">
      <option value="all" @selected($filter === 'all')>الكل</option>
      <option value="with_balance" @selected($filter === 'with_balance')>عليهم مستحق</option>
      <option value="paid" @selected($filter === 'paid')>مسددون بالكامل</option>
      <option value="overdue" @selected($filter === 'overdue')>متأخرون</option>
    </select></div>
    <button class="btn btn-primary">بحث</button>
  </form>
</div>

<div class="card p-5">
  <div class="table-wrap">
    <table>
      <thead><tr><th>الطالب</th><th>الرقم الجامعي</th><th>الكلية</th><th>المفروض</th><th>المدفوع</th><th>المستحق</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      @forelse($students as $s)
        @php $sum = $summaries[$s->id] ?? ['charged' => 0, 'paid' => 0, 'balance' => 0, 'status' => 'none']; @endphp
        <tr>
          <td class="font-bold dark:text-white">{{ $s->name }}</td>
          <td>{{ $s->university_id ?? '—' }}</td>
          <td>{{ $s->college?->name ?? '—' }}</td>
          <td>{{ \App\Support\FeeBook::format($sum['charged']) }}</td>
          <td>{{ \App\Support\FeeBook::format($sum['paid']) }}</td>
          <td class="font-bold {{ $sum['balance'] > 0 ? 'text-rose-600' : 'text-tealx-600' }}">{{ \App\Support\FeeBook::format($sum['balance']) }}</td>
          <td>
            @if($sum['status'] === 'paid')<span class="tag bg-tealx-100 text-tealx-700">مسدد بالكامل</span>
            @elseif($sum['status'] === 'overdue')<span class="tag bg-rose-100 text-rose-700">متأخر</span>
            @elseif($sum['status'] === 'pending')<span class="tag bg-amber-100 text-amber-700">متبقٍ</span>
            @else<span class="tag bg-slate-100 text-slate-500">لا توجد رسوم</span>@endif
          </td>
          <td><a href="{{ route('admin.fees.show', $s) }}" class="btn btn-light btn-sm">التفاصيل</a></td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-slate-400">لا يوجد طلاب مطابقون.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $students->links() }}</div>
</div>
@endsection

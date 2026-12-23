@extends('layouts.app')
@section('title', 'علاماتي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">علاماتي</h2><p class="text-xs text-slate-400 mt-1">نتائج واجباتك واختباراتك المصححة</p></div></div>

{{-- سجل الدرجات الموزون لكل شعبة --}}
<h3 class="font-extrabold text-sm dark:text-white mb-3">سجل درجاتي (المجموع الموزون)</h3>
@forelse($sections as $s)
  @php $gb = $gradebook[$s->id] ?? null; $row = $gb['row'] ?? null; @endphp
  <div class="card p-5 mb-4">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
      <div><span class="font-extrabold text-sm dark:text-white">{{ $s->course->name }} — شعبة {{ $s->section_number }}</span><span class="text-[11px] text-slate-400 block mt-1">{{ $s->semester->name }}</span></div>
      @if($row && $row['weighted'] !== null)
        <span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">المجموع الموزون: {{ $row['weighted'] }}% · {{ $row['letter'] }} · GPA {{ number_format($row['gpa'], 2) }}{{ ! $row['complete'] ? ' (حتى الآن)' : '' }}</span>
      @else
        <span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">لا توجد درجات مصححة بعد</span>
      @endif
    </div>
    @if($gb && $gb['categories']->isNotEmpty())
    <div class="card table-wrap"><table><thead><tr><th>التصنيف</th><th>الوزن</th><th>متوسطك</th></tr></thead>
    <tbody>
      @foreach($gb['categories'] as $cat)
      <tr><td>{{ $cat->name }}</td><td>{{ $cat->weight_percent }}%</td><td>{{ $row && $row['categories'][$cat->id] !== null ? $row['categories'][$cat->id].'%' : '—' }}</td></tr>
      @endforeach
    </tbody></table></div>
    @endif
    @if($row && count($row['items']))
    <div class="mt-3">
      <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-2">عناصرك المصححة</div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-1">
        @foreach($row['items'] as $it)
        <li class="flex justify-between gap-2"><span>{{ $it['title'] }} ({{ $it['type'] === 'assignment' ? 'واجب' : 'اختبار' }} — {{ $it['category_name'] ?? 'بدون تصنيف' }})</span><span class="font-bold">{{ $it['score'] }} / {{ $it['max'] }}</span></li>
        @endforeach
      </ul>
    </div>
    @endif
    @if($row && $row['pending'] > 0)<p class="text-[11px] text-slate-400 mt-2">{{ $row['pending'] }} عنصر قيد التصحيح.</p>@endif
    @if($gb && ! $gb['weightsValid'])<p class="text-[11px] text-amber-600 mt-2">تنبيه: أوزان تصنيفات هذه الشعبة لا تساوي 100% بعد، لذا المجموع الموزون مخفي مؤقتاً.</p>@endif
  </div>
@empty
  <div class="card p-5 mb-6"><p class="text-xs text-slate-400">لست مسجلاً في أي شعبة بعد.</p></div>
@endforelse

<h3 class="font-extrabold text-sm dark:text-white mb-3">الواجبات المصححة</h3>
<div class="card table-wrap mb-6"><table><thead><tr><th>الواجب</th><th>المساق</th><th>العلامة</th><th>ملاحظات</th></tr></thead>
<tbody>@forelse($submissions as $s)<tr><td>{{ $s->assignment->title }}</td><td>{{ $s->assignment->section->course->name }}</td><td>{{ $s->score }} / {{ $s->assignment->max_score }}</td><td>{{ $s->feedback ?? '—' }}</td></tr>@empty<tr><td colspan="4">لا توجد واجبات مصححة بعد.</td></tr>@endforelse</tbody></table></div>
<div class="mb-6">{{ $submissions->links() }}</div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">الاختبارات المصححة</h3>
<div class="card table-wrap"><table><thead><tr><th>الاختبار</th><th>المساق</th><th>العلامة</th></tr></thead>
<tbody>@forelse($attempts as $a)<tr><td>{{ $a->exam->title }}</td><td>{{ $a->exam->section->course->name }}</td><td>{{ $a->score }} / {{ $a->exam->total_marks }}</td></tr>@empty<tr><td colspan="3">لا توجد اختبارات مصححة بعد.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $attempts->links() }}</div>
@endsection

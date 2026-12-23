@extends('layouts.app')
@section('title', 'مهامي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">مهامي</h2><p class="text-xs text-slate-400 mt-1">واجباتك واختباراتك القادمة في كل شعبك</p></div></div>

<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="clipboard-list" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">واجباتي</h3></div>
  <div class="space-y-3">
  @forelse($assignments as $a)
    @php $my = $a->submissions->first(); @endphp
    <div class="flex flex-wrap items-center gap-3 justify-between py-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
      <div class="min-w-0"><a class="text-xs text-brand-600 dark:text-brand-400 font-bold" href="{{ route('assignments.show', [$a->section, $a]) }}">{{ $a->title }}</a><p class="text-[11px] text-slate-400 mt-1">{{ $a->section->course->name }} — {{ $a->week_number ? 'الأسبوع '.$a->week_number : 'بدون أسبوع' }} — التسليم: {{ $a->due_at }}</p></div>
      <span class="tag shrink-0 {{ $my ? ($my->score !== null ? 'bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300' : 'bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-blue-300') : 'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300' }}">{{ $my ? ($my->score !== null ? 'مصحح: '.$my->score.' / '.$a->max_score : 'تم التسليم — بانتظار التصحيح') : 'لم يُسلَّم بعد' }}</span>
    </div>
  @empty
    <p class="text-xs text-slate-400">لا توجد واجبات في شعبك.</p>
  @endforelse
  </div>
</div>

<div class="card p-5">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="file-check-2" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">اختباراتي القادمة</h3></div>
  <div class="space-y-3">
  @forelse($exams as $e)
    <div class="flex flex-wrap items-center gap-3 justify-between py-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
      <div class="min-w-0"><p class="text-xs font-bold dark:text-white">{{ $e->title }}</p><p class="text-[11px] text-slate-400 mt-1">{{ $e->section->course->name }} — {{ $e->week_number ? 'الأسبوع '.$e->week_number : 'بدون أسبوع' }} — من {{ $e->start_at }} إلى {{ $e->end_at }} — المدة: {{ $e->duration_minutes }} دقيقة</p></div>
      @if($e->hasAttemptBy(auth()->id()))
      <span class="tag bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300 shrink-0">تم التسليم ✓</span>
      @elseif($e->isAvailable())
      <form method="POST" action="{{ route('student.exams.start', $e) }}">@csrf<button class="btn btn-sm btn-primary shrink-0">أداء الاختبار</button></form>
      @else
      <span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0">لم يبدأ بعد</span>
      @endif
    </div>
  @empty
    <p class="text-xs text-slate-400">لا توجد اختبارات قادمة في شعبك.</p>
  @endforelse
  </div>
</div>
@endsection

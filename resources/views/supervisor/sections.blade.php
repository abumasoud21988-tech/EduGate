@extends('layouts.app')
@section('title', 'شعب الكلية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">شعب الكلية</h2><p class="text-xs text-slate-400 mt-1">الشعب ضمن نطاق إشرافك — شعبة واحدة في السطر</p></div><a class="btn btn-primary" href="{{ route('import.create') }}"><i data-lucide="file-up" class="w-4 h-4"></i> استيراد طلاب</a></div>
<div class="space-y-3">
@forelse($sections as $s)
  <div class="card p-5 flex flex-wrap items-center gap-4 justify-between">
    <div class="flex items-center gap-4 min-w-0">
      <span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300 shrink-0">{{ $s->course->course_code }}</span>
      <div class="min-w-0"><h3 class="font-extrabold dark:text-white truncate">{{ $s->course->name }}</h3><p class="text-[11px] text-slate-400 mt-1">شعبة {{ $s->section_number }} — {{ $s->semester->name }} — الدكتور: {{ $s->instructor?->name ?? '—' }} — {{ $s->enrollments_count }} طالباً • {{ $s->lectures_count }} محاضرة • {{ $s->assignments_count }} واجباً • {{ $s->exams_count }} اختباراً</p></div>
    </div>
    <a class="btn btn-sm btn-primary shrink-0" href="{{ route('sections.show', $s) }}">فتح الشعبة وإدارة التسجيل</a>
  </div>
@empty
  <div class="card p-5"><p class="text-xs text-slate-400">لا توجد شعب ضمن نطاق إشرافك.</p></div>
@endforelse
</div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

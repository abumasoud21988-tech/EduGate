@extends('layouts.app')
@section('title', 'لوحة الدكتور')
@section('content')
<div class="rounded-3xl bg-gradient-to-l from-brand-900 via-brand-800 to-brand-700 p-6 md:p-8 text-white relative overflow-hidden mb-7">
  <div class="absolute -left-10 -top-20 w-64 h-64 rounded-full border-[35px] border-white/5"></div><div class="absolute left-36 -bottom-24 w-56 h-56 rounded-full bg-tealx-500/10"></div>
  <div class="relative max-w-2xl">
    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] text-blue-100 mb-4"><span class="w-1.5 h-1.5 bg-tealx-500 rounded-full"></span> مساحة عضو هيئة التدريس</div>
    <h1 class="text-2xl md:text-3xl font-black leading-relaxed">أدر مساقاتك وادعم <span class="text-tealx-500">نجاح طلابك</span></h1>
    <p class="text-xs md:text-sm text-blue-100/75 mt-2 leading-7">انشر المحاضرات والملفات وأنشئ الواجبات والاختبارات لشعبك الدراسية.</p>
  </div>
</div>

@include('partials.active-semester')

{{-- مهام التصحيح المعلقة --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
  <a href="{{ route('instructor.assignments') }}" class="card p-4 flex items-center gap-3 hover:shadow-lift transition">
    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0"><i data-lucide="clipboard-list" class="w-5 h-5"></i></span>
    <div><div class="font-extrabold dark:text-white text-sm">تسليمات واجبات بانتظار التصحيح: {{ $ungradedSubmissions ?? 0 }}</div><div class="text-[11px] text-slate-400 mt-0.5">اضغط لعرض الواجبات وتصحيحها</div></div>
  </a>
  <a href="{{ route('instructor.exams') }}" class="card p-4 flex items-center gap-3 hover:shadow-lift transition">
    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0"><i data-lucide="file-check-2" class="w-5 h-5"></i></span>
    <div><div class="font-extrabold dark:text-white text-sm">محاولات اختبارات بانتظار التصحيح: {{ $ungradedAttempts ?? 0 }}</div><div class="text-[11px] text-slate-400 mt-0.5">اضغط لعرض الاختبارات وتصحيحها</div></div>
  </a>
</div>

@include('partials.upcoming-card')
<div class="flex items-center justify-between mb-4"><div><h2 class="font-extrabold text-base dark:text-white">شعبي الدراسية</h2><p class="text-[11px] text-slate-400 mt-1">الشعب المسندة إليك هذا الفصل</p></div></div>
<div class="space-y-3">
@forelse($sections as $s)
  <div class="card p-5 flex flex-wrap items-center gap-4 justify-between">
    <div class="flex items-center gap-4 min-w-0">
      <span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300 shrink-0">{{ $s->course->course_code }}</span>
      <div class="min-w-0"><h3 class="font-extrabold dark:text-white truncate">{{ $s->course->name }}</h3><p class="text-[11px] text-slate-400 mt-1">شعبة {{ $s->section_number }} — {{ $s->semester->name }} — {{ $s->enrollments_count }} طالباً • {{ $s->lectures_count }} محاضرة • {{ $s->assignments_count }} واجباً • {{ $s->exams_count }} اختباراً</p></div>
    </div>
    <div class="flex gap-2 flex-wrap shrink-0">
      <a class="btn btn-sm btn-primary" href="{{ route('instructor.sections.show', $s) }}">إدارة الشعبة</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.lectures.index', $s) }}">المحاضرات</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.assignments.index', $s) }}">الواجبات</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.exams.index', $s) }}">الاختبارات</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.attendance.show', $s) }}">الحضور</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.gradebook', $s) }}">سجل الدرجات</a>
      <a class="btn btn-sm btn-light" href="{{ route('instructor.timetable.show', $s) }}">الجدول</a>
    </div>
  </div>
@empty
  <div class="card p-5"><p class="text-xs text-slate-400">لا توجد شعب مسندة إليك بعد.</p></div>
@endforelse
</div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

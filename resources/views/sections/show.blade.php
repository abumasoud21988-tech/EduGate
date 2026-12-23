@extends('layouts.app')
@section('title', $section->course->name)
@section('content')
<div class="rounded-3xl bg-gradient-to-l from-brand-900 via-brand-800 to-brand-700 p-6 md:p-8 text-white relative overflow-hidden mb-7">
  <div class="absolute -left-10 -top-20 w-64 h-64 rounded-full border-[35px] border-white/5"></div><div class="absolute left-36 -bottom-24 w-56 h-56 rounded-full bg-tealx-500/10"></div>
  <div class="relative max-w-2xl">
    <div class="flex items-center gap-2 mb-3"><span class="tag bg-white/10 text-blue-100">{{ $section->course->course_code }}</span><span class="tag bg-tealx-500/20 text-tealx-100">شعبة {{ $section->section_number }}</span></div>
    <h1 class="text-2xl md:text-3xl font-black leading-relaxed">{{ $section->course->name }}</h1>
    <p class="text-xs md:text-sm text-blue-100/75 mt-2 leading-7">{{ $section->semester->name }} — الدكتور: {{ $section->instructor?->name ?? '—' }} — السعة: {{ $section->capacity }}</p>
    <p class="text-xs text-blue-100/60 mt-2 leading-7">{{ $section->course->description }}</p>
  </div>
</div>
<div class="flex gap-2 flex-wrap mb-6">
  <a class="btn btn-sm btn-primary" href="{{ route('forum.index', $section) }}"><i data-lucide="messages-square" class="w-4 h-4"></i> منتدى النقاش ({{ $section->forumTopics()->count() }})</a>
  <a class="btn btn-sm btn-light" href="{{ route('timetable.index', ['section' => $section->id]) }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> الجدول الأسبوعي</a>
</div>
@auth @if(auth()->user()->hasRole('instructor') && auth()->user()->isInstructorOf($section))
<div class="flex gap-2 flex-wrap mb-6">
  <a class="btn btn-sm btn-primary" href="{{ route('instructor.lectures.create', $section) }}">إضافة محاضرة</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.assignments.create', $section) }}">إنشاء واجب</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.exams.create', $section) }}">إنشاء اختبار</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.announcements.create', $section) }}">إرسال إعلان</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.attendance.show', $section) }}">تسجيل الحضور</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.gradebook', $section) }}">سجل الدرجات</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.timetable.show', $section) }}">إدارة الجدول</a>
  <a class="btn btn-sm btn-light" href="{{ route('calendar.index', ['section' => $section->id]) }}">إضافة حدث للشعبة</a>
  <a class="btn btn-sm btn-light" href="{{ route('instructor.question-bank.index', $section->course) }}">بنك الأسئلة</a>
</div>
@endif @endauth

{{-- محتوى الشعبة مقسماً حسب الأسابيع --}}
@php
  $weeks = collect()
    ->merge($section->lectures->pluck('week_number'))
    ->merge($section->assignments->pluck('week_number'))
    ->merge($section->exams->pluck('week_number'))
    ->filter(fn ($w) => ! is_null($w))->unique()->sort()->values();
  $hasUnassigned = $section->lectures->whereNull('week_number')->isNotEmpty()
    || $section->assignments->whereNull('week_number')->isNotEmpty()
    || $section->exams->whereNull('week_number')->isNotEmpty();
@endphp
@foreach($weeks as $w)
<div class="card p-5 mb-5">
  <div class="flex items-center gap-2 mb-4"><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">الأسبوع {{ $w }}</span></div>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="video" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">المحاضرات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->lectures->where('week_number', $w) as $l)<li class="flex justify-between gap-2"><span>@if(auth()->user()->hasRole('student'))<a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('student.lectures.show', [$section, $l]) }}">{{ $l->title }}</a>@else{{ $l->title }}@endif</span><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $l->status_label }}</span></li>@empty<li>لا توجد محاضرات هذا الأسبوع.</li>@endforelse</ul>
      @if(auth()->user()->hasRole('instructor'))<div class="border-t border-slate-100 dark:border-slate-800 mt-4 pt-3"><a class="text-xs text-brand-600 dark:text-brand-400 font-bold" href="{{ route('instructor.lectures.index', $section) }}">كل المحاضرات</a></div>@endif
    </div>
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="clipboard-list" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">الواجبات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->assignments->where('week_number', $w) as $a)<li><a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('assignments.show', [$section, $a]) }}">{{ $a->title }}</a> — التسليم: {{ $a->due_at }}</li>@empty<li>لا توجد واجبات هذا الأسبوع.</li>@endforelse</ul>
    </div>
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="file-check-2" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">الاختبارات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->exams->where('week_number', $w) as $e)<li class="flex justify-between items-center gap-2"><span>{{ $e->title }} — {{ $e->start_at }} إلى {{ $e->end_at }}</span>@if(auth()->user()->hasRole('student') && $e->isAvailable() && ! $e->hasAttemptBy(auth()->id()))<form method="POST" action="{{ route('student.exams.start', $e) }}">@csrf<button class="btn btn-sm btn-primary">أداء الاختبار</button></form>@endif</li>@empty<li>لا توجد اختبارات هذا الأسبوع.</li>@endforelse</ul>
    </div>
  </div>
</div>
@endforeach
@if($hasUnassigned)
<div class="card p-5 mb-5">
  <div class="flex items-center gap-2 mb-4"><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">بدون أسبوع</span></div>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="video" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">المحاضرات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->lectures->whereNull('week_number') as $l)<li class="flex justify-between gap-2"><span>@if(auth()->user()->hasRole('student'))<a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('student.lectures.show', [$section, $l]) }}">{{ $l->title }}</a>@else{{ $l->title }}@endif</span><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $l->status_label }}</span></li>@empty<li>لا توجد محاضرات.</li>@endforelse</ul>
    </div>
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="clipboard-list" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">الواجبات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->assignments->whereNull('week_number') as $a)<li><a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('assignments.show', [$section, $a]) }}">{{ $a->title }}</a> — التسليم: {{ $a->due_at }}</li>@empty<li>لا توجد واجبات.</li>@endforelse</ul>
    </div>
    <div>
      <div class="flex items-center gap-2 mb-3"><i data-lucide="file-check-2" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">الاختبارات</h3></div>
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($section->exams->whereNull('week_number') as $e)<li class="flex justify-between items-center gap-2"><span>{{ $e->title }} — {{ $e->start_at }} إلى {{ $e->end_at }}</span>@if(auth()->user()->hasRole('student') && $e->isAvailable() && ! $e->hasAttemptBy(auth()->id()))<form method="POST" action="{{ route('student.exams.start', $e) }}">@csrf<button class="btn btn-sm btn-primary">أداء الاختبار</button></form>@endif</li>@empty<li>لا توجد اختبارات.</li>@endforelse</ul>
    </div>
  </div>
</div>
@endif
@if($weeks->isEmpty() && ! $hasUnassigned)
<div class="card p-5 mb-5"><p class="text-xs text-slate-400">لا يوجد محتوى في هذه الشعبة بعد.</p></div>
@endif

{{-- الطلاب المسجلون: للدكتور والأدمن والمشرف فقط — لا يظهر للطلاب أبداً --}}
@auth @if(auth()->user()->hasAnyRole(['admin', 'instructor', 'supervisor']))
@if($section->enrollments->count())
<div class="card p-5 mt-6">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">الطلاب المسجلون ({{ $section->enrollments->count() }} / {{ $section->capacity }})</h3>
  <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@foreach($section->enrollments as $en)<li class="flex justify-between items-center gap-2"><span>{{ $en->student->name }} — {{ $en->student->university_id }}@if($en->isBlocked()) <span class="tag bg-rose-100 text-rose-700">موقوف</span>@endif</span><span class="flex gap-2">@if(auth()->user()->hasAnyRole(['admin', 'supervisor']))@if($en->isBlocked())<form method="POST" action="{{ route(auth()->user()->hasRole('admin') ? 'admin.enrollments.unblock' : 'supervisor.enrollments.unblock', [$section, $en->student]) }}">@csrf<button class="btn btn-sm btn-light">فك الإيقاف</button></form>@else<form method="POST" action="{{ route(auth()->user()->hasRole('admin') ? 'admin.enrollments.block' : 'supervisor.enrollments.block', [$section, $en->student]) }}" onsubmit="return confirm('إيقاف وصول هذا الطالب إلى الشعبة لعدم سداد الرسوم؟')">@csrf<button class="btn btn-sm btn-danger">إيقاف</button></form>@endif @endif @if(auth()->user()->hasRole('supervisor'))<form method="POST" action="{{ route('supervisor.sections.unenroll', [$section, $en->student]) }}" onsubmit="return confirm('حذف تسجيل هذا الطالب من الشعبة؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف التسجيل</button></form>@endif</span></li>@endforeach</ul>
</div>
@endif
{{-- المشرف: إضافة طالب للشعبة --}}
@if(auth()->user()->hasRole('supervisor'))
<div class="card p-5 mt-4">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">تسجيل طالب جديد في الشعبة</h3>
  @if(($availableStudents ?? collect())->count())
  <form method="POST" action="{{ route('supervisor.sections.enroll', $section) }}" class="flex gap-2 flex-wrap items-end">
    @csrf
    <div class="flex-1 min-w-[220px]"><label>الطالب (من نطاق إشرافك)</label><select name="student_id" class="field" required>@foreach($availableStudents as $st)<option value="{{ $st->id }}">{{ $st->name }} — {{ $st->university_id }}</option>@endforeach</select></div>
    <button class="btn btn-primary">تسجيل الطالب</button>
  </form>
  @else
  <p class="text-xs text-slate-400">لا يوجد طلاب متاحون للتسجيل في هذه الشعبة ضمن نطاق إشرافك.</p>
  @endif
</div>
@endif
@endif @endauth
@endsection

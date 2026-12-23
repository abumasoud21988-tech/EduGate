@extends('layouts.app')
@section('title', 'بنك الأسئلة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">بنك الأسئلة</h2><p class="text-xs text-slate-400 mt-1">أسئلة مشتركة على مستوى المساق — تُستخدم في أي اختبار من اختباراته، وتعديلها ينعكس على كل اختبار يستخدمها</p></div></div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
@forelse($courses as $course)
<div class="card p-5">
  <div class="flex items-start justify-between gap-2">
    <div>
      <p class="font-extrabold text-sm dark:text-white leading-7">{{ $course->name }}</p>
      <p class="text-xs text-slate-400 mt-1">{{ $course->course_code }} — {{ $course->sections_count ?? 0 }} شعبة</p>
    </div>
    <span class="tag bg-brand-50 dark:bg-brand-900 text-brand-700 dark:text-brand-300">{{ $course->bank_count }} سؤال</span>
  </div>
  <a class="btn btn-primary btn-sm mt-4" href="{{ $readOnly ? route('supervisor.question-bank.index', $course) : route('instructor.question-bank.index', $course) }}">{{ $readOnly ? 'عرض البنك' : 'إدارة البنك' }}</a>
</div>
@empty
<div class="card p-5"><p class="text-xs text-slate-500 dark:text-slate-400">لا توجد مساقات بعد.</p></div>
@endforelse
</div>
@endsection

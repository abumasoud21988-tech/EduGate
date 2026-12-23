@extends('layouts.app')
@section('title', 'المحاضرات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">المحاضرات</h2><p class="text-xs text-slate-400 mt-1">محاضرات شعبك المسجلة مرتبة حسب الشعبة والأسبوع</p></div></div>
@php $currentSection = null; @endphp
@foreach($lectures as $l)
  @if($currentSection !== $l->course_section_id)
    @if(! is_null($currentSection))</div>@endif
    @php $currentSection = $l->course_section_id; @endphp
    <div class="card p-5 mb-5">
    <div class="flex items-center gap-2 mb-4"><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">{{ $l->section->course->course_code }}</span><h3 class="font-extrabold text-sm dark:text-white">{{ $l->section->course->name }} — شعبة {{ $l->section->section_number }}</h3></div>
  @endif
  <div class="flex justify-between items-center gap-2 py-2 border-b border-slate-100 dark:border-slate-800 last:border-0">
    <a class="text-xs text-brand-600 dark:text-brand-400 font-bold" href="{{ route('student.lectures.show', [$l->section, $l]) }}">{{ $l->title }}</a>
    <span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0">{{ $l->week_number ? 'الأسبوع '.$l->week_number : 'بدون أسبوع' }}</span>
  </div>
@endforeach
@if(! is_null($currentSection))</div>@endif
@if($lectures->isEmpty())
<div class="card p-5"><p class="text-xs text-slate-400">لا توجد محاضرات منشورة في شعبك بعد.</p></div>
@endif
<div class="mt-4">{{ $lectures->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'منتدى ' . $section->course->name)
@section('content')
@php
  $canPost = (auth()->user()->hasRole('instructor') && auth()->user()->isInstructorOf($section))
    || (auth()->user()->hasRole('student') && auth()->user()->isEnrolledIn($section));
@endphp
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">منتدى النقاش — {{ $section->course->name }} شعبة {{ $section->section_number }}</h2>
    <p class="text-xs text-slate-400 mt-1">اسأل وناقش مع زملائك ودكتور المساق</p>
  </div>
  <div class="flex gap-2">
    <a class="btn btn-sm btn-light" href="{{ route('sections.show', $section) }}">عودة إلى الشعبة</a>
    @if($canPost)
    <a class="btn btn-sm btn-primary" href="{{ route('forum.create', $section) }}">موضوع جديد</a>
    @endif
  </div>
</div>

<form method="GET" action="{{ route('forum.index', $section) }}" class="card p-4 mb-5 flex gap-2 flex-wrap items-end">
  <div class="flex-1 min-w-[220px]"><label>بحث في المواضيع</label><input name="q" value="{{ $search }}" class="field" placeholder="ابحث بالعنوان أو النص..."></div>
  <button class="btn btn-primary">بحث</button>
  @if($search)<a class="btn btn-light" href="{{ route('forum.index', $section) }}">إظهار الكل</a>@endif
</form>

<div class="card p-5">
  @forelse($topics as $t)
  <div class="flex gap-3 py-3 border-b border-slate-100 dark:border-slate-800 last:border-0">
    <div class="w-10 h-10 shrink-0 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-xs">{{ mb_substr($t->authorName(), 0, 2) }}</div>
    <div class="flex-1 min-w-0">
      <a class="font-bold text-sm text-brand-700 dark:text-brand-300 hover:underline" href="{{ route('forum.show', [$section, $t]) }}">{{ $t->title }}</a>
      <div class="flex gap-1.5 flex-wrap mt-1">
        @if($t->is_pinned)<span class="tag bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300">مثبّت</span>@endif
        @if($t->is_locked)<span class="tag bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300">مغلق</span>@endif
      </div>
      <p class="text-[11px] text-slate-400 mt-1">بواسطة {{ $t->authorName() }} — {{ $t->created_at->diffForHumans() }} — آخر نشاط {{ $t->lastActivityAt()->diffForHumans() }}</p>
    </div>
    <div class="text-center shrink-0">
      <div class="text-sm font-extrabold dark:text-white">{{ $t->posts_count }}</div>
      <div class="text-[10px] text-slate-400">ردود</div>
    </div>
    <div class="text-center shrink-0">
      <div class="text-sm font-extrabold dark:text-white">{{ $t->views_count }}</div>
      <div class="text-[10px] text-slate-400">مشاهدات</div>
    </div>
  </div>
  @empty
  <p class="text-xs text-slate-400">لا توجد مواضيع بعد. @if($canPost) كن أول من يبدأ النقاش! @endif</p>
  @endforelse
  <div class="mt-4">{{ $topics->links() }}</div>
</div>
@endsection

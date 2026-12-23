@extends('layouts.app')
@section('title', 'منتديات شعبي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">منتديات شعبي</h2><p class="text-xs text-slate-400 mt-1">اختر شعبة لعرض منتدى النقاش الخاص بها</p></div></div>
<div class="space-y-3">
@forelse($sections as $s)
<div class="card p-5 flex flex-wrap justify-between items-center gap-3">
  <div>
    <div class="font-extrabold text-sm dark:text-white">{{ $s->course->name }} — شعبة {{ $s->section_number }}</div>
    <p class="text-xs text-slate-400 mt-1">الدكتور: {{ $s->instructor?->name ?? '—' }} — {{ $s->forum_topics_count }} موضوع</p>
    @if($s->forumTopics->first())
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">آخر موضوع: {{ $s->forumTopics->first()->title }} ({{ $s->forumTopics->first()->updated_at->diffForHumans() }})</p>
    @endif
  </div>
  <a class="btn btn-sm btn-primary" href="{{ route('forum.index', $s) }}">فتح المنتدى</a>
</div>
@empty
<p class="text-xs text-slate-400">لا توجد شعب متاحة لك بعد.</p>
@endforelse
</div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

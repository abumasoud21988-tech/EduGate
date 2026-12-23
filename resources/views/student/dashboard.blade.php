@extends('layouts.app')
@section('title', 'لوحة الطالب')
@section('content')
<div class="rounded-3xl bg-gradient-to-l from-brand-900 via-brand-800 to-brand-700 p-6 md:p-8 text-white relative overflow-hidden mb-7">
  <div class="absolute -left-10 -top-20 w-64 h-64 rounded-full border-[35px] border-white/5"></div><div class="absolute left-36 -bottom-24 w-56 h-56 rounded-full bg-tealx-500/10"></div>
  <div class="relative max-w-2xl">
    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] text-blue-100 mb-4"><span class="w-1.5 h-1.5 bg-tealx-500 rounded-full"></span> مساحة الطالب التعليمية</div>
    <h1 class="text-2xl md:text-3xl font-black leading-relaxed">أهلاً {{ auth()->user()->name }}، رحلتك التعليمية <span class="text-tealx-500">تبدأ من هنا</span></h1>
    <p class="text-xs md:text-sm text-blue-100/75 mt-2 leading-7">شعبي المسجلة هذا الفصل — لديك {{ $unreadCount }} إشعاراً غير مقروء.</p>
    <div class="flex flex-wrap gap-2 mt-5">
      <a href="{{ route('student.grades') }}" class="btn bg-tealx-500 hover:bg-tealx-600 text-white">علاماتي <i data-lucide="arrow-left" class="w-4 h-4"></i></a>
      <a href="{{ route('student.notifications') }}" class="btn bg-white/10 hover:bg-white/20 text-white">الإشعارات</a>
    </div>
  </div>
</div>

@include('partials.active-semester')

@if($notifications->count())
<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-3"><i data-lucide="bell" class="w-4 h-4 text-brand-600"></i><strong class="text-xs dark:text-white">أحدث الإشعارات:</strong></div>
  <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@foreach($notifications as $n)<li>{{ $n->data['title'] ?? '' }} — {{ $n->data['body'] ?? '' }}</li>@endforeach</ul>
</div>
@endif
@include('partials.upcoming-card')
<div class="flex items-center justify-between mb-4"><div><h2 class="font-extrabold text-base dark:text-white">شعبي المسجلة</h2><p class="text-[11px] text-slate-400 mt-1">مساقاتك هذا الفصل الدراسي</p></div></div>
<div class="space-y-3">
@forelse($sections as $s)
  <div class="card p-5 flex flex-wrap items-center gap-4 justify-between">
    <div class="flex items-center gap-4 min-w-0">
      <span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300 shrink-0">{{ $s->course->course_code }}</span>
      <div class="min-w-0"><h3 class="font-extrabold dark:text-white truncate">{{ $s->course->name }} @if($s->pivot->is_blocked ?? false)<span class="tag bg-rose-100 text-rose-700">موقوف</span>@endif</h3><p class="text-[11px] text-slate-400 mt-1">شعبة {{ $s->section_number }} — {{ $s->semester->name }} — الدكتور: {{ $s->instructor?->name ?? '—' }}</p></div>
    </div>
    <a class="btn btn-sm btn-primary shrink-0" href="{{ route('sections.show', $s) }}">فتح الشعبة</a>
  </div>
@empty
  <div class="card p-5"><p class="text-xs text-slate-400">لست مسجلاً في أي شعبة بعد. تواصل مع إدارة الكلية.</p></div>
@endforelse
</div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

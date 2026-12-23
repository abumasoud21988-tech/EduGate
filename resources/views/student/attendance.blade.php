@extends('layouts.app')
@section('title', 'حضوري')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">حضوري</h2><p class="text-xs text-slate-400 mt-1">نسبة حضورك في كل شعبة مسجل فيها</p></div></div>
<p class="text-[11px] text-slate-400 mb-5 leading-6">قاعدة النسبة: الحاضر والمتأخر يُحتسبان حضوراً، والغائب لا يُحتسب، والمعذور يُستثنى من المقام (لا يدخل في عدد الجلسات).</p>
<div class="space-y-3">
@forelse($sections as $s)
  @php $st = $perSection[$s->id]; @endphp
  <div class="card p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div><h3 class="font-extrabold dark:text-white">{{ $s->course->name }} — شعبة {{ $s->section_number }}</h3><p class="text-[11px] text-slate-400 mt-1">{{ $s->semester->name }} — الدكتور: {{ $s->instructor?->name ?? '—' }}</p></div>
      <div class="text-left"><span class="text-2xl font-black {{ $st['percentage'] !== null && $st['percentage'] >= 75 ? 'text-tealx-600' : ($st['percentage'] !== null ? 'text-rose-600' : 'text-slate-400') }}">{{ $st['percentage'] !== null ? $st['percentage'].'%' : '—' }}</span><p class="text-[10px] text-slate-400">نسبة الحضور</p></div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-4">
      <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 p-3 text-center"><p class="text-[10px] text-slate-400">الجلسات المنعقدة</p><b class="text-base dark:text-white">{{ $st['sessions'] }}</b></div>
      <div class="rounded-xl bg-tealx-50 dark:bg-tealx-500/10 p-3 text-center"><p class="text-[10px] text-slate-400">حاضر</p><b class="text-base text-tealx-600">{{ $st['present'] }}</b></div>
      <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3 text-center"><p class="text-[10px] text-slate-400">متأخر</p><b class="text-base text-amber-600">{{ $st['late'] }}</b></div>
      <div class="rounded-xl bg-rose-50 dark:bg-rose-500/10 p-3 text-center"><p class="text-[10px] text-slate-400">غائب</p><b class="text-base text-rose-600">{{ $st['absent'] }}</b></div>
      <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 p-3 text-center"><p class="text-[10px] text-slate-400">معذور</p><b class="text-base dark:text-white">{{ $st['excused'] }}</b></div>
    </div>
  </div>
@empty
  <div class="card p-5"><p class="text-xs text-slate-400">لست مسجلاً في أي شعبة بعد.</p></div>
@endforelse
</div>
@endsection

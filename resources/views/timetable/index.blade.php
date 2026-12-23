@extends('layouts.app')
@section('title', 'الجدول الأسبوعي')
@section('content')
@php
  $courses = $slots->map(fn ($s) => $s->section?->course)->filter()->unique('id')->values();
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="font-black text-xl dark:text-white flex items-center gap-2"><i data-lucide="calendar-days" class="w-5 h-5 text-brand-600"></i> الجدول الأسبوعي</h1>
    <p class="text-[11px] text-slate-400 mt-1">{{ $scopeLabel }} — اضغط على أي حصة للانتقال إلى صفحة الشعبة</p>
  </div>
  @if($selectedSection && auth()->user()->isInstructorOf($selectedSection))
    <a class="btn btn-sm btn-primary" href="{{ route('instructor.timetable.show', $selectedSection) }}"><i data-lucide="pencil" class="w-4 h-4"></i> إدارة جدول هذه الشعبة</a>
  @endif
</div>

{{-- مفتاح الألوان حسب المساق --}}
@if($courses->count())
<div class="flex flex-wrap gap-2 mb-4">
  @foreach($courses as $course)
    @php $color = \App\Models\TimetableSlot::PALETTE[$course->id % count(\App\Models\TimetableSlot::PALETTE)]; @endphp
    <span class="tag {{ $color['chip'] }}"><span class="w-2 h-2 rounded-full inline-block" style="background: {{ $color['border'] }}"></span> {{ $course->name }} ({{ $course->course_code }})</span>
  @endforeach
</div>
@endif

{{-- منتقي الشعبة للمشرف والأدمن --}}
@if(auth()->user()->hasAnyRole(['admin', 'supervisor']))
<div class="card p-4 mb-5">
  <form method="GET" action="{{ route('timetable.index') }}" class="flex gap-2 flex-wrap items-end">
    <div class="flex-1 min-w-[220px]">
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">عرض جدول شعبة معينة أو كل الشعب</label>
      <select name="section" class="field mt-1" onchange="this.form.submit()">
        <option value="">كل الشعب ({{ $scopeLabel }})</option>
        @foreach($sections as $sec)
          <option value="{{ $sec->id }}" {{ $selectedSection && $selectedSection->id === $sec->id ? 'selected' : '' }}>{{ $sec->course->name }} — شعبة {{ $sec->section_number }} ({{ $sec->semester->name }})</option>
        @endforeach
      </select>
    </div>
    @if($selectedSection)
      <a class="btn btn-light" href="{{ route('timetable.index') }}">عرض الكل</a>
    @endif
  </form>
</div>
@endif

@if($grid['totalSlots'] === 0)
<div class="card p-6 text-center">
  <i data-lucide="calendar-days" class="w-8 h-8 text-slate-300 mx-auto mb-3"></i>
  <p class="font-extrabold text-sm dark:text-white">لا توجد حصص في الجدول بعد</p>
  <p class="text-xs text-slate-400 mt-1">سيظهر جدول الحصص هنا بعد أن يضيف الدكتور حصص شعبته.</p>
</div>
@else
  @include('timetable._grid', ['grid' => $grid])
@endif

{{-- قائمة الحصص نصياً (للوصول السريع) --}}
@if($grid['totalSlots'] > 0)
<div class="card p-5 mt-6">
  <h2 class="font-extrabold text-sm dark:text-white mb-3">كل الحصص ({{ $grid['totalSlots'] }})</h2>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
    @foreach($slots as $slot)
      <a href="{{ route('sections.show', $slot->section_id) }}" class="block rounded-xl border border-slate-100 dark:border-slate-800 p-3 hover:border-brand-200 dark:hover:border-brand-800 transition">
        <div class="flex items-center justify-between gap-2">
          <span class="font-extrabold text-xs dark:text-white truncate">{{ $slot->displayTitle() }}</span>
          <span class="tag {{ $slot->color()['chip'] }} shrink-0">{{ $slot->dayName() }}</span>
        </div>
        <p class="text-[11px] text-slate-400 mt-1">{{ $slot->timeRange() }}@if($slot->room) • {{ $slot->room }}@endif — {{ $slot->section?->course?->course_code }} شعبة {{ $slot->section?->section_number }} • {{ $slot->instructor?->name ?? '—' }}</p>
      </a>
    @endforeach
  </div>
</div>
@endif
@endsection

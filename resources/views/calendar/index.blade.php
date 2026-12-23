@extends('layouts.app')
@section('title', 'التقويم والمواعيد')
@section('content')
@php
  $monthKey = $month->format('Y-m');
  $prevMonth = $month->copy()->subMonth()->format('Y-m');
  $nextMonth = $month->copy()->addMonth()->format('Y-m');
  $dayNames = ['السبت','الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة'];
  $legend = [
    'assignment_due' => 'تسليم واجب', 'exam' => 'اختبار', 'lecture' => 'محاضرة',
    'personal' => 'حدث شخصي', 'announcement' => 'إعلان',
  ];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="font-black text-xl dark:text-white flex items-center gap-2"><i data-lucide="calendar" class="w-5 h-5 text-brand-600"></i> التقويم والمواعيد</h1>
    <p class="text-[11px] text-slate-400 mt-1">مواعيد تسليم الواجبات والاختبارات والمحاضرات وأحداثك الشخصية في مكان واحد</p>
  </div>
  <div class="flex items-center gap-2">
    <a class="btn btn-sm btn-light" href="{{ route('calendar.index', ['m' => $prevMonth]) }}"><i data-lucide="chevron-right" class="w-4 h-4"></i> الشهر السابق</a>
    <span class="font-extrabold text-sm dark:text-white px-2">{{ $month->locale('ar')->translatedFormat('F Y') }}</span>
    <a class="btn btn-sm btn-light" href="{{ route('calendar.index', ['m' => $nextMonth]) }}">الشهر التالي <i data-lucide="chevron-left" class="w-4 h-4"></i></a>
    <a class="btn btn-sm btn-primary" href="{{ route('calendar.index') }}">اليوم</a>
  </div>
</div>

{{-- مفتاح الألوان --}}
<div class="flex flex-wrap gap-2 mb-4">
  @foreach($legend as $type => $label)
    @php $meta = \App\Models\CalendarEvent::typeMeta($type); @endphp
    <span class="tag {{ $meta['chip'] }}"><span class="w-2 h-2 rounded-full {{ $meta['dot'] }} inline-block"></span> {{ $label }}</span>
  @endforeach
</div>

{{-- شبكة الشهر --}}
<div class="card p-4 md:p-5 mb-6">
  <div class="grid grid-cols-7 gap-1 md:gap-2 text-center mb-2">
    @foreach($dayNames as $d)<div class="text-[11px] font-extrabold text-slate-400 py-1">{{ $d }}</div>@endforeach
  </div>
  @foreach($weeks as $week)
  <div class="grid grid-cols-7 gap-1 md:gap-2">
    @foreach($week as $day)
      @php
        $key = $day->format('Y-m-d');
        $dayEvents = $byDay->get($key, collect());
        $inMonth = $day->month === $month->month;
        $isToday = $day->isToday();
        $isSelected = $selectedDay && $selectedDay->format('Y-m-d') === $key;
      @endphp
      <a href="{{ route('calendar.index', ['m' => $monthKey, 'day' => $key]) }}"
         class="block min-h-[64px] md:min-h-[86px] rounded-xl border p-1.5 md:p-2 text-right transition
           {{ $isSelected ? 'border-brand-500 ring-2 ring-brand-200 dark:ring-brand-800 bg-brand-50 dark:bg-brand-950' : 'border-slate-100 dark:border-slate-800 hover:border-brand-200 dark:hover:border-brand-800' }}
           {{ $inMonth ? '' : 'opacity-40' }} {{ $isToday ? 'bg-tealx-50/60 dark:bg-tealx-950/40' : '' }}">
        <div class="flex items-center justify-between">
          <span class="text-xs font-extrabold {{ $isToday ? 'text-tealx-600' : 'dark:text-white' }}">{{ $day->day }}</span>
          @if($isToday)<span class="tag bg-tealx-500 text-white">اليوم</span>@endif
        </div>
        <div class="space-y-1 mt-1">
          @foreach($dayEvents->take(3) as $ev)
            @php $meta = \App\Models\CalendarEvent::typeMeta($ev['type']); @endphp
            <div class="flex items-center gap-1 text-[10px] leading-4">
              <span class="w-2 h-2 rounded-full {{ $meta['dot'] }} shrink-0"></span>
              <span class="truncate text-slate-600 dark:text-slate-300">{{ $ev['title'] }}</span>
            </div>
          @endforeach
          @if($dayEvents->count() > 3)
            <div class="text-[10px] text-brand-600 dark:text-brand-400 font-bold">+{{ $dayEvents->count() - 3 }} أخرى</div>
          @endif
        </div>
      </a>
    @endforeach
  </div>
  @endforeach
</div>

{{-- تفاصيل اليوم المختار --}}
@if($selectedDay)
<div class="card p-5 mb-6">
  <h2 class="font-extrabold text-sm dark:text-white mb-1">أحداث يوم {{ $selectedDay->locale('ar')->translatedFormat('l j F Y') }}</h2>
  <p class="text-[11px] text-slate-400 mb-4">اضغط على أي يوم في التقويم لعرض أحداثه</p>
  @php $dayEvents = $byDay->get($selectedDay->format('Y-m-d'), collect()); @endphp
  @forelse($dayEvents as $ev)
    @php $meta = \App\Models\CalendarEvent::typeMeta($ev['type']); @endphp
    <div class="flex flex-wrap items-start justify-between gap-3 py-3 border-t border-slate-100 dark:border-slate-800 first:border-0 first:pt-0">
      <div class="flex items-start gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl {{ $meta['chip'] }} flex items-center justify-center shrink-0"><i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4"></i></span>
        <div class="min-w-0">
          <div class="font-bold text-sm dark:text-white">{{ $ev['title'] }}</div>
          <div class="text-[11px] text-slate-400 mt-1">
            <span class="tag {{ $meta['chip'] }}">{{ $meta['label'] }}</span>
            {{ $ev['start']->format('H:i') }}@if($ev['end']) — {{ $ev['end']->format('H:i') }}@endif
            @if($ev['section_name']) · {{ $ev['section_name'] }}@endif
          </div>
          @if($ev['description'])<p class="text-xs text-slate-500 dark:text-slate-400 mt-2 leading-6">{{ $ev['description'] }}</p>@endif
        </div>
      </div>
      <div class="flex gap-2 shrink-0">
        @if($ev['url'])<a class="btn btn-sm btn-light" href="{{ $ev['url'] }}">فتح</a>@endif
        @if($ev['editable'] && $ev['event_id'])
          <a class="btn btn-sm btn-light" href="{{ route('calendar.events.edit', $ev['event_id']) }}">تعديل</a>
          <form method="POST" action="{{ route('calendar.events.destroy', $ev['event_id']) }}" onsubmit="return confirm('حذف هذا الحدث؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form>
        @endif
      </div>
    </div>
  @empty
    <p class="text-xs text-slate-400">لا توجد أحداث في هذا اليوم.</p>
  @endforelse
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
  {{-- الأحداث القادمة --}}
  <div class="card p-5">
    <h2 class="font-extrabold text-sm dark:text-white mb-1 flex items-center gap-2"><i data-lucide="alarm-clock" class="w-4 h-4 text-brand-600"></i> الأحداث القادمة (14 يوماً)</h2>
    <p class="text-[11px] text-slate-400 mb-4">أقرب مواعيد التسليم والاختبارات والأحداث</p>
    @forelse($upcoming->groupBy(fn ($e) => $e['start']->format('Y-m-d')) as $date => $items)
      <div class="mb-4">
        <div class="text-[11px] font-extrabold text-slate-400 mb-2">{{ \Carbon\Carbon::parse($date)->locale('ar')->translatedFormat('l j F') }}</div>
        @foreach($items as $ev)
          @php $meta = \App\Models\CalendarEvent::typeMeta($ev['type']); @endphp
          <div class="flex items-center gap-3 py-2 border-t border-slate-100 dark:border-slate-800">
            <span class="w-8 h-8 rounded-lg {{ $meta['chip'] }} flex items-center justify-center shrink-0"><i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4"></i></span>
            <div class="min-w-0 flex-1">
              <div class="text-xs font-bold dark:text-white truncate">{{ $ev['title'] }}</div>
              <div class="text-[10px] text-slate-400 mt-0.5">{{ $ev['start']->locale('ar')->diffForHumans() }} · {{ $ev['start']->format('H:i') }}@if($ev['section_name']) · {{ $ev['section_name'] }}@endif</div>
            </div>
            @if($ev['url'])<a class="btn btn-sm btn-light shrink-0" href="{{ $ev['url'] }}">فتح</a>@endif
          </div>
        @endforeach
      </div>
    @empty
      <p class="text-xs text-slate-400">لا توجد أحداث قادمة خلال 14 يوماً.</p>
    @endforelse
  </div>

  <div class="space-y-5">
    {{-- إضافة حدث شخصي --}}
    <div class="card p-5">
      <h2 class="font-extrabold text-sm dark:text-white mb-1 flex items-center gap-2"><i data-lucide="plus-circle" class="w-4 h-4 text-tealx-600"></i> إضافة حدث شخصي</h2>
      <p class="text-[11px] text-slate-400 mb-4">يظهر لك وحدك فقط، ولا يراه غيرك</p>
      <form method="POST" action="{{ route('calendar.personal.store') }}" class="space-y-3">
        @csrf
        <div><label>عنوان الحدث</label><input name="title" class="field" required minlength="3" maxlength="200" placeholder="مثال: مراجعة محاضرات البرمجة"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label>يبدأ</label><input type="datetime-local" name="start_at" class="field" required></div>
          <div><label>ينتهي (اختياري)</label><input type="datetime-local" name="end_at" class="field"></div>
        </div>
        <div><label>وصف (اختياري)</label><textarea name="description" class="field" rows="2" maxlength="5000"></textarea></div>
        <button class="btn btn-primary">إضافة الحدث</button>
      </form>
    </div>

    {{-- إضافة حدث لشعبة (الدكتور فقط) --}}
    @if(auth()->user()->hasRole('instructor') && $mySections->count())
    <div class="card p-5">
      <h2 class="font-extrabold text-sm dark:text-white mb-1 flex items-center gap-2"><i data-lucide="megaphone" class="w-4 h-4 text-violet-600"></i> إضافة حدث لشعبة</h2>
      <p class="text-[11px] text-slate-400 mb-4">يظهر لكل طلاب الشعبة في تقويمهم</p>
      <form method="POST" action="{{ route('calendar.section.store') }}" class="space-y-3">
        @csrf
        <div class="grid grid-cols-2 gap-3">
          <div><label>الشعبة</label><select name="section_id" class="field" required>
            @foreach($mySections as $s)<option value="{{ $s->id }}" {{ $preselectedSection && $preselectedSection->id === $s->id ? 'selected' : '' }}>{{ $s->displayName() }}</option>@endforeach
          </select></div>
          <div><label>نوع الحدث</label><select name="type" class="field" required>
            <option value="announcement">إعلان</option>
            <option value="lecture">محاضرة</option>
          </select></div>
        </div>
        <div><label>عنوان الحدث</label><input name="title" class="field" required minlength="3" maxlength="200" placeholder="مثال: جلسة مراجعة قبل الاختبار"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label>يبدأ</label><input type="datetime-local" name="start_at" class="field" required></div>
          <div><label>ينتهي (اختياري)</label><input type="datetime-local" name="end_at" class="field"></div>
        </div>
        <div><label>وصف (اختياري)</label><textarea name="description" class="field" rows="2" maxlength="5000"></textarea></div>
        <button class="btn btn-primary">إضافة حدث الشعبة</button>
      </form>
    </div>
    @endif
  </div>
</div>
@endsection

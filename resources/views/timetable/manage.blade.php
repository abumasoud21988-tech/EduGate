@extends('layouts.app')
@section('title', 'إدارة الجدول الأسبوعي')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="font-black text-xl dark:text-white flex items-center gap-2"><i data-lucide="calendar-days" class="w-5 h-5 text-brand-600"></i> إدارة الجدول الأسبوعي</h1>
    <p class="text-[11px] text-slate-400 mt-1">{{ $section->course->name }} — شعبة {{ $section->section_number }} • {{ $section->semester->name }} • الدكتور: {{ $section->instructor?->name ?? '—' }}</p>
  </div>
  <div class="flex gap-2">
    <a class="btn btn-sm btn-light" href="{{ route('timetable.index', ['section' => $section->id]) }}">عرض الجدول</a>
    <a class="btn btn-sm btn-light" href="{{ route('sections.show', $section) }}">صفحة الشعبة</a>
  </div>
</div>

{{-- تحذير تعارض الدكتور مع شعبة أخرى (لا يمنع الحفظ) --}}
@if(session('timetable_warning'))
<div class="card p-4 mb-5 border-amber-200 dark:border-amber-900 bg-amber-50/60 dark:bg-amber-950/30">
  <p class="text-xs font-bold text-amber-700 dark:text-amber-300 flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4"></i> {{ session('timetable_warning') }}</p>
</div>
@endif

{{-- نموذج إضافة / تعديل حصة --}}
<div class="card p-5 mb-6">
  <h2 class="font-extrabold text-sm dark:text-white mb-4">{{ isset($slot) ? 'تعديل الحصة' : 'إضافة حصة جديدة' }}</h2>
  <form method="POST" action="{{ isset($slot) ? route('instructor.timetable.update', [$section, $slot]) : route('instructor.timetable.store', $section) }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @csrf
    @if(isset($slot)) @method('PUT') @endif
    <div>
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">اليوم</label>
      <select name="day_of_week" class="field mt-1" required>
        @foreach(\App\Models\TimetableSlot::DAYS as $i => $dayName)
          <option value="{{ $i }}" {{ (int) old('day_of_week', $slot->day_of_week ?? -1) === $i ? 'selected' : '' }}>{{ $dayName }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">وقت البداية</label>
      <input type="time" name="start_time" class="field mt-1" value="{{ old('start_time', isset($slot) ? mb_substr($slot->start_time, 0, 5) : '10:00') }}" required>
    </div>
    <div>
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">وقت النهاية</label>
      <input type="time" name="end_time" class="field mt-1" value="{{ old('end_time', isset($slot) ? mb_substr($slot->end_time, 0, 5) : '12:00') }}" required>
    </div>
    <div>
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">القاعة (اختياري)</label>
      <input type="text" name="room" class="field mt-1" placeholder="مثال: قاعة 301" value="{{ old('room', $slot->room ?? '') }}">
    </div>
    <div>
      <label class="text-xs font-bold text-slate-500 dark:text-slate-400">عنوان الحصة (اختياري — افتراضياً اسم المساق)</label>
      <input type="text" name="title" class="field mt-1" placeholder="{{ $section->course->name }}" value="{{ old('title', $slot->title ?? '') }}">
    </div>
    <div class="flex items-end gap-2">
      <button class="btn btn-primary">{{ isset($slot) ? 'حفظ التعديلات' : 'إضافة الحصة' }}</button>
      @if(isset($slot))<a class="btn btn-light" href="{{ route('instructor.timetable.show', $section) }}">إلغاء التعديل</a>@endif
    </div>
  </form>
  <p class="text-[11px] text-slate-400 mt-3">لا يمكن إضافة حصتين متداخلتين لنفس الشعبة في نفس اليوم. إذا كان لديك حصة متداخلة في شعبة أخرى بنفس اليوم والوقت، سيظهر تنبيه دون منع الحفظ.</p>
</div>

{{-- قائمة الحصص الحالية --}}
<div class="card p-5 mb-6">
  <h2 class="font-extrabold text-sm dark:text-white mb-3">حصص هذه الشعبة ({{ $slots->count() }})</h2>
  @if($slots->isEmpty())
    <p class="text-xs text-slate-400">لا توجد حصص بعد — أضف أول حصة من النموذج أعلاه.</p>
  @else
  <div class="overflow-x-auto">
    <table class="w-full text-xs">
      <thead><tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800">
        <th class="text-right py-2 px-2">اليوم</th><th class="text-right py-2 px-2">الوقت</th><th class="text-right py-2 px-2">القاعة</th><th class="text-right py-2 px-2">العنوان</th><th class="text-right py-2 px-2">إجراءات</th>
      </tr></thead>
      <tbody>
        @foreach($slots as $s)
        <tr class="border-b border-slate-50 dark:border-slate-800/60">
          <td class="py-2 px-2 font-bold dark:text-white">{{ $s->dayName() }}</td>
          <td class="py-2 px-2 dark:text-slate-300">{{ $s->timeRange() }}</td>
          <td class="py-2 px-2 dark:text-slate-300">{{ $s->room ?? '—' }}</td>
          <td class="py-2 px-2 dark:text-slate-300">{{ $s->displayTitle() }}</td>
          <td class="py-2 px-2">
            <div class="flex gap-2">
              <a class="btn btn-sm btn-light" href="{{ route('instructor.timetable.edit', [$section, $s]) }}">تعديل</a>
              <form method="POST" action="{{ route('instructor.timetable.destroy', [$section, $s]) }}" onsubmit="return confirm('حذف هذه الحصة من الجدول؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

{{-- معاينة الشبكة --}}
@if($grid['totalSlots'] > 0)
  <h2 class="font-extrabold text-sm dark:text-white mb-3">معاينة شبكة الشعبة</h2>
  @include('timetable._grid', ['grid' => $grid])
@endif
@endsection

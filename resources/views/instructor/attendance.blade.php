@extends('layouts.app')
@section('title', 'تسجيل الحضور')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">الحضور والغياب: {{ $section->course->name }} — شعبة {{ $section->section_number }}</h2><p class="text-xs text-slate-400 mt-1">سجّل حضور الطلاب لكل محاضرة، أو لجلسة بتاريخ محدد بدون محاضرة</p></div>
  <a class="btn btn-light" href="{{ route('instructor.sections.show', $section) }}">عودة للشعبة</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
  <div class="card p-5"><p class="text-xs text-slate-400">الجلسات المنعقدة</p><b class="text-3xl block mt-2 dark:text-white">{{ $stats['sessionsCount'] }}</b></div>
  <div class="card p-5"><p class="text-xs text-slate-400">متوسط الحضور في الشعبة</p><b class="text-3xl block mt-2 dark:text-white">{{ $stats['average'] !== null ? $stats['average'].'%' : '—' }}</b></div>
  <div class="card p-5"><p class="text-xs text-slate-400">عدد الطلاب المسجلين</p><b class="text-3xl block mt-2 dark:text-white">{{ $section->enrollments->count() }}</b></div>
</div>

{{-- اختيار الجلسة --}}
<div class="card p-5 mb-6">
  <form method="GET" action="{{ route('instructor.attendance.show', $section) }}" class="flex gap-3 flex-wrap items-end">
    <div class="flex-1 min-w-[240px]"><label>المحاضرة</label>
      <select name="lecture_id" class="field">
        <option value="">— جلسة بدون محاضرة (بتاريخ محدد) —</option>
        @foreach($lectures as $l)<option value="{{ $l->id }}" @selected($lecture?->id === $l->id)>{{ $l->title }} — الأسبوع {{ $l->week_number ?? '—' }}</option>@endforeach
      </select>
    </div>
    <div><label>التاريخ</label><input type="date" name="date" class="field" value="{{ $date }}"></div>
    <button class="btn btn-primary">عرض الجلسة</button>
  </form>
</div>

@if($section->enrollments->count())
<form method="POST" action="{{ route('instructor.attendance.store', $section) }}">
  @csrf
  <input type="hidden" name="lecture_id" value="{{ $lecture?->id }}">
  <input type="hidden" name="date" value="{{ $date }}">
  <div class="card table-wrap mb-4"><table><thead><tr><th>الطالب</th><th>الرقم الجامعي</th><th>حاضر</th><th>غائب</th><th>متأخر</th><th>معذور</th><th>نسبته</th></tr></thead>
  <tbody>
  @foreach($section->enrollments as $en)
    @php $st = $en->student; $current = $existing[$st->id] ?? 'present'; $pct = $stats['students'][$st->id]['percentage'] ?? null; @endphp
    <tr>
      <td>{{ $st->name }}</td><td>{{ $st->university_id }}</td>
      @foreach(['present' => 'حاضر', 'absent' => 'غائب', 'late' => 'متأخر', 'excused' => 'معذور'] as $val => $lbl)
      <td><label class="flex items-center gap-1 text-xs cursor-pointer"><input type="radio" name="status[{{ $st->id }}]" value="{{ $val }}" @checked($current === $val)> {{ $lbl }}</label></td>
      @endforeach
      <td>{{ $pct !== null ? $pct.'%' : '—' }}</td>
    </tr>
  @endforeach
  </tbody></table></div>
  <button class="btn btn-primary btn-lg">حفظ الحضور</button>
</form>
<p class="text-[11px] text-slate-400 mt-4 leading-6">قاعدة نسبة الحضور: الحاضر والمتأخر يُحتسبان حضوراً، والغائب لا يُحتسب، والمعذور يُستثنى من المقام (لا يدخل في عدد الجلسات).</p>
@else
<div class="card p-5"><p class="text-xs text-slate-400">لا يوجد طلاب مسجلون في هذه الشعبة بعد.</p></div>
@endif

{{-- سجل الجلسات السابقة --}}
@if(count($sessionHistory))
<div class="card p-5 mt-6">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">سجل الجلسات السابقة</h3>
  <div class="card table-wrap"><table><thead><tr><th>الجلسة</th><th>التاريخ</th><th>حاضر</th><th>غائب</th><th>متأخر</th><th>معذور</th><th></th></tr></thead>
  <tbody>
  @foreach($sessionHistory as $h)
  <tr>
    <td>{{ $h['label'] }}</td><td>{{ $h['date'] }}</td>
    <td>{{ $h['counts']['present'] ?? 0 }}</td><td>{{ $h['counts']['absent'] ?? 0 }}</td><td>{{ $h['counts']['late'] ?? 0 }}</td><td>{{ $h['counts']['excused'] ?? 0 }}</td>
    <td>
      @if($h['lecture_id'])
      <a class="btn btn-sm btn-light" href="{{ route('instructor.attendance.show', [$section, 'lecture_id' => $h['lecture_id']]) }}">تعديل</a>
      @else
      <a class="btn btn-sm btn-light" href="{{ route('instructor.attendance.show', [$section, 'date' => $h['date']]) }}">تعديل</a>
      @endif
    </td>
  </tr>
  @endforeach
  </tbody></table></div>
</div>
@endif
@endsection

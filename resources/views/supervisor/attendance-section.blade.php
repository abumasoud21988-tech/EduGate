@extends('layouts.app')
@section('title', 'تفاصيل الحضور')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">حضور: {{ $section->course->name }} — شعبة {{ $section->section_number }}</h2><p class="text-xs text-slate-400 mt-1">{{ $section->semester->name }} — الدكتور: {{ $section->instructor?->name ?? '—' }}</p></div>
  <a class="btn btn-light" href="{{ route('supervisor.attendance') }}">عودة للحضور</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
  <div class="card p-5"><p class="text-xs text-slate-400">الجلسات المنعقدة</p><b class="text-3xl block mt-2 dark:text-white">{{ $data['sessionsCount'] }}</b></div>
  <div class="card p-5"><p class="text-xs text-slate-400">متوسط الحضور في الشعبة</p><b class="text-3xl block mt-2 dark:text-white">{{ $data['average'] !== null ? $data['average'].'%' : '—' }}</b></div>
  <div class="card p-5"><p class="text-xs text-slate-400">عدد الطلاب المسجلين</p><b class="text-3xl block mt-2 dark:text-white">{{ $section->enrollments->count() }}</b></div>
</div>

<div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>الرقم الجامعي</th><th>الجلسات</th><th>حاضر</th><th>متأخر</th><th>غائب</th><th>معذور</th><th>نسبة الحضور</th></tr></thead>
<tbody>
@forelse($section->enrollments as $en)
  @php $st = $data['students'][$en->student_id] ?? ['sessions' => $data['sessionsCount'], 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'percentage' => null]; @endphp
  <tr>
    <td>{{ $en->student->name }}</td><td>{{ $en->student->university_id }}</td>
    <td>{{ $st['sessions'] }}</td><td>{{ $st['present'] }}</td><td>{{ $st['late'] }}</td><td>{{ $st['absent'] }}</td><td>{{ $st['excused'] }}</td>
    <td><b class="{{ $st['percentage'] !== null && $st['percentage'] >= 75 ? 'text-tealx-600' : ($st['percentage'] !== null ? 'text-rose-600' : '') }}">{{ $st['percentage'] !== null ? $st['percentage'].'%' : '—' }}</b></td>
  </tr>
@empty
  <tr><td colspan="8">لا يوجد طلاب مسجلون في هذه الشعبة بعد.</td></tr>
@endforelse
</tbody></table></div>
<p class="text-[11px] text-slate-400 mt-4 leading-6">قاعدة النسبة: الحاضر والمتأخر يُحتسبان حضوراً، والغائب لا يُحتسب، والمعذور يُستثنى من المقام.</p>
@endsection

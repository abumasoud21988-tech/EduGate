@extends('layouts.app')
@section('title', 'الحضور والغياب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">الحضور والغياب في كليتك</h2><p class="text-xs text-slate-400 mt-1">الجلسات المنعقدة ومتوسط الحضور لكل شعبة في نطاق إشرافك</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>المساق</th><th>الشعبة</th><th>الدكتور</th><th>الطلاب</th><th>الجلسات المنعقدة</th><th>متوسط الحضور</th><th></th></tr></thead>
<tbody>
@forelse($sections as $s)
  @php $st = $stats[$s->id] ?? ['sessions' => 0, 'average' => null]; @endphp
  <tr>
    <td>{{ $s->course->name }}</td><td>{{ $s->section_number }}</td><td>{{ $s->instructor?->name ?? '—' }}</td><td>{{ $s->enrollments_count }}</td><td>{{ $st['sessions'] }}</td>
    <td>{{ $st['average'] !== null ? $st['average'].'%' : '—' }}</td>
    <td><a class="btn btn-sm btn-light" href="{{ route('supervisor.attendance.section', $s) }}">التفاصيل</a></td>
  </tr>
@empty
  <tr><td colspan="7">لا توجد شعب في نطاق إشرافك بعد.</td></tr>
@endforelse
</tbody></table></div>
<p class="text-[11px] text-slate-400 mt-4 leading-6">قاعدة النسبة: الحاضر والمتأخر يُحتسبان حضوراً، والغائب لا يُحتسب، والمعذور يُستثنى من المقام.</p>
@endsection

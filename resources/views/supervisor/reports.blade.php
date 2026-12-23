@extends('layouts.app')
@section('title', 'تقارير المتابعة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تقارير المتابعة</h2><p class="text-xs text-slate-400 mt-1">مؤشرات متابعة الأداء الأكاديمي ونشاط المنصة</p></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
  <div class="card p-5"><p class="text-xs text-slate-400">عدد محاولات الاختبارات</p><b class="text-3xl block mt-2 dark:text-white">{{ $attemptsCount }}</b></div>
  <div class="card p-5"><p class="text-xs text-slate-400">متوسط العلامات في المحاولات المصححة</p><b class="text-3xl block mt-2 dark:text-white">{{ $avgScores ? round($avgScores, 2) : '—' }}</b></div>
</div>
<div class="card table-wrap"><table><thead><tr><th>المساق</th><th>الدكتور</th><th>عدد الطلاب المسجلين</th></tr></thead>
<tbody>@foreach($sections as $s)<tr><td>{{ $s->course->name }} — شعبة {{ $s->section_number }}</td><td>{{ $s->instructor?->name ?? '—' }}</td><td>{{ $s->enrollments_count }}</td></tr>@endforeach</tbody></table></div>
@endsection

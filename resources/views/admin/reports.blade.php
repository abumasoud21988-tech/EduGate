@extends('layouts.app')
@section('title', 'التقارير')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تقارير المنصة</h2><p class="text-xs text-slate-400 mt-1">مؤشرات متابعة الأداء الأكاديمي ونشاط المنصة</p></div></div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">المعدلات والتقديرات حسب الكلية</h3>
<div class="card p-5 mb-6">
  <div class="card table-wrap"><table><thead><tr><th>الكلية</th><th>الشعب</th><th>طلاب لهم درجات</th><th>متوسط المجموع الموزون</th><th>متوسط GPA</th></tr></thead>
  <tbody>
  @foreach($gpaOverview as $g)
    <tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $g['college']->name }}</td><td>{{ $g['sectionsCount'] }}</td><td>{{ $g['studentsWithGrades'] }}</td><td>{{ $g['average'] !== null ? $g['average'].'%' : '—' }}</td><td>{{ $g['averageGpa'] !== null ? number_format($g['averageGpa'], 2) : '—' }}</td></tr>
  @endforeach
  </tbody></table></div>
</div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">كشوف العلامات — المعدل التراكمي لكل طالب</h3>
<div class="card p-5 mb-6">
  <div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>الرقم الجامعي</th><th>القسم</th><th>مساقات مُصحَّحة</th><th>الساعات المكتسبة</th><th>المعدل التراكمي</th><th></th></tr></thead>
  <tbody>
  @forelse($transcriptOverview as $t)
    <tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $t['user']->name }}</td><td>{{ $t['user']->university_id }}</td><td>{{ $t['user']->department?->name ?? '—' }}</td><td>{{ $t['gradedSections'] }}</td><td>{{ $t['credits'] }}</td><td class="font-bold">{{ $t['gpa'] !== null ? number_format($t['gpa'], 2) : '—' }}</td><td><a href="{{ route('admin.students.transcript', $t['user']) }}" class="btn btn-light btn-sm">عرض الكشف</a></td></tr>
  @empty
    <tr><td colspan="7">لا توجد درجات مصححة بعد.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">الكليات والأقسام</h3>
<div class="card p-5 mb-6">
  <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@foreach($byCollege as $c)<li class="flex justify-between"><span>{{ $c->name }}</span><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">{{ $c->departments_count }} قسماً</span></li>@endforeach</ul>
</div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">الشعب والتسجيل</h3>
<div class="card table-wrap"><table><thead><tr><th>المساق</th><th>الشعبة</th><th>الدكتور</th><th>الطلاب</th><th>الجلسات المنعقدة</th><th>متوسط الحضور</th></tr></thead>
<tbody>@foreach($sections as $s)<tr><td>{{ $s->course->name }}</td><td>{{ $s->section_number }}</td><td>{{ $s->instructor?->name ?? '—' }}</td><td>{{ $s->enrollments_count }}</td><td>{{ ($attendanceStats[$s->id] ?? ['sessions' => 0])['sessions'] }}</td><td>{{ ($attendanceStats[$s->id] ?? ['average' => null])['average'] !== null ? $attendanceStats[$s->id]['average'].'%' : '—' }}</td></tr>@endforeach</tbody></table></div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

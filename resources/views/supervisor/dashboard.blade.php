@extends('layouts.app')
@section('title', 'لوحة المشرف الأكاديمي')
@section('content')
<div class="rounded-3xl bg-gradient-to-l from-brand-900 via-brand-800 to-brand-700 p-6 md:p-8 text-white relative overflow-hidden mb-7">
  <div class="absolute -left-10 -top-20 w-64 h-64 rounded-full border-[35px] border-white/5"></div><div class="absolute left-36 -bottom-24 w-56 h-56 rounded-full bg-tealx-500/10"></div>
  <div class="relative max-w-2xl">
    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] text-blue-100 mb-4"><span class="w-1.5 h-1.5 bg-tealx-500 rounded-full"></span> لوحة الإشراف الأكاديمي</div>
    <h1 class="text-2xl md:text-3xl font-black leading-relaxed">تابع جودة العملية <span class="text-tealx-500">التعليمية</span></h1>
    <p class="text-xs md:text-sm text-blue-100/75 mt-2 leading-7">راقب المساقات وأداء المستخدمين واطلع على التقارير.</p>
    <div class="flex flex-wrap gap-2 mt-5"><a href="{{ route('supervisor.reports') }}" class="btn bg-tealx-500 hover:bg-tealx-600 text-white">تقارير المتابعة <i data-lucide="arrow-left" class="w-4 h-4"></i></a></div>
  </div>
</div>

@include('partials.active-semester')

<div class="flex items-center justify-between mb-4"><div><h2 class="font-extrabold text-base dark:text-white">نظرة عامة</h2><p class="text-[11px] text-slate-400 mt-1">ملخص الشعب والمستخدمين والمحاضرات</p></div></div>
<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 md:gap-5 mb-7">
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-brand-950 text-brand-600 flex items-center justify-center"><i data-lucide="layers"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $sectionsCount }}</div><div class="text-[11px] text-slate-400 mt-1">شعبة</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-950 text-violet-600 flex items-center justify-center"><i data-lucide="presentation"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $instructorsCount }}</div><div class="text-[11px] text-slate-400 mt-1">دكتور</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-tealx-50 dark:bg-tealx-950 text-tealx-600 flex items-center justify-center"><i data-lucide="users"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $studentsCount }}</div><div class="text-[11px] text-slate-400 mt-1">طالب</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-600 flex items-center justify-center"><i data-lucide="video"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $lecturesCount }}</div><div class="text-[11px] text-slate-400 mt-1">محاضرة</div></div>
</div>

@include('partials.upcoming-card')
<div class="card table-wrap"><table><thead><tr><th>المساق</th><th>الشعبة</th><th>الدكتور</th><th>الطلاب</th><th>محاضرات</th><th>واجبات</th><th>اختبارات</th></tr></thead>
<tbody>@foreach($sections as $s)<tr><td>{{ $s->course->name }}</td><td>{{ $s->section_number }}</td><td>{{ $s->instructor?->name ?? '—' }}</td><td>{{ $s->enrollments_count }}</td><td>{{ $s->lectures_count }}</td><td>{{ $s->assignments_count }}</td><td>{{ $s->exams_count }}</td></tr>@endforeach</tbody></table></div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

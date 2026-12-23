@extends('layouts.app')
@section('title', 'علامات الكلية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">علامات الكلية</h2><p class="text-xs text-slate-400 mt-1">نتائج اختبارات وواجبات طلاب نطاق إشرافك</p></div></div>

{{-- نظرة سجل الدرجات لكل شعبة --}}
<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="clipboard-check" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">سجل الدرجات حسب الشعبة</h3></div>
  <div class="card table-wrap"><table><thead><tr><th>الشعبة</th><th>الدكتور</th><th>الطلاب</th><th>متوسط الشعبة</th><th>الأعلى</th><th>الأدنى</th><th></th></tr></thead>
  <tbody>
  @forelse($gradebookOverview as $ov)
    <tr>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $ov['section']->course->name }} — شعبة {{ $ov['section']->section_number }}</td>
      <td>{{ $ov['section']->instructor?->name ?? '—' }}</td>
      <td>{{ $ov['gradedCount'] }} / {{ $ov['studentsCount'] }}</td>
      <td>{{ $ov['average'] !== null ? $ov['average'].'%' : '—' }}{{ ! $ov['weightsValid'] ? ' (الأوزان غير مكتملة)' : '' }}</td>
      <td>{{ $ov['top'] ? $ov['top']['user']->name.' ('.$ov['top']['weighted'].'%)' : '—' }}</td>
      <td>{{ $ov['lowest'] ? $ov['lowest']['user']->name.' ('.$ov['lowest']['weighted'].'%)' : '—' }}</td>
      <td><a class="btn btn-sm btn-light" href="{{ route('supervisor.gradebook.section', $ov['section']) }}">سجل الدرجات</a></td>
    </tr>
  @empty
    <tr><td colspan="7">لا توجد شعب ضمن نطاقك.</td></tr>
  @endforelse
  </tbody></table></div>
</div>

<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="file-check-2" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">نتائج الاختبارات</h3></div>
  <div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>الاختبار</th><th>الشعبة</th><th>العلامة</th><th>الحالة</th><th>تاريخ التسليم</th></tr></thead>
  <tbody>@forelse($attempts as $a)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $a->student->name }}</td><td>{{ $a->exam->title }}</td><td>{{ $a->exam->section->course->name }} — شعبة {{ $a->exam->section->section_number }}</td><td>{{ $a->score ?? '—' }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $a->status_label }}</span></td><td>{{ $a->submitted_at ?? '—' }}</td></tr>@empty<tr><td colspan="6">لا توجد محاولات اختبار ضمن نطاقك.</td></tr>@endforelse</tbody></table></div>
  <div class="mt-4">{{ $attempts->appends(['submissions_page' => request('submissions_page')])->links() }}</div>
</div>

<div class="card p-5">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="clipboard-list" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">تسليمات الواجبات</h3></div>
  <div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>الواجب</th><th>الشعبة</th><th>العلامة</th><th>الحالة</th><th>تاريخ التسليم</th></tr></thead>
  <tbody>@forelse($submissions as $s)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $s->student->name }}</td><td>{{ $s->assignment->title }}</td><td>{{ $s->assignment->section->course->name }} — شعبة {{ $s->assignment->section->section_number }}</td><td>{{ $s->score ?? '—' }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $s->status_label }}</span></td><td>{{ $s->submitted_at ?? '—' }}</td></tr>@empty<tr><td colspan="6">لا توجد تسليمات واجبات ضمن نطاقك.</td></tr>@endforelse</tbody></table></div>
  <div class="mt-4">{{ $submissions->appends(['attempts_page' => request('attempts_page')])->links() }}</div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'المحاضرات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">محاضرات: {{ $section->course->name }} — شعبة {{ $section->section_number }}</h2><p class="text-xs text-slate-400 mt-1">تنظيم المحتوى التعليمي والفيديوهات والمرفقات</p></div><div class="flex gap-2"><a class="btn btn-light" href="{{ route('instructor.lectures.archive', $section) }}"><i data-lucide="archive" class="w-4 h-4"></i> الأرشيف</a><a class="btn btn-primary" href="{{ route('instructor.lectures.create', $section) }}"><i data-lucide="plus" class="w-4 h-4"></i> إضافة محاضرة</a></div></div>
@php
  $weeks = $lectures->pluck('week_number')->filter(fn ($w) => ! is_null($w))->unique()->sort()->values();
  $hasUnassigned = $lectures->whereNull('week_number')->isNotEmpty();
@endphp
@foreach($weeks as $w)
<div class="card p-5 mb-5">
  <div class="flex items-center gap-2 mb-3"><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">الأسبوع {{ $w }}</span></div>
  <div class="card table-wrap"><table><thead><tr><th>العنوان</th><th>الترتيب</th><th>الحالة</th><th>تاريخ النشر</th><th>إجراءات</th></tr></thead>
  <tbody>@forelse($lectures->where('week_number', $w) as $l)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $l->title }}</td><td>{{ $l->order }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $l->status_label }}</span></td><td>{{ $l->published_at }}</td><td><div class="flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('instructor.lectures.edit', [$section, $l]) }}">تعديل</a><form method="POST" action="{{ route('instructor.lectures.destroy', [$section, $l]) }}" onsubmit="return confirm('حذف المحاضرة؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></div></td></tr>@empty<tr><td colspan="5">لا توجد محاضرات.</td></tr>@endforelse</tbody></table></div>
</div>
@endforeach
@if($hasUnassigned)
<div class="card p-5 mb-5">
  <div class="flex items-center gap-2 mb-3"><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">بدون أسبوع</span></div>
  <div class="card table-wrap"><table><thead><tr><th>العنوان</th><th>الترتيب</th><th>الحالة</th><th>تاريخ النشر</th><th>إجراءات</th></tr></thead>
  <tbody>@forelse($lectures->whereNull('week_number') as $l)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $l->title }}</td><td>{{ $l->order }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $l->status_label }}</span></td><td>{{ $l->published_at }}</td><td><div class="flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('instructor.lectures.edit', [$section, $l]) }}">تعديل</a><form method="POST" action="{{ route('instructor.lectures.destroy', [$section, $l]) }}" onsubmit="return confirm('حذف المحاضرة؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></div></td></tr>@empty<tr><td colspan="5">لا توجد محاضرات.</td></tr>@endforelse</tbody></table></div>
</div>
@endif
@if($weeks->isEmpty() && ! $hasUnassigned)
<div class="card p-5"><p class="text-xs text-slate-400">لا توجد محاضرات.</p></div>
@endif
<div class="mt-4">{{ $lectures->links() }}</div>
@endsection

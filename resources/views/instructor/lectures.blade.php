@extends('layouts.app')
@section('title', 'محاضراتي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">محاضراتي</h2><p class="text-xs text-slate-400 mt-1">كل محاضراتك عبر شعبك الدراسية مرتبة حسب الأسبوع</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>المحاضرة</th><th>الشعبة</th><th>الأسبوع</th><th>الحالة</th><th>تاريخ النشر</th><th></th></tr></thead>
<tbody>@forelse($lectures as $l)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $l->title }}</td><td>{{ $l->section->course->name }} — شعبة {{ $l->section->section_number }}</td><td>{{ $l->week_number ? 'الأسبوع '.$l->week_number : '—' }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $l->status_label }}</span></td><td>{{ $l->published_at }}</td><td><a class="btn btn-sm btn-light" href="{{ route('instructor.lectures.index', $l->section) }}">محاضرات الشعبة</a></td></tr>@empty<tr><td colspan="6">لا توجد محاضرات بعد.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $lectures->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'محاولات الاختبار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">محاولات: {{ $exam->title }}</h2><p class="text-xs text-slate-400 mt-1">محاولات الطلاب لهذا الاختبار</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>بدأ في</th><th>سُلّم في</th><th>العلامة</th><th>الحالة</th><th></th></tr></thead>
<tbody>@forelse($exam->attempts as $at)<tr><td>{{ $at->student->name }}</td><td>{{ $at->started_at }}</td><td>{{ $at->submitted_at ?? '—' }}</td><td>{{ $at->score ?? '—' }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $at->status_label }}</span></td><td><a class="btn btn-sm btn-light" href="{{ route('instructor.exams.attempts.show', $at) }}">تصحيح</a></td></tr>@empty<tr><td colspan="6">لا توجد محاولات بعد.</td></tr>@endforelse</tbody></table></div>
<p class="text-[11px] text-slate-400 mt-4 leading-6">تصحيح الأسئلة المقالية يتم من صفحة المحاولة الفردية (زر "تصحيح")، ويُحفظ مجموع الدرجات تلقائياً عند الحفظ.</p>
@endsection

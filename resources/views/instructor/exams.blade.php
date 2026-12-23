@extends('layouts.app')
@section('title', 'اختباراتي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">اختباراتي</h2><p class="text-xs text-slate-400 mt-1">كل اختباراتك عبر شعبك الدراسية مرتبة حسب الأسبوع</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>الاختبار</th><th>الشعبة</th><th>الأسبوع</th><th>يبدأ</th><th>ينتهي</th><th>الأسئلة</th><th>المحاولات</th><th></th></tr></thead>
<tbody>@forelse($exams as $e)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $e->title }}</td><td>{{ $e->section->course->name }} — شعبة {{ $e->section->section_number }}</td><td>{{ $e->week_number ? 'الأسبوع '.$e->week_number : '—' }}</td><td>{{ $e->start_at }}</td><td>{{ $e->end_at }}</td><td>{{ $e->questions_count }}</td><td>{{ $e->attempts_count }}</td><td><a class="btn btn-sm btn-light" href="{{ route('instructor.exams.attempts', [$e->section, $e]) }}">المحاولات</a></td></tr>@empty<tr><td colspan="8">لا توجد اختبارات بعد.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $exams->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'واجباتي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">واجباتي</h2><p class="text-xs text-slate-400 mt-1">كل واجباتك عبر شعبك الدراسية مع عدد التسليمات غير المصححة</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>الواجب</th><th>الشعبة</th><th>الأسبوع</th><th>موعد التسليم</th><th>التسليمات</th><th>غير مصححة</th><th></th></tr></thead>
<tbody>@forelse($assignments as $a)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $a->title }}</td><td>{{ $a->section->course->name }} — شعبة {{ $a->section->section_number }}</td><td>{{ $a->week_number ? 'الأسبوع '.$a->week_number : '—' }}</td><td>{{ $a->due_at }}</td><td>{{ $a->submissions_count }}</td><td>@if($a->ungraded_count)<span class="tag bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300">{{ $a->ungraded_count }}</span>@else — @endif</td><td><a class="btn btn-sm btn-light" href="{{ route('assignments.show', [$a->section, $a]) }}">عرض وتصحيح</a></td></tr>@empty<tr><td colspan="7">لا توجد واجبات بعد.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $assignments->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'الشعب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">الشعب الدراسية</h2><p class="text-xs text-slate-400 mt-1">إدارة الشعب المطروحة في الفصول الأكاديمية</p></div><a class="btn btn-primary" href="{{ route('admin.sections.create') }}"><i data-lucide="plus" class="w-4 h-4"></i> إنشاء شعبة</a></div>
<div class="card table-wrap"><table><thead><tr><th>المساق</th><th>الشعبة</th><th>الفصل</th><th>الدكتور</th><th>الطلاب</th><th>الحالة</th><th>إجراءات</th></tr></thead>
<tbody>@foreach($sections as $s)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $s->course->name }}</td><td>{{ $s->section_number }}</td><td>{{ $s->semester->name }}</td><td>{{ $s->instructor?->name ?? '—' }}</td><td>{{ $s->enrollments_count }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $s->status_label }}</span></td><td><div class="flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('admin.sections.edit', $s) }}">تعديل</a> <form method="POST" action="{{ route('admin.sections.destroy', $s) }}" class="inline-flex" onsubmit="return confirm('حذف الشعبة؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></div></td></tr>@endforeach</tbody></table></div>
<div class="mt-4">{{ $sections->links() }}</div>
@endsection

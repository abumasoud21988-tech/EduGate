@extends('layouts.app')
@section('title', 'طلاب الكلية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">طلاب الكلية</h2><p class="text-xs text-slate-400 mt-1">الطلاب ضمن نطاق إشرافك</p></div>
<form method="GET" class="flex gap-2"><input type="text" name="q" value="{{ request('q') }}" placeholder="ابحث بالاسم أو الرقم الجامعي…" class="field !w-64"><button class="btn btn-primary btn-sm">بحث</button></form></div>
<div class="card table-wrap"><table><thead><tr><th>الاسم</th><th>الرقم الجامعي</th><th>البريد</th><th>القسم</th><th>الشعب المسجل فيها</th><th>الحالة</th><th>كشف العلامات</th></tr></thead>
<tbody>@forelse($students as $st)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $st->name }}</td><td>{{ $st->university_id }}</td><td>{{ $st->email }}</td><td>{{ $st->department?->name ?? '—' }}</td><td>{{ $st->enrollments_count }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $st->status_label }}</span></td><td><a href="{{ route('supervisor.students.transcript', $st) }}" class="btn btn-light btn-sm">عرض الكشف</a></td></tr>@empty<tr><td colspan="7">لا يوجد طلاب ضمن نطاق إشرافك.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $students->links() }}</div>
@endsection

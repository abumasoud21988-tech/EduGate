@extends('layouts.app')
@section('title', 'البرامج')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">البرامج</h2><p class="text-xs text-slate-400 mt-1">إدارة البرامج الدراسية</p></div><a class="btn btn-primary" href="{{ route('admin.programs.create') }}"><i data-lucide="plus" class="w-4 h-4"></i> إضافة برنامج</a></div>
<div class="card table-wrap"><table><thead><tr><th>الاسم</th><th>الرمز</th><th>القسم</th><th>الحالة</th><th>إجراءات</th></tr></thead>
<tbody>@foreach($programs as $p)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $p->name }}</td><td>{{ $p->code }}</td><td>{{ $p->department->name }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $p->status_label }}</span></td><td><div class="flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('admin.programs.edit', $p) }}">تعديل</a> <form method="POST" action="{{ route('admin.programs.destroy', $p) }}" class="inline-flex" onsubmit="return confirm('حذف البرنامج؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></div></td></tr>@endforeach</tbody></table></div>
<div class="mt-4">{{ $programs->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'الأقسام')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">الأقسام</h2><p class="text-xs text-slate-400 mt-1">إدارة الأقسام الأكاديمية</p></div><a class="btn btn-primary" href="{{ route('admin.departments.create') }}"><i data-lucide="plus" class="w-4 h-4"></i> إضافة قسم</a></div>
<div class="card table-wrap"><table><thead><tr><th>الاسم</th><th>الرمز</th><th>الكلية</th><th>الحالة</th><th>إجراءات</th></tr></thead>
<tbody>@foreach($departments as $d)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $d->name }}</td><td>{{ $d->code }}</td><td>{{ $d->college->name }}</td><td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $d->status_label }}</span></td><td><div class="flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('admin.departments.edit', $d) }}">تعديل</a> <form method="POST" action="{{ route('admin.departments.destroy', $d) }}" class="inline-flex" onsubmit="return confirm('حذف القسم؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></div></td></tr>@endforeach</tbody></table></div>
<div class="mt-4">{{ $departments->links() }}</div>
@endsection

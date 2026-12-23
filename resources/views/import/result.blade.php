@extends('layouts.app')
@section('title', 'نتيجة الاستيراد')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">نتيجة الاستيراد</h2><p class="text-xs text-slate-400 mt-1">الملف: {{ $fileName }} — الشعبة: {{ $section->displayName() }}</p></div><a class="btn btn-light" href="{{ route('import.create') }}">استيراد ملف آخر</a></div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
  <div class="card p-4 text-center"><div class="text-xl font-black text-green-700 dark:text-green-300">{{ $summary['created'] }}</div><div class="text-[11px] text-slate-400 mt-1">طلاب جدد أُنشئوا وسُجّلوا</div></div>
  <div class="card p-4 text-center"><div class="text-xl font-black text-sky-700 dark:text-sky-300">{{ $summary['enrolled'] }}</div><div class="text-[11px] text-slate-400 mt-1">طلاب موجودون سُجّلوا</div></div>
  <div class="card p-4 text-center"><div class="text-xl font-black dark:text-white">{{ $summary['already_enrolled'] }}</div><div class="text-[11px] text-slate-400 mt-1">كانوا مسجلين مسبقاً</div></div>
  <div class="card p-4 text-center"><div class="text-xl font-black text-rose-700 dark:text-rose-300">{{ $summary['skipped'] }}</div><div class="text-[11px] text-slate-400 mt-1">صفوف تم تخطيها</div></div>
</div>

<div class="card table-wrap"><table><thead><tr><th>#</th><th>الاسم</th><th>البريد</th><th>الرقم الجامعي</th><th>النتيجة</th><th>ملاحظة</th></tr></thead>
<tbody>
@foreach($summary['results'] as $i => $row)
<tr>
  <td>{{ $i + 1 }}</td>
  <td class="font-bold text-slate-700 dark:text-slate-200">{{ $row['name'] ?: '—' }}</td>
  <td dir="ltr" class="text-start">{{ $row['email'] ?: '—' }}</td>
  <td dir="ltr" class="text-start">{{ $row['university_id'] ?: '—' }}</td>
  <td><span class="tag {{ $row['status'] === 'new' ? 'bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300' : ($row['status'] === 'existing' ? 'bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300' : ($row['status'] === 'already_enrolled' ? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' : 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300')) }}">{{ $row['status'] === 'new' ? 'أُنشئ وسُجّل' : ($row['status'] === 'existing' ? 'سُجّل' : ($row['status'] === 'already_enrolled' ? 'مسجل مسبقاً' : 'تم تخطيه')) }}</span></td>
  <td class="text-slate-400">{{ $row['reason'] ?: '—' }}</td>
</tr>
@endforeach
</tbody></table></div>
@endsection

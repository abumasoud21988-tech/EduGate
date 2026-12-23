@extends('layouts.app')
@section('title', 'النسخ الاحتياطي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">النسخ الاحتياطي والاستعادة</h2><p class="text-xs text-slate-400 mt-1">نسخة كاملة من قاعدة البيانات والملفات المرفوعة — تُحفظ آخر {{ $maxBackups }} نسخ فقط</p></div>
<form method="POST" action="{{ route('admin.backups.store') }}" class="inline-flex">@csrf<button class="btn btn-primary"><i data-lucide="database-backup" class="w-4 h-4"></i> إنشاء نسخة احتياطية الآن</button></form></div>

<div class="card p-4 mb-5 text-xs leading-6 text-slate-500 dark:text-slate-400">
  <p class="font-bold text-slate-700 dark:text-slate-200 mb-1">ماذا تشمل النسخة الاحتياطية؟</p>
  <ul class="list-disc ps-5 space-y-1">
    <li>قاعدة البيانات كاملة (نوع الاتصال الحالي: <span class="font-bold">{{ $driver }}</span>) — مع استثناء جدول الجلسات حتى لا تُفقد جلستك الحالية عند الاستعادة.</li>
    <li>الملفات المرفوعة (ملفات المحاضرات وملفات الطلاب وغيرها).</li>
    <li>عند الاستعادة يتم إنشاء نسخة أمان تلقائياً من الحالة الحالية قبل الاستبدال.</li>
    <li>لاستعادة نسخة كبيرة قد تحتاج رفع حدي <code dir="ltr">upload_max_filesize</code> و <code dir="ltr">post_max_size</code> في ملف php.ini (الحد الأقصى للرفع هنا 100MB).</li>
  </ul>
</div>

<div class="card p-4 mb-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-1">استعادة نسخة احتياطية</h3>
  <p class="text-xs text-slate-400 mb-3">ارفع ملف ZIP أنشأته هذه المنصة، وستظهر لك بياناته للتأكيد قبل الاستبدال. أي ملف آخر يُرفض.</p>
  <form method="POST" action="{{ route('admin.backups.restore.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
    @csrf
    <div class="flex-1 min-w-[220px]"><label>ملف النسخة الاحتياطية (.zip)</label><input type="file" name="backup_file" accept=".zip" class="field" required></div>
    <button class="btn btn-primary"><i data-lucide="upload" class="w-4 h-4"></i> رفع ومراجعة النسخة</button>
  </form>
</div>

<div class="card table-wrap"><table><thead><tr><th>اسم النسخة</th><th>تاريخ الإنشاء</th><th>الحجم</th><th>النوع</th><th>إجراءات</th></tr></thead>
<tbody>
@forelse($backups as $b)
<tr>
  <td class="font-bold text-slate-700 dark:text-slate-200" dir="ltr">{{ $b['name'] }}</td>
  <td>{{ $b['created_at'] }}</td>
  <td>{{ $b['size_human'] }}</td>
  <td>@if($b['is_safety'])<span class="tag bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300">نسخة أمان</span>@else<span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">عادية</span>@endif</td>
  <td><div class="flex flex-wrap gap-2">
    <a class="btn btn-sm btn-light" href="{{ route('admin.backups.download', $b['name']) }}"><i data-lucide="download" class="w-4 h-4"></i> تنزيل</a>
    <form method="POST" action="{{ route('admin.backups.destroy', $b['name']) }}" class="inline-flex" onsubmit="return confirm('حذف هذه النسخة الاحتياطية نهائياً؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form>
  </div></td>
</tr>
@empty
<tr><td colspan="5" class="text-center text-slate-400 py-6">لا توجد نسخ احتياطية بعد — أنشئ أول نسخة من الزر أعلاه.</td></tr>
@endforelse
</tbody></table></div>
@endsection

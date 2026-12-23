@extends('layouts.app')
@section('title', 'تأكيد الاستعادة')
@section('content')
<div class="mb-6"><h2 class="text-lg font-extrabold dark:text-white">تأكيد استعادة النسخة الاحتياطية</h2><p class="text-xs text-slate-400 mt-1">راجع بيانات النسخة جيداً قبل التأكيد</p></div>

<div class="card p-5 mb-5 border-2 border-rose-200 dark:border-rose-900 bg-rose-50/60 dark:bg-rose-950/30">
  <div class="flex items-start gap-3">
    <i data-lucide="alert-triangle" class="w-6 h-6 text-rose-500 shrink-0 mt-0.5"></i>
    <div class="text-sm leading-7 text-rose-700 dark:text-rose-300">
      <p class="font-extrabold">سيتم استبدال جميع البيانات الحالية!</p>
      <p>قاعدة البيانات والملفات المرفوعة الحالية ستُستبدل بمحتويات هذه النسخة. سيتم إنشاء نسخة أمان تلقائياً من الحالة الحالية قبل الاستبدال، ويمكنك استعادتها لاحقاً إن احتجت.</p>
    </div>
  </div>
</div>

<div class="card p-5 mb-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">بيانات النسخة الاحتياطية</h3>
  <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">تاريخ الإنشاء</dt><dd class="font-bold dark:text-white" dir="ltr">{{ $manifest['created_at'] ?? '—' }}</dd></div>
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">نوع قاعدة البيانات</dt><dd class="font-bold dark:text-white" dir="ltr">{{ $manifest['driver'] ?? '—' }} ({{ $manifest['db_format'] ?? '—' }})</dd></div>
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">قاعدة البيانات</dt><dd class="font-bold dark:text-white" dir="ltr">{{ $manifest['database'] ?? '—' }}</dd></div>
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">عدد الجداول</dt><dd class="font-bold dark:text-white">{{ count($manifest['tables'] ?? []) }}</dd></div>
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">الملفات المرفوعة</dt><dd class="font-bold dark:text-white">{{ $manifest['files_count'] ?? 0 }} ملف</dd></div>
    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><dt class="text-slate-400">المنصة</dt><dd class="font-bold dark:text-white">{{ $manifest['app'] ?? '—' }} {{ $manifest['version'] ?? '' }}</dd></div>
  </dl>
  @if(!empty($manifest['tables']))
  <p class="text-xs text-slate-400 mt-3">الجداول: {{ implode('، ', $manifest['tables']) }}</p>
  @endif
</div>

<form method="POST" action="{{ route('admin.backups.restore.confirm') }}" class="card p-5" onsubmit="return confirm('تأكيد نهائي: سيتم استبدال جميع البيانات الحالية بهذه النسخة. هل أنت متأكد؟')">
  @csrf
  <label class="flex items-start gap-2 text-sm dark:text-white cursor-pointer">
    <input type="checkbox" name="confirm_restore" value="1" class="mt-1" required>
    <span>أدرك أن الاستعادة ستستبدل جميع البيانات الحالية (قاعدة البيانات والملفات المرفوعة)، وأوافق على المتابعة.</span>
  </label>
  <div class="flex flex-wrap gap-3 mt-5">
    <button class="btn btn-danger"><i data-lucide="rotate-ccw" class="w-4 h-4"></i> تأكيد الاستعادة</button>
    <a class="btn btn-light" href="{{ route('admin.backups.index') }}">إلغاء</a>
  </div>
</form>
@endsection

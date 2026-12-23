@extends('layouts.app')
@section('title', 'لوحة مدير النظام')
@section('content')
<div class="rounded-3xl bg-gradient-to-l from-brand-900 via-brand-800 to-brand-700 p-6 md:p-8 text-white relative overflow-hidden mb-7">
  <div class="absolute -left-10 -top-20 w-64 h-64 rounded-full border-[35px] border-white/5"></div><div class="absolute left-36 -bottom-24 w-56 h-56 rounded-full bg-tealx-500/10"></div>
  <div class="relative max-w-2xl">
    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] text-blue-100 mb-4"><span class="w-1.5 h-1.5 bg-tealx-500 rounded-full"></span> لوحة إدارة المنصة</div>
    <h1 class="text-2xl md:text-3xl font-black leading-relaxed">إدارة تعليمية متكاملة <span class="text-tealx-500">في مكان واحد</span></h1>
    <p class="text-xs md:text-sm text-blue-100/75 mt-2 leading-7">أدر المستخدمين والهيكل الأكاديمي والمحتوى من مكان واحد.</p>
    <div class="flex flex-wrap gap-2 mt-5">
      <a href="{{ route('admin.users.create') }}" class="btn bg-tealx-500 hover:bg-tealx-600 text-white">إضافة مستخدم <i data-lucide="arrow-left" class="w-4 h-4"></i></a>
      <a href="{{ route('admin.courses.create') }}" class="btn bg-white/10 hover:bg-white/20 text-white">إضافة مساق</a>
      <a href="{{ route('admin.sections.create') }}" class="btn bg-white/10 hover:bg-white/20 text-white">إنشاء شعبة</a>
      <a href="{{ route('admin.reports') }}" class="btn bg-white/10 hover:bg-white/20 text-white">التقارير</a>
    </div>
  </div>
</div>

@include('partials.active-semester')

<div class="flex items-center justify-between mb-4"><div><h2 class="font-extrabold text-base dark:text-white">نظرة عامة</h2><p class="text-[11px] text-slate-400 mt-1">ملخص أداء المنصة والعملية التعليمية</p></div><span class="tag bg-tealx-50 dark:bg-tealx-950 text-tealx-700 dark:text-tealx-300">{{ $activeSemester?->name ?? 'الفصل الدراسي الحالي' }}</span></div>
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3 md:gap-5 mb-7">
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-brand-950 text-brand-600 flex items-center justify-center"><i data-lucide="users"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $usersCount }}</div><div class="text-[11px] text-slate-400 mt-1">مستخدم</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-tealx-50 dark:bg-tealx-950 text-tealx-600 flex items-center justify-center"><i data-lucide="school"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $collegesCount }}</div><div class="text-[11px] text-slate-400 mt-1">كلية</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-950 text-violet-600 flex items-center justify-center"><i data-lucide="book-open"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $coursesCount }}</div><div class="text-[11px] text-slate-400 mt-1">مساق</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-600 flex items-center justify-center"><i data-lucide="layers"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $sectionsCount }}</div><div class="text-[11px] text-slate-400 mt-1">شعبة</div></div>
  <div class="card p-4 md:p-5"><div class="flex justify-between items-start"><div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-brand-950 text-brand-600 flex items-center justify-center"><i data-lucide="clipboard-check"></i></div></div><div class="text-2xl font-black mt-4 dark:text-white">{{ $enrollmentsCount }}</div><div class="text-[11px] text-slate-400 mt-1">تسجيل طالب</div></div>
</div>

@include('partials.upcoming-card')

{{-- بطاقة اشتراك المنصة: تظهر لمالك المنصة فقط --}}
@if(auth()->user()->is_platform_owner)
<a href="{{ route('admin.subscription') }}" class="card p-5 mb-7 flex flex-wrap items-center gap-4 hover:shadow-lift transition">
  <div class="w-12 h-12 rounded-2xl bg-tealx-50 dark:bg-tealx-950 text-tealx-600 flex items-center justify-center shrink-0"><i data-lucide="calendar-clock" class="w-6 h-6"></i></div>
  <div class="flex-1 min-w-[200px]"><div class="font-extrabold text-sm dark:text-white">اشتراك المنصة</div><p class="text-[11px] text-slate-400 mt-1 leading-5">حالة الاشتراك: {{ $platformSubscriptionLabel }}@if($platformSubscriptionEndsAt) — ينتهي بتاريخ {{ $platformSubscriptionEndsAt->format('Y-m-d') }}@endif. عند انتهائه تُحجب المنصة كاملة عن الجميع حتى تجدّده من هنا.</p></div>
  <span class="btn btn-light">إدارة الاشتراك <i data-lucide="arrow-left" class="w-4 h-4"></i></span>
</a>
@endif

{{-- بطاقة معاينة واجهات الأدوار: تصفح المنصة كما يراها الطالب أو المشرف أو الدكتور --}}
<a href="{{ route('admin.preview') }}" class="card p-5 mb-7 flex flex-wrap items-center gap-4 hover:shadow-lift transition">
  <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950 text-amber-500 flex items-center justify-center shrink-0"><i data-lucide="eye" class="w-6 h-6"></i></div>
  <div class="flex-1 min-w-[200px]"><div class="font-extrabold text-sm dark:text-white">معاينة واجهات الأدوار</div><p class="text-[11px] text-slate-400 mt-1 leading-5">تصفح المنصة كما يراها الطالب أو المشرف الأكاديمي أو الدكتور، للفحص والتأكد من شكل واجهاتهم — وارجع إلى حسابك بضغطة واحدة.</p></div>
  <span class="btn btn-light">فتح المعاينة <i data-lucide="arrow-left" class="w-4 h-4"></i></span>
</a>

<div class="flex items-center justify-between mb-4"><div><h2 class="font-extrabold text-base dark:text-white">أحدث سجلات النشاط</h2><p class="text-[11px] text-slate-400 mt-1">آخر 10 أحداث في المنصة</p></div></div>
<div class="card table-wrap"><table><thead><tr><th>المستخدم</th><th>الإجراء</th><th>الوصف</th><th>الوقت</th></tr></thead>
<tbody>@forelse($logs as $log)<tr><td>{{ $log->user?->name ?? '—' }}</td><td>{{ $log->action }}</td><td>{{ $log->description }}</td><td>{{ $log->created_at }}</td></tr>@empty<tr><td colspan="4">لا توجد سجلات بعد.</td></tr>@endforelse</tbody></table></div>
@endsection

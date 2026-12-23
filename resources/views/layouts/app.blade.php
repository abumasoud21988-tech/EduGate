<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'إديو غيت') — EduGate</title>
<script>
  // تطبيق الوضع الليلي المحفوظ قبل رسم الصفحة لتفادي الوميض
  try { if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
</script>
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: { extend: {
      colors: {
        brand: { 50:'#eff8ff',100:'#dbeefe',200:'#bfe2fd',500:'#2787c7',600:'#176da8',700:'#145783',800:'#123f60',900:'#102f49' },
        tealx: { 50:'#effcf9',100:'#d0f7ed',500:'#19a98b',600:'#12866f',700:'#0d6b5a' }
      },
      boxShadow: { soft:'0 10px 35px rgba(15, 45, 75, .08)', lift:'0 18px 45px rgba(15, 45, 75, .13)' }
    }}
  }
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#176da8">
</head>
<body class="text-slate-800" data-user-id="{{ auth()->id() }}">
@auth
@php
  $u = auth()->user();
  $roleLabel = $u->hasRole('admin') ? 'مدير النظام' : ($u->hasRole('supervisor') ? 'المشرف الأكاديمي' : ($u->hasRole('instructor') ? 'الدكتور' : 'الطالب'));
  $roleDash = $u->hasRole('admin') ? route('admin.dashboard') : ($u->hasRole('supervisor') ? route('supervisor.dashboard') : ($u->hasRole('instructor') ? route('instructor.dashboard') : route('student.dashboard')));
  $msgUnread = \App\Support\Messaging::unreadCount($u);
  $notifUnread = $u->unreadNotifications()->count();
@endphp
{{-- شريط وضع المعاينة: يظهر أعلى كل صفحة أثناء تصفح الأدمن بحساب مستخدم آخر --}}
@if(session('impersonator_id'))
<div class="bg-amber-400 text-amber-950 px-4 md:px-8 py-2.5 flex flex-wrap items-center justify-center gap-2 md:gap-4 text-xs font-bold relative z-40">
  <span class="flex items-center gap-1.5"><i data-lucide="eye" class="w-4 h-4"></i> أنت تتصفح الآن كـ {{ $u->name }} ({{ $roleLabel }}) — المعاينة للفحص فقط</span>
  <form method="POST" action="{{ route('admin.impersonate.stop') }}">@csrf<button class="bg-amber-950 hover:bg-black text-amber-300 rounded-full px-3 py-1.5 text-[11px] font-bold transition">العودة إلى حساب الأدمن</button></form>
</div>
@endif
<div class="mobile-backdrop" id="backdrop" onclick="toggleSidebar(false)"></div>
<div class="min-h-screen flex">
  {{-- الشريط الجانبي --}}
  <aside id="sidebar" class="w-[265px] shrink-0 bg-brand-900 text-white min-h-screen flex flex-col">
    <div class="px-6 py-6 border-b border-white/10">
      <a href="{{ $roleDash }}" class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-2xl bg-white flex items-center justify-center shadow-lg">
          <div class="relative text-brand-700"><i data-lucide="graduation-cap" class="w-7 h-7"></i><span class="absolute -top-1 -left-1 w-2.5 h-2.5 bg-tealx-500 rounded-full"></span></div>
        </div>
        <div><div class="text-xl font-black tracking-wide">Edu<span class="text-tealx-500">Gate</span></div><div class="text-[10px] text-blue-200/70">بوابتك نحو تعلم أفضل</div></div>
      </a>
    </div>
    <div class="px-5 pt-5 pb-2 text-[10px] text-blue-200/50 font-bold">القائمة الرئيسية</div>
    <nav class="px-3 space-y-1 flex-1" id="nav">
      <a class="sidebar-link {{ request()->routeIs('admin.dashboard','supervisor.dashboard','instructor.dashboard','student.dashboard','dashboard') ? 'active' : '' }}" href="{{ $roleDash }}"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> لوحة التحكم</a>
      <a class="sidebar-link {{ request()->routeIs('sync-status') ? 'active' : '' }}" href="{{ route('sync-status') }}"><i data-lucide="wifi-off" class="w-4 h-4"></i> المزامنة الأوفلاين</a>
      @if($u->hasRole('admin'))
        @if($u->is_platform_owner)
        <a class="sidebar-link {{ request()->routeIs('admin.subscription*') ? 'active' : '' }}" href="{{ route('admin.subscription') }}"><i data-lucide="calendar-clock" class="w-4 h-4"></i> اشتراك المنصة</a>
        @endif
        <a class="sidebar-link {{ request()->routeIs('admin.users','admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users') }}"><i data-lucide="users" class="w-4 h-4"></i> إدارة المستخدمين</a>
        <a class="sidebar-link {{ request()->routeIs('admin.preview','admin.impersonate.*') ? 'active' : '' }}" href="{{ route('admin.preview') }}"><i data-lucide="eye" class="w-4 h-4"></i> معاينة واجهات الأدوار</a>
        <a class="sidebar-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.create') }}"><i data-lucide="file-up" class="w-4 h-4"></i> استيراد الطلاب</a>
        <a class="sidebar-link {{ request()->routeIs('admin.courses.*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}"><i data-lucide="book-open" class="w-4 h-4"></i> المساقات</a>
        <a class="sidebar-link {{ request()->routeIs('admin.sections.*') ? 'active' : '' }}" href="{{ route('admin.sections.index') }}"><i data-lucide="layers" class="w-4 h-4"></i> الشعب الدراسية</a>
        <div class="px-2 pt-6 pb-2 text-[10px] text-blue-200/50 font-bold">الإدارة الأكاديمية</div>
        <a class="sidebar-link {{ request()->routeIs('admin.colleges.*') ? 'active' : '' }}" href="{{ route('admin.colleges.index') }}"><i data-lucide="school" class="w-4 h-4"></i> الكليات</a>
        <a class="sidebar-link {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}"><i data-lucide="network" class="w-4 h-4"></i> الأقسام</a>
        <a class="sidebar-link {{ request()->routeIs('admin.programs.*') ? 'active' : '' }}" href="{{ route('admin.programs.index') }}"><i data-lucide="list-tree" class="w-4 h-4"></i> البرامج</a>
        <a class="sidebar-link {{ request()->routeIs('admin.academic-years.*','admin.semesters.*') ? 'active' : '' }}" href="{{ route('admin.academic-years.index') }}"><i data-lucide="calendar-range" class="w-4 h-4"></i> السنوات والفصول</a>
        <a class="sidebar-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}"><i data-lucide="database-backup" class="w-4 h-4"></i> النسخ الاحتياطي</a>
        <a class="sidebar-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i data-lucide="chart-no-axes-combined" class="w-4 h-4"></i> التقارير والإحصائيات</a>
        <a class="sidebar-link {{ request()->routeIs('notifications') ? 'active' : '' }}" href="{{ route('notifications') }}"><i data-lucide="bell" class="w-4 h-4"></i> الإشعارات</a>
        <a class="sidebar-link {{ request()->routeIs('admin.fees*') ? 'active' : '' }}" href="{{ route('admin.fees.index') }}"><i data-lucide="wallet" class="w-4 h-4"></i> الرسوم والدفع</a>
        <a class="sidebar-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}"><i data-lucide="calendar" class="w-4 h-4"></i> التقويم والمواعيد</a>
        <a class="sidebar-link {{ request()->routeIs('timetable.*') ? 'active' : '' }}" href="{{ route('timetable.index') }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> الجدول الأسبوعي</a>
        <a class="sidebar-link {{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><i data-lucide="mail" class="w-4 h-4"></i> الرسائل @if($msgUnread)<span class="ms-auto bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">{{ $msgUnread }}</span>@endif</a>
      @elseif($u->hasRole('supervisor'))
        <a class="sidebar-link {{ request()->routeIs('supervisor.sections') ? 'active' : '' }}" href="{{ route('supervisor.sections') }}"><i data-lucide="layers" class="w-4 h-4"></i> الشعب</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.students') ? 'active' : '' }}" href="{{ route('supervisor.students') }}"><i data-lucide="users" class="w-4 h-4"></i> الطلاب</a>
        <a class="sidebar-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.create') }}"><i data-lucide="file-up" class="w-4 h-4"></i> استيراد الطلاب</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.grades') ? 'active' : '' }}" href="{{ route('supervisor.grades') }}"><i data-lucide="clipboard-check" class="w-4 h-4"></i> العلامات</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.fees*') ? 'active' : '' }}" href="{{ route('supervisor.fees.index') }}"><i data-lucide="wallet" class="w-4 h-4"></i> الرسوم</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.fee-settings') ? 'active' : '' }}" href="{{ route('supervisor.fee-settings') }}"><i data-lucide="settings-2" class="w-4 h-4"></i> إعدادات الرسوم</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.subscription*') ? 'active' : '' }}" href="{{ route('supervisor.subscription') }}"><i data-lucide="badge-check" class="w-4 h-4"></i> اشتراك الكليات</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.attendance*') ? 'active' : '' }}" href="{{ route('supervisor.attendance') }}"><i data-lucide="calendar-check" class="w-4 h-4"></i> الحضور والغياب</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.question-bank.*') ? 'active' : '' }}" href="{{ route('supervisor.question-bank.courses') }}"><i data-lucide="database" class="w-4 h-4"></i> بنك الأسئلة</a>
        <a class="sidebar-link {{ request()->routeIs('supervisor.reports') ? 'active' : '' }}" href="{{ route('supervisor.reports') }}"><i data-lucide="chart-no-axes-combined" class="w-4 h-4"></i> التقارير والإحصائيات</a>
        <a class="sidebar-link {{ request()->routeIs('notifications') ? 'active' : '' }}" href="{{ route('notifications') }}"><i data-lucide="bell" class="w-4 h-4"></i> الإشعارات</a>
        <a class="sidebar-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}"><i data-lucide="calendar" class="w-4 h-4"></i> التقويم والمواعيد</a>
        <a class="sidebar-link {{ request()->routeIs('timetable.*') ? 'active' : '' }}" href="{{ route('timetable.index') }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> الجدول الأسبوعي</a>
        <a class="sidebar-link {{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><i data-lucide="mail" class="w-4 h-4"></i> الرسائل @if($msgUnread)<span class="ms-auto bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">{{ $msgUnread }}</span>@endif</a>
      @elseif($u->hasRole('instructor'))
        <div class="px-2 pt-6 pb-2 text-[10px] text-blue-200/50 font-bold">مهامي</div>
        <a class="sidebar-link {{ request()->routeIs('instructor.dashboard') ? 'active' : '' }}" href="{{ route('instructor.dashboard') }}"><i data-lucide="layers" class="w-4 h-4"></i> الشعب الدراسية</a>
        <a class="sidebar-link {{ request()->routeIs('instructor.lectures') ? 'active' : '' }}" href="{{ route('instructor.lectures') }}"><i data-lucide="video" class="w-4 h-4"></i> المحاضرات</a>
        <a class="sidebar-link {{ request()->routeIs('instructor.assignments') ? 'active' : '' }}" href="{{ route('instructor.assignments') }}"><i data-lucide="clipboard-list" class="w-4 h-4"></i> الواجبات</a>
        <a class="sidebar-link {{ request()->routeIs('instructor.exams') ? 'active' : '' }}" href="{{ route('instructor.exams') }}"><i data-lucide="file-check-2" class="w-4 h-4"></i> الاختبارات</a>
        <a class="sidebar-link {{ request()->routeIs('instructor.question-bank.*') ? 'active' : '' }}" href="{{ route('instructor.question-bank.courses') }}"><i data-lucide="database" class="w-4 h-4"></i> بنك الأسئلة</a>
        <a class="sidebar-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}"><i data-lucide="calendar" class="w-4 h-4"></i> التقويم والمواعيد</a>
        <a class="sidebar-link {{ request()->routeIs('timetable.*') ? 'active' : '' }}" href="{{ route('timetable.index') }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> الجدول الأسبوعي</a>
        <a class="sidebar-link {{ request()->routeIs('forum.*') ? 'active' : '' }}" href="{{ route('forum.my') }}"><i data-lucide="messages-square" class="w-4 h-4"></i> منتديات شعبي</a>
        <a class="sidebar-link {{ request()->routeIs('notifications') ? 'active' : '' }}" href="{{ route('notifications') }}"><i data-lucide="bell" class="w-4 h-4"></i> الإشعارات</a>
        <span class="sidebar-link disabled" title="الرسوم غير متاحة للمحاضر"><i data-lucide="wallet" class="w-4 h-4"></i> الرسوم <i data-lucide="lock" class="w-3.5 h-3.5 ms-auto"></i></span>
        <a class="sidebar-link {{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><i data-lucide="mail" class="w-4 h-4"></i> الرسائل @if($msgUnread)<span class="ms-auto bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">{{ $msgUnread }}</span>@endif</a>
      @elseif($u->hasRole('student'))
        <a class="sidebar-link {{ request()->routeIs('student.sections') ? 'active' : '' }}" href="{{ route('student.sections') }}"><i data-lucide="layers" class="w-4 h-4"></i> الشعب المسجلة</a>
        <a class="sidebar-link {{ request()->routeIs('student.lectures') ? 'active' : '' }}" href="{{ route('student.lectures') }}"><i data-lucide="video" class="w-4 h-4"></i> المحاضرات</a>
        <a class="sidebar-link {{ request()->routeIs('student.tasks') ? 'active' : '' }}" href="{{ route('student.tasks') }}"><i data-lucide="clipboard-list" class="w-4 h-4"></i> مهامي</a>
        <a class="sidebar-link {{ request()->routeIs('student.grades') ? 'active' : '' }}" href="{{ route('student.grades') }}"><i data-lucide="clipboard-check" class="w-4 h-4"></i> علاماتي</a>
        <a class="sidebar-link {{ request()->routeIs('student.fees') ? 'active' : '' }}" href="{{ route('student.fees') }}"><i data-lucide="wallet" class="w-4 h-4"></i> رسومي</a>
        <a class="sidebar-link {{ request()->routeIs('student.transcript*') ? 'active' : '' }}" href="{{ route('student.transcript') }}"><i data-lucide="file-text" class="w-4 h-4"></i> كشف العلامات</a>
        <a class="sidebar-link {{ request()->routeIs('student.attendance') ? 'active' : '' }}" href="{{ route('student.attendance') }}"><i data-lucide="calendar-check" class="w-4 h-4"></i> حضوري</a>
        <a class="sidebar-link {{ request()->routeIs('notifications', 'student.notifications') ? 'active' : '' }}" href="{{ route('notifications') }}"><i data-lucide="bell" class="w-4 h-4"></i> الإشعارات</a>
        <a class="sidebar-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}"><i data-lucide="calendar" class="w-4 h-4"></i> التقويم والمواعيد</a>
        <a class="sidebar-link {{ request()->routeIs('timetable.*') ? 'active' : '' }}" href="{{ route('timetable.index') }}"><i data-lucide="calendar-days" class="w-4 h-4"></i> الجدول الأسبوعي</a>
        <a class="sidebar-link {{ request()->routeIs('forum.*') ? 'active' : '' }}" href="{{ route('forum.my') }}"><i data-lucide="messages-square" class="w-4 h-4"></i> منتديات شعبي</a>
        <a class="sidebar-link {{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}"><i data-lucide="mail" class="w-4 h-4"></i> الرسائل @if($msgUnread)<span class="ms-auto bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">{{ $msgUnread }}</span>@endif</a>
      @endif
    </nav>
    <div class="p-4">
      <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
        <div class="flex items-center gap-2 text-tealx-500 mb-2"><i data-lucide="headset" class="w-4 h-4"></i><span class="text-xs font-bold text-white">منصة EduGate</span></div>
        <p class="text-[10px] leading-5 text-blue-100/60">نظام إدارة التعلم الجامعي — محاضرات وواجبات واختبارات في مكان واحد.</p>
      </div>
      <div class="flex items-center gap-2 mt-4 px-1 text-[10px] text-blue-100/40"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i> EduGate v1.0</div>
    </div>
  </aside>

  {{-- المحتوى --}}
  <main class="flex-1 min-w-0">
    <header class="h-[76px] bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between px-4 md:px-8 sticky top-0 z-30 transition-colors">
      <div class="flex items-center gap-3">
        <button onclick="toggleSidebar(true)" class="lg:hidden p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 dark:text-white"><i data-lucide="menu"></i></button>
        <div><div class="font-extrabold text-sm md:text-base dark:text-white">@yield('title', 'لوحة التحكم')</div><div class="text-[10px] text-slate-400 mt-0.5">{{ $roleLabel }} — مرحباً بك في بوابة التعليم الإلكتروني</div></div>
      </div>
      <div class="flex items-center gap-2 md:gap-4">
        {{-- مؤشر حالة المزامنة الأوفلاين: عدد المعلّق + آخر مزامنة (يُحدَّث من js/offline.js) --}}
        <a href="{{ route('sync-status') }}" id="syncStatusPill" class="hidden sm:flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 cursor-pointer" title="حالة المزامنة"><span id="syncStatusDot" class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span><span id="syncStatusText">مزامنة ✓</span></a>
        <button onclick="toggleDarkMode()" class="p-2.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 transition" title="تبديل الوضع">
          <i data-lucide="moon" class="w-5 h-5 dark:hidden"></i>
          <i data-lucide="sun" class="w-5 h-5 hidden dark:block text-amber-400"></i>
        </button>
        <a href="{{ route('notifications') }}" class="relative p-2.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400" title="الإشعارات"><i data-lucide="bell" class="w-5 h-5"></i><span id="notifBadge" class="absolute -top-0.5 -left-0.5 bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 items-center justify-center {{ $notifUnread ? 'flex' : 'hidden' }}">{{ $notifUnread }}</span></a>
        <div class="h-8 w-px bg-slate-100 dark:bg-slate-800 hidden sm:block"></div>
        <div class="flex items-center gap-2.5">
          <a href="{{ route('profile.show') }}" title="الملف الشخصي">@if($u->avatar_path)<img src="{{ \App\Support\SecureUpload::url($u->avatar_path) }}" alt="" class="w-9 h-9 rounded-full object-cover">@else<div class="w-9 h-9 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-xs">{{ mb_substr($u->name, 0, 2) }}</div>@endif</a>
          <div class="hidden sm:block text-right"><div class="text-xs font-bold dark:text-white">{{ $u->name }}</div><div class="text-[10px] text-slate-400">{{ $roleLabel }}</div></div>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="p-2.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400" title="تسجيل الخروج"><i data-lucide="log-out" class="w-5 h-5"></i></button></form>
      </div>
    </header>

    <div class="p-4 md:p-8 max-w-[1600px] mx-auto">
      @if($errors->any())
      <div class="card p-4 mb-5 border-rose-200 dark:border-rose-900">
        <p class="text-xs font-bold text-rose-600 mb-2">يرجى تصحيح الأخطاء التالية:</p>
        <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
      @endif
      @yield('content')
      <footer class="text-center text-[10px] text-slate-400 py-8">© 2026 EduGate – منصة التعليم الإلكتروني الجامعية المتكاملة · جميع الحقوق محفوظة</footer>
    </div>
  </main>
</div>
@else
{{-- زائر (صفحة الدخول): بلا شريط جانبي --}}
<div class="min-h-screen flex flex-col">
  <div class="flex-1 flex flex-col items-center justify-center p-4 md:p-8">
    @if($errors->any())
    <div class="card p-4 mb-5 w-full max-w-md border-rose-200 dark:border-rose-900">
      <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif
    @yield('content')
  </div>
  <footer class="text-center text-[10px] text-slate-400 pb-6">© 2026 EduGate – منصة التعليم الإلكتروني الجامعية المتكاملة</footer>
</div>
@endauth

{{-- Toast لرسائل النجاح --}}
<div id="toast" class="fixed bottom-5 left-5 z-[80] translate-y-20 opacity-0 transition-all duration-300 bg-brand-900 text-white text-xs px-5 py-3 rounded-xl shadow-lift flex items-center gap-2"><i data-lucide="check-circle" class="w-4 h-4 text-tealx-500"></i><span id="toastText">@if(session('success')){{ session('success') }}@elseif(session('info')){{ session('info') }}@endif</span></div>
<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/offline.js') }}" defer></script>
{{-- لا Service Worker: كل تخزين الأوفلاين في localStorage (js/offline.js).
     ملف public/sw.js منظّف فقط لإلغاء تسجيل النسخ القديمة ومسح كاشها. --}}
@auth
@if(\App\Support\SafeNotify::broadcastEnabled() && config('broadcasting.default') === 'reverb')
{{-- التطبيق 5: إشعارات لحظية عبر Laravel Echo + Reverb (قناة خاصة بالمستخدم).
     لا يُحمَّل هذا الكود إطلاقاً عند غياب Reverb، فلا يتأثر الموقع الحي. --}}
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.17.0/dist/echo.iife.js"></script>
<script>
  try {
    window.Echo = new Echo({
      broadcaster: 'reverb',
      key: @json(config('broadcasting.connections.reverb.key')),
      wsHost: @json(config('broadcasting.connections.reverb.options.host')),
      wsPort: @json((int) config('broadcasting.connections.reverb.options.port', 443)),
      wssPort: @json((int) config('broadcasting.connections.reverb.options.port', 443)),
      forceTLS: @json(config('broadcasting.connections.reverb.options.scheme', 'https') === 'https'),
      enabledTransports: ['ws', 'wss'],
      authEndpoint: '/broadcasting/auth',
      auth: { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } }
    });
    window.Echo.private('users.' + document.body.dataset.userId)
      .notification(function (n) {
        var badge = document.getElementById('notifBadge');
        if (badge) {
          badge.textContent = (parseInt(badge.textContent || '0', 10) || 0) + 1;
          badge.classList.remove('hidden'); badge.classList.add('flex');
        }
        var toast = document.getElementById('toast');
        var text = document.getElementById('toastText');
        if (toast && text) {
          text.textContent = (n.title || 'إشعار جديد') + (n.body ? ' — ' + n.body : '');
          toast.classList.remove('translate-y-20', 'opacity-0');
          setTimeout(function () { toast.classList.add('translate-y-20', 'opacity-0'); }, 5000);
        }
      });
  } catch (e) { /* البث اللحظي غير متاح — إشعارات الجرس تعمل عند تحديث الصفحة */ }
</script>
@endif
@endauth
@stack('scripts')
</body>
</html>

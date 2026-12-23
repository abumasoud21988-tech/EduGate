@extends('layouts.app')
@section('title', 'الإشعارات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">الإشعارات</h2><p class="text-xs text-slate-400 mt-1">آخر التنبيهات والتحديثات الخاصة بك@if(($unreadCount ?? 0) > 0) — {{ $unreadCount }} غير مقروء@endif</p></div>@if(($unreadCount ?? 0) > 0)<form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light">تحديد الكل كمقروء</button></form>@endif</div>
<div class="card p-2">
@forelse($notifications as $n)
  <div class="p-4 flex gap-3 border-b border-slate-100 dark:border-slate-800 last:border-0">
    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-brand-950 text-brand-600 flex items-center justify-center shrink-0"><i data-lucide="bell"></i></div>
    <div class="flex-1">
      <div class="flex justify-between gap-2"><b class="text-xs dark:text-white">{{ $n->data['title'] ?? '' }}@if(! $n->read_at) <span class="tag bg-rose-50 text-rose-600">جديد</span>@endif</b><span class="text-[10px] text-slate-400">{{ $n->created_at }}</span></div>
      <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $n->data['body'] ?? '' }}</p>
      @if(! $n->read_at)<form method="POST" action="{{ route('notifications.read', $n->id) }}" class="mt-2">@csrf<button class="btn btn-sm btn-light">تحديد كمقروء</button></form>@endif
    </div>
  </div>
@empty
  <div class="p-5"><p class="text-xs text-slate-400">لا توجد إشعارات.</p></div>
@endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection

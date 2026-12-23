{{-- بطاقة "قادم" — أقرب المواعيد النهائية (تُستخدم في لوحات كل الأدوار) --}}
<div class="card p-5 mb-6">
  <div class="flex items-center justify-between mb-3">
    <h2 class="font-extrabold text-sm dark:text-white flex items-center gap-2"><i data-lucide="alarm-clock" class="w-4 h-4 text-brand-600"></i> قادم</h2>
    <a href="{{ route('calendar.index') }}" class="text-[11px] text-brand-600 dark:text-brand-400 font-bold">فتح التقويم</a>
  </div>
  @forelse($upcoming as $ev)
    @php $meta = \App\Models\CalendarEvent::typeMeta($ev['type']); @endphp
    <div class="flex items-center gap-3 py-2.5 border-t border-slate-100 dark:border-slate-800 first:border-0 first:pt-0">
      <span class="w-8 h-8 rounded-lg {{ $meta['chip'] }} flex items-center justify-center shrink-0"><i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4"></i></span>
      <div class="min-w-0 flex-1">
        <div class="text-xs font-bold dark:text-white truncate">{{ $ev['title'] }}</div>
        <div class="text-[10px] text-slate-400 mt-0.5">{{ $ev['start']->locale('ar')->diffForHumans() }} · {{ $ev['start']->locale('ar')->translatedFormat('j F H:i') }}@if($ev['section_name']) · {{ $ev['section_name'] }}@endif</div>
      </div>
      @if($ev['url'])<a class="btn btn-sm btn-light shrink-0" href="{{ $ev['url'] }}">فتح</a>@endif
    </div>
  @empty
    <p class="text-xs text-slate-400">لا توجد مواعيد قادمة خلال 14 يوماً.</p>
  @endforelse
</div>

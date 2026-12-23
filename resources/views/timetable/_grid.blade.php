{{-- شبكة الجدول الأسبوعي: أعمدة الأيام السبت–الجمعة، وصفوف مشتقة من أوقات الحصص الفعلية --}}
@php
  $pxPerHour = $grid['pxPerHour'];
  $startHour = $grid['startHour'];
  $endHour = $grid['endHour'];
  $gridHeight = ($endHour - $startHour) * $pxPerHour;
  $nowMinutes = ((int) date('H')) * 60 + (int) date('i');
@endphp
<div class="card p-4 md:p-5 overflow-x-auto">
  <div class="min-w-[900px]">
    {{-- ترويسة الأيام --}}
    <div class="flex gap-2 mb-2">
      <div class="w-[52px] shrink-0"></div>
      @foreach($grid['days'] as $i => $dayName)
        <div class="flex-1 text-center rounded-xl py-2 {{ $grid['todayDow'] === $i ? 'bg-tealx-50 dark:bg-tealx-950/50 border border-tealx-500/30' : '' }}">
          <span class="text-xs font-extrabold {{ $grid['todayDow'] === $i ? 'text-tealx-600' : 'text-slate-500 dark:text-slate-300' }}">{{ $dayName }}</span>
          @if($grid['todayDow'] === $i)<span class="tag bg-tealx-500 text-white ms-1">اليوم</span>@endif
        </div>
      @endforeach
    </div>
    <div class="flex gap-2">
      {{-- عمود الساعات --}}
      <div class="w-[52px] shrink-0 relative" style="height: {{ $gridHeight }}px">
        @for($h = $startHour; $h <= $endHour; $h++)
          <div class="absolute w-full text-center text-[10px] font-bold text-slate-400" style="top: {{ ($h - $startHour) * $pxPerHour - 6 }}px">{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00</div>
        @endfor
      </div>
      {{-- أعمدة الأيام --}}
      @foreach($grid['days'] as $i => $dayName)
        @php $isToday = $grid['todayDow'] === $i; @endphp
        <div class="flex-1 relative rounded-xl border {{ $isToday ? 'border-tealx-500/40 bg-tealx-50/40 dark:bg-tealx-950/20' : 'border-slate-100 dark:border-slate-800' }}" style="height: {{ $gridHeight }}px">
          {{-- خطوط الساعات --}}
          @for($h = $startHour + 1; $h < $endHour; $h++)
            <div class="absolute inset-x-0 border-t border-slate-100 dark:border-slate-800/70" style="top: {{ ($h - $startHour) * $pxPerHour }}px"></div>
          @endfor
          {{-- خط "الآن" --}}
          @if($isToday && $grid['nowTop'] !== null)
            <div class="absolute inset-x-0 z-10 border-t-2 border-rose-500" style="top: {{ $grid['nowTop'] }}px">
              <span class="absolute -top-[9px] start-1 tag bg-rose-500 text-white">الآن</span>
            </div>
          @endif
          {{-- الحصص --}}
          @forelse($grid['byDay'][$i] as $slot)
            @php
              $color = $slot->color();
              $top = ($slot->startMinutes() - $startHour * 60) * ($pxPerHour / 60);
              $height = max(34, ($slot->endMinutes() - $slot->startMinutes()) * ($pxPerHour / 60));
              $isNow = $isToday && $nowMinutes >= $slot->startMinutes() && $nowMinutes < $slot->endMinutes();
            @endphp
            <a href="{{ route('sections.show', $slot->section_id) }}"
               class="absolute inset-x-1 rounded-lg border-s-4 p-1.5 overflow-hidden block hover:opacity-90 transition z-[5]"
               style="top: {{ $top }}px; height: {{ $height }}px; background: {{ $color['bg'] }}; border-color: {{ $color['border'] }}; color: {{ $color['text'] }};">
              <div class="flex items-center gap-1">
                <span class="text-[11px] font-extrabold leading-4 truncate">{{ $slot->displayTitle() }}</span>
                @if($isNow)<span class="tag bg-rose-500 text-white shrink-0">الآن</span>@endif
              </div>
              <div class="text-[10px] leading-4 opacity-90 truncate">{{ $slot->timeRange() }}@if($slot->room) • {{ $slot->room }}@endif</div>
              <div class="text-[10px] leading-4 opacity-75 truncate">{{ $slot->section?->course?->course_code }} — شعبة {{ $slot->section?->section_number }} • {{ $slot->instructor?->name ?? '—' }}</div>
            </a>
          @empty
            <div class="absolute inset-0 flex items-center justify-center"><span class="text-[10px] text-slate-300 dark:text-slate-600">لا توجد حصص</span></div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>
</div>

@if($activeSemester ?? null)
<div class="card p-4 mb-6 flex flex-wrap items-center gap-3">
  <span class="w-10 h-10 rounded-xl bg-tealx-50 dark:bg-tealx-950 text-tealx-600 flex items-center justify-center shrink-0"><i data-lucide="calendar-range"></i></span>
  <div>
    <div class="text-xs font-extrabold dark:text-white">الفصل الدراسي الحالي: {{ $activeSemester->name }}</div>
    <div class="text-[11px] text-slate-400 mt-0.5">العام الدراسي {{ $activeSemester->academicYear->name ?? '—' }}@if($activeSemester->start_date && $activeSemester->end_date) · {{ $activeSemester->start_date->format('Y-m-d') }} — {{ $activeSemester->end_date->format('Y-m-d') }}@endif</div>
  </div>
  <span class="tag bg-tealx-50 dark:bg-tealx-950 text-tealx-700 dark:text-tealx-300 ms-auto">نشط</span>
</div>
@endif

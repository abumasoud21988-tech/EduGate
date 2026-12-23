@extends('layouts.app')
@section('title', $lecture->title)
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $lecture->title }}</h2><p class="text-xs text-slate-400 mt-1">{{ $lecture->description }}</p></div></div>
@if($lecture->video_path)
<div class="card p-5 mb-6">
  <video id="lectureVideo" controls data-lecture-id="{{ $lecture->id }}" data-last-position="{{ $progress?->last_position_seconds ?? 0 }}" src="{{ asset('storage/'.$lecture->video_path) }}"></video>
  <p class="text-xs text-slate-500 dark:text-slate-400 mt-4">تقدمك في المشاهدة: <strong id="progressLabel">{{ $progress?->progress_percent ?? 0 }}%</strong></p>
</div>
@else
<div class="card p-5 mb-6"><p class="text-xs text-slate-500 dark:text-slate-400">لا يوجد فيديو لهذه المحاضرة بعد.</p></div>
@endif
<h3 class="font-extrabold text-sm dark:text-white mb-3">الملفات المرفقة</h3>
<div class="card p-5 mb-6">
  {{-- لا تحميل فيديو أوفلاين: الفيديو غالباً رابط يوتيوب يحتاج نت،
       والملف المرفوع يعمل من السيرفر المحلي على localhost دون إنترنت.
       التخزين المحلي (localStorage) للإجابات وطابور المزامنة فقط. --}}
  <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-2">@forelse($lecture->files as $f)<li class="flex justify-between gap-2"><span>{{ $f->file_name }} ({{ number_format($f->file_size/1024, 1) }} ك.ب)</span><a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('instructor.lectures.files.download', [$lecture, $f]) }}">تنزيل</a></li>@empty<li>لا توجد ملفات مرفقة.</li>@endforelse</ul>
</div>
<a href="{{ route('sections.show', $section) }}" class="btn btn-light">العودة إلى الشعبة</a>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const v = document.getElementById('lectureVideo');
  if (!v) return;
  const last = parseInt(v.dataset.lastPosition || '0', 10);
  if (last > 0) v.currentTime = last;
  let lastSent = 0;
  v.addEventListener('timeupdate', () => {
    const pos = Math.floor(v.currentTime);
    if (pos - lastSent >= 10 && v.duration) {
      lastSent = pos;
      // عبر محرك الأوفلاين: يرسل أونلاين، ويحفظ في الطابور إن انقطع النت
      if (window.EduGateOffline) {
        EduGateOffline.sendProgress(v.dataset.lectureId, pos, Math.floor(v.duration)).then(d => { const el = document.getElementById('progressLabel'); if (el && d.progress_percent !== undefined) el.textContent = d.progress_percent + '%'; });
        return;
      }
      fetch(`/student/lectures/${v.dataset.lectureId}/progress`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
        body: JSON.stringify({last_position_seconds: pos, duration_seconds: Math.floor(v.duration)})
      }).then(r => r.json()).then(d => { const el = document.getElementById('progressLabel'); if (el && d.progress_percent !== undefined) el.textContent = d.progress_percent + '%'; });
    }
  });
});
</script>
@endpush
@endsection

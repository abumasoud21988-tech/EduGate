@extends('layouts.app')
@section('title', isset($lecture->id) ? 'تعديل محاضرة' : 'إضافة محاضرة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ isset($lecture->id) ? 'تعديل محاضرة' : 'إضافة محاضرة' }} — {{ $section->course->name }}</h2><p class="text-xs text-slate-400 mt-1">ارفع فيديو المحاضرة وملفاتها المرفقة</p></div></div>
<form id="lectureForm" method="POST" action="{{ isset($lecture->id) ? route('instructor.lectures.update', [$section, $lecture]) : route('instructor.lectures.store', $section) }}" enctype="multipart/form-data" class="card p-5 max-w-2xl space-y-4">
@csrf @if(isset($lecture->id)) @method('PUT') @endif
<div><label>العنوان</label><input name="title" class="field" value="{{ old('title', $lecture->title) }}" required></div>
<div><label>الوصف</label><textarea name="description" class="field" rows="3">{{ old('description', $lecture->description) }}</textarea></div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div><label>الترتيب</label><input type="number" name="order" value="{{ old('order', $lecture->order ?? 1) }}" class="field"></div>
  <div><label>الأسبوع (1-16)</label><select name="week_number" class="field"><option value="">بدون أسبوع</option>@for($w = 1; $w <= 16; $w++)<option value="{{ $w }}" {{ (string) old('week_number', $lecture->week_number) === (string) $w ? 'selected' : '' }}>الأسبوع {{ $w }}</option>@endfor</select></div>
  <div><label>الحالة</label><select name="status" class="field"><option value="draft" {{ old('status', $lecture->status) === 'draft' ? 'selected' : '' }}>مسودة</option><option value="published" {{ old('status', $lecture->status ?? 'published') === 'published' ? 'selected' : '' }}>منشورة</option><option value="hidden" {{ old('status', $lecture->status) === 'hidden' ? 'selected' : '' }}>مخفاة</option></select></div>
  <div><label>تاريخ النشر</label><input type="datetime-local" name="published_at" class="field" value="{{ old('published_at', $lecture->published_at?->format('Y-m-d\\TH:i')) }}"></div>
</div>
<div><label>ملف الفيديو (mp4 / webm / mov — حتى 500MB){{ isset($lecture->id) && $lecture->video_path ? ' — اتركه فارغاً للاحتفاظ بالفيديو الحالي' : '' }}</label><input type="file" name="video" class="field" accept="video/*"></div>
<div><label>ملفات مرفقة{{ isset($lecture->id) ? ' إضافية' : '' }} (PDF / PowerPoint / Word)</label><input type="file" name="files[]" multiple class="field"></div>
<button class="btn btn-primary">{{ isset($lecture->id) ? 'حفظ التعديلات' : 'حفظ المحاضرة' }}</button>
</form>
<p id="lectureOfflineStatus" class="text-xs font-bold mt-3 text-slate-500 dark:text-slate-400 max-w-2xl"></p>
@if(!isset($lecture->id))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('lectureForm');
  if (!form) return;
  var status = document.getElementById('lectureOfflineStatus');
  form.addEventListener('submit', async function (e) {
    if (navigator.onLine) return;
    e.preventDefault();
    var off = window.EduGateOffline;
    if (!off || !off.queueLecturerLecture) {
      if (status) { status.textContent = 'أنت بدون نت والمزامنة الأوفلاين غير متاحة — أعد تحميل الصفحة وحاول مجدداً.'; status.style.color = '#e11d48'; }
      return;
    }
    var fd = new FormData(form);
    var val = function (n) { var v = fd.get(n); return (v === null || v === '') ? null : v; };
    try {
      await off.queueLecturerLecture({
        section_id: {{ $section->id }},
        fields: {
          title: fd.get('title') || '',
          description: fd.get('description') || null,
          order: val('order') ? parseInt(val('order'), 10) : null,
          status: fd.get('status') || 'draft',
          week_number: val('week_number') ? parseInt(val('week_number'), 10) : null,
          published_at: val('published_at') || null,
        },
        videoFile: form.querySelector('input[name="video"]')?.files?.[0] || null,
        attachmentFiles: Array.from(form.querySelector('input[name="files[]"]')?.files || []),
      });
      if (status) { status.textContent = 'تم الحفظ أوفلاين — ستُنشأ المحاضرة عند عودة النت.'; status.style.color = '#0d9488'; }
      window.location.href = '{{ route('instructor.lectures.index', $section) }}';
    } catch (err) {
      if (status) { status.textContent = err.message || 'تعذّر حفظ المحاضرة أوفلاين — حاول مجدداً.'; status.style.color = '#e11d48'; }
    }
  });
});
</script>
@endpush
@endif
@endsection

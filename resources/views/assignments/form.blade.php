@extends('layouts.app')
@section('title', isset($assignment->id) ? 'تعديل واجب' : 'إنشاء واجب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ isset($assignment->id) ? 'تعديل واجب' : 'إنشاء واجب' }} — {{ $section->course->name }}</h2><p class="text-xs text-slate-400 mt-1">حدد عنوان الواجب وتعليماته وموعد تسليمه</p></div></div>
<form id="assignmentForm" method="POST" action="{{ isset($assignment->id) ? route('instructor.assignments.update', [$section, $assignment]) : route('instructor.assignments.store', $section) }}" enctype="multipart/form-data" class="card p-5 max-w-2xl space-y-4">
@csrf @if(isset($assignment->id)) @method('PUT') @endif
<div><label>العنوان</label><input name="title" class="field" value="{{ old('title', $assignment->title) }}" required></div>
<div><label>التعليمات</label><textarea name="description" class="field" rows="4" required>{{ old('description', $assignment->description) }}</textarea></div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div><label>يبدأ في</label><input type="datetime-local" name="start_at" class="field" value="{{ old('start_at', $assignment->start_at?->format('Y-m-d\\TH:i')) }}"></div>
  <div><label>موعد التسليم</label><input type="datetime-local" name="due_at" class="field" value="{{ old('due_at', $assignment->due_at?->format('Y-m-d\\TH:i')) }}" required></div>
  <div><label>الدرجة القصوى</label><input type="number" step="0.5" name="max_score" value="{{ old('max_score', $assignment->max_score ?? 20) }}" class="field" required></div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>الأسبوع (1-16)</label><select name="week_number" class="field"><option value="">بدون أسبوع</option>@for($w = 1; $w <= 16; $w++)<option value="{{ $w }}" {{ (string) old('week_number', $assignment->week_number) === (string) $w ? 'selected' : '' }}>الأسبوع {{ $w }}</option>@endfor</select></div>
  @if(isset($assignment->id))<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ old('status', $assignment->status) === 'active' ? 'selected' : '' }}>نشط</option><option value="draft" {{ old('status', $assignment->status) === 'draft' ? 'selected' : '' }}>مسودة</option><option value="closed" {{ old('status', $assignment->status) === 'closed' ? 'selected' : '' }}>مغلق</option></select></div>@endif
</div>
<div><label>تصنيف الدرجات (لسجل الدرجات)</label><select name="grade_category_id" class="field"><option value="">بدون تصنيف</option>@foreach(($categories ?? collect()) as $cat)<option value="{{ $cat->id }}" {{ (string) old('grade_category_id', $assignment->grade_category_id ?? (($categories ?? collect())->first()?->id ?? '')) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->weight_percent }}%)</option>@endforeach</select></div>
<div><label>ملف مرفق (اختياري){{ isset($assignment->id) && $assignment->attachment_path ? ' — اتركه فارغاً للاحتفاظ بالملف الحالي' : '' }}</label><input type="file" name="attachment" class="field"></div>
<button class="btn btn-primary">{{ isset($assignment->id) ? 'حفظ التعديلات' : 'إنشاء الواجب' }}</button>
</form>
<p id="assignmentOfflineStatus" class="text-xs font-bold mt-3 text-slate-500 dark:text-slate-400 max-w-2xl"></p>
@if(!isset($assignment->id))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('assignmentForm');
  if (!form) return;
  var status = document.getElementById('assignmentOfflineStatus');
  form.addEventListener('submit', async function (e) {
    if (navigator.onLine) return;
    e.preventDefault();
    var off = window.EduGateOffline;
    if (!off || !off.queueLecturerAssignment) {
      if (status) { status.textContent = 'أنت بدون نت والمزامنة الأوفلاين غير متاحة — أعد تحميل الصفحة وحاول مجدداً.'; status.style.color = '#e11d48'; }
      return;
    }
    var fd = new FormData(form);
    var val = function (n) { var v = fd.get(n); return (v === null || v === '') ? null : v; };
    try {
      await off.queueLecturerAssignment({
        section_id: {{ $section->id }},
        fields: {
          title: fd.get('title') || '',
          description: fd.get('description') || '',
          start_at: val('start_at') || null,
          due_at: val('due_at') || '',
          max_score: parseFloat(fd.get('max_score') || '20'),
          week_number: val('week_number') ? parseInt(val('week_number'), 10) : null,
          grade_category_id: val('grade_category_id') ? parseInt(val('grade_category_id'), 10) : null,
        },
        attachmentFile: form.querySelector('input[name="attachment"]')?.files?.[0] || null,
      });
      if (status) { status.textContent = 'تم الحفظ أوفلاين — سيُنشأ الواجب عند عودة النت.'; status.style.color = '#0d9488'; }
      window.location.href = '{{ route('instructor.assignments.index', $section) }}';
    } catch (err) {
      if (status) { status.textContent = err.message || 'تعذّر حفظ الواجب أوفلاين — حاول مجدداً.'; status.style.color = '#e11d48'; }
    }
  });
});
</script>
@endpush
@endif
@endsection

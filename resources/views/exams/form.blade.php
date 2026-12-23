@extends('layouts.app')
@section('title', isset($exam->id) ? 'تعديل اختبار' : 'إنشاء اختبار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ isset($exam->id) ? 'تعديل اختبار' : 'إنشاء اختبار' }} — {{ $section->course->name }}</h2><p class="text-xs text-slate-400 mt-1">حدد عنوان الاختبار ومواعيده ومدته</p></div></div>
<form id="examForm" method="POST" action="{{ isset($exam->id) ? route('instructor.exams.update', [$section, $exam]) : route('instructor.exams.store', $section) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if(isset($exam->id)) @method('PUT') @endif
<div><label>العنوان</label><input name="title" class="field" value="{{ old('title', $exam->title) }}" required></div>
<div><label>التعليمات</label><textarea name="instructions" class="field" rows="3">{{ old('instructions', $exam->instructions) }}</textarea></div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
  <div><label>يبدأ في</label><input type="datetime-local" name="start_at" class="field" value="{{ old('start_at', $exam->start_at?->format('Y-m-d\\TH:i')) }}" required></div>
  <div><label>ينتهي في</label><input type="datetime-local" name="end_at" class="field" value="{{ old('end_at', $exam->end_at?->format('Y-m-d\\TH:i')) }}" required></div>
  <div><label>المدة (دقيقة)</label><input type="number" name="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes ?? 30) }}" class="field" required></div>
  <div><label>الدرجة الكلية</label><input type="number" step="0.5" name="total_marks" value="{{ old('total_marks', $exam->total_marks ?? 20) }}" class="field" required></div>
</div>
<div><label>الحالة</label><select name="status" class="field"><option value="draft" {{ old('status', $exam->status) === 'draft' ? 'selected' : '' }}>مسودة</option><option value="published" {{ old('status', $exam->status ?? 'published') === 'published' ? 'selected' : '' }}>منشور</option><option value="closed" {{ old('status', $exam->status) === 'closed' ? 'selected' : '' }}>مغلق</option></select></div>
<div><label>تصنيف الدرجات (لسجل الدرجات)</label><select name="grade_category_id" class="field" style="max-width:320px"><option value="">بدون تصنيف</option>@foreach(($categories ?? collect()) as $cat)<option value="{{ $cat->id }}" {{ (string) old('grade_category_id', $exam->grade_category_id ?? (($categories ?? collect())->first()?->id ?? '')) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->weight_percent }}%)</option>@endforeach</select></div>
<div><label>الأسبوع (1-16)</label><select name="week_number" class="field" style="max-width:220px"><option value="">بدون أسبوع</option>@for($w = 1; $w <= 16; $w++)<option value="{{ $w }}" {{ (string) old('week_number', $exam->week_number) === (string) $w ? 'selected' : '' }}>الأسبوع {{ $w }}</option>@endfor</select></div>
<div><label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="shuffle_questions" value="1" {{ old('shuffle_questions', $exam->shuffle_questions ?? false) ? 'checked' : '' }}> خلط ترتيب الأسئلة لكل طالب (ترتيب مختلف لكل محاولة، وثابت عند تحديث الصفحة)</label></div>
<button class="btn btn-primary">{{ isset($exam->id) ? 'حفظ التعديلات' : 'إنشاء الاختبار' }}</button>
</form>
<p id="examOfflineStatus" class="text-xs font-bold mt-3 text-slate-500 dark:text-slate-400 max-w-2xl"></p>
@if(!isset($exam->id))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('examForm');
  if (!form) return;
  var status = document.getElementById('examOfflineStatus');
  form.addEventListener('submit', async function (e) {
    if (navigator.onLine) return;
    e.preventDefault();
    var off = window.EduGateOffline;
    if (!off || !off.queueLecturerExam) {
      if (status) { status.textContent = 'أنت بدون نت والمزامنة الأوفلاين غير متاحة — أعد تحميل الصفحة وحاول مجدداً.'; status.style.color = '#e11d48'; }
      return;
    }
    var fd = new FormData(form);
    var val = function (n) { var v = fd.get(n); return (v === null || v === '') ? null : v; };
    try {
      await off.queueLecturerExam({
        section_id: {{ $section->id }},
        fields: {
          title: fd.get('title') || '',
          instructions: fd.get('instructions') || null,
          start_at: val('start_at') || '',
          end_at: val('end_at') || '',
          duration_minutes: parseInt(fd.get('duration_minutes') || '30', 10),
          total_marks: parseFloat(fd.get('total_marks') || '20'),
          status: fd.get('status') || 'draft',
          week_number: val('week_number') ? parseInt(val('week_number'), 10) : null,
          grade_category_id: val('grade_category_id') ? parseInt(val('grade_category_id'), 10) : null,
          shuffle_questions: fd.get('shuffle_questions') ? true : false,
        },
        // الأسئلة تُضاف من صفحة الاختبار أونلاين لاحقاً (v1: الإنشاء الأوفلاين بلا أسئلة)
        questions: [],
      });
      if (status) { status.textContent = 'تم الحفظ أوفلاين — سيُنشأ الاختبار عند عودة النت (أضف أسئلته أونلاين).'; status.style.color = '#0d9488'; }
      window.location.href = '{{ route('instructor.exams.index', $section) }}';
    } catch (err) {
      if (status) { status.textContent = err.message || 'تعذّر حفظ الاختبار أوفلاين — حاول مجدداً.'; status.style.color = '#e11d48'; }
    }
  });
});
</script>
@endpush
@endif
@endsection

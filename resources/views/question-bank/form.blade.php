@extends('layouts.app')
@section('title', isset($item->id) ? 'تعديل سؤال في البنك' : 'إضافة سؤال إلى البنك')
@section('content')
@php
  $type = old('type', $item->type ?? 'multiple_choice');
  $mcqOptions = old('options', $item->type === 'multiple_choice' ? array_column($item->options ?? [], 'text') : []);
  $mcqCorrect = old('correct_index', null);
  if ($mcqCorrect === null && $item->type === 'multiple_choice') {
      foreach (($item->options ?? []) as $i => $o) { if (!empty($o['correct'])) { $mcqCorrect = $i; break; } }
  }
  $tfCorrect = old('correct_answer', $item->type === 'true_false' ? $item->correct_answer : 'صح');
  $accepted = old('accepted', $item->type === 'short_answer' ? ($item->correct_answer ?? []) : []);
  $pairs = old('pairs', $item->type === 'matching' ? ($item->options['pairs'] ?? []) : []);
  $numValue = old('num_value', $item->type === 'numerical' ? ($item->correct_answer['value'] ?? '') : '');
  $numTol = old('num_tolerance', $item->type === 'numerical' ? ($item->correct_answer['tolerance'] ?? 0) : 0);
@endphp
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ isset($item->id) ? 'تعديل سؤال' : 'إضافة سؤال' }} — بنك {{ $course->name }}</h2><p class="text-xs text-slate-400 mt-1">السؤال يُحفظ في بنك المساق ويُستخدم في أي اختبار من اختباراته</p></div></div>

@if(isset($item->id) && $usedCount > 0)
<div class="card p-4 mb-5 border-amber-200 dark:border-amber-900">
  <p class="text-xs font-bold text-amber-700 dark:text-amber-300 leading-7">⚠️ هذا السؤال مستخدم في {{ $usedCount }} اختبار @if($usedInPublished)منها اختبارات منشورة@else(مسودات)@endif — أي تعديل هنا سينعكس على كل تلك الاختبارات مباشرة.</p>
</div>
@endif

<form method="POST" action="{{ isset($item->id) ? route('instructor.question-bank.update', [$course, $item]) : route('instructor.question-bank.store', $course) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if(isset($item->id)) @method('PUT') @endif
<div><label>نص السؤال</label><textarea name="question_text" class="field" rows="2" required>{{ old('question_text', $item->question_text) }}</textarea></div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div><label>نوع السؤال</label><select name="type" id="bankType" class="field">
    @foreach(\App\Models\QuestionBankItem::TYPES as $t => $label)<option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ $label }}</option>@endforeach
  </select></div>
  <div><label>الدرجة</label><input type="number" step="0.5" min="0.5" name="marks" value="{{ old('marks', $item->marks ?? 5) }}" class="field" required></div>
  <div><label>الصعوبة</label><select name="difficulty" class="field">
    @foreach(\App\Models\QuestionBankItem::DIFFICULTIES as $d => $label)<option value="{{ $d }}" {{ old('difficulty', $item->difficulty ?? 'medium') === $d ? 'selected' : '' }}>{{ $label }}</option>@endforeach
  </select></div>
</div>
<div><label>وسوم (اختياري — افصل بفاصلة)</label><input name="tags" class="field" value="{{ old('tags', $item->tags) }}" placeholder="مثال: بايثون، أساسيات"></div>

{{-- اختيار من متعدد --}}
<div id="block-multiple_choice" class="space-y-3 type-block">
  <p class="text-[11px] text-slate-400 leading-6">اكتب الخيارات وحدد الخيار الصحيح بالدائرة بجانبه.</p>
  @for($i=0;$i<4;$i++)
  <div class="flex items-center gap-2">
    <input type="radio" name="correct_index" value="{{ $i }}" {{ (string) $mcqCorrect === (string) $i ? 'checked' : '' }} title="الخيار الصحيح">
    <input name="options[{{ $i }}]" class="field" value="{{ $mcqOptions[$i] ?? '' }}" placeholder="الخيار {{ $i+1 }}">
  </div>
  @endfor
</div>

{{-- صح / خطأ --}}
<div id="block-true_false" class="type-block" hidden>
  <label>الإجابة الصحيحة</label>
  <select name="correct_answer" class="field" style="max-width:220px">
    <option value="صح" {{ $tfCorrect === 'صح' ? 'selected' : '' }}>صح</option>
    <option value="خطأ" {{ $tfCorrect === 'خطأ' ? 'selected' : '' }}>خطأ</option>
  </select>
</div>

{{-- مقالي --}}
<div id="block-essay" class="type-block" hidden>
  <p class="text-[11px] text-slate-400 leading-6">السؤال المقالي يُصحح يدوياً من صفحة تصحيح المحاولة — لا توجد إجابة نموذجية هنا.</p>
</div>

{{-- إجابة قصيرة --}}
<div id="block-short_answer" class="space-y-3 type-block" hidden>
  <p class="text-[11px] text-slate-400 leading-6">الإجابات المقبولة (أي واحدة منها تُحسب صحيحة — المقارنة تتجاهل حالة الأحرف والفراغات الزائدة).</p>
  @for($i=0;$i<4;$i++)<div><label>إجابة مقبولة {{ $i+1 }}</label><input name="accepted[{{ $i }}]" class="field" value="{{ $accepted[$i] ?? '' }}"></div>@endfor
</div>

{{-- مطابقة --}}
<div id="block-matching" class="space-y-3 type-block" hidden>
  <p class="text-[11px] text-slate-400 leading-6">اكتب أزواج المطابقة (الطرف الأيمن يُخلط ترتيبه عند عرض السؤال للطالب).</p>
  @for($i=0;$i<4;$i++)
  <div class="grid grid-cols-2 gap-3">
    <div><label>الطرف الأول {{ $i+1 }}</label><input name="pairs[{{ $i }}][left]" class="field" value="{{ $pairs[$i]['left'] ?? '' }}"></div>
    <div><label>الطرف المطابق {{ $i+1 }}</label><input name="pairs[{{ $i }}][right]" class="field" value="{{ $pairs[$i]['right'] ?? '' }}"></div>
  </div>
  @endfor
</div>

{{-- عددي --}}
<div id="block-numerical" class="type-block" hidden>
  <div class="grid grid-cols-2 gap-4">
    <div><label>القيمة الصحيحة</label><input type="number" step="any" name="num_value" class="field" value="{{ $numValue }}"></div>
    <div><label>هامش الخطأ المقبول</label><input type="number" step="any" min="0" name="num_tolerance" class="field" value="{{ $numTol }}"></div>
  </div>
  <p class="text-[11px] text-slate-400 leading-6 mt-2">تُقبل أي إجابة ضمن القيمة ± الهامش (مثال: القيمة 3.14 والهامش 0.01 يقبل 3.13 حتى 3.15).</p>
</div>

<button class="btn btn-primary">{{ isset($item->id) ? 'حفظ التعديلات' : 'إضافة إلى البنك' }}</button>
<a class="btn btn-light" href="{{ route('instructor.question-bank.index', $course) }}">إلغاء</a>
</form>
@endsection
@push('scripts')
<script>
(function () {
  var sel = document.getElementById('bankType');
  if (!sel) return;
  function toggle() {
    document.querySelectorAll('.type-block').forEach(function (el) { el.hidden = true; });
    var block = document.getElementById('block-' + sel.value);
    if (block) block.hidden = false;
  }
  sel.addEventListener('change', toggle);
  toggle();
})();
</script>
@endpush

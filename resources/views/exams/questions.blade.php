@extends('layouts.app')
@section('title', 'أسئلة الاختبار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">أسئلة: {{ $exam->title }}</h2><p class="text-xs text-slate-400 mt-1">الدرجة الكلية: {{ $exam->total_marks }} — المدة: {{ $exam->duration_minutes }} دقيقة — {{ $exam->shuffle_questions ? 'ترتيب الأسئلة مخلوط لكل طالب' : 'ترتيب الأسئلة ثابت' }}</p></div></div>
<h3 class="font-extrabold text-sm dark:text-white mb-3">الأسئلة الحالية</h3>
<div class="card p-5 mb-6">
  <ol class="text-xs text-slate-600 dark:text-slate-300 space-y-3 list-decimal list-inside">
  @forelse($effective as $q)
    <li>
      <div class="flex flex-wrap justify-between items-start gap-2">
        <span>{{ $q['question_text'] }} <span class="text-slate-400">({{ \App\Models\QuestionBankItem::TYPES[$q['question_type']] ?? $q['question_type'] }} — {{ $q['marks'] }} علامة)</span>
        @if($q['source'] === 'bank')<span class="tag bg-brand-50 dark:bg-brand-900 text-brand-700 dark:text-brand-300">من البنك</span>@endif
        </span>
        <span class="flex gap-2">
        @if($q['source'] === 'inline')
          <a class="btn btn-sm btn-light" href="{{ route('instructor.exams.questions.edit', [$section, $exam, $q['source_id']]) }}">تعديل</a>
          <form method="POST" action="{{ route('instructor.exams.questions.destroy', [$section, $exam, $q['source_id']]) }}" onsubmit="return confirm('حذف السؤال؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form>
        @else
          <form method="POST" action="{{ route('instructor.exams.bank.detach', [$section, $exam, $q['source_id']]) }}" onsubmit="return confirm('إزالة هذا السؤال من الاختبار؟ (يبقى في البنك)')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">إزالة من الاختبار</button></form>
        @endif
        </span>
      </div>
      @if(in_array($q['question_type'], ['multiple_choice', 'true_false']))
      <ul class="mt-1 space-y-1 list-disc list-inside pr-5">@foreach($q['options'] as $o)<li>{{ $o['option_text'] }} @if($o['is_correct'])<span class="tag bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300">صحيحة</span>@endif</li>@endforeach</ul>
      @elseif($q['question_type'] === 'matching')
      <ul class="mt-1 space-y-1 list-disc list-inside pr-5">@foreach($q['matching_pairs'] as $p)<li>{{ $p['left'] }} ← {{ $p['right'] }}</li>@endforeach</ul>
      @elseif($q['question_type'] === 'short_answer')
      <p class="mt-1 pr-5 text-slate-400">الإجابات المقبولة: {{ implode('، ', $q['correct_answer'] ?? []) }}</p>
      @elseif($q['question_type'] === 'numerical')
      <p class="mt-1 pr-5 text-slate-400">القيمة الصحيحة: {{ $q['correct_answer']['value'] ?? '—' }} ± {{ $q['correct_answer']['tolerance'] ?? 0 }}</p>
      @endif
    </li>
  @empty
    <li>لا توجد أسئلة بعد.</li>
  @endforelse
  </ol>
</div>

{{-- إضافة أسئلة من بنك المساق --}}
<h3 class="font-extrabold text-sm dark:text-white mb-3">من بنك الأسئلة — {{ $section->course->name }}</h3>
<div class="card p-5 mb-6">
@if($bankItems->isEmpty())
<p class="text-xs text-slate-500 dark:text-slate-400">لا توجد أسئلة في البنك بعد — <a class="text-brand-600 dark:text-brand-400 font-bold" href="{{ route('instructor.question-bank.index', $section->course) }}">افتح بنك الأسئلة</a> لإضافة أسئلة أولاً.</p>
@else
<form method="POST" action="{{ route('instructor.exams.bank.attach', [$section, $exam]) }}" class="mb-0">
@csrf
<div class="space-y-3">
@foreach($bankItems as $item)
  <label class="flex flex-wrap items-start gap-2 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer border-b border-slate-100 dark:border-slate-800 pb-3 last:border-0 last:pb-0">
    <input type="checkbox" name="bank_items[]" value="{{ $item->id }}" class="mt-1">
    <span class="flex-1">{{ $item->question_text }} <span class="text-slate-400">({{ \App\Models\QuestionBankItem::TYPES[$item->type] }} — {{ $item->marks }} علامة — {{ \App\Models\QuestionBankItem::DIFFICULTIES[$item->difficulty] }})</span> @if($item->exams_count > 0)<span class="tag bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300">مستخدم في {{ $item->exams_count }} اختبار</span>@endif</span>
    <span class="flex items-center gap-1">علامة مخصصة: <input type="number" step="0.5" min="0.5" name="marks[{{ $item->id }}]" class="field" style="max-width:90px; padding:6px 10px" placeholder="{{ $item->marks }}"></span>
  </label>
@endforeach
</div>
<button class="btn btn-primary mt-4">إضافة المحدد إلى الاختبار</button>
</form>
@endif
</div>

<h3 class="font-extrabold text-sm dark:text-white mb-3">{{ isset($editing) ? 'تعديل سؤال' : 'إضافة سؤال مباشر' }}</h3>
<form method="POST" action="{{ isset($editing) ? route('instructor.exams.questions.update', [$section, $exam, $editing]) : route('instructor.exams.questions.store', [$section, $exam]) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if(isset($editing)) @method('PUT') @endif
<div><label>نص السؤال</label><textarea name="question_text" class="field" rows="2" required>{{ old('question_text', $editing->question_text ?? '') }}</textarea></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><label>نوع السؤال</label><select name="question_type" class="field"><option value="multiple_choice" {{ old('question_type', $editing->question_type ?? '') === 'multiple_choice' ? 'selected' : '' }}>اختيار من متعدد</option><option value="true_false" {{ old('question_type', $editing->question_type ?? '') === 'true_false' ? 'selected' : '' }}>صح / خطأ</option><option value="essay" {{ old('question_type', $editing->question_type ?? '') === 'essay' ? 'selected' : '' }}>مقالي</option></select></div>
  <div><label>الدرجة</label><input type="number" step="0.5" name="marks" value="{{ old('marks', $editing->marks ?? 5) }}" class="field" required></div>
</div>
<p class="text-[11px] text-slate-400 leading-6">للأسئلة الموضوعية: اكتب الخيارات وحدد رقم الخيار الصحيح (يبدأ من 0). للمقالي اترك الخيارات فارغة.</p>
@for($i=0;$i<4;$i++)<div><label>الخيار {{ $i+1 }}</label><input name="options[{{ $i }}]" class="field" value="{{ old('options.'.$i, isset($editing) ? ($editing->options[$i]->option_text ?? '') : '') }}"></div>@endfor
<div><label>رقم الخيار الصحيح (0-3)</label><input type="number" name="correct_index" min="0" max="3" class="field" style="max-width:150px" value="{{ old('correct_index', isset($editing) ? $editing->options->search(fn ($o) => $o->is_correct) : '') }}"></div>
<button class="btn btn-primary">{{ isset($editing) ? 'حفظ التعديلات' : 'إضافة السؤال' }}</button>
@if(isset($editing))<a class="btn btn-light" href="{{ route('instructor.exams.questions', [$section, $exam]) }}">إلغاء التعديل</a>@endif
</form>
@endsection

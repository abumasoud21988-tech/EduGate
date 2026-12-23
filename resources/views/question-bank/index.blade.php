@extends('layouts.app')
@section('title', 'بنك أسئلة ' . $course->name)
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">بنك أسئلة: {{ $course->name }}</h2><p class="text-xs text-slate-400 mt-1">{{ $course->course_code }} — الأسئلة هنا مشتركة بين كل شعب المساق</p></div>@if(!$readOnly)<a class="btn btn-primary" href="{{ route('instructor.question-bank.create', $course) }}">+ إضافة سؤال للبنك</a>@endif</div>

{{-- عدد الأسئلة حسب النوع --}}
<div class="flex flex-wrap gap-2 mb-5">
@php $typeNames = \App\Models\QuestionBankItem::TYPES; @endphp
@foreach($typeNames as $t => $label)<span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $label }}: {{ $counts[$t] ?? 0 }}</span>@endforeach
<span class="tag bg-brand-50 dark:bg-brand-900 text-brand-700 dark:text-brand-300">المجموع: {{ $counts->sum() }}</span>
</div>

{{-- فلاتر --}}
<form method="GET" class="card p-4 mb-5 flex flex-wrap gap-3 items-end">
<div class="flex-1 min-w-[200px]"><label>بحث في النص أو الوسوم</label><input name="q" class="field" value="{{ $filters['q'] ?? '' }}" placeholder="مثال: بايثون"></div>
<div><label>النوع</label><select name="type" class="field"><option value="">كل الأنواع</option>@foreach($typeNames as $t => $label)<option value="{{ $t }}" {{ ($filters['type'] ?? '') === $t ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div><label>الصعوبة</label><select name="difficulty" class="field"><option value="">كل المستويات</option>@foreach(\App\Models\QuestionBankItem::DIFFICULTIES as $d => $label)<option value="{{ $d }}" {{ ($filters['difficulty'] ?? '') === $d ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<button class="btn btn-light">تصفية</button>
@if(!empty($filters['type']) || !empty($filters['difficulty']) || !empty($filters['q']))<a class="btn btn-light" href="{{ $readOnly ? route('supervisor.question-bank.index', $course) : route('instructor.question-bank.index', $course) }}">إلغاء التصفية</a>@endif
</form>

<div class="card table-wrap"><table><thead><tr><th>السؤال</th><th>النوع</th><th>الصعوبة</th><th>العلامة</th><th>الوسوم</th><th>مستخدم في</th><th>الدكتور</th>@if(!$readOnly)<th>إجراءات</th>@endif</tr></thead>
<tbody>
@forelse($items as $item)
<tr>
  <td style="white-space:normal; min-width:260px"><span class="text-xs font-bold dark:text-white">{{ Str::limit($item->question_text, 90) }}</span></td>
  <td><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ \App\Models\QuestionBankItem::TYPES[$item->type] }}</span></td>
  <td>{{ \App\Models\QuestionBankItem::DIFFICULTIES[$item->difficulty] ?? $item->difficulty }}</td>
  <td>{{ $item->marks }}</td>
  <td>{{ $item->tags ?? '—' }}</td>
  <td>@if($item->exams_count > 0)<span class="tag bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300">{{ $item->exams_count }} اختبار</span>@else<span class="text-slate-400">—</span>@endif</td>
  <td>{{ $item->instructor?->name ?? '—' }}</td>
  @if(!$readOnly)
  <td><div class="flex gap-2">
    <a class="btn btn-sm btn-light" href="{{ route('instructor.question-bank.edit', [$course, $item]) }}">تعديل</a>
    @if(in_array($item->id, $itemsWithAttempts))
      <span class="tag bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300" title="مستخدم في اختبار له محاولات مسلَّمة">لا يُحذف</span>
    @else
      <form method="POST" action="{{ route('instructor.question-bank.destroy', [$course, $item]) }}" onsubmit="return confirm('حذف هذا السؤال من البنك؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form>
    @endif
  </div></td>
  @endif
</tr>
@empty
<tr><td colspan="8" class="text-center text-slate-400">لا توجد أسئلة مطابقة — أضف أول سؤال للبنك.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection

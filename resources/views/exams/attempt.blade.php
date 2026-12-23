@extends('layouts.app')
@section('title', 'تصحيح محاولة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تصحيح محاولة: {{ $attempt->exam->title }}</h2><p class="text-xs text-slate-400 mt-1">الطالب: {{ $attempt->student->name }} — الحالة: {{ $attempt->status_label }} — العلامة الحالية: {{ $attempt->score ?? '—' }} من {{ $attempt->exam->total_marks }}</p></div><a class="btn btn-light" href="{{ route('instructor.exams.attempts', [$attempt->exam->section, $attempt->exam]) }}">كل المحاولات</a></div>
<form method="POST" action="{{ route('instructor.exams.grade-essay', $attempt) }}" class="space-y-4 max-w-3xl">
@csrf
@foreach($attempt->answers as $a)
@php $rq = $a->resolvedQuestion(); @endphp
<div class="card p-5">
  <p class="text-xs font-bold dark:text-white leading-7"><strong>سؤال ({{ $rq['marks'] }} علامة):</strong> {{ $rq['text'] }}</p>
  @if($rq['type'] === 'essay')
    <p class="text-xs text-slate-500 dark:text-slate-400 leading-7 mt-2 whitespace-pre-wrap">{{ $a->answer_text ?? '— لم يجب —' }}</p>
    <div class="mt-3 flex items-center gap-2"><label class="text-xs font-bold text-slate-600 dark:text-slate-300">العلامة الممنوحة (حتى {{ $rq['marks'] }}):</label><input type="number" step="0.5" min="0" max="{{ $rq['marks'] }}" name="answers[{{ $a->id }}]" value="{{ $a->awarded_marks }}" class="field" style="max-width:120px"></div>
  @else
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">إجابة الطالب: <strong>{{ $a->displayAnswer() }}</strong> — العلامة الممنوحة تلقائياً: <strong>{{ $a->awarded_marks ?? '—' }}</strong></p>
  @endif
</div>
@endforeach
<button class="btn btn-primary">حفظ التصحيح</button>
</form>
@endsection

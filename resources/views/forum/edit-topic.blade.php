@extends('layouts.app')
@section('title', 'تعديل الموضوع')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تعديل الموضوع</h2><p class="text-xs text-slate-400 mt-1">{{ $section->course->name }} شعبة {{ $section->section_number }}</p></div></div>
<form method="POST" action="{{ route('forum.update', [$section, $topic]) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @method('PUT')
<div><label>عنوان الموضوع</label><input name="title" class="field" required minlength="3" maxlength="200" value="{{ old('title', $topic->title) }}"></div>
<div><label>نص الموضوع</label><textarea name="body" class="field" rows="6" required maxlength="5000">{{ old('body', $topic->body) }}</textarea></div>
<div class="flex gap-2"><button class="btn btn-primary">حفظ التعديلات</button><a class="btn btn-light" href="{{ route('forum.show', [$section, $topic]) }}">إلغاء</a></div>
</form>
@endsection

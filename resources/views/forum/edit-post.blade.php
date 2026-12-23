@extends('layouts.app')
@section('title', 'تعديل الرد')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">تعديل الرد</h2><p class="text-xs text-slate-400 mt-1">{{ $topic->title }}</p></div></div>
<form method="POST" action="{{ route('forum.posts.update', [$section, $topic, $post]) }}" class="card p-5 max-w-2xl space-y-4">
@csrf @method('PUT')
<div><label>نص الرد</label><textarea name="body" class="field" rows="5" required maxlength="5000">{{ old('body', $post->body) }}</textarea></div>
<div class="flex gap-2"><button class="btn btn-primary">حفظ التعديلات</button><a class="btn btn-light" href="{{ route('forum.show', [$section, $topic]) }}">إلغاء</a></div>
</form>
@endsection

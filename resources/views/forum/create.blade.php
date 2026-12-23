@extends('layouts.app')
@section('title', 'موضوع جديد')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">موضوع جديد — {{ $section->course->name }} شعبة {{ $section->section_number }}</h2><p class="text-xs text-slate-400 mt-1">سيتم إشعار دكتور الشعبة بموضوعك</p></div></div>
<form method="POST" action="{{ route('forum.store', $section) }}" class="card p-5 max-w-2xl space-y-4">
@csrf
<div><label>عنوان الموضوع</label><input name="title" class="field" required minlength="3" maxlength="200" value="{{ old('title') }}"></div>
<div><label>نص الموضوع</label><textarea name="body" class="field" rows="6" required maxlength="5000">{{ old('body') }}</textarea></div>
<div class="flex gap-2"><button class="btn btn-primary">نشر الموضوع</button><a class="btn btn-light" href="{{ route('forum.index', $section) }}">إلغاء</a></div>
</form>
@endsection

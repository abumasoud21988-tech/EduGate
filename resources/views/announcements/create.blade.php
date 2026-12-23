@extends('layouts.app')
@section('title', 'إرسال إعلان')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">إرسال إعلان — {{ $section->course->name }} شعبة {{ $section->section_number }}</h2><p class="text-xs text-slate-400 mt-1">سيصل الإعلان إلى جميع طلاب الشعبة</p></div></div>
<form method="POST" action="{{ route('instructor.announcements.store', $section) }}" class="card p-5 max-w-2xl space-y-4">
@csrf
<div><label>عنوان الإعلان</label><input name="title" class="field" required></div>
<div><label>نص الإعلان</label><textarea name="body" class="field" rows="4" required></textarea></div>
<button class="btn btn-primary">إرسال إلى جميع طلاب الشعبة</button>
</form>
@endsection

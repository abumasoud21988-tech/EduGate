@extends('layouts.app')
@section('title', 'تعديل حدث')
@section('content')
<div class="card p-5 md:p-6 max-w-2xl mx-auto">
  <h1 class="font-extrabold text-base dark:text-white mb-1 flex items-center gap-2"><i data-lucide="calendar-pen" class="w-5 h-5 text-brand-600"></i> تعديل حدث</h1>
  <p class="text-[11px] text-slate-400 mb-5">
    @if($event->isPersonal()) حدث شخصي — يظهر لك وحدك فقط.
    @else حدث شعبة: {{ $event->section?->displayName() }} — يظهر لكل طلاب الشعبة. @endif
  </p>
  <form method="POST" action="{{ route('calendar.events.update', $event) }}" class="space-y-4">
    @csrf @method('PUT')
    <div><label>عنوان الحدث</label><input name="title" class="field" required minlength="3" maxlength="200" value="{{ old('title', $event->title) }}"></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label>يبدأ</label><input type="datetime-local" name="start_at" class="field" required value="{{ old('start_at', $event->start_at->format('Y-m-d\TH:i')) }}"></div>
      <div><label>ينتهي (اختياري)</label><input type="datetime-local" name="end_at" class="field" value="{{ old('end_at', $event->end_at?->format('Y-m-d\TH:i')) }}"></div>
    </div>
    <div><label>وصف (اختياري)</label><textarea name="description" class="field" rows="3" maxlength="5000">{{ old('description', $event->description) }}</textarea></div>
    <div class="flex gap-2">
      <button class="btn btn-primary">حفظ التعديلات</button>
      <a class="btn btn-light" href="{{ route('calendar.index') }}">إلغاء</a>
    </div>
  </form>
</div>
@endsection

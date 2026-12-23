@extends('layouts.app')
@section('title', $topic->title)
@section('content')
@php
  $user = auth()->user();
  $canPost = ($user->hasRole('instructor') && $user->isInstructorOf($section))
    || ($user->hasRole('student') && $user->isEnrolledIn($section));
  $isInstructor = $user->hasRole('instructor') && $user->isInstructorOf($section);
  $canModerateTopic = $topic->user_id === $user->id || $isInstructor;
@endphp
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <a class="text-xs text-brand-600 dark:text-brand-400 font-bold" href="{{ route('forum.index', $section) }}">← منتدى {{ $section->course->name }} شعبة {{ $section->section_number }}</a>
    <h2 class="text-lg font-extrabold dark:text-white mt-1 leading-relaxed">{{ $topic->title }}</h2>
    <p class="text-xs text-slate-400 mt-1">بواسطة {{ $topic->authorName() }} — {{ $topic->created_at->diffForHumans() }} — {{ $topic->views_count }} مشاهدة — {{ $topic->posts()->count() }} رد</p>
  </div>
  <div class="flex gap-2 flex-wrap">
    @if($isInstructor)
    <form method="POST" action="{{ route('forum.pin', [$section, $topic]) }}">@csrf<button class="btn btn-sm btn-light">{{ $topic->is_pinned ? 'إلغاء التثبيت' : 'تثبيت الموضوع' }}</button></form>
    <form method="POST" action="{{ route('forum.lock', [$section, $topic]) }}">@csrf<button class="btn btn-sm btn-light">{{ $topic->is_locked ? 'فتح الموضوع' : 'قفل الموضوع' }}</button></form>
    @endif
    @if($canModerateTopic)
    <a class="btn btn-sm btn-light" href="{{ route('forum.edit', [$section, $topic]) }}">تعديل الموضوع</a>
    @endif
    @if($isInstructor)
    <form method="POST" action="{{ route('forum.destroy', [$section, $topic]) }}" onsubmit="return confirm('حذف الموضوع وكل ردوده؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف الموضوع</button></form>
    @endif
  </div>
</div>

@if($topic->is_pinned)<div class="card p-3 mb-4 bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800"><p class="text-xs font-bold text-amber-700 dark:text-amber-300">📌 هذا الموضوع مثبّت من دكتور المساق.</p></div>@endif
@if($topic->is_locked)<div class="card p-3 mb-4 bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800"><p class="text-xs font-bold text-rose-700 dark:text-rose-300">🔒 هذا الموضوع مغلق، لا يمكن إضافة ردود جديدة.</p></div>@endif

{{-- المنشور الأصلي --}}
<div class="card p-5 mb-5">
  <div class="flex gap-3">
    <div class="w-10 h-10 shrink-0 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-xs">{{ mb_substr($topic->authorName(), 0, 2) }}</div>
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-2 flex-wrap"><span class="text-xs font-extrabold dark:text-white">{{ $topic->authorName() }}</span><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">صاحب الموضوع</span><span class="text-[10px] text-slate-400">{{ $topic->created_at->diffForHumans() }}</span></div>
      <p class="text-sm text-slate-600 dark:text-slate-300 leading-8 mt-2 whitespace-pre-line">{{ $topic->body }}</p>
    </div>
  </div>
</div>

{{-- الردود --}}
<div class="card p-5 mb-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-4">الردود ({{ $topic->posts()->count() }})</h3>
  @forelse($posts as $post)
  <div class="py-4 border-b border-slate-100 dark:border-slate-800 last:border-0">
    <div class="flex gap-3">
      <div class="w-9 h-9 shrink-0 rounded-full bg-tealx-500/15 text-tealx-700 dark:text-tealx-300 flex items-center justify-center font-extrabold text-xs">{{ mb_substr($post->authorName(), 0, 2) }}</div>
      <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-xs font-extrabold dark:text-white">{{ $post->authorName() }}</span>
          <span class="text-[10px] text-slate-400">{{ $post->created_at->diffForHumans() }}</span>
          @if($canPost && ! $topic->is_locked)
          <button type="button" class="text-[11px] text-brand-600 dark:text-brand-400 font-bold" onclick="replyTo({{ $post->id }}, '{{ addslashes($post->authorName()) }}')">رد</button>
          @endif
          @if($post->user_id === $user->id || $isInstructor)
          <a class="text-[11px] text-slate-500 dark:text-slate-400 font-bold" href="{{ route('forum.posts.edit', [$section, $topic, $post]) }}">تعديل</a>
          <form method="POST" action="{{ route('forum.posts.destroy', [$section, $topic, $post]) }}" class="inline" onsubmit="return confirm('حذف هذا الرد؟ سيتم حذف جميع الردود المتفرعة تحته أيضاً.')">@csrf @method('DELETE')<button class="text-[11px] text-rose-600 font-bold">حذف</button></form>
          @endif
        </div>
        <p class="text-sm text-slate-600 dark:text-slate-300 leading-8 mt-1 whitespace-pre-line">{{ $post->body }}</p>
        {{-- الردود المتفرعة --}}
        @foreach($post->replies as $reply)
        <div class="flex gap-3 mt-4 mr-6 pr-4 border-r-2 border-brand-200 dark:border-brand-800">
          <div class="w-8 h-8 shrink-0 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-extrabold text-[10px]">{{ mb_substr($reply->authorName(), 0, 2) }}</div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-xs font-extrabold dark:text-white">{{ $reply->authorName() }}</span>
              <span class="text-[10px] text-slate-400">رد على {{ $post->authorName() }} — {{ $reply->created_at->diffForHumans() }}</span>
              @if($reply->user_id === $user->id || $isInstructor)
              <a class="text-[11px] text-slate-500 dark:text-slate-400 font-bold" href="{{ route('forum.posts.edit', [$section, $topic, $reply]) }}">تعديل</a>
              <form method="POST" action="{{ route('forum.posts.destroy', [$section, $topic, $reply]) }}" class="inline" onsubmit="return confirm('حذف هذا الرد؟')">@csrf @method('DELETE')<button class="text-[11px] text-rose-600 font-bold">حذف</button></form>
              @endif
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-300 leading-8 mt-1 whitespace-pre-line">{{ $reply->body }}</p>
          </div>
        </div>
        @endforeach
      </div>
    </div>
  </div>
  @empty
  <p class="text-xs text-slate-400">لا توجد ردود بعد. كن أول من يرد!</p>
  @endforelse
  <div class="mt-4">{{ $posts->links() }}</div>
</div>

{{-- نموذج الرد --}}
@if($canPost && ! $topic->is_locked)
<form method="POST" action="{{ route('forum.posts.store', [$section, $topic]) }}" class="card p-5">
@csrf
<input type="hidden" name="parent_id" id="parent_id" value="">
<div id="replyTarget" class="hidden mb-3"><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">ترد على: <span id="replyTargetName"></span></span> <button type="button" class="text-[11px] text-slate-500 font-bold" onclick="cancelReply()">إلغاء الرد المتفرع</button></div>
<div><label>اكتب ردك</label><textarea name="body" id="replyBody" class="field" rows="4" required maxlength="5000" placeholder="شارك رأيك أو سؤالك...">{{ old('body') }}</textarea></div>
<button class="btn btn-primary mt-3">نشر الرد</button>
</form>
@elseif($topic->is_locked)
<p class="text-xs text-slate-400">الموضوع مغلق.</p>
@else
<p class="text-xs text-slate-400">المشرف والمدير يطّلعان على المنتدى للقراءة فقط.</p>
@endif
@endsection

@push('scripts')
<script>
function replyTo(postId, authorName) {
  document.getElementById('parent_id').value = postId;
  document.getElementById('replyTargetName').textContent = authorName;
  document.getElementById('replyTarget').classList.remove('hidden');
  document.getElementById('replyBody').focus();
  document.getElementById('replyBody').scrollIntoView({behavior: 'smooth', block: 'center'});
}
function cancelReply() {
  document.getElementById('parent_id').value = '';
  document.getElementById('replyTarget').classList.add('hidden');
}
</script>
@endpush

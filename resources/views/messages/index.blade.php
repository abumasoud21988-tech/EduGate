@extends('layouts.app')
@section('title', 'الرسائل')
@section('content')
@php
  $u = auth()->user();
  $msgScope = $u->hasRole('student')
    ? 'مع دكاترة شعبك ومشرفي كليتك ومدير النظام'
    : ($u->hasRole('instructor')
      ? 'مع طلاب شعبك والدكاترة والمشرفين ومدير النظام'
      : ($u->hasRole('supervisor') ? 'مع أعضاء كليتك ومدير النظام' : 'مع جميع المستخدمين'));
@endphp
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">الرسائل</h2>
    <p class="text-xs text-slate-400 mt-1">مراسلات مباشرة {{ $msgScope }} — حسب صلاحياتك</p>
  </div>
  <a class="btn btn-sm btn-primary" href="{{ route('messages.create') }}">رسالة جديدة</a>
</div>

<div class="card p-5">
  @forelse($conversations as $c)
  @php $other = $c->otherParticipant(auth()->user()); $last = $c->lastMessage; @endphp
  <a href="{{ route('messages.show', $c) }}" class="flex gap-3 py-3 border-b border-slate-100 dark:border-slate-800 last:border-0 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-xl px-2 -mx-2">
    <div class="w-10 h-10 shrink-0 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-xs">{{ $other ? mb_substr($other->name, 0, 2) : '؟؟' }}</div>
    <div class="flex-1 min-w-0">
      <div class="flex justify-between gap-2">
        <span class="font-bold text-sm dark:text-white {{ $c->unread_count ? 'text-brand-700 dark:text-brand-300' : '' }}">{{ $other ? $other->name : 'مستخدم محذوف' }}</span>
        <span class="text-[10px] text-slate-400 shrink-0">{{ $last ? $last->created_at->diffForHumans() : $c->created_at->diffForHumans() }}</span>
      </div>
      @if($other)<p class="text-[10px] text-slate-400 mt-0.5">{{ \App\Support\Messaging::roleLabel($other) }}</p>@endif
      <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">{{ $last ? ($last->sender_id === auth()->id() ? 'أنت: ' : '') . $last->body : 'لا توجد رسائل بعد.' }}</p>
    </div>
    @if($c->unread_count)
    <span class="shrink-0 self-center bg-rose-500 text-white text-[10px] font-bold rounded-full min-w-[20px] h-5 px-1.5 flex items-center justify-center">{{ $c->unread_count }}</span>
    @endif
  </a>
  @empty
  <p class="text-xs text-slate-400">لا توجد محادثات بعد. ابدأ برسالة جديدة من الزر أعلاه.</p>
  @endforelse
</div>
@endsection

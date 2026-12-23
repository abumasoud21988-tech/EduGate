@extends('layouts.app')
@section('title', 'رسالة جديدة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">رسالة جديدة</h2>
    <p class="text-xs text-slate-400 mt-1">اختر مستلماً من القائمة — تظهر فقط الأشخاص المسموح لك بمراسلتهم</p>
  </div>
  <a class="btn btn-sm btn-light" href="{{ route('messages.index') }}">عودة إلى الرسائل</a>
</div>

<form method="GET" action="{{ route('messages.create') }}" class="card p-4 mb-5 flex gap-2 flex-wrap items-end">
  <div class="flex-1 min-w-[220px]"><label>بحث بالاسم أو البريد</label><input name="q" value="{{ $search }}" class="field" placeholder="ابحث عن اسم..."></div>
  <button class="btn btn-primary">بحث</button>
  @if($search)<a class="btn btn-light" href="{{ route('messages.create') }}">إظهار الكل</a>@endif
</form>

<form method="POST" action="{{ route('messages.store') }}" class="card p-5">
  @csrf
  <div class="space-y-5">
    @forelse($groups as $group)
    <div>
      <h3 class="text-xs font-extrabold text-slate-500 dark:text-slate-400 mb-2">{{ $group['label'] }}</h3>
      <div class="space-y-1">
        @foreach($group['users'] as $u)
        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
          <input type="radio" name="recipient_id" value="{{ $u->id }}" class="accent-[#176da8]" {{ $preselected && (int) $preselected->id === (int) $u->id ? 'checked' : '' }} required>
          <span class="w-9 h-9 shrink-0 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-[11px]">{{ mb_substr($u->name, 0, 2) }}</span>
          <span class="flex-1 min-w-0">
            <span class="block text-[13px] font-bold dark:text-white">{{ $u->name }}</span>
            <span class="block text-[11px] text-slate-400 truncate">{{ $u->email }}{{ $u->university_id ? ' — ' . $u->university_id : '' }}</span>
          </span>
        </label>
        @endforeach
      </div>
    </div>
    @empty
    <p class="text-xs text-slate-400">لا يوجد مستلمون مطابقون لبحثك.</p>
    @endforelse
  </div>

  <div class="mt-5">
    <label>نص الرسالة</label>
    <textarea name="body" rows="4" class="field" placeholder="اكتب رسالتك الأولى هنا..." maxlength="2000" required></textarea>
  </div>
  <button class="btn btn-primary mt-4">إرسال الرسالة</button>
</form>
@endsection

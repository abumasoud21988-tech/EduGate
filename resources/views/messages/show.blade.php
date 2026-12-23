@extends('layouts.app')
@section('title', 'محادثة مع ' . ($other ? $other->name : 'مستخدم محذوف'))
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div class="flex items-center gap-3">
    <div class="w-11 h-11 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-sm">{{ $other ? mb_substr($other->name, 0, 2) : '؟؟' }}</div>
    <div>
      <h2 class="text-lg font-extrabold dark:text-white">{{ $other ? $other->name : 'مستخدم محذوف' }}</h2>
      @if($other)<p class="text-xs text-slate-400 mt-0.5">{{ \App\Support\Messaging::roleLabel($other) }} — {{ $other->email }}</p>@endif
    </div>
  </div>
  <a class="btn btn-sm btn-light" href="{{ route('messages.index') }}">عودة إلى الرسائل</a>
</div>

<div class="card p-5">
  <div class="space-y-3">
    @forelse($messages as $m)
    @php $mine = (int) $m->sender_id === (int) auth()->id(); @endphp
    <div class="flex {{ $mine ? 'justify-start' : 'justify-end' }}">
      <div class="max-w-[80%] md:max-w-[65%]">
        <div class="px-4 py-3 rounded-2xl text-[13px] leading-6 {{ $mine ? 'bg-brand-600 text-white rounded-tr-sm' : 'bg-slate-100 dark:bg-slate-800 dark:text-slate-100 rounded-tl-sm' }}">
          <div class="text-[10px] font-bold mb-1 {{ $mine ? 'text-blue-100' : 'text-slate-400' }}">{{ $mine ? 'أنت' : $m->senderName() }}</div>
          {{ $m->body }}
        </div>
        <div class="text-[10px] text-slate-400 mt-1 {{ $mine ? 'text-left' : 'text-right' }}">
          {{ $m->created_at->format('Y-m-d H:i') }}
          @if($mine)
            — {{ $m->read_at ? 'تمت القراءة ✓' : 'تم الإرسال' }}
          @endif
        </div>
      </div>
    </div>
    @empty
    <p class="text-xs text-slate-400 text-center py-6">لا توجد رسائل في هذه المحادثة بعد.</p>
    @endforelse
  </div>
  <div class="mt-4">{{ $messages->links() }}</div>
</div>

<form method="POST" action="{{ route('messages.reply', $conversation) }}" class="card p-4 mt-5 flex gap-2 items-start">
  @csrf
  <textarea name="body" rows="2" class="field flex-1" placeholder="اكتب رسالتك هنا..." maxlength="2000" required></textarea>
  <button class="btn btn-primary shrink-0">إرسال</button>
</form>
<p class="text-[10px] text-slate-400 mt-2">الرسائل داخل المنصة فقط — بحد أقصى 2000 حرف للرسالة.</p>
@endsection

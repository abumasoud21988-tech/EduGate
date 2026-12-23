@extends('layouts.app')
@section('title', 'الملف الشخصي')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div><h2 class="text-lg font-extrabold dark:text-white">الملف الشخصي</h2><p class="text-xs text-slate-400 mt-1">{{ $user->name }} — {{ $user->email }}</p></div>
</div>
<div class="card p-6 max-w-xl">
  <div class="flex items-center gap-4 mb-5">
    @if($user->avatar_path)
      <img src="{{ \App\Support\SecureUpload::url($user->avatar_path) }}" alt="الصورة الشخصية" class="w-20 h-20 rounded-full object-cover">
    @else
      <div class="w-20 h-20 rounded-full bg-brand-100 dark:bg-brand-900 text-brand-700 dark:text-brand-300 flex items-center justify-center font-extrabold text-xl">{{ mb_substr($user->name, 0, 2) }}</div>
    @endif
    <div>
      <div class="font-extrabold dark:text-white">{{ $user->name }}</div>
      <div class="text-xs text-slate-400 mt-1">{{ $user->email }}</div>
      @if($user->university_id)<div class="text-xs text-slate-400">{{ $user->university_id }}</div>@endif
    </div>
  </div>
  <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="space-y-3">
    @csrf
    <label class="block text-xs font-bold dark:text-white">صورة شخصية جديدة (jpeg أو png، حتى 2MB)</label>
    <input type="file" name="avatar" accept="image/jpeg,image/png" required class="block w-full text-xs">
    <button class="btn btn-primary">رفع الصورة</button>
  </form>
  @if($user->avatar_path)
  <form method="POST" action="{{ route('profile.avatar.delete') }}" class="mt-3" onsubmit="return confirm('حذف الصورة الشخصية؟')">
    @csrf @method('DELETE')
    <button class="btn btn-danger">حذف الصورة</button>
  </form>
  @endif
</div>
@endsection

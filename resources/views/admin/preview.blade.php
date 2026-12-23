@extends('layouts.app')
@section('title', 'معاينة واجهات الأدوار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">معاينة واجهات الأدوار</h2><p class="text-xs text-slate-400 mt-1">تصفح المنصة كما يراها الطالب أو المشرف الأكاديمي أو الدكتور — للفحص فقط، ولن تُحفظ أي تعديلات باسمك أثناء المعاينة.</p></div></div>

<div class="card p-4 mb-6 flex items-start gap-3 border-amber-200 dark:border-amber-900">
  <i data-lucide="eye" class="w-5 h-5 text-amber-500 shrink-0 mt-0.5"></i>
  <p class="text-xs leading-6 text-slate-500 dark:text-slate-400">عند الضغط على «معاينة» بجانب أي مستخدم، تتحول جلستك مؤقتاً إلى حسابه فترى واجهته وبياناته وصلاحياته الحقيقية، ويظهر شريط أصفر أعلى كل صفحة يذكّرك بأنك في وضع المعاينة. للعودة إلى حسابك اضغط «العودة إلى حساب الأدمن» في الشريط.</p>
</div>

@php
  $groups = [
    ['title' => 'الطلاب', 'icon' => 'graduation-cap', 'users' => $students],
    ['title' => 'المشرفون الأكاديميون', 'icon' => 'shield-check', 'users' => $supervisors],
    ['title' => 'المحاضرون', 'icon' => 'presentation', 'users' => $instructors],
  ];
@endphp

@foreach($groups as $group)
<div class="flex items-center gap-2 mb-3 mt-8 first:mt-0"><i data-lucide="{{ $group['icon'] }}" class="w-5 h-5 text-brand-600"></i><h3 class="font-extrabold text-base dark:text-white">{{ $group['title'] }}</h3><span class="tag bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">{{ $group['users']->count() }}</span></div>
<div class="card table-wrap"><table><thead><tr><th>الاسم</th><th>البريد</th><th>الرقم الجامعي</th><th>الحالة</th><th>إجراء</th></tr></thead>
<tbody>@forelse($group['users'] as $u)<tr><td><b class="text-slate-700 dark:text-slate-200">{{ $u->name }}</b></td><td>{{ $u->email }}</td><td>{{ $u->university_id ?? '—' }}</td><td><span class="tag {{ $u->status==='active' ? 'bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300' : 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300' }}">{{ $u->status_label }}</span></td><td><form method="POST" action="{{ route('admin.impersonate.start', $u) }}">@csrf<button class="btn btn-sm btn-primary" {{ $u->status !== 'active' ? 'disabled' : '' }}><i data-lucide="eye" class="w-4 h-4"></i> معاينة</button></form></td></tr>@empty<tr><td colspan="5" class="text-center text-slate-400 py-6">لا يوجد مستخدمون في هذا الدور.</td></tr>@endforelse</tbody></table></div>
@endforeach
@endsection

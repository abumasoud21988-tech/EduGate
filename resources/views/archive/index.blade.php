@extends('layouts.app')
@section('title', $title)
@section('content')
{{-- التطبيق العملي 1: واجهة الأرشيف — العناصر المحذوفة مؤقتاً فقط (onlyTrashed) --}}
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">{{ $title }}</h2>
    <p class="text-xs text-slate-400 mt-1">العناصر المحذوفة مؤقتاً — يمكن استعادتها أو حذفها نهائياً</p>
  </div>
  <a class="btn btn-light" href="{{ $backUrl }}"><i data-lucide="arrow-right" class="w-4 h-4"></i> رجوع</a>
</div>
<div class="card table-wrap"><table>
  <thead><tr><th>العنوان</th><th>تفاصيل</th><th>تاريخ الحذف المؤقت</th><th>إجراءات</th></tr></thead>
  <tbody>
  @forelse($items as $item)
    <tr>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $item['title'] }}</td>
      <td class="text-xs text-slate-500 dark:text-slate-400">{{ $item['meta'] ?? '' }}</td>
      <td>{{ $item['deleted_at'] }}</td>
      <td><div class="flex gap-2">
        <form method="POST" action="{{ $item['restore_url'] }}">@csrf<button class="btn btn-sm btn-primary">استعادة</button></form>
        <form method="POST" action="{{ $item['force_url'] }}" onsubmit="return confirm('حذف نهائي؟ لا يمكن التراجع.')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف نهائي</button></form>
      </div></td>
    </tr>
  @empty
    <tr><td colspan="4" class="text-center text-slate-400 py-6">الأرشيف فارغ.</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection

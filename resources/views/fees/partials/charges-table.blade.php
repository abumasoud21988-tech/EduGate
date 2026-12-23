{{-- جدول الرسوم المفروضة على الطالب — $charges (مع paid_amount و remaining_amount)، $editable (أزرار التعديل/الحذف للأدمن فقط) --}}
<div class="card p-5">
  <h3 class="font-extrabold dark:text-white mb-4">الرسوم المفروضة</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>البيان</th><th>الفصل</th><th>المبلغ</th><th>المدفوع</th><th>المتبقي</th><th>الاستحقاق</th><th>الحالة</th>@if($editable ?? false)<th>إجراءات</th>@endif</tr></thead>
      <tbody>
      @forelse($charges as $c)
        <tr>
          <td class="font-bold dark:text-white">{{ $c->title }}</td>
          <td>{{ $c->semester?->name ?? '—' }}</td>
          <td>{{ \App\Support\FeeBook::format((float) $c->amount) }}</td>
          <td>{{ \App\Support\FeeBook::format($c->paid_amount) }}</td>
          <td class="font-bold {{ $c->remaining_amount > 0 ? 'text-rose-600' : 'text-tealx-600' }}">{{ \App\Support\FeeBook::format($c->remaining_amount) }}</td>
          <td>{{ $c->due_at ? $c->due_at->format('Y-m-d') : '—' }}</td>
          <td>
            @if($c->remaining_amount <= 0)<span class="tag bg-tealx-100 text-tealx-700">مسدد</span>
            @elseif($c->isOverdue())<span class="tag bg-rose-100 text-rose-700">متأخر</span>
            @else<span class="tag bg-amber-100 text-amber-700">متبقٍ</span>@endif
          </td>
          @if($editable ?? false)
          <td>
            <div class="flex gap-2">
              @if($c->payments->isEmpty())
                <a href="{{ route('admin.fees.charges.edit', [$student, $c]) }}" class="btn btn-light btn-sm">تعديل</a>
                <form method="POST" action="{{ route('admin.fees.charges.destroy', [$student, $c]) }}" onsubmit="return confirm('حذف هذا الرسم؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form>
              @else
                <span class="text-[10px] text-slate-400">لا يمكن التعديل (توجد دفعات)</span>
              @endif
            </div>
          </td>
          @endif
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-slate-400">لا توجد رسوم مفروضة على هذا الطالب بعد.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

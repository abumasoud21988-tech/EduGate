{{-- سجل الدفعات — $payments، $editable (زر الحذف للأدمن فقط) --}}
<div class="card p-5">
  <h3 class="font-extrabold dark:text-white mb-4">سجل الدفعات</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>التاريخ</th><th>المبلغ</th><th>الطريقة</th><th>المرجع</th><th>على رسم</th><th>استلمها</th><th>ملاحظات</th>@if($editable ?? false)<th></th>@endif</tr></thead>
      <tbody>
      @forelse($payments as $p)
        <tr>
          <td>{{ $p->paid_at->format('Y-m-d') }}</td>
          <td class="font-bold text-tealx-600">{{ \App\Support\FeeBook::format((float) $p->amount) }}</td>
          <td>{{ \App\Models\FeePayment::methodLabel($p->method) }}</td>
          <td>{{ $p->reference ?? '—' }}</td>
          <td>{{ $p->charge?->title ?? 'دفعة عامة' }}</td>
          <td>{{ $p->receiver?->name ?? '—' }}</td>
          <td>{{ $p->notes ?? '—' }}</td>
          @if($editable ?? false)
          <td><form method="POST" action="{{ route('admin.fees.payments.destroy', [$student, $p]) }}" onsubmit="return confirm('حذف هذه الدفعة؟ سيعود مبلغها إلى الرصيد المستحق.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form></td>
          @endif
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-slate-400">لا توجد دفعات مسجلة بعد.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

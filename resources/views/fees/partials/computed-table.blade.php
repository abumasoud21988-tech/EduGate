{{-- تفصيل الرسوم المحسوبة تلقائياً (عدد ساعات المساق × سعر الساعة الخاص بكليته) — $computed من TuitionFees::breakdownFor --}}
<div class="card p-5">
  <h3 class="font-extrabold dark:text-white mb-1">الرسوم الدراسية المحسوبة</h3>
  <p class="text-[11px] text-slate-400 mb-4">عدد ساعات كل مساق × سعر الساعة الخاص بكليته — تُحسب من تسجيلاتك الفعّالة هذا الفصل.</p>
  @if(! ($computed['hasEnrollments'] ?? false))
    <p class="text-xs text-slate-400">لست مسجلاً في أي شعبة بعد.</p>
  @else
  <div class="table-wrap">
    <table>
      <thead><tr><th>المساق</th><th>الشعبة</th><th>الكلية</th><th>الساعات</th><th>سعر الساعة</th><th>المبلغ</th></tr></thead>
      <tbody>
      @foreach($computed['rows'] as $row)
        <tr>
          <td class="font-bold dark:text-white">{{ $row['course_name'] }} <span class="text-slate-400 font-normal">({{ $row['course_code'] }})</span>@if($row['is_blocked']) <span class="tag bg-rose-100 text-rose-700">موقوف</span>@endif</td>
          <td>{{ $row['section_number'] }} — {{ $row['semester_name'] }}</td>
          <td>{{ $row['college_name'] }}</td>
          <td>{{ $row['credit_hours'] !== null ? $row['credit_hours'] : '—' }}</td>
          <td>{{ $row['price_per_hour'] !== null ? \App\Support\FeeBook::format($row['price_per_hour']) : '—' }}</td>
          <td>
            @if($row['amount'] !== null)<b class="dark:text-white">{{ \App\Support\FeeBook::format($row['amount']) }}</b>
            @elseif($row['uncomputed_reason'] === 'hours')<span class="tag bg-amber-100 text-amber-700">غير محسوب — ينقصه عدد الساعات</span>
            @else<span class="tag bg-amber-100 text-amber-700">غير محسوب — ينقصه سعر الساعة</span>@endif
          </td>
        </tr>
      @endforeach
      </tbody>
      <tfoot><tr><td colspan="5" class="font-extrabold dark:text-white">الإجمالي المحسوب</td><td class="font-extrabold dark:text-white">{{ \App\Support\FeeBook::format($computed['total']) }}</td></tr></tfoot>
    </table>
  </div>
  @if($computed['uncomputed'] > 0)
    <p class="text-[11px] text-amber-600 mt-3">{{ $computed['uncomputed'] }} مساق غير محسوب لعدم تحديد سعر الساعة أو عدد الساعات — حدّدها من إعدادات الرسوم ليُحسب رسمه.</p>
  @endif
  @endif
</div>

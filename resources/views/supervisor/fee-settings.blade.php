@extends('layouts.app')
@section('title', 'إعدادات الرسوم')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">إعدادات الرسوم</h2><p class="text-xs text-slate-400 mt-1">سعر الساعة الخاص بكل كلية وعدد ساعات كل مساق — منها تُحسب رسوم الطالب تلقائياً (عدد الساعات × سعر الساعة)</p></div></div>

<div class="card p-5 mb-5">
  <h3 class="font-extrabold dark:text-white mb-4">سعر الساعة لكل كلية (بالشيكل)</h3>
  <div class="table-wrap"><table><thead><tr><th>الكلية</th><th>الرمز</th><th>سعر الساعة الحالي</th><th>تعديل السعر</th></tr></thead>
  <tbody>@foreach($colleges as $c)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $c->name }}</td><td>{{ $c->code }}</td><td>{{ $c->price_per_hour !== null ? \App\Support\FeeBook::format((float) $c->price_per_hour) : 'غير محدد' }}</td><td><form method="POST" action="{{ route('supervisor.fee-settings.colleges.update', $c) }}" class="flex gap-2 items-center">@csrf @method('PUT')<input type="number" step="0.01" min="0" name="price_per_hour" value="{{ old('price_per_hour', $c->price_per_hour) }}" class="field !w-32" placeholder="اتركه فارغاً إن لم يُحدد"><button class="btn btn-sm btn-primary">حفظ</button></form></td></tr>@endforeach</tbody></table></div>
</div>

<div class="card p-5">
  <h3 class="font-extrabold dark:text-white mb-4">عدد ساعات كل مساق</h3>
  <div class="table-wrap"><table><thead><tr><th>المساق</th><th>الرمز</th><th>الكلية</th><th>الساعات الحالية</th><th>تعديل الساعات</th></tr></thead>
  <tbody>@foreach($courses as $course)<tr><td class="font-bold text-slate-700 dark:text-slate-200">{{ $course->name }}</td><td>{{ $course->course_code }}</td><td>{{ $course->department?->college?->name ?? '—' }}</td><td>{{ $course->credit_hours ?? 'غير محدد' }}</td><td><form method="POST" action="{{ route('supervisor.fee-settings.courses.update', $course) }}" class="flex gap-2 items-center">@csrf @method('PUT')<input type="number" step="1" min="1" max="6" name="credit_hours" value="{{ old('credit_hours', $course->credit_hours) }}" class="field !w-24" required><button class="btn btn-sm btn-primary">حفظ</button></form></td></tr>@endforeach</tbody></table></div>
</div>
@endsection

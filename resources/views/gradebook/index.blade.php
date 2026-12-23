@extends('layouts.app')
@section('title', 'سجل الدرجات — ' . $section->course->name)
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">سجل الدرجات — {{ $section->course->name }} (شعبة {{ $section->section_number }})</h2>
    <p class="text-xs text-slate-400 mt-1">متوسطات التصنيفات والمجموع الموزون والتقدير والمعدل لكل طالب مسجل</p>
  </div>
  @if(! $readOnly)
  <a class="btn btn-light" href="{{ route('instructor.gradebook.export', $section) }}">تصدير CSV (Excel)</a>
  @endif
</div>

@if(! $weightsValid)
<div class="card p-4 mb-5 border-amber-200 dark:border-amber-900">
  <p class="text-xs font-bold text-amber-600">تنبيه: مجموع أوزان التصنيفات {{ $weightsSum }}% وليس 100% — المجموع الموزون والتقدير والمعدل مخفية حتى يصبح المجموع 100%.</p>
</div>
@endif

{{-- إدارة التصنيفات (الدكتور فقط) --}}
@if(! $readOnly)
<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-4"><i data-lucide="layers" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">تصنيفات الدرجات وأوزانها</h3><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">المجموع: {{ $weightsSum }}%</span></div>
  <div class="card table-wrap mb-4"><table><thead><tr><th>التصنيف</th><th>الوزن %</th><th>إجراءات</th></tr></thead>
  <tbody>
  @forelse($categories as $cat)
    <tr>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $cat->name }}</td>
      <td>{{ $cat->weight_percent }}%</td>
      <td>
        <form method="POST" action="{{ route('instructor.gradebook.categories.update', [$section, $cat]) }}" class="flex gap-2 flex-wrap items-center">
          @csrf @method('PUT')
          <input name="name" class="field" style="width:130px" value="{{ $cat->name }}" required>
          <input type="number" step="0.5" min="0" max="100" name="weight_percent" class="field" style="width:90px" value="{{ $cat->weight_percent }}" required>
          <button class="btn btn-sm btn-light">حفظ</button>
        </form>
        <form method="POST" action="{{ route('instructor.gradebook.categories.destroy', [$section, $cat]) }}" onsubmit="return confirm('حذف هذا التصنيف؟ ستصبح عناصره بدون تصنيف.')" class="mt-1">
          @csrf @method('DELETE')
          <button class="btn btn-sm btn-danger">حذف</button>
        </form>
      </td>
    </tr>
  @empty
    <tr><td colspan="3">لا توجد تصنيفات بعد — أضف تصنيفين على الأقل بمجموع أوزان 100%.</td></tr>
  @endforelse
  </tbody></table></div>
  <form method="POST" action="{{ route('instructor.gradebook.categories.store', $section) }}" class="flex gap-2 flex-wrap items-end">
    @csrf
    <div><label>اسم التصنيف</label><input name="name" class="field" placeholder="مثال: واجبات" required></div>
    <div><label>الوزن %</label><input type="number" step="0.5" min="0" max="100" name="weight_percent" class="field" style="width:110px" required></div>
    <button class="btn btn-primary">إضافة تصنيف</button>
  </form>
  <p class="text-[11px] text-slate-400 mt-3">مثال: واجبات 40% + امتحانات 60% = 100%. يمكن حفظ مجموعة لا مجموعها 100% كمسودة، لكن المجموع الموزون يبقى مخفياً حتى يكتمل المجموع.</p>
</div>
@else
<div class="card p-5 mb-6">
  <div class="flex items-center gap-2 mb-2"><i data-lucide="layers" class="w-4 h-4 text-brand-600"></i><h3 class="font-extrabold text-sm dark:text-white">تصنيفات الدرجات</h3><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">المجموع: {{ $weightsSum }}%</span></div>
  <p class="text-xs text-slate-500 dark:text-slate-400">@foreach($categories as $cat){{ $cat->name }} {{ $cat->weight_percent }}%{{ !$loop->last ? ' + ' : '' }}@endforeach @if($categories->isEmpty()) لا توجد تصنيفات بعد. @endif</p>
</div>
@endif

{{-- ملخص الشعبة --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
  <div class="card p-4"><div class="text-[11px] text-slate-400">متوسط الشعبة (الموزون)</div><div class="text-lg font-black dark:text-white mt-1">{{ $average !== null ? $average.'%' : '—' }}</div></div>
  <div class="card p-4"><div class="text-[11px] text-slate-400">الأعلى</div><div class="text-sm font-bold dark:text-white mt-1">{{ $top ? $top['user']->name.' ('.$top['weighted'].'%)' : '—' }}</div></div>
  <div class="card p-4"><div class="text-[11px] text-slate-400">الأدنى</div><div class="text-sm font-bold dark:text-white mt-1">{{ $lowest ? $lowest['user']->name.' ('.$lowest['weighted'].'%)' : '—' }}</div></div>
  <div class="card p-4"><div class="text-[11px] text-slate-400">طلاب لهم درجات</div><div class="text-lg font-black dark:text-white mt-1">{{ $gradedCount }} / {{ count($students) }}</div></div>
</div>

{{-- جدول سجل الدرجات --}}
<div class="card p-5 mb-6">
  <h3 class="font-extrabold text-sm dark:text-white mb-4">جدول الدرجات</h3>
  <div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>الرقم الجامعي</th>@foreach($categories as $cat)<th>{{ $cat->name }} ({{ $cat->weight_percent }}%)</th>@endforeach<th>المجموع الموزون</th><th>التقدير</th><th>المعدل (GPA)</th><th>قيد التصحيح</th></tr></thead>
  <tbody>
  @forelse($students as $row)
    <tr>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $row['user']->name }}</td>
      <td>{{ $row['user']->university_id }}</td>
      @foreach($categories as $cat)
        <td>{{ $row['categories'][$cat->id] !== null ? $row['categories'][$cat->id].'%' : '—' }}</td>
      @endforeach
      <td class="font-bold">{{ $row['weighted'] !== null ? $row['weighted'].'%' : '—' }}{{ $row['weighted'] !== null && ! $row['complete'] ? ' (حتى الآن)' : '' }}</td>
      <td>{{ $row['letter'] ?? '—' }}</td>
      <td>{{ $row['gpa'] !== null ? number_format($row['gpa'], 2) : '—' }}</td>
      <td>{{ $row['pending'] > 0 ? $row['pending'].' عنصر' : '—' }}</td>
    </tr>
  @empty
    <tr><td colspan="{{ 5 + $categories->count() }}">لا يوجد طلاب مسجلون في هذه الشعبة.</td></tr>
  @endforelse
  </tbody></table></div>
</div>

{{-- تفاصيل كل طالب --}}
<div class="card p-5 mb-6">
  <h3 class="font-extrabold text-sm dark:text-white mb-4">تفاصيل درجات كل طالب</h3>
  @forelse($students as $row)
  <details class="border-b border-slate-100 dark:border-slate-800 py-3">
    <summary class="text-xs font-bold dark:text-white cursor-pointer">{{ $row['user']->name }} — {{ $row['weighted'] !== null ? 'المجموع الموزون '.$row['weighted'].'% ('.$row['letter'].')' : 'لا توجد درجات مصححة بعد' }}</summary>
    <div class="mt-3">
      @if(count($row['items']))
      <div class="card table-wrap"><table><thead><tr><th>العنصر</th><th>النوع</th><th>التصنيف</th><th>العلامة</th><th>النسبة</th><th>التاريخ</th><th>ملاحظات</th></tr></thead>
      <tbody>
      @foreach($row['items'] as $it)
        <tr><td>{{ $it['title'] }}</td><td>{{ $it['type'] === 'assignment' ? 'واجب' : 'اختبار' }}</td><td>{{ $it['category_name'] ?? 'بدون تصنيف' }}</td><td>{{ $it['score'] }} / {{ $it['max'] }}</td><td>{{ round($it['score'] / $it['max'] * 100, 1) }}%</td><td>{{ $it['date'] ?? '—' }}</td><td>{{ $it['feedback'] ?? '—' }}</td></tr>
      @endforeach
      </tbody></table></div>
      @else
      <p class="text-xs text-slate-400">لا توجد عناصر مصححة لهذا الطالب بعد.</p>
      @endif
      @if(count($row['uncategorized']))<p class="text-[11px] text-amber-600 mt-2">ملاحظة: {{ count($row['uncategorized']) }} عنصر بلا تصنيف لا تدخل في المجموع الموزون.</p>@endif
      @if($row['pending'] > 0)<p class="text-[11px] text-slate-400 mt-1">{{ $row['pending'] }} عنصر قيد التصحيح.</p>@endif
    </div>
  </details>
  @empty
  <p class="text-xs text-slate-400">لا يوجد طلاب.</p>
  @endforelse
</div>

{{-- سلم التقديرات --}}
<div class="card p-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">سلم التقديرات (مقياس 4.0)</h3>
  <p class="text-xs text-slate-500 dark:text-slate-400 leading-6">A: ‏90% فأكثر (4.0) · B+‎: ‏85% (3.5) · B: ‏80% (3.0) · C+‎: ‏75% (2.5) · C: ‏70% (2.0) · D+‎: ‏65% (1.5) · D: ‏60% (1.0) · F: أقل من 60% (0)</p>
</div>
@endsection

@extends('layouts.app')
@section('title', 'معاينة الاستيراد')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">معاينة الاستيراد</h2><p class="text-xs text-slate-400 mt-1">الملف: {{ $fileName }} — الشعبة: {{ $section->displayName() }} — المقاعد المتبقية: {{ $remaining }} من {{ $section->capacity }}</p></div></div>

<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
  @foreach(['new' => ['جديد', 'bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300'], 'existing' => ['موجود', 'bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300'], 'already_enrolled' => ['مسجل مسبقاً', 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'], 'duplicate' => ['مكرر', 'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300'], 'invalid' => ['غير صالح', 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300']] as $key => [$label, $cls])
  <div class="card p-4 text-center"><div class="text-xl font-black dark:text-white">{{ $counts[$key] ?? 0 }}</div><div class="text-[11px] text-slate-400 mt-1">{{ $label }}</div></div>
  @endforeach
</div>

<form method="POST" action="{{ route('import.confirm') }}">
  @csrf
  <input type="hidden" name="uuid" value="{{ $uuid }}">
  <div class="card p-5 mb-5">
    <h3 class="font-extrabold text-sm dark:text-white mb-3">تعيين الأعمدة (تم الكشف تلقائياً — صحّحه إن لزم)</h3>
    <div class="grid md:grid-cols-4 gap-3">
      @foreach(['name' => 'الاسم *', 'email' => 'البريد الإلكتروني *', 'university_id' => 'الرقم الجامعي', 'password' => 'كلمة المرور'] as $field => $label)
      <div>
        <label class="text-xs font-bold text-slate-500 dark:text-slate-300 block mb-2">{{ $label }}</label>
        <select name="mapping[{{ $field }}]" class="field">
          <option value="">— لا يوجد —</option>
          @foreach($headers as $i => $h)
          <option value="{{ $i }}" {{ ($mapping[$field] ?? null) === $i ? 'selected' : '' }}>{{ $h !== '' ? $h : 'عمود '.($i+1) }}</option>
          @endforeach
        </select>
      </div>
      @endforeach
    </div>
    <p class="text-[11px] text-slate-400 mt-3">تغيير التعيين ثم الضغط على «إعادة المعاينة» يعيد تصنيف الصفوف؛ و«تأكيد الاستيراد» يحفظ النتيجة نهائياً.</p>
  </div>

  <div class="card table-wrap mb-5"><table><thead><tr><th>#</th><th>الاسم</th><th>البريد</th><th>الرقم الجامعي</th><th>الحالة</th><th>السبب / ملاحظة</th></tr></thead>
  <tbody>
    @foreach(array_slice($classified, 0, 10) as $i => $row)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $row['name'] ?: '—' }}</td>
      <td dir="ltr" class="text-start">{{ $row['email'] ?: '—' }}</td>
      <td dir="ltr" class="text-start">{{ $row['university_id'] ?: '—' }}</td>
      <td><span class="tag {{ $row['status'] === 'new' ? 'bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300' : ($row['status'] === 'existing' ? 'bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300' : ($row['status'] === 'already_enrolled' ? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' : ($row['status'] === 'duplicate' ? 'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300' : 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300'))) }}">{{ \App\Support\EnrollmentImport::statusLabel($row['status']) }}</span></td>
      <td class="text-slate-400">{{ $row['reason'] ?: '—' }}</td>
    </tr>
    @endforeach
  </tbody></table></div>
  @if(count($classified) > 10)<p class="text-[11px] text-slate-400 mb-5">معروض أول 10 صفوف من أصل {{ count($classified) }} صفاً — تُصنَّف كل الصفوف عند التأكيد بنفس القواعد.</p>@endif

  <div class="flex flex-wrap gap-3">
    <button type="submit" name="action" value="confirm" class="btn btn-primary"><i data-lucide="check" class="w-4 h-4"></i> تأكيد الاستيراد</button>
    <button type="submit" name="action" value="preview" class="btn btn-light"><i data-lucide="refresh-cw" class="w-4 h-4"></i> إعادة المعاينة</button>
  </div>
</form>
<form method="POST" action="{{ route('import.cancel') }}" class="mt-3">
  @csrf<input type="hidden" name="uuid" value="{{ $uuid }}">
  <button class="btn btn-light">إلغاء — لا يُحفظ أي شيء</button>
</form>
@endsection

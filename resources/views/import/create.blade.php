@extends('layouts.app')
@section('title', 'استيراد الطلاب')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">استيراد الطلاب من Excel / CSV</h2><p class="text-xs text-slate-400 mt-1">إنشاء حسابات طلاب جدد وتسجيلهم في شعبة دفعة واحدة — مع معاينة قبل الحفظ</p></div></div>

@if(session('success'))
<div class="card p-4 mb-5 border-teal-200 dark:border-teal-900"><p class="text-xs font-bold text-teal-700 dark:text-teal-300">{{ session('success') }}</p></div>
@endif

<div class="grid md:grid-cols-5 gap-5">
  <div class="card p-5 md:col-span-3">
    <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data" class="space-y-4">
      @csrf
      <div>
        <label class="text-xs font-bold text-slate-500 dark:text-slate-300 block mb-2">الشعبة المستهدفة</label>
        <select name="section_id" class="field" required>
          <option value="">— اختر الشعبة —</option>
          @foreach($sections as $s)
          <option value="{{ $s->id }}" {{ old('section_id') == $s->id ? 'selected' : '' }}>{{ $s->displayName() }} — {{ $s->semester?->name ?? '' }} ({{ $s->enrollments_count }}/{{ $s->capacity }} طالباً)</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="text-xs font-bold text-slate-500 dark:text-slate-300 block mb-2">ملف الطلاب (.csv أو .xlsx — حتى 5 ميجابايت، 1000 صف كحد أقصى)</label>
        <input type="file" name="file" accept=".csv,.xlsx" class="field" required>
      </div>
      <button class="btn btn-primary"><i data-lucide="file-up" class="w-4 h-4"></i> رفع الملف ومعاينة الصفوف</button>
    </form>
  </div>

  <div class="card p-5 md:col-span-2">
    <h3 class="font-extrabold text-sm dark:text-white mb-3">أعمدة الملف المطلوبة</h3>
    <table><tbody>
      <tr><td class="font-bold">الاسم *</td><td>اسم الطالب الكامل</td></tr>
      <tr><td class="font-bold">البريد الإلكتروني *</td><td>بريد فريد لكل طالب</td></tr>
      <tr><td>الرقم الجامعي</td><td>اختياري — إن تُرك فارغاً يُترك الحساب بدونه</td></tr>
      <tr><td>كلمة المرور</td><td>اختياري — إن تُركت فارغة تكون <code dir="ltr">password123</code></td></tr>
    </tbody></table>
    <p class="text-[11px] text-slate-400 leading-5 mt-3">الصف الأول في الملف يجب أن يكون ترويسات. الترويسات تُقبل بالعربية (الاسم، البريد الإلكتروني، الرقم الجامعي، كلمة المرور) أو الإنجليزية (name, email, university_id, password). الأعمدة الإضافية تُتجاهل.</p>
    <div class="flex flex-wrap gap-2 mt-4">
      <a class="btn btn-sm btn-light" href="{{ route('import.template.csv') }}"><i data-lucide="file-down" class="w-4 h-4"></i> تنزيل قالب CSV</a>
      <a class="btn btn-sm btn-light" href="{{ route('import.template.xlsx') }}"><i data-lucide="file-down" class="w-4 h-4"></i> تنزيل قالب xlsx</a>
    </div>
  </div>
</div>

<div class="card p-5 mt-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-2">كيف يعمل الاستيراد؟</h3>
  <ol class="text-xs text-slate-500 dark:text-slate-400 leading-6 list-decimal pe-4">
    <li>ارفع الملف واختر الشعبة — تُعرض معاينة بأول 10 صفوف وحالة كل صف قبل أي حفظ.</li>
    <li>البريد الموجود مسبقاً يُسجَّل فقط ولا يُعاد إنشاؤه؛ والمكرر في الملف والصفوف غير الصالحة تُتخطى مع بيان السبب.</li>
    <li>بعد التأكيد: تُنشأ الحسابات الجديدة وتُسجَّل في الشعبة، مع احترام سعة الشعبة (عند الامتلاء تُتخطى باقي الصفوف برسالة واضحة).</li>
  </ol>
</div>
@endsection

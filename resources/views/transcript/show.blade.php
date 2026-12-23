@extends('layouts.app')
@section('title', 'كشف العلامات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
  <div>
    <h2 class="text-lg font-extrabold dark:text-white">كشف العلامات</h2>
    <p class="text-xs text-slate-400 mt-1">السجل الأكاديمي للطالب — مجمّع حسب الفصل الدراسي مع المعدل التراكمي</p>
  </div>
  <div class="flex gap-2">
    @if($viewer === 'student')
      <a href="{{ route('student.transcript.print') }}" target="_blank" class="btn btn-primary btn-sm"><i data-lucide="printer" class="w-4 h-4"></i> طباعة الكشف</a>
    @elseif($viewer === 'supervisor')
      <a href="{{ route('supervisor.students.transcript.print', $student) }}" target="_blank" class="btn btn-primary btn-sm"><i data-lucide="printer" class="w-4 h-4"></i> طباعة الكشف</a>
    @else
      <a href="{{ route('admin.students.transcript.print', $student) }}" target="_blank" class="btn btn-primary btn-sm"><i data-lucide="printer" class="w-4 h-4"></i> طباعة الكشف</a>
    @endif
  </div>
</div>

{{-- بيانات الطالب --}}
<div class="card p-5 mb-6">
  <div class="flex flex-wrap gap-x-10 gap-y-3 text-xs">
    <div><span class="text-slate-400 block mb-1">الطالب</span><span class="font-extrabold text-sm dark:text-white">{{ $student->name }}</span></div>
    <div><span class="text-slate-400 block mb-1">الرقم الجامعي</span><span class="font-bold dark:text-white">{{ $student->university_id ?? '—' }}</span></div>
    <div><span class="text-slate-400 block mb-1">الكلية</span><span class="font-bold dark:text-white">{{ $student->college?->name ?? '—' }}</span></div>
    <div><span class="text-slate-400 block mb-1">القسم</span><span class="font-bold dark:text-white">{{ $student->department?->name ?? '—' }}</span></div>
    <div><span class="text-slate-400 block mb-1">البريد الإلكتروني</span><span class="font-bold dark:text-white">{{ $student->email }}</span></div>
  </div>
</div>

{{-- الملخص التراكمي --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
  <div class="card p-4 text-center"><div class="text-[11px] text-slate-400 mb-1">المعدل التراكمي</div><div class="text-xl font-black text-brand-700 dark:text-brand-300">{{ $cumulativeGpa !== null ? number_format($cumulativeGpa, 2) : '—' }}</div><div class="text-[10px] text-slate-400">من 4.00</div></div>
  <div class="card p-4 text-center"><div class="text-[11px] text-slate-400 mb-1">الساعات المكتسبة</div><div class="text-xl font-black dark:text-white">{{ $totalCredits }}</div><div class="text-[10px] text-slate-400">ساعة معتمدة</div></div>
  <div class="card p-4 text-center"><div class="text-[11px] text-slate-400 mb-1">مساقات مُصحَّحة</div><div class="text-xl font-black dark:text-white">{{ $gradedCount }}</div><div class="text-[10px] text-slate-400">مساقاً</div></div>
  <div class="card p-4 text-center"><div class="text-[11px] text-slate-400 mb-1">مساقات قيد الدراسة</div><div class="text-xl font-black dark:text-white">{{ $inProgressCount }}</div><div class="text-[10px] text-slate-400">بلا درجات بعد</div></div>
</div>

@forelse($semesters as $sem)
  <h3 class="font-extrabold text-sm dark:text-white mb-3">
    {{ $sem['semester']?->name ?? 'بدون فصل محدد' }}
    @if($sem['year']) — العام الدراسي {{ $sem['year']->name }} @endif
    @if($sem['gpa'] !== null)
      <span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300 ms-2">معدل الفصل: {{ number_format($sem['gpa'], 2) }} · {{ $sem['credits'] }} ساعة</span>
    @endif
  </h3>
  @if(count($sem['rows']))
  <div class="card table-wrap mb-4"><table><thead><tr><th>رمز المساق</th><th>المساق</th><th>الشعبة</th><th>الساعات</th><th>المجموع</th><th>التقدير</th><th>النقاط</th></tr></thead>
  <tbody>
    @foreach($sem['rows'] as $r)
    <tr>
      <td class="font-bold">{{ $r['course']->course_code }}</td>
      <td class="font-bold text-slate-700 dark:text-slate-200">{{ $r['course']->name }}</td>
      <td>شعبة {{ $r['section']->section_number }}</td>
      <td>{{ $r['hours'] }}</td>
      <td>{{ $r['weighted'] }}%{{ ! $r['complete'] ? ' (حتى الآن)' : '' }}</td>
      <td><span class="tag bg-brand-50 dark:bg-brand-950 text-brand-700 dark:text-brand-300">{{ $r['letter'] }}</span></td>
      <td class="font-bold">{{ number_format($r['gpa'], 2) }}</td>
    </tr>
    @endforeach
  </tbody></table></div>
  @endif
  @if(count($sem['inProgress']))
  <div class="card p-4 mb-6 border-amber-200 dark:border-amber-900">
    <div class="text-[11px] font-bold text-amber-700 dark:text-amber-400 mb-2">قيد الدراسة في هذا الفصل (بلا درجات مصححة بعد — لا تدخل في المعدل):</div>
    <ul class="text-xs text-slate-500 dark:text-slate-400 space-y-1">
      @foreach($sem['inProgress'] as $r)
      <li class="flex justify-between gap-2"><span>{{ $r['course']->course_code }} — {{ $r['course']->name }} (شعبة {{ $r['section']->section_number }})</span><span>{{ $r['hours'] }} ساعات</span></li>
      @endforeach
    </ul>
  </div>
  @endif
@empty
  <div class="card p-5"><p class="text-xs text-slate-400">لا توجد شعب مسجلة بعد.</p></div>
@endforelse

{{-- سلم التقديرات + قاعدة الحساب --}}
<div class="card p-5">
  <h3 class="font-extrabold text-sm dark:text-white mb-3">سلم التقديرات</h3>
  <div class="flex flex-wrap gap-2 mb-4">
    @foreach($scale as [$min, $letter, $gpa])
      <span class="tag bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $letter }}: {{ $min }}% فأعلى — {{ number_format($gpa, 1) }}</span>
    @endforeach
  </div>
  <p class="text-[11px] leading-5 text-slate-400">معدل الفصل = مجموع (نقاط التقدير × الساعات المعتمدة) ÷ مجموع الساعات للمساقات المُصحَّحة فقط، والمعدل التراكمي بنفس المعادلة على كل الفصول. المساقات بلا درجات مصححة بعد لا تُصفَّر ولا تدخل في أي معدل، وتظهر في قائمة «قيد الدراسة».</p>
</div>
@endsection

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<title>كشف العلامات — {{ $student->name }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body { font-family: 'Cairo', sans-serif; color: #1e293b; margin: 0; padding: 24px; background: #f1f5f9; }
  .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 32px 36px; }
  .header { text-align: center; border-bottom: 3px solid #176da8; padding-bottom: 14px; margin-bottom: 20px; }
  .header h1 { margin: 0; font-size: 22px; font-weight: 900; color: #176da8; }
  .header p { margin: 4px 0 0; font-size: 12px; color: #64748b; }
  .info { display: flex; flex-wrap: wrap; gap: 8px 32px; font-size: 13px; margin-bottom: 20px; }
  .info b { color: #176da8; }
  h2 { font-size: 15px; font-weight: 800; color: #176da8; margin: 22px 0 8px; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; margin-bottom: 6px; }
  th { background: #eff6fb; color: #145783; padding: 8px 10px; border: 1px solid #dbeafe; text-align: right; }
  td { padding: 8px 10px; border: 1px solid #e2e8f0; }
  .total { font-weight: 800; background: #f8fafc; }
  .summary { display: flex; gap: 24px; font-size: 14px; font-weight: 800; margin: 18px 0; }
  .summary span { color: #176da8; }
  .note { font-size: 11px; color: #64748b; line-height: 1.8; }
  .issued { margin-top: 24px; font-size: 12px; color: #475569; display: flex; justify-content: space-between; }
  .toolbar { max-width: 820px; margin: 0 auto 16px; text-align: left; }
  .toolbar button { font-family: 'Cairo', sans-serif; background: #176da8; color: #fff; border: none; border-radius: 8px; padding: 10px 22px; font-size: 13px; font-weight: 700; cursor: pointer; }
  @media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none; }
    .sheet { border: none; border-radius: 0; max-width: none; }
  }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 طباعة الكشف</button></div>
<div class="sheet">
  <div class="header">
    <h1>EduGate — منصة التعليم الإلكتروني الجامعية</h1>
    <p>كشف العلامات الرسمي — السجل الأكاديمي للطالب</p>
  </div>

  <div class="info">
    <div>الطالب: <b>{{ $student->name }}</b></div>
    <div>الرقم الجامعي: <b>{{ $student->university_id ?? '—' }}</b></div>
    <div>الكلية: <b>{{ $student->college?->name ?? '—' }}</b></div>
    <div>القسم: <b>{{ $student->department?->name ?? '—' }}</b></div>
  </div>

  @forelse($semesters as $sem)
    <h2>{{ $sem['semester']?->name ?? 'بدون فصل محدد' }}@if($sem['year']) — العام الدراسي {{ $sem['year']->name }}@endif</h2>
    @if(count($sem['rows']))
    <table>
      <thead><tr><th>رمز المساق</th><th>المساق</th><th>الساعات</th><th>المجموع</th><th>التقدير</th><th>النقاط</th></tr></thead>
      <tbody>
        @foreach($sem['rows'] as $r)
        <tr><td>{{ $r['course']->course_code }}</td><td>{{ $r['course']->name }}</td><td>{{ $r['hours'] }}</td><td>{{ $r['weighted'] }}%{{ ! $r['complete'] ? ' (حتى الآن)' : '' }}</td><td>{{ $r['letter'] }}</td><td>{{ number_format($r['gpa'], 2) }}</td></tr>
        @endforeach
        <tr class="total"><td colspan="2">معدل الفصل</td><td>{{ $sem['credits'] }} ساعة</td><td colspan="2"></td><td>{{ $sem['gpa'] !== null ? number_format($sem['gpa'], 2) : '—' }}</td></tr>
      </tbody>
    </table>
    @endif
    @if(count($sem['inProgress']))
    <p class="note">قيد الدراسة في هذا الفصل (بلا درجات مصححة بعد):
@foreach($sem['inProgress'] as $r)
{{ $r['course']->course_code }} — {{ $r['course']->name }}@if(!$loop->last)، @endif
@endforeach
    </p>
    @endif
  @empty
    <p class="note">لا توجد شعب مسجلة بعد.</p>
  @endforelse

  <div class="summary">
    <div>المعدل التراكمي: <span>{{ $cumulativeGpa !== null ? number_format($cumulativeGpa, 2) : '—' }} / 4.00</span></div>
    <div>الساعات المكتسبة: <span>{{ $totalCredits }}</span></div>
    <div>مساقات مُصحَّحة: <span>{{ $gradedCount }}</span></div>
  </div>

  <p class="note">سلم التقديرات: A ‏(90% فأعلى — 4.0) · B+ ‏(85% — 3.5) · B ‏(80% — 3.0) · C+ ‏(75% — 2.5) · C ‏(70% — 2.0) · D+ ‏(65% — 1.5) · D ‏(60% — 1.0) · F ‏(أقل من 60% — 0). معدل الفصل والمعدل التراكمي = مجموع (نقاط التقدير × الساعات) ÷ مجموع الساعات للمساقات المُصحَّحة فقط، والمساقات بلا درجات لا تدخل في أي معدل.</p>

  <div class="issued">
    <div>صدر بتاريخ: {{ $issuedAt->format('Y-m-d') }}</div>
    <div>EduGate — كشف علامات صادر إلكترونياً</div>
  </div>
</div>
</body>
</html>

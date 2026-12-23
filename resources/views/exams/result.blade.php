@extends('layouts.app')
@section('title', 'نتيجة الاختبار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">نتيجة: {{ $attempt->exam->title }}</h2><p class="text-xs text-slate-400 mt-1">الحالة: {{ $attempt->status_label }} — سُلّم في: {{ $attempt->submitted_at }}</p></div></div>
<p id="examResultNotice" class="text-xs font-bold mb-4 hidden"></p>
<div class="card p-5 mb-6"><p class="text-sm dark:text-white">العلامة: <strong>{{ $attempt->score !== null ? $attempt->score : (($awaitsGrading ?? false) ? 'بانتظار التصحيح (أسئلة مقالية)' : '—') }}</strong> من {{ $attempt->exam->total_marks }}</p></div>
<div class="card table-wrap"><table><thead><tr><th>السؤال</th><th>إجابتك</th><th>العلامة الممنوحة</th></tr></thead>
<tbody>@foreach($attempt->answers as $a)<tr><td>{{ $a->resolvedQuestion()['text'] }}</td><td>{{ $a->displayAnswer() }}</td><td>{{ $a->awarded_marks ?? '—' }}</td></tr>@endforeach</tbody></table></div>
<div class="mt-5"><a href="{{ route('student.dashboard') }}" class="btn btn-light">العودة إلى لوحتي</a></div>
@push('scripts')
<script>
// رسالة التسليم المحفوظة في sessionStorage (الخطأ/النجاح الذي استهلكه طلب fetch
// عند قراءة صفحة النتيجة) — تُعرض هنا بعد الانتقال.
document.addEventListener('DOMContentLoaded', function () {
  var raw = null;
  try { raw = sessionStorage.getItem('edugate_exam_notice'); } catch (e) {}
  if (!raw) return;
  try { sessionStorage.removeItem('edugate_exam_notice'); } catch (e) {}
  var n = null;
  try { n = JSON.parse(raw); } catch (e) {}
  if (!n) return;
  var el = document.getElementById('examResultNotice');
  if (!el) return;
  el.textContent = n.type === 'error' ? (n.messages || ['حدث خطأ أثناء التسليم.']).join(' — ') : (n.message || 'تم تسليم الاختبار.');
  el.style.color = n.type === 'error' ? '#e11d48' : '#0d9488';
  el.classList.remove('hidden');
});
</script>
@endpush
@endsection

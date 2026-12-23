@extends('layouts.app')
@section('title', $assignment->title)
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $assignment->title }}</h2><p class="text-xs text-slate-400 mt-1">الدرجة القصوى: {{ $assignment->max_score }} — موعد التسليم: {{ $assignment->due_at }}</p></div></div>
<p class="text-xs text-slate-500 dark:text-slate-400 leading-7 mb-5">{{ $assignment->description }}</p>
@auth @if(auth()->user()->hasRole('student'))
@php $my = $assignment->submissionFor(auth()->user()); @endphp
<div class="card p-5 mb-6 max-w-2xl">
<h3 class="font-extrabold text-sm dark:text-white mb-3">تسليمي</h3>
@if($my)<p class="text-xs text-slate-500 dark:text-slate-400 mb-4">تم التسليم في {{ $my->submitted_at }} — العلامة: {{ $my->score ?? 'لم تُصحح بعد' }} @if($my->feedback)<br>ملاحظات الدكتور: {{ $my->feedback }}@endif</p>@endif
@if($my && $my->status === 'graded')
<p class="text-xs font-bold text-emerald-700 dark:text-emerald-400">تم تصحيح هذا الواجب ولا يمكن إعادة تسليمه.</p>
@else
<form id="submissionForm" method="POST" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="space-y-4">
@csrf
<div><label>ملف التسليم (PDF / Word / ZIP — حتى 50MB)</label><input type="file" name="file" class="field"></div>
<div><label>إجابة نصية (اختياري)</label><textarea name="answer_text" class="field" rows="3">{{ $my?->answer_text }}</textarea></div>
<button class="btn btn-primary">{{ $my ? 'تحديث التسليم' : 'تسليم الواجب' }}</button>
</form>
@endif
{{-- حالة التسليم الأوفلاين: تُملأ من js/offline.js عند الحفظ في الطابور --}}
<p id="assignmentOfflineStatus" class="text-xs font-bold mt-3 text-slate-500 dark:text-slate-400"></p>
</div>
@endif @endauth
@push('scripts')
<script>
(function () {
  var NOTICE_KEY = 'edugate_form_notice';
  function showNotice() {
    var raw = null;
    try { raw = sessionStorage.getItem(NOTICE_KEY); } catch (e) {}
    if (!raw) return;
    try { sessionStorage.removeItem(NOTICE_KEY); } catch (e) {}
    var el = document.getElementById('assignmentOfflineStatus');
    if (!el) return;
    var n = null;
    try { n = JSON.parse(raw); } catch (e) {}
    if (!n) return;
    el.textContent = n.type === 'error' ? (n.messages || ['حدث خطأ أثناء التسليم.']).join(' — ') : (n.message || 'تم التسليم بنجاح.');
    el.style.color = n.type === 'error' ? '#e11d48' : '#0d9488';
  }
  document.addEventListener('DOMContentLoaded', showNotice);

  var form = document.getElementById('submissionForm');
  if (!form) return;
  // مسودة الإجابة النصية في localStorage أثناء الكتابة (الملف المرفق لا يسعه
  // localStorage، فيُحفظ Blob في IndexedDB عند التسليم أوفلاين فقط).
  var assignmentId = {{ $assignment->id }};
  var answerBox = form.querySelector('textarea[name="answer_text"]');
  document.addEventListener('DOMContentLoaded', function () {
    var off = window.EduGateOffline;
    if (!off || !off.loadDraft || !answerBox) return;
    var draft = off.loadDraft('assignment', assignmentId);
    if (draft && draft.answer_text && draft.answer_text !== answerBox.value) {
      answerBox.value = draft.answer_text;
      var st = document.getElementById('assignmentOfflineStatus');
      if (st) { st.textContent = 'استُعيدت مسودة إجابتك المحفوظة محلياً.'; st.style.color = '#0d9488'; }
    }
  });
  if (answerBox) {
    var draftTimer = null;
    answerBox.addEventListener('input', function () {
      clearTimeout(draftTimer);
      draftTimer = setTimeout(function () {
        var off = window.EduGateOffline;
        if (off && off.saveDraft) off.saveDraft('assignment', assignmentId, { answer_text: answerBox.value });
      }, 400);
    });
  }
  function clearAssignmentDraft() {
    var off = window.EduGateOffline;
    if (off && off.clearDraft) off.clearDraft('assignment', assignmentId);
  }
  form.addEventListener('submit', async function (e) {
    var status = document.getElementById('assignmentOfflineStatus');
    var offline = window.EduGateOffline;
    function setStatus(t, err) {
      if (status) { status.textContent = t; status.style.color = err ? '#e11d48' : '#0d9488'; }
    }
    function currentInput() {
      return {
        answer_text: form.querySelector('textarea[name="answer_text"]')?.value || '',
        file: form.querySelector('input[type="file"]')?.files?.[0] || null,
      };
    }
    async function queueIt(input) {
      if (!input.file && !input.answer_text.trim()) { setStatus('أرفق ملفاً أو اكتب إجابة نصية.', true); return; }
      try {
        await offline.queueSubmission({ assignment_id: {{ $assignment->id }}, answer_text: input.answer_text, file: input.file });
        clearAssignmentDraft();
        setStatus('تم الحفظ — سيُرسل التسليم عند عودة النت.');
      } catch (err) { setStatus(err.message || 'تعذّر حفظ التسليم أوفلاين — حاول مجدداً.', true); }
    }
    // بدون نت: احفظ في الطابور مباشرة
    if (!navigator.onLine) {
      e.preventDefault();
      await queueIt(currentInput());
      return;
    }
    // متصل: جرّب الإرسال العادي، وعند فشل الطلب احفظ في الطابور
    e.preventDefault();
    try {
      var r = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      });
      if (!r.ok) { window.location.reload(); return; }
      var text = await r.text();
      var doc = new DOMParser().parseFromString(text, 'text/html');
      var errP = Array.prototype.slice.call(doc.querySelectorAll('p')).find(function (p) {
        return p.textContent.indexOf('يرجى تصحيح الأخطاء') !== -1;
      });
      if (errP) {
        var msgs = Array.prototype.slice.call(errP.parentElement.querySelectorAll('li')).map(function (li) {
          return li.textContent.trim();
        }).filter(Boolean);
        try { sessionStorage.setItem(NOTICE_KEY, JSON.stringify({ type: 'error', messages: msgs.length ? msgs : ['حدث خطأ أثناء التسليم.'] })); } catch (e2) {}
        window.location.reload();
        return;
      }
      clearAssignmentDraft();
      var toast = (doc.getElementById('toastText') || {}).textContent || '';
      toast = toast.trim();
      try { sessionStorage.setItem(NOTICE_KEY, JSON.stringify({ type: 'success', message: toast || 'تم تسليم الواجب بنجاح.' })); } catch (e2) {}
      window.location.reload();
    } catch (err) {
      await queueIt(currentInput());
    }
  });
})();
</script>
@endpush
@auth @if(auth()->user()->hasRole('instructor'))
<h3 class="font-extrabold text-sm dark:text-white mb-3">تسليمات الطلاب</h3>
<div class="card table-wrap"><table><thead><tr><th>الطالب</th><th>وقت التسليم</th><th>العلامة</th><th>تصحيح</th></tr></thead>
<tbody>@forelse($assignment->submissions as $sub)<tr><td>{{ $sub->student->name }}</td><td>{{ $sub->submitted_at }}</td><td>{{ $sub->score ?? '—' }}</td>
<td><form method="POST" action="{{ route('instructor.assignments.grade', [$assignment, $sub]) }}" class="flex gap-2">@csrf<input type="number" step="0.5" name="score" value="{{ $sub->score }}" class="field" style="width:90px" required><input name="feedback" value="{{ $sub->feedback }}" placeholder="ملاحظات" class="field"><button class="btn btn-sm btn-primary">حفظ</button></form></td></tr>
@empty<tr><td colspan="4">لا توجد تسليمات بعد.</td></tr>@endforelse</tbody></table></div>
@endif @endauth
@endsection

@extends('layouts.app')
@section('title', 'أداء الاختبار')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $exam->title }}</h2><p class="text-xs text-slate-400 mt-1">{{ $exam->instructions }} — المدة: {{ $exam->duration_minutes }} دقيقة — الدرجة الكلية: {{ $exam->total_marks }}</p></div><p id="examCountdown" data-deadline="{{ $deadline->toIso8601String() }}" class="card px-4 py-2 text-sm font-extrabold dark:text-white">الوقت المتبقي: <strong id="countdownLabel">--:--</strong></p></div>
<p id="examOfflineStatus" class="text-xs font-bold text-slate-500 dark:text-slate-400 mb-4"></p>
<form id="examForm" method="POST" action="{{ route('student.exams.submit', $exam) }}" data-take-url="{{ route('student.exams.take', $exam) }}" data-started-at="{{ $attempt?->started_at?->toIso8601String() }}" data-duration="{{ $exam->duration_minutes }}" data-end-at="{{ $exam->end_at?->toIso8601String() }}" class="max-w-3xl space-y-4">
@csrf
@foreach($questions as $i => $q)
<div class="card p-5">
  <p class="text-xs font-bold dark:text-white leading-7"><strong>سؤال {{ $i+1 }} ({{ $q['marks'] }} علامة):</strong> {{ $q['question_text'] }}</p>
  @if($q['question_type'] === 'essay')
    <textarea name="answers[{{ $q['id'] }}][text]" class="field mt-3" rows="4"></textarea>
  @elseif($q['question_type'] === 'short_answer')
    <input type="text" name="answers[{{ $q['id'] }}][text]" class="field mt-3" placeholder="اكتب إجابتك المختصرة">
  @elseif($q['question_type'] === 'numerical')
    <input type="number" step="any" name="answers[{{ $q['id'] }}][text]" class="field mt-3" style="max-width:220px" placeholder="أدخل رقماً">
  @elseif($q['question_type'] === 'matching')
    <div class="space-y-2 mt-3">
    @foreach($q['matching_left'] as $li => $left)
    <div class="flex flex-wrap items-center gap-2">
      <span class="text-xs font-bold text-slate-600 dark:text-slate-300 w-40">{{ $left }}</span>
      <select name="answers[{{ $q['id'] }}][pairs][{{ $li }}]" class="field" style="max-width:260px">
        <option value="">— اختر المطابق —</option>
        @foreach($q['matching_right'] as $right)<option value="{{ $right }}">{{ $right }}</option>@endforeach
      </select>
    </div>
    @endforeach
    </div>
  @else
    <div class="space-y-2 mt-3">
    @foreach($q['options'] as $o)
    <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer"><input type="radio" name="answers[{{ $q['id'] }}][option_id]" value="{{ $o['id'] }}" id="o{{ $q['id'] }}_{{ $o['id'] }}">{{ $o['option_text'] }}</label>
    @endforeach
    </div>
  @endif
</div>
@endforeach
<button class="btn btn-primary btn-lg">تسليم الاختبار</button>
</form>
@endsection
@push('scripts')
<script>
// كل المنطق داخل DOMContentLoaded: ملف offline.js محمّل بـ defer فينفَّذ قبل هذا
// الحدث، فلا يُقرأ window.EduGateOffline إلا بعد اكتمال تحميله.
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('examForm');
  if (!form) return;
  var examId = {{ $exam->id }};
  var statusEl = document.getElementById('examOfflineStatus');
  // رسالة تسليم سابقة حُفظت في sessionStorage (مثلاً خطأ تحقق بعد إعادة توجيه)
  try {
    var noticeRaw = sessionStorage.getItem('edugate_exam_notice');
    if (noticeRaw) {
      sessionStorage.removeItem('edugate_exam_notice');
      var notice = JSON.parse(noticeRaw);
      if (notice && statusEl) {
        statusEl.textContent = notice.type === 'error' ? (notice.messages || ['حدث خطأ أثناء التسليم.']).join(' — ') : (notice.message || '');
        statusEl.style.color = notice.type === 'error' ? '#e11d48' : '#0d9488';
      }
    }
  } catch (e) { /* تجاهل */ }
  var countdownEl = document.getElementById('examCountdown');
  var countdownLabel = document.getElementById('countdownLabel');
  // قراءة كسولة في كل استخدام، لا مرة واحدة عند التحميل
  function edugateOffline() { return window.EduGateOffline || null; }

  // خزّن أسئلة الاختبار محلياً عند فتح صفحة الحل أونلاين (أسئلة آمنة فقط، دون is_correct)
  // ملاحظة: لا يجوز وضع استدعاءات دوال بأقواس داخل وسائط توجيهات Blade مباشرة —
  // محلّل Blade يقطع الوسيط عندها؛ لذا نجهّز المصفوفة في كتلة php ثم نمرّر متغيراً بسيطاً.
  @php
  $examPayload = [
    'id' => $exam->id,
    'title' => $exam->title,
    'duration_minutes' => $exam->duration_minutes,
    'start_at' => $exam->start_at?->toIso8601String(),
    'end_at' => $exam->end_at?->toIso8601String(),
    'questions' => $questions,
  ];
  @endphp
  var off = edugateOffline();
  if (off && off.cacheExam) {
    off.cacheExam(@json($examPayload));
  }

  // ترحيل محاولة قديمة حُفظت بنظام localStorage السابق (قبل الأوفلاين الكامل)
  // إلى طابور المزامنة الجديد — السيرفر يعتمد وقت بدء المحاولة المسجل عنده أصلاً.
  var legacyKey = 'edugate_exam_attempt_' + examId;
  try {
    var legacyRaw = localStorage.getItem(legacyKey);
    if (legacyRaw) {
      var legacy = JSON.parse(legacyRaw);
      if (off && off.queueAttempt && legacy && legacy.answers) {
        off.queueAttempt({
          exam_id: examId,
          started_at: legacy.saved_at || new Date().toISOString(),
          submitted_at: legacy.saved_at || new Date().toISOString(),
          answers: legacy.answers,
        });
      }
      localStorage.removeItem(legacyKey);
      localStorage.removeItem(legacyKey + '_sending');
    }
  } catch (e) { /* تجاهل */ }

  // مؤقت تنازلي من وقت بدء المحاولة على السيرفر (نفس deadline الذي يحسبه السيرفر)؛
  // تسليم تلقائي عند انتهاء الوقت
  var deadlineMs = countdownEl ? Date.parse(countdownEl.dataset.deadline) : NaN;
  var submitted = false;
  function setStatus(msg, ok) {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.style.color = ok ? '#0d9488' : '#e11d48';
  }
  function tickCountdown() {
    if (isNaN(deadlineMs) || !countdownLabel) return;
    var remain = Math.max(0, Math.floor((deadlineMs - Date.now()) / 1000));
    var m = Math.floor(remain / 60), s = remain % 60;
    countdownLabel.textContent = m + ':' + String(s).padStart(2, '0');
    if (remain <= 300) countdownLabel.style.color = '#e11d48';
    if (remain <= 0 && !submitted) {
      submitted = true;
      clearInterval(countdownTimer);
      setStatus('انتهى الوقت — يتم تسليم الاختبار تلقائياً.', false);
      form.requestSubmit();
    }
  }
  var countdownTimer = setInterval(tickCountdown, 1000);
  tickCountdown();

  // مسودة الإجابات في localStorage: تُحفظ عند كل تغيير وتُستعاد عند إعادة
  // فتح الصفحة (تحديث/إغلاق متصفح/انقطاع نت)، وتُمسح بعد التسليم النهائي.
  // المسودة ليست تسليماً ولا تُرسل وحدها أبداً.
  function saveExamDraft() {
    var o = edugateOffline();
    if (o && o.saveDraft) {
      o.saveDraft('exam', examId, {
        started_at: form.dataset.startedAt || null,
        answers: collectAnswers(),
      });
    }
  }
  function restoreExamDraft() {
    var o = edugateOffline();
    if (!o || !o.loadDraft) return;
    var draft = o.loadDraft('exam', examId);
    if (!draft || !draft.answers) return;
    var restored = 0;
    Object.keys(draft.answers).forEach(function (qid) {
      var a = draft.answers[qid] || {};
      if (a.option_id) {
        var radio = form.querySelector('input[name="answers[' + qid + '][option_id]"][value="' + a.option_id + '"]');
        if (radio) { radio.checked = true; restored++; }
      }
      if (a.text) {
        var field = form.querySelector('[name="answers[' + qid + '][text]"]');
        if (field && !field.value) { field.value = a.text; restored++; }
      }
      if (a.pairs) {
        Object.keys(a.pairs).forEach(function (li) {
          var sel = form.querySelector('select[name="answers[' + qid + '][pairs][' + li + ']"]');
          if (sel && a.pairs[li]) { sel.value = a.pairs[li]; restored++; }
        });
      }
    });
    if (restored > 0) setStatus('استُعيدت إجاباتك المحفوظة محلياً (' + restored + ') — أكمل الحل ثم سلّم.', true);
  }
  var draftTimer = null;
  form.addEventListener('input', function () {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(saveExamDraft, 400);
  });
  form.addEventListener('change', saveExamDraft);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') saveExamDraft();
  });
  window.addEventListener('beforeunload', saveExamDraft);

  function collectAnswers() {
    var fd = new FormData(form);
    var answers = {};
    fd.forEach(function (value, name) {
      // مفاتيح الأسئلة قد تكون رقمية (مضمّنة) أو bank:ID (من البنك)، والمطابقة لها pairs[رقم]
      var m = name.match(/^answers\[([^\]]+)\]\[(option_id|text|pairs)\](?:\[(\d+)\])?$/);
      if (!m) return;
      if (!answers[m[1]]) answers[m[1]] = {};
      if (m[2] === 'pairs') {
        if (!answers[m[1]].pairs) answers[m[1]].pairs = {};
        answers[m[1]].pairs[m[3]] = value;
      } else {
        answers[m[1]][m[2]] = value;
      }
    });
    return answers;
  }
  restoreExamDraft();
  async function queueCurrentAttempt(offlineEvent) {
    try {
      var o = edugateOffline();
      if (!o || !o.queueAttempt) throw new Error('offline unavailable');
      await o.queueAttempt({
        exam_id: examId,
        started_at: form.dataset.startedAt || new Date().toISOString(),
        submitted_at: new Date().toISOString(),
        answers: collectAnswers(),
      });
      if (o.clearDraft) o.clearDraft('exam', examId);
      setStatus(offlineEvent ? 'انقطع النت — ستُرسل المحاولة مرة واحدة عند عودته.' : 'تم الحفظ — ستُرسل المحاولة مرة واحدة عند عودة النت.', true);
      return true;
    } catch (e) {
      setStatus(e.message || 'تعذّر حفظ المحاولة أوفلاين — أعد المحاولة.', false);
      return false;
    }
  }
  // عند انقطاع النت أثناء الاختبار: تُحفظ مسودة الإجابات في localStorage فقط
  // ويكمل الطالب الحل. لا تُوضَع المحاولة في طابور المزامنة إلا عند ضغط
  // «تسليم» أو انتهاء الوقت — وإلا أُرسلت إجابات ناقصة تلقائياً عند عودة النت.
  window.addEventListener('offline', function () {
    if (submitted) return;
    saveExamDraft();
    setStatus('انقطع النت — إجاباتك محفوظة محلياً، أكمل الحل وسلّم عادياً وستُرسل عند عودة النت.', true);
  });
  window.addEventListener('online', function () {
    if (!submitted) setStatus('عاد النت — أكمل الحل ثم سلّم.', true);
  });
  // الإرسال: يُعترض دائماً حتى لا تظهر صفحة خطأ المتصفح عند انقطاع النت أثناء الإرسال.
  // متصل: يُرسل عبر fetch مع متابعة إعادة التوجيه، ويُنتقل لصفحة النتيجة حسب رد السيرفر.
  // بدون نت أو فشل الطلب: تُحفظ المحاولة مرة واحدة في الطابور.
  var submitInFlight = false;
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (submitInFlight) return;
    submitInFlight = true;
    if (!navigator.onLine) {
      queueCurrentAttempt().then(function (ok) { if (!ok) submitInFlight = false; });
      return;
    }
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
      .then(function (r) { return r.text().then(function (text) { return { r: r, text: text }; }); })
      .then(function (pair) {
        var r = pair.r;
        // السيرفر يرد 302 إلى صفحة النتيجة (أو إلى صفحة الحل مع خطأ عند التسليم المتأخر)؛
        // مع redirect:'follow' (الافتراضي) يتبع fetch إعادة التوجيه، وr.url هي وجهة الانتقال.
        // ملاحظة: طلب fetch يستهلك رسائل الجلسة (flash) عند قراءة صفحة الوجهة،
        // لذا تُستخرج رسائل السيرفر (خطأ/نجاح) من نص الاستجابة وتُحفظ في sessionStorage
        // لعرضها بعد الانتقال — نفس نمط صفحة تسليم الواجبات.
        if (r.redirected || r.ok) {
          try {
            var doc = new DOMParser().parseFromString(pair.text, 'text/html');
            var errP = Array.prototype.slice.call(doc.querySelectorAll('p')).find(function (p) { return p.textContent.indexOf('يرجى تصحيح الأخطاء') !== -1; });
            if (errP) {
              var msgs = Array.prototype.slice.call(errP.parentElement.querySelectorAll('li')).map(function (li) { return li.textContent.trim(); }).filter(Boolean);
              try { sessionStorage.setItem('edugate_exam_notice', JSON.stringify({ type: 'error', messages: msgs.length ? msgs : ['حدث خطأ أثناء التسليم.'] })); } catch (e2) {}
            } else {
              var o2 = edugateOffline();
              if (o2 && o2.clearDraft) o2.clearDraft('exam', examId);
              var toastTxt = (doc.getElementById('toastText') || {}).textContent || '';
              toastTxt = toastTxt.trim();
              if (toastTxt) { try { sessionStorage.setItem('edugate_exam_notice', JSON.stringify({ type: 'success', message: toastTxt })); } catch (e2) {} }
            }
          } catch (e) { /* تجاهل */ }
          window.location.href = r.url;
          return;
        }
        submitInFlight = false;
        setStatus('تعذّر الإرسال (انتهت الجلسة؟) — أعد تحميل الصفحة وحاول مجدداً.', false);
      })
      .catch(function () {
        queueCurrentAttempt().then(function (ok) { if (!ok) submitInFlight = false; });
      });
  });
});
</script>
@endpush

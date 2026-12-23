// EduGate — العمل دون إنترنت: كل التخزين في localStorage فقط.
//
// قرار صاحب المنصة: لا تخزين فيديوهات أوفلاين (غالباً روابط يوتيوب تحتاج نت،
// والفيديو المرفوع على localhost يعمل من السيرفر المحلي نفسه دون إنترنت)،
// ولا IndexedDB ولا Cache Storage للبيانات. كل ما يُحفظ محلياً بيانات نصية
// خفيفة في localStorage:
// - مسودات إجابات الاختبار والواجب أثناء الحل (تُستعاد عند إعادة الفتح).
// - طابور المزامنة: تسليمات واجبات، محاولات اختبارات، إنشاءات الدكتور،
//   وتقدم مشاهدة المحاضرات — تُرسل عند عودة الاتصال مرة واحدة دون تكرار.
// - ملف مرفق صغير مع التسليم/الإنشاء يُحفظ base64 داخل الطابور إن كان
//   ضمن الحد أدناه؛ الملفات الكبيرة تُسلَّم أونلاين فقط (حد localStorage ~5MB).
// - توكن المزامنة وحالة آخر مزامنة.
//
// على localhost (XAMPP) السيرفر محلي، فالصفحات تفتح أصلاً دون إنترنت؛
// هذا المحرك يحمي الإجابات من الضياع ويزامن ما تعذّر إرساله.
(function () {
  const QUEUE_KEY = 'edugate_sync_queue_v1';
  const OUTBOX_KEY = 'edugate_progress_outbox_v1';
  const TOKEN_KEY = 'edugate_api_token';
  const TOKEN_USER_KEY = 'edugate_api_token_user';
  const DEVICE_KEY = 'edugate_device_id';
  const LAST_SYNC_KEY = 'edugate_last_sync_at';
  const LAST_ERROR_KEY = 'edugate_last_sync_error';
  // حدود localStorage: المتصفحات تسمح ~5MB نصاً للموقع الواحد.
  const MAX_LOCAL_FILE_BYTES = 1.5 * 1024 * 1024; // ملف واحد (قبل base64)
  const STORAGE_BUDGET_CHARS = 4.5 * 1024 * 1024; // سقف آمن لمجموع مفاتيحنا
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

  // ---------- أدوات localStorage ----------
  function lsGet(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      return raw === null ? fallback : JSON.parse(raw);
    } catch (e) { return fallback; }
  }
  function storageUsageChars() {
    let total = 0;
    try {
      for (let i = 0; i < localStorage.length; i++) {
        const k = localStorage.key(i);
        if (k && k.indexOf('edugate_') === 0) total += k.length + (localStorage.getItem(k) || '').length;
      }
    } catch (e) { /* تجاهل */ }
    return total;
  }
  function lsSet(key, value) {
    const raw = JSON.stringify(value);
    const projected = storageUsageChars() - ((localStorage.getItem(key) || '').length) + raw.length;
    if (projected > STORAGE_BUDGET_CHARS) {
      throw new Error('امتلأت مساحة التخزين المحلي (localStorage) — زامِن المعلّق أولاً بعودة النت أو احذف مسودات قديمة.');
    }
    try {
      localStorage.setItem(key, raw);
    } catch (e) {
      throw new Error('امتلأت مساحة التخزين المحلي (localStorage) — زامِن المعلّق أولاً بعودة النت.');
    }
  }
  function lsRemove(key) {
    try { localStorage.removeItem(key); } catch (e) { /* تجاهل */ }
  }

  function deviceId() {
    let d = null;
    try { d = localStorage.getItem(DEVICE_KEY); } catch (e) { /* لا تخزين */ }
    if (!d) {
      d = 'd-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
      try { localStorage.setItem(DEVICE_KEY, d); } catch (e) { /* لا تخزين */ }
    }
    return d;
  }
  function currentUserId() {
    try { return (document.body && document.body.dataset && document.body.dataset.userId) || null; } catch (e) { return null; }
  }

  async function getToken() {
    let t = null;
    let storedUser = null;
    try { t = localStorage.getItem(TOKEN_KEY); storedUser = localStorage.getItem(TOKEN_USER_KEY); } catch (e) { /* لا تخزين */ }
    const current = currentUserId();
    if (t && current && storedUser && String(storedUser) !== String(current)) {
      // مستخدم آخر على المتصفح نفسه: توكن جديد له بدل توكن السابق
      t = null;
      lsRemove(TOKEN_KEY); lsRemove(TOKEN_USER_KEY);
    }
    if (t) return t;
    try {
      const r = await fetch('/offline-token?device=' + encodeURIComponent(deviceId()), { credentials: 'same-origin' });
      if (!r.ok) return null;
      const d = await r.json();
      if (d.token) {
        try {
          localStorage.setItem(TOKEN_KEY, d.token);
          if (d.user_id) localStorage.setItem(TOKEN_USER_KEY, String(d.user_id));
        } catch (e) { /* لا تخزين */ }
        return d.token;
      }
    } catch (e) { /* أوفلاين */ }
    return null;
  }

  // ---------- مسودات الإجابات (localStorage) ----------
  function draftKey(kind, id) {
    return 'edugate_draft_' + kind + '_' + (currentUserId() || 'guest') + '_' + id;
  }
  function saveDraft(kind, id, data) {
    try { lsSet(draftKey(kind, id), Object.assign({}, data, { saved_at: new Date().toISOString() })); return true; }
    catch (e) { recordSyncError(e.message); return false; }
  }
  function loadDraft(kind, id) { return lsGet(draftKey(kind, id), null); }
  function clearDraft(kind, id) { lsRemove(draftKey(kind, id)); }

  // أسئلة الاختبار الآمنة (نص خفيف) تُحفظ محلياً عند فتح صفحة الحل
  function cacheExam(payload) {
    try { lsSet('edugate_exam_cache_' + payload.id, { data: payload, cachedAt: new Date().toISOString() }); }
    catch (e) { /* المساحة ممتلئة — الصفحة نفسها تكفي للحل */ }
  }

  // ---------- ملفات صغيرة داخل الطابور (base64) ----------
  function fileToLocal(file) {
    if (!file) return Promise.resolve(null);
    if (file.size > MAX_LOCAL_FILE_BYTES) {
      return Promise.reject(new Error(
        'الملف "' + (file.name || '') + '" أكبر من حد التخزين المحلي (' +
        Math.round(MAX_LOCAL_FILE_BYTES / 1024 / 1024 * 10) / 10 +
        'MB) — سلّمه عند عودة النت، أو أرفق ملفاً أصغر. إجابتك النصية محفوظة كمسودة.'
      ));
    }
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve({ name: file.name || 'file', type: file.type || '', dataUrl: reader.result });
      reader.onerror = () => reject(new Error('تعذّرت قراءة الملف المرفق.'));
      reader.readAsDataURL(file);
    });
  }
  function localToFile(local) {
    if (!local || !local.dataUrl) return null;
    const comma = local.dataUrl.indexOf(',');
    const mime = (local.dataUrl.slice(5, comma).split(';')[0]) || local.type || 'application/octet-stream';
    const bin = atob(local.dataUrl.slice(comma + 1));
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return new File([bytes], local.name || 'file', { type: mime });
  }

  // ---------- طابور المزامنة (localStorage) ----------
  function loadQueue() {
    const q = lsGet(QUEUE_KEY, []);
    return Array.isArray(q) ? q : [];
  }
  function saveQueue(items) { lsSet(QUEUE_KEY, items); }
  function queueItem(kind, data, dedupe) {
    let items = loadQueue();
    if (dedupe) items = items.filter((it) => !dedupe(it));
    items.push({
      id: 'q-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 8),
      kind,
      createdAt: new Date().toISOString(),
      data,
    });
    saveQueue(items); // قد يرمي عند الامتلاء — يصل للمستخدم كرسالة واضحة
    updateSyncIndicator();
    return true;
  }

  async function queueSubmission({ assignment_id, answer_text, file }) {
    const localFile = await fileToLocal(file);
    return queueItem('submission', {
      assignment_id: parseInt(assignment_id, 10),
      answer_text: answer_text || '',
      file: localFile,
    }, (it) => it.kind === 'submission' && parseInt(it.data.assignment_id, 10) === parseInt(assignment_id, 10));
  }

  // محاولة واحدة معلّقة لكل اختبار: الجديدة تستبدل القديمة، لا تكرار أبداً
  async function queueAttempt({ exam_id, started_at, submitted_at, answers }) {
    return queueItem('attempt', {
      exam_id: parseInt(exam_id, 10),
      started_at,
      submitted_at,
      answers: answers || {},
    }, (it) => it.kind === 'attempt' && parseInt(it.data.exam_id, 10) === parseInt(exam_id, 10));
  }

  // إنشاءات الدكتور أوفلاين (CREATE-ONLY): idempotency_key يمنع التكرار على السيرفر
  async function queueLecturerLecture({ section_id, fields, videoFile, attachmentFiles }) {
    if (videoFile) {
      throw new Error('فيديو المحاضرة لا يُحفظ أوفلاين في localStorage — أنشئ المحاضرة دون فيديو وأضفه أونلاين، أو ضع رابط يوتيوب في الوصف.');
    }
    const files = [];
    for (const f of (attachmentFiles || [])) files.push(await fileToLocal(f));
    return queueItem('lecturer-lecture', {
      idempotency_key: crypto.randomUUID(),
      section_id: parseInt(section_id, 10),
      fields: fields || {},
      files,
    });
  }
  async function queueLecturerAssignment({ section_id, fields, attachmentFile }) {
    const file = await fileToLocal(attachmentFile);
    return queueItem('lecturer-assignment', {
      idempotency_key: crypto.randomUUID(),
      section_id: parseInt(section_id, 10),
      fields: fields || {},
      file,
    });
  }
  async function queueLecturerExam({ section_id, fields, questions }) {
    return queueItem('lecturer-exam', {
      idempotency_key: crypto.randomUUID(),
      section_id: parseInt(section_id, 10),
      fields: fields || {},
      questions: questions || [],
    });
  }

  // ---------- تقدم المشاهدة ----------
  function loadOutbox() {
    const q = lsGet(OUTBOX_KEY, []);
    return Array.isArray(q) ? q : [];
  }
  async function sendProgress(lectureId, pos, duration) {
    const item = {
      lecture_id: parseInt(lectureId, 10),
      last_position_seconds: pos,
      progress_percent: duration > 0 ? Math.min(100, Math.round((pos / duration) * 100 * 100) / 100) : 0,
      completed_at: null,
    };
    try {
      const r = await fetch('/student/lectures/' + lectureId + '/progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ last_position_seconds: pos, duration_seconds: duration }),
        credentials: 'same-origin',
      });
      if (!r.ok) throw new Error('progress failed: ' + r.status);
      const d = await r.json();
      return { sent: true, progress_percent: d.progress_percent };
    } catch (e) {
      const q = loadOutbox().filter((it) => it.lecture_id !== item.lecture_id);
      q.push(item);
      try { lsSet(OUTBOX_KEY, q); } catch (e2) { /* ممتلئ: التقدم أقل أولوية */ }
      updateSyncIndicator();
      return { sent: false, queued: true };
    }
  }
  async function flushOutbox() {
    const items = loadOutbox();
    if (!items.length || !navigator.onLine) return { flushed: 0 };
    const token = await getToken();
    if (!token) return { flushed: 0 };
    try {
      const r = await fetch('/api/sync/progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', Authorization: 'Bearer ' + token },
        body: JSON.stringify({ items }),
      });
      if (r.status === 401) { lsRemove(TOKEN_KEY); lsRemove(TOKEN_USER_KEY); return { flushed: 0 }; }
      if (!r.ok) return { flushed: 0 };
      lsRemove(OUTBOX_KEY);
      return { flushed: items.length };
    } catch (e) { return { flushed: 0 }; }
  }

  function recordSyncError(message) {
    try { localStorage.setItem(LAST_ERROR_KEY, JSON.stringify({ message, at: new Date().toISOString() })); } catch (e) { /* تجاهل */ }
  }

  // رفع ملف صغير محفوظ محلياً إلى السيرفر؛ يرجع upload_uuid
  async function uploadLocalFile(local, token) {
    const file = localToFile(local);
    if (!file) return null;
    const fd = new FormData();
    fd.append('file', file, file.name);
    const r = await fetch('/api/sync/upload-direct', {
      method: 'POST',
      headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
      body: fd,
    });
    if (!r.ok) throw new Error('upload failed: ' + r.status);
    return (await r.json()).upload_uuid;
  }

  // تفريغ الطابور عند عودة الاتصال — عنصراً عنصراً، وحذف الناجح والمرفوض نهائياً
  async function flushQueue() {
    if (!navigator.onLine) return { flushed: 0 };
    let items = loadQueue();
    if (!items.length) return { flushed: 0 };
    const token = await getToken();
    if (!token) return { flushed: 0 };
    let flushed = 0;
    const doneIds = new Set();
    for (const item of items) {
      try {
        let r;
        if (item.kind === 'submission') {
          const fd = new FormData();
          fd.append('assignment_id', item.data.assignment_id);
          fd.append('answer_text', item.data.answer_text || '');
          const file = localToFile(item.data.file);
          if (file) fd.append('file', file, file.name);
          r = await fetch('/api/sync/submissions', {
            method: 'POST',
            headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
            body: fd,
          });
        } else if (item.kind === 'attempt') {
          r = await fetch('/api/sync/attempts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', Authorization: 'Bearer ' + token },
            body: JSON.stringify(item.data),
          });
        } else if (item.kind === 'lecturer-lecture' || item.kind === 'lecturer-assignment' || item.kind === 'lecturer-exam') {
          let endpoint = '';
          const payload = { idempotency_key: item.data.idempotency_key, section_id: item.data.section_id };
          Object.assign(payload, item.data.fields || {});
          if (item.kind === 'lecturer-lecture') {
            endpoint = '/api/sync/lecturer/lectures';
            payload.video_upload_uuid = null;
            payload.file_upload_uuids = [];
            for (const local of (item.data.files || [])) {
              const u = await uploadLocalFile(local, token);
              if (u) payload.file_upload_uuids.push(u);
            }
          } else if (item.kind === 'lecturer-assignment') {
            endpoint = '/api/sync/lecturer/assignments';
            payload.attachment_upload_uuid = await uploadLocalFile(item.data.file, token);
          } else {
            endpoint = '/api/sync/lecturer/exams';
            payload.questions = item.data.questions || [];
          }
          r = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', Authorization: 'Bearer ' + token },
            body: JSON.stringify(payload),
          });
        } else {
          doneIds.add(item.id); // نوع غير معروف: احذفه حتى لا يعلّق الطابور
          continue;
        }
        if (r.status === 401) { lsRemove(TOKEN_KEY); lsRemove(TOKEN_USER_KEY); break; }
        if (r.ok) { doneIds.add(item.id); flushed++; continue; }
        if (r.status === 422) {
          // رفض دائم (بعد الموعد/متأخر/مصحح): يُحذف ويُسجَّل، إلا التكرار فصامت
          let msg = 'رفض السيرفر عنصراً في طابور المزامنة.';
          let code = null;
          try { const d = await r.json(); if (d.message) msg = d.message; if (d.code) code = d.code; } catch (e) { /* تجاهل */ }
          if (code !== 'duplicate_attempt') recordSyncError(msg);
          doneIds.add(item.id);
          continue;
        }
        break; // خطأ مؤقت: أبقِ الباقي للمحاولة التالية
      } catch (e) {
        break; // انقطع الاتصال أثناء الإرسال
      }
    }
    if (doneIds.size) {
      try { saveQueue(loadQueue().filter((it) => !doneIds.has(it.id))); } catch (e) { /* تجاهل */ }
    }
    return { flushed };
  }

  async function flushAll() {
    const a = await flushOutbox();
    const b = await flushQueue();
    if (a.flushed + b.flushed > 0) {
      try { localStorage.setItem(LAST_SYNC_KEY, new Date().toISOString()); } catch (e) { /* تجاهل */ }
    }
    updateSyncIndicator();
    return { progress: a.flushed, queue: b.flushed };
  }

  // ---------- حالة المزامنة ----------
  function lecturerTitle(item) {
    const t = (item.data && item.data.fields && item.data.fields.title) || '';
    if (item.kind === 'lecturer-lecture') return 'محاضرة: ' + (t || 'بدون عنوان');
    if (item.kind === 'lecturer-assignment') return 'واجب: ' + (t || 'بدون عنوان');
    if (item.kind === 'lecturer-exam') return 'اختبار: ' + (t || 'بدون عنوان');
    return '';
  }
  async function listPending() {
    const out = [];
    const prog = loadOutbox();
    if (prog.length) out.push({ id: 'progress', kind: 'progress', title: 'تقدم مشاهدة (' + prog.length + ' عنصر)', status: 'pending' });
    for (const it of loadQueue()) {
      let title = '';
      if (it.kind === 'submission') title = 'تسليم واجب #' + (it.data && it.data.assignment_id);
      else if (it.kind === 'attempt') title = 'محاولة اختبار #' + (it.data && it.data.exam_id);
      else title = lecturerTitle(it);
      out.push({ id: it.id, kind: it.kind, title, status: 'pending' });
    }
    return out;
  }
  function lastSyncAt() {
    try { return localStorage.getItem(LAST_SYNC_KEY); } catch (e) { return null; }
  }
  async function pendingCount() { return loadOutbox().length + loadQueue().length; }

  function updateSyncIndicator() {
    const pill = document.getElementById('syncStatusPill');
    if (!pill) return;
    const text = document.getElementById('syncStatusText');
    const dot = document.getElementById('syncStatusDot');
    const n = loadOutbox().length + loadQueue().length;
    const usagePct = Math.round(storageUsageChars() / STORAGE_BUDGET_CHARS * 100);
    let lastSync = null;
    let lastErr = null;
    try { lastSync = localStorage.getItem(LAST_SYNC_KEY); } catch (e) { /* تجاهل */ }
    try { lastErr = JSON.parse(localStorage.getItem(LAST_ERROR_KEY) || 'null'); } catch (e) { /* تجاهل */ }
    const fmt = (iso) => { try { return new Date(iso).toLocaleString('ar'); } catch (e) { return iso; } };
    if (n > 0) {
      if (text) text.textContent = 'معلّق: ' + n;
      if (dot) dot.className = 'w-2 h-2 rounded-full bg-amber-500 inline-block';
      pill.title = 'عناصر تنتظر المزامنة: ' + n + (lastSync ? ' — آخر مزامنة: ' + fmt(lastSync) : '') + ' — التخزين المحلي: ' + usagePct + '%';
    } else if (lastErr) {
      if (text) text.textContent = 'تنبيه مزامنة';
      if (dot) dot.className = 'w-2 h-2 rounded-full bg-rose-500 inline-block';
      pill.title = lastErr.message + (lastErr.at ? ' — ' + fmt(lastErr.at) : '') + ' (اضغط للمسح)';
    } else if (usagePct >= 80) {
      if (text) text.textContent = 'التخزين المحلي ' + usagePct + '%';
      if (dot) dot.className = 'w-2 h-2 rounded-full bg-amber-500 inline-block';
      pill.title = 'مساحة localStorage تقترب من الامتلاء — زامِن أو احذف مسودات قديمة.';
    } else {
      if (text) text.textContent = 'مزامنة ✓';
      if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-500 inline-block';
      pill.title = (lastSync ? 'آخر مزامنة ناجحة: ' + fmt(lastSync) : 'لا عناصر معلقة') + ' — التخزين المحلي: ' + usagePct + '%';
    }
  }

  window.EduGateOffline = {
    sendProgress,
    flushOutbox,
    flushQueue,
    flushAll,
    getToken,
    queueSubmission,
    queueAttempt,
    queueLecturerLecture,
    queueLecturerAssignment,
    queueLecturerExam,
    cacheExam,
    saveDraft,
    loadDraft,
    clearDraft,
    updateSyncIndicator,
    pendingCount,
    listPending,
    lastSyncAt,
    storageUsageChars,
    MAX_LOCAL_FILE_BYTES,
  };

  document.addEventListener('DOMContentLoaded', () => {
    // جهّز توكن المزامنة في localStorage وأنت متصل، حتى يعمل التفريغ
    // فور عودة النت حتى لو انتهت جلسة الويب أثناء الانقطاع.
    if (navigator.onLine && currentUserId()) getToken().catch(() => {});
    flushAll();
  });
  window.addEventListener('online', () => { flushAll(); });
  document.addEventListener('click', (e) => {
    const pill = e.target && e.target.closest ? e.target.closest('#syncStatusPill') : null;
    if (!pill) return;
    lsRemove(LAST_ERROR_KEY);
    updateSyncIndicator();
  });
})();

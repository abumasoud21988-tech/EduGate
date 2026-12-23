@extends('layouts.app')
@section('title', 'حالة المزامنة')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">حالة المزامنة الأوفلاين</h2><p class="text-xs text-slate-400 mt-1">العناصر المحفوظة على جهازك والتي تنتظر إرسالها عند عودة الاتصال.</p></div></div>
<div class="card p-5 mb-6 max-w-2xl">
  <p id="syncOfflineNote" class="text-xs font-bold mb-4" style="color:#176da8;"></p>
  <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">آخر مزامنة ناجحة: <strong id="lastSyncLabel">—</strong></p>
  <h3 class="font-extrabold text-sm dark:text-white mb-3">العناصر المعلّقة</h3>
  <ul id="pendingList" class="text-xs text-slate-500 dark:text-slate-400 space-y-2"><li>جارٍ التحميل…</li></ul>
  <button id="syncNowBtn" type="button" class="btn btn-primary mt-4">مزامنة الآن</button>
  <p id="syncResult" class="text-xs font-bold mt-3 text-slate-500 dark:text-slate-400"></p>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const list = document.getElementById('pendingList');
  const lastEl = document.getElementById('lastSyncLabel');
  const note = document.getElementById('syncOfflineNote');
  const result = document.getElementById('syncResult');
  const off = window.EduGateOffline;
  function fmt(iso) { if (!iso) return '—'; try { return new Date(iso).toLocaleString('ar'); } catch (e) { return iso || '—'; } }
  async function render() {
    if (!navigator.onLine && note) note.textContent = 'أنت بدون اتصال حالياً — ستُرسل العناصر المعلّقة تلقائياً عند عودة النت.';
    else if (note) note.textContent = '';
    if (lastEl) { const last = (off && off.lastSyncAt) ? off.lastSyncAt() : null; lastEl.textContent = last ? fmt(last) : '—'; }
    if (!off || !off.listPending) { if (list) list.innerHTML = '<li>المزامنة الأوفلاين غير متاحة في هذا المتصفح.</li>'; return; }
    const items = await off.listPending();
    if (!items.length) { list.innerHTML = '<li>لا توجد عناصر معلّقة — كل شيء مزامَن ✓</li>'; return; }
    list.innerHTML = '';
    items.forEach((it) => {
      const li = document.createElement('li');
      li.textContent = it.title + ' — معلّق';
      list.appendChild(li);
    });
  }
  await render();
  const btn = document.getElementById('syncNowBtn');
  if (btn) btn.addEventListener('click', async () => {
    if (!off) return;
    if (result) result.textContent = 'جارٍ المزامنة…';
    const r = await off.flushAll();
    const total = (r.progress || 0) + (r.queue || 0);
    if (result) result.textContent = total > 0 ? ('تمت مزامنة ' + total + ' عنصر ✓') : (!navigator.onLine ? 'تعذّر الاتصال — حاول لاحقاً.' : 'لا يوجد شيء للمزامنة — كل شيء مزامَن ✓');
    await render();
  });
  window.addEventListener('online', render);
});
</script>
@endpush
@endsection

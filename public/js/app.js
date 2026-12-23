// EduGate — سكربت عام (الوضع الليلي + الشريط الجانبي للموبايل + Toast + Lucide)
function toggleDarkMode() {
  document.documentElement.classList.toggle('dark');
  try { localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light'); } catch (e) {}
}

function toggleSidebar(open) {
  var sb = document.getElementById('sidebar');
  var bd = document.getElementById('backdrop');
  if (sb) sb.classList.toggle('open', open);
  if (bd) bd.classList.toggle('show', open);
}

var toastTimer;
function toast(message) {
  var el = document.getElementById('toast');
  var txt = document.getElementById('toastText');
  if (!el || !txt) return;
  txt.textContent = message;
  el.classList.remove('translate-y-20', 'opacity-0');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(function () { el.classList.add('translate-y-20', 'opacity-0'); }, 4000);
}

document.addEventListener('DOMContentLoaded', function () {
  // أيقونات Lucide
  if (window.lucide) lucide.createIcons();
  // إظهار toast رسالة النجاح من الجلسة
  var txt = document.getElementById('toastText');
  if (txt && txt.textContent.trim() !== '') toast(txt.textContent.trim());
  // سحب لإغلاق الشريط الجانبي على الموبايل
  var touchStartX = 0, touchEndX = 0;
  document.addEventListener('touchstart', function (e) { touchStartX = e.changedTouches[0].screenX; });
  document.addEventListener('touchend', function (e) {
    touchEndX = e.changedTouches[0].screenX;
    if (touchStartX - touchEndX > 70) toggleSidebar(false);
    if (touchEndX - touchStartX > 70 && touchStartX > window.innerWidth - 50) toggleSidebar(true);
  });
});

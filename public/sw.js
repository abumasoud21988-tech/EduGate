// EduGate — لم يعد هناك Service Worker للتخزين.
// قرار صاحب المنصة: كل تخزين الأوفلاين في localStorage فقط (مسودات إجابات
// وطابور مزامنة)، ولا تخزين فيديوهات أو صفحات في Cache Storage.
// هذا الملف منظّف فقط: يمسح كاش النسخ القديمة ويلغي تسجيل نفسه، حتى لا
// تبقى نسخة قديمة تخدم صفحات/ملفات من الكاش عند من ثبّتها سابقاً.
self.addEventListener('install', () => { self.skipWaiting(); });
self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.map((k) => caches.delete(k)));
    await self.registration.unregister();
    const clients = await self.clients.matchAll({ type: 'window' });
    clients.forEach((client) => client.navigate(client.url));
  })());
});

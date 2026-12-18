var VERSI = 'mandat-v3';
var OFFLINE = 'offline.html';
var PRA = [OFFLINE, 'assets/css/fonts.css', 'assets/css/base.css', 'assets/css/tema.css', 'assets/img/logo-horizontal.png'];
self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSI).then(function (c) {
    return Promise.all(PRA.map(function (u) { return c.add(u).catch(function () { }); }));
  }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (ks) {
    return Promise.all(ks.filter(function (k) { return k !== VERSI; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== self.location.origin) { return; }
  if (u.pathname.indexOf('/assets/') !== -1) {
    e.respondWith(caches.open(VERSI).then(function (c) {
      return fetch(r).then(function (res) { if (res.ok) { c.put(r, res.clone()); } return res; })
        .catch(function () { return c.match(r, { ignoreSearch: true }); });
    }));
    return;
  }
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).catch(function () { return caches.match(OFFLINE); }));
  }
});
self.addEventListener('push', function (e) {
  e.waitUntil(self.registration.showNotification('MANDAT', {
    body: 'Ada pembaruan pada aspirasi Anda. Buka Lacak untuk melihatnya.',
    icon: 'assets/img/ikon-192.png', badge: 'assets/img/favicon-64.png', tag: 'mandat-pembaruan', renotify: true,
    data: { u: 'lacak.php' }
  }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var tujuan = new URL('lacak.php', self.registration.scope).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (ws) {
    for (var i = 0; i < ws.length; i++) {
      if (ws[i].url.split('?')[0] === tujuan && 'focus' in ws[i]) { return ws[i].focus(); }
    }
    return self.clients.openWindow(tujuan);
  }));
});

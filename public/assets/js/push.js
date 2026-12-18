(function () {
  'use strict';
  var kartu = document.getElementById('push-kartu');
  if (!kartu) { return; }
  var didukung = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
  if (!didukung) { return; }
  var nyala = document.getElementById('push-nyala'), mati = document.getElementById('push-mati'), info = document.getElementById('push-info');
  function pesan(t) { info.textContent = t; }
  function kunci(b64) {
    var p = '='.repeat((4 - b64.length % 4) % 4), s = atob((b64 + p).replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(s.length);
    for (var i = 0; i < s.length; i++) { a[i] = s.charCodeAt(i); }
    return a;
  }
  function kirim(aksi, endpoint) {
    var f = new URLSearchParams();
    f.set('_token', kartu.dataset.token); f.set('aksi', aksi); f.set('endpoint', endpoint);
    return fetch(kartu.dataset.url, { method: 'POST', body: f, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, pesan: 'Gagal menghubungi server.' }; }); });
  }
  function tampil(aktif) { nyala.hidden = aktif; mati.hidden = !aktif; }
  function daftar() { return navigator.serviceWorker.register(kartu.dataset.sw).then(function () { return navigator.serviceWorker.ready; }); }

  daftar().then(function (reg) {
    kartu.hidden = false;
    return reg.pushManager.getSubscription().then(function (s) { tampil(!!s && Notification.permission === 'granted'); });
  }).catch(function () { });

  nyala.addEventListener('click', function () {
    nyala.disabled = true; pesan('Meminta izin...');
    Notification.requestPermission().then(function (izin) {
      if (izin !== 'granted') { pesan('Izin notifikasi tidak diberikan. Anda bisa mengubahnya di pengaturan peramban.'); nyala.disabled = false; return null; }
      return daftar().then(function (reg) {
        return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: kunci(kartu.dataset.kunci) });
      }).then(function (s) {
        return kirim('daftar', s.endpoint).then(function (h) {
          if (h.ok) { tampil(true); pesan('Notifikasi aktif di perangkat ini.'); } else { s.unsubscribe(); pesan(h.pesan || 'Gagal mengaktifkan.'); }
          nyala.disabled = false;
        });
      });
    }).catch(function () { pesan('Peramban ini tidak dapat mengaktifkan notifikasi.'); nyala.disabled = false; });
  });
  mati.addEventListener('click', function () {
    navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (s) {
      if (!s) { tampil(false); return; }
      var ep = s.endpoint;
      return s.unsubscribe().then(function () { return kirim('batal', ep); }).then(function () { tampil(false); pesan('Notifikasi dimatikan.'); });
    }).catch(function () { pesan('Gagal mematikan. Coba lagi.'); });
  });
})();

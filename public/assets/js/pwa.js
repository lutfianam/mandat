(function () {
  'use strict';
  var aman = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';

  var banner;
  function pasangBanner(teks, kelas) {
    if (!banner) {
      banner = document.createElement('div');
      banner.setAttribute('role', 'status');
      banner.className = 'pwa-banner';
      document.body.appendChild(banner);
    }
    banner.textContent = teks; banner.dataset.k = kelas; banner.hidden = false;
  }
  function status() {
    if (!navigator.onLine) { pasangBanner('Anda sedang offline. Draf yang diketik tetap tersimpan di peramban ini.', 'off'); }
    else if (banner && banner.dataset.k === 'off') { banner.hidden = true; }
  }
  window.addEventListener('online', status);
  window.addEventListener('offline', status);
  status();

  var tawaran = null;
  var tombol = document.querySelectorAll('[data-pasang-app]'), kartu = document.querySelectorAll('[data-pasang-kartu]');
  function atur(h) { kartu.forEach(function (k) { k.hidden = h; }); tombol.forEach(function (t) { t.hidden = h; }); }
  window.addEventListener('beforeinstallprompt', function (ev) {
    ev.preventDefault(); tawaran = ev;
    atur(false);
  });
  tombol.forEach(function (t) {
    t.addEventListener('click', function () {
      if (!tawaran) { return; }
      tawaran.prompt();
      tawaran.userChoice.finally(function () { tawaran = null; atur(true); });
    });
  });
  window.addEventListener('appinstalled', function () { atur(true); });

  if (!('serviceWorker' in navigator) || !aman) { return; }
  var tautan = document.querySelector('link[rel=manifest]');
  if (!tautan) { return; }
  var ada = !!navigator.serviceWorker.controller;
  navigator.serviceWorker.register(tautan.href.replace(/manifest\.php.*$/, 'sw.js')).then(function (reg) {
    reg.addEventListener('updatefound', function () {
      var baru = reg.installing;
      if (!baru) { return; }
      baru.addEventListener('statechange', function () {
        if (baru.state === 'installed' && ada) { pasangBanner('Versi baru MANDAT siap. Muat ulang halaman bila sudah selesai mengetik.', 'baru'); }
      });
    });
  }).catch(function () { });
})();

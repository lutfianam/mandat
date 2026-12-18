(function () {
  'use strict';
  var KEY = 'mandat.teksBesar';
  var root = document.documentElement;
  var on = false;

  try { on = localStorage.getItem(KEY) === '1'; } catch (e) { }

  function terapkan() {
    root.classList.toggle('teks-besar', on);
    document.querySelectorAll('[data-teks-besar]').forEach(function (b) {
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.setAttribute('aria-label', on ? 'Perkecil teks' : 'Perbesar teks');
      b.textContent = on ? 'A' : 'A+';
    });
  }

  document.addEventListener('click', function (ev) {
    if (!ev.target.closest('[data-teks-besar]')) { return; }
    on = !on;
    try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { }
    terapkan();
  });

  var KK = 'mandat.kontras', kon = false;
  try { kon = localStorage.getItem(KK) === '1'; } catch (e) { }
  function terapkanKontras() {
    root.classList.toggle('kontras', kon);
    document.querySelectorAll('[data-kontras]').forEach(function (b) {
      b.setAttribute('aria-pressed', kon ? 'true' : 'false');
      b.setAttribute('aria-label', kon ? 'Matikan kontras tinggi' : 'Aktifkan kontras tinggi');
    });
  }
  document.addEventListener('click', function (ev) {
    if (!ev.target.closest('[data-kontras]')) { return; }
    kon = !kon;
    try { localStorage.setItem(KK, kon ? '1' : '0'); } catch (e) { }
    terapkanKontras();
  });
  terapkanKontras();

  document.addEventListener('click', function (ev) { if (ev.target.closest('[data-cetak-halaman]')) { window.print(); } });

  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-salin]');
    if (!b) { return; }
    var label = b.querySelector('span') || b;
    var asal = label.textContent;
    function selesai(ok) {
      label.textContent = ok ? 'Tersalin' : 'Salin manual';
      setTimeout(function () { label.textContent = asal; }, 1600);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(b.getAttribute('data-salin')).then(function () { selesai(true); }, function () { selesai(false); });
    } else { selesai(false); }
  });

  terapkan();
})();

(function () {
  'use strict';
  var lembar = document.getElementById('lembar-lainnya');
  if (!lembar) { return; }
  var pemicu = null;
  function buka(ev) { ev.preventDefault(); pemicu = ev.currentTarget; lembar.hidden = false; var a = lembar.querySelector('a, button'); if (a) { a.focus(); } }
  function tutup() { lembar.hidden = true; if (pemicu) { pemicu.focus(); } }
  document.querySelectorAll('[data-lainnya]').forEach(function (a) { a.addEventListener('click', buka); });
  lembar.addEventListener('click', function (ev) { if (ev.target === lembar || ev.target.closest('[data-tutup-lainnya]')) { tutup(); } });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !lembar.hidden) { tutup(); } });
})();


(function () {
  var semua = function () { return document.querySelectorAll('details.turun'); };
  document.addEventListener('toggle', function (ev) {
    var d = ev.target;
    if (!d.classList || !d.classList.contains('turun') || !d.open) { return; }
    semua().forEach(function (x) { if (x !== d) { x.open = false; } });
  }, true);
  document.addEventListener('click', function (ev) {
    semua().forEach(function (x) { if (x.open && !x.contains(ev.target)) { x.open = false; } });
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') { return; }
    semua().forEach(function (x) { if (x.open) { x.open = false; var s = x.querySelector('summary'); if (s) { s.focus(); } } });
  });
})();

(function () {
  var root = document.documentElement, KT = 'mandat.tema';
  function sekarang() { var v = root.getAttribute('data-tema'); return v === 'terang' || v === 'gelap' ? v : 'otomatis'; }
  function tandai() {
    var s = sekarang();
    document.querySelectorAll('[data-tema]').forEach(function (b) {
      if (b.tagName === 'BUTTON') { b.setAttribute('aria-pressed', b.getAttribute('data-tema') === s ? 'true' : 'false'); }
    });
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-tema]');
    if (!b) { return; }
    var v = b.getAttribute('data-tema');
    if (v === 'otomatis') { root.removeAttribute('data-tema'); } else { root.setAttribute('data-tema', v); }
    try { if (v === 'otomatis') { localStorage.removeItem(KT); } else { localStorage.setItem(KT, v); } } catch (e) { }
    tandai();
  });
  tandai();
})();


(function () {
  function tandai() {
    document.querySelectorAll('input[required], select[required], textarea[required]').forEach(function (k) {
      if (k.type === 'hidden' || k.type === 'checkbox' && k.closest('label')) { return; }
      var l = k.id ? document.querySelector('label[for="' + k.id.replace(/"/g, '') + '"]') : null;
      if (!l) { l = k.closest('label'); }
      if (l) { l.classList.add('wajib'); }
    });
  }
  function keterangan() {
    document.querySelectorAll('form').forEach(function (f) {
      if (f.querySelector('.ket-wajib') || !f.querySelector('.wajib')) { return; }
      var p = document.createElement('p');
      p.className = 'ket-wajib';
      p.appendChild(document.createTextNode('Tanda '));
      var b = document.createElement('b'); b.textContent = '*'; p.appendChild(b);
      p.appendChild(document.createTextNode(' wajib diisi. Kolom tanpa tanda boleh dikosongkan.'));
      f.insertBefore(p, f.firstChild);
    });
  }
  function semua() { tandai(); keterangan(); }
  semua();
  document.addEventListener('DOMContentLoaded', semua);
})();

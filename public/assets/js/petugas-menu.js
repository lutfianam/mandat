(function () {
  'use strict';
  var nav = document.querySelector('nav.petugas');
  if (!nav) { return; }
  var tombol = document.createElement('button');
  tombol.type = 'button';
  tombol.className = 'petugas-tombol';
  tombol.setAttribute('aria-expanded', 'false');
  if (!nav.id) { nav.id = 'menu-petugas'; }
  tombol.setAttribute('aria-controls', nav.id);
  var aktif = nav.querySelector('[aria-current="page"], summary.aktif');
  var nama = nav.getAttribute('aria-label') || 'Menu petugas';
  var teks = document.createElement('span');
  teks.textContent = nama + (aktif ? ' · ' + aktif.textContent.replace(/\s+/g, ' ').trim().replace(/\s*\d+$/, '') : '');
  tombol.appendChild(teks);
  nav.insertBefore(tombol, nav.firstChild);
  nav.classList.add('js-p', 'tutup');
  function atur(buka) {
    nav.classList.toggle('tutup', !buka);
    tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
  }
  tombol.addEventListener('click', function () { atur(nav.classList.contains('tutup')); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !nav.classList.contains('tutup')) { atur(false); tombol.focus(); }
  });
})();

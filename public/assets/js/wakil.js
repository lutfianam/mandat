(function () {
  'use strict';
  var daftar = document.getElementById('reses-daftar'), tambah = document.getElementById('reses-tambah');
  if (!daftar || !tambah) { return; }
  var cetakan = daftar.firstElementChild.cloneNode(true), nomor = 1;

  var form = daftar.closest('form');
  if (form) {
    form.addEventListener('ubah:isi', function (ev) {
      var list = ev.detail.reses || [];
      while (daftar.children.length > 1) { daftar.lastElementChild.remove(); }
      kosongkan(daftar.firstElementChild);
      list.forEach(function (r, i) {
        if (i > 0) { tambah.click(); }
        var inp = daftar.children[i].querySelectorAll('input');
        inp[0].value = r.mulai || ''; inp[1].value = r.selesai || ''; inp[2].value = r.lokasi || '';
      });
    });
  }

  function kosongkan(baris) {
    baris.querySelectorAll('input').forEach(function (i) { i.value = ''; });
  }
  tambah.addEventListener('click', function () {
    var b = cetakan.cloneNode(true); nomor++;
    b.querySelectorAll('[id]').forEach(function (n) {
      var lama = n.id; n.id = lama.replace(/\d+$/, '') + nomor;
      var l = b.querySelector('label[for="' + lama + '"]'); if (l) { l.setAttribute('for', n.id); }
    });
    kosongkan(b); daftar.appendChild(b);
    b.querySelector('input').focus();
  });
  daftar.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-hapus-reses]'); if (!t) { return; }
    var baris = t.closest('.rs-baris');
    if (daftar.children.length > 1) { baris.remove(); } else { kosongkan(baris); }
  });
})();

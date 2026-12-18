(function () {
  'use strict';
  var M = window.Mandat, form = document.querySelector('form[data-kirim]');
  var kec = document.getElementById('k'), kat = document.getElementById('c'), jal = document.getElementById('j');
  var jdl = document.getElementById('t'), isi = document.getElementById('d');
  if (!M || !M.data || !form || !kec || !kat) { return; }
  var info = document.getElementById('info-wilayah'), kartu = document.getElementById('kartu-dapil');
  var wadahWakil = document.getElementById('wakil-isi');
  var serupa = document.getElementById('serupa'), daftarSerupa = document.getElementById('serupa-daftar');
  var KEY = 'mandat.draf';

  function pilih(sel, nilai) {
    if (!nilai) { return; }
    for (var i = 0; i < sel.options.length; i++) { if (sel.options[i].value === nilai) { sel.selectedIndex = i; return; } }
  }

  function saranSerupa() {
    if (!serupa) { return; }
    var q = jdl ? jdl.value.trim() : '', semua = M.data.serupa || [], hasil = [];
    semua.forEach(function (a) {
      var sama = a.kecamatan === kec.value, kategoriSama = a.kategori === kat.value;
      var s = q.length >= 3 ? M.skor(q, a.judul + ' ' + a.kategori) : 0;
      if (sama && (kategoriSama || s > 0)) { hasil.push({ a: a, s: s + (kategoriSama ? 1 : 0) }); }
    });
    hasil.sort(function (x, y) { return y.s - x.s; });
    serupa.hidden = !hasil.length; daftarSerupa.textContent = '';
    hasil.slice(0, 3).forEach(function (h) {
      var li = document.createElement('li'); li.style.marginBottom = '8px';
      var b = document.createElement('b'); b.textContent = h.a.judul;
      var sm = document.createElement('span'); sm.className = 'tag mo'; sm.textContent = ' ' + h.a.resi + ' · ' + h.a.status;
      li.appendChild(b); li.appendChild(sm); daftarSerupa.appendChild(li);
    });
  }

  function segarkan() {
    var d = M.dapilDari(kec.value), k = M.komisiDari(kat.value);
    if (info) { info.textContent = (d ? d.nama : 'Dapil belum diatur') + ' · ' + (k ? k.nama : 'Komisi ditentukan oleh kategori'); }
    if (kartu) { kartu.textContent = 'KARTU WAKIL · ' + (d ? d.nama.toUpperCase() : 'DAPIL BELUM DIATUR'); }
    if (wadahWakil) { M.renderWakil(wadahWakil, d, 2); }
    saranSerupa();
  }

  var noteDraf = document.getElementById('draf-info'), tunda;
  function simpanDraf() {
    clearTimeout(tunda);
    tunda = setTimeout(function () {
      var d = { t: Date.now(), k: kec.value, j: jal.value, c: kat.value, judul: jdl.value, isi: isi.value,
        anonim: form.elements.anonim ? form.elements.anonim.checked : false,
        publik: form.elements.tampil_publik ? form.elements.tampil_publik.checked : true };
      try {
        if (!d.judul && !d.isi) { localStorage.removeItem(KEY); } else { localStorage.setItem(KEY, JSON.stringify(d)); }
      } catch (e) { }
    }, 400);
  }
  function hapusDraf() { try { localStorage.removeItem(KEY); } catch (e) { } }

  var q = new URLSearchParams(window.location.search), draf = null;
  try { draf = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { draf = null; }
  if (draf && (draf.judul || draf.isi)) {
    jdl.value = draf.judul || ''; isi.value = draf.isi || '';
    pilih(jal, draf.j); pilih(kat, draf.c); pilih(kec, draf.k);
    if (form.elements.anonim) { form.elements.anonim.checked = !!draf.anonim; }
    if (form.elements.tampil_publik) { form.elements.tampil_publik.checked = draf.publik !== false; }
    if (noteDraf) {
      noteDraf.hidden = false;
      var w = noteDraf.querySelector('.draf-waktu');
      if (w) { w.textContent = new Date(draf.t).toLocaleString('id-ID', { timeZone: document.body.getAttribute('data-tz') || 'Asia/Jakarta', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
    }
  }
  pilih(jal, q.get('jalur')); pilih(kat, q.get('kategori')); pilih(kec, q.get('kecamatan'));

  var hapus = document.getElementById('draf-hapus');
  if (hapus) {
    hapus.addEventListener('click', function () { hapusDraf(); jdl.value = ''; isi.value = ''; noteDraf.hidden = true; saranSerupa(); });
  }
  form.addEventListener('input', simpanDraf); form.addEventListener('change', simpanDraf);
  form.addEventListener('submit', hapusDraf);
  kec.addEventListener('change', segarkan); kat.addEventListener('change', segarkan);
  if (jdl) { jdl.addEventListener('input', saranSerupa); }
  segarkan();
})();

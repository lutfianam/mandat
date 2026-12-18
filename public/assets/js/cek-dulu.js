(function () {
  'use strict';
  var node = document.getElementById('data-wilayah'), isi = document.getElementById('cek-isi');
  if (!node || !isi) { return; }
  var data = {};
  try { data = JSON.parse(node.textContent); } catch (e) {
    isi.textContent = 'Pemandu belum bisa dimuat di perangkat ini. Anda tetap dapat langsung mengirim aspirasi; Sekretariat akan mengarahkannya.';
    var lj = document.getElementById('cek-lanjut'); if (lj) { lj.hidden = true; }
    return;
  }

  var JALUR = [
    { v: 'aspirasi', t: 'Usulan pembangunan atau kebijakan', judul: 'Jalur: Aspirasi ke DPRD',
      info: 'DPRD mengawasi dan merekomendasikan. Pelaksana teknis biasanya dinas terkait.' },
    { v: 'aduan', t: 'Keluhan pelayanan yang sedang diurus instansi', judul: 'Jalur: Aduan layanan',
      info: 'Ajukan dulu ke instansi yang bersangkutan. Bila belum ditanggapi, kirim di sini agar dapat diawasi DPRD.' },
    { v: 'informasi', t: 'Permintaan informasi atau dokumen publik', judul: 'Jalur: Permintaan informasi',
      info: 'Sebutkan data atau dokumen yang dibutuhkan. Sekretariat meneruskannya ke bagian yang berwenang.' }
  ];
  var LAIN = '__lain';
  var jawab = { jalur: '', kategori: '', kecamatan: '' };
  var langkah = 0;

  var el = function (t, c, x) { var n = document.createElement(t); if (c) { n.className = c; } if (x) { n.textContent = x; } return n; };
  var $ = function (id) { return document.getElementById(id); };

  function radio(name, nilai, teks, terpilih) {
    var l = el('label', 'ck opt'); var i = el('input'); i.type = 'radio'; i.name = name; i.value = nilai; i.checked = terpilih;
    l.appendChild(i); l.appendChild(document.createTextNode(teks)); return l;
  }
  function kecamatanSemua() {
    var h = []; (data.dapil || []).forEach(function (d) { (d.kecamatan || []).forEach(function (k) { h.push(k); }); });
    return h.sort();
  }
  function komisiDari(nama) {
    var k = (data.kategori || []).filter(function (x) { return x.nama === nama; })[0];
    return k ? (data.komisi || []).filter(function (x) { return x.kode === k.komisi; })[0] || null : null;
  }
  function dapilDari(nama) {
    return (data.dapil || []).filter(function (d) { return (d.kecamatan || []).indexOf(nama) >= 0; })[0] || null;
  }

  var SOAL = [
    { judul: 'Apa yang ingin Anda sampaikan?', buat: function () {
        JALUR.forEach(function (j) { isi.appendChild(radio('q', j.v, j.t, jawab.jalur === j.v)); }); },
      ambil: function () { var r = isi.querySelector('input:checked'); jawab.jalur = r ? r.value : ''; return !!jawab.jalur; } },
    { judul: 'Soal apa yang paling dekat dengan keluhan Anda?', buat: function () {
        (data.kategori || []).forEach(function (k) { isi.appendChild(radio('q', k.nama, k.nama, jawab.kategori === k.nama)); });
        isi.appendChild(radio('q', LAIN, 'Lainnya / tidak ada yang cocok', jawab.kategori === LAIN)); },
      ambil: function () { var r = isi.querySelector('input:checked'); jawab.kategori = r ? r.value : ''; return !!jawab.kategori; } },
    { judul: 'Di kecamatan mana lokasinya?', buat: function () {
        var s = el('select', 'in'); s.id = 'cek-kec'; s.setAttribute('aria-label', 'Kecamatan');
        var p = el('option', '', 'Pilih kecamatan'); p.value = ''; s.appendChild(p);
        kecamatanSemua().forEach(function (k) { var o = el('option', '', k); o.value = k; o.selected = jawab.kecamatan === k; s.appendChild(o); });
        var o2 = el('option', '', 'Kecamatan saya belum tercantum'); o2.value = LAIN; o2.selected = jawab.kecamatan === LAIN; s.appendChild(o2);
        isi.appendChild(s); },
      ambil: function () { jawab.kecamatan = $('cek-kec').value; return !!jawab.kecamatan; } }
  ];

  SOAL = SOAL.filter(function (s, i) {
    if (i === 1) { return (data.kategori || []).length > 0; }
    if (i === 2) { return kecamatanSemua().length > 0; }
    return true;
  });
  var N = SOAL.length;

  function tampilSoal() {
    var s = SOAL[langkah];
    isi.textContent = ''; $('cek-galat').hidden = true;
    $('cek-judul').textContent = s.judul;
    $('cek-nomor').textContent = 'PERTANYAAN ' + (langkah + 1) + ' DARI ' + N;
    $('cek-bar').style.width = Math.round(100 * (langkah + 1) / N) + '%';
    $('cek-kembali').disabled = langkah === 0;
    $('cek-lanjut').textContent = langkah === N - 1 ? 'Lihat hasil' : 'Lanjut';
    s.buat();
    $('cek-judul').focus();
  }

  function tampilHasil() {
    var j = JALUR.filter(function (x) { return x.v === jawab.jalur; })[0];
    var d = dapilDari(jawab.kecamatan), k = komisiDari(jawab.kategori);
    $('hasil-judul').textContent = j.judul;
    var cap = $('hasil-dapil'); cap.hidden = false;
    cap.firstChild.textContent = (d ? d.nama : 'Dapil belum diketahui') + ' · ' + (k ? k.nama : 'Komisi ditentukan Sekretariat');
    var teks = j.info;
    if (!d || !k) { teks += ' Bagian yang belum cocok akan ditentukan Sekretariat saat tiket diterima.'; }
    $('hasil-teks').textContent = teks;
    var q = '?jalur=' + encodeURIComponent(jawab.jalur);
    if (jawab.kategori && jawab.kategori !== LAIN) { q += '&kategori=' + encodeURIComponent(jawab.kategori); }
    if (jawab.kecamatan && jawab.kecamatan !== LAIN) { q += '&kecamatan=' + encodeURIComponent(jawab.kecamatan); }
    var a = $('hasil-kirim'); a.setAttribute('href', a.getAttribute('href').split('?')[0] + q);
    $('hasil-aksi').hidden = false;
    $('cek-soal').hidden = true;
    $('hasil-judul').setAttribute('tabindex', '-1'); $('hasil-judul').focus();
  }

  function ulang() {
    jawab = { jalur: '', kategori: '', kecamatan: '' }; langkah = 0;
    $('cek-soal').hidden = false; $('hasil-aksi').hidden = true; $('hasil-dapil').hidden = true;
    $('hasil-judul').textContent = 'Jawab dulu pertanyaannya';
    $('hasil-teks').textContent = 'Hasil muncul di sini setelah pertanyaan terakhir.';
    tampilSoal();
  }

  $('cek-lanjut').addEventListener('click', function () {
    if (!SOAL[langkah].ambil()) { var g = $('cek-galat'); g.hidden = false; g.textContent = 'Pilih salah satu dulu.'; return; }
    if (langkah < N - 1) { langkah++; tampilSoal(); } else { tampilHasil(); }
  });
  $('cek-kembali').addEventListener('click', function () { SOAL[langkah].ambil(); if (langkah > 0) { langkah--; tampilSoal(); } });
  $('hasil-ulang').addEventListener('click', ulang);
  tampilSoal();
})();

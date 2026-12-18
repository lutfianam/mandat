(function () {
  'use strict';
  var form = document.getElementById('form-vf');
  if (!form) { return; }
  var $ = function (id) { return document.getElementById(id); };
  var data = null, asli = [], kini = [];
  var subtle = window.crypto && window.crypto.subtle;

  function sha(teks) {
    return subtle.digest('SHA-256', new TextEncoder().encode(teks)).then(function (b) {
      return Array.prototype.map.call(new Uint8Array(b), function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    });
  }
  var pendek = function (h) { return h.slice(0, 6) + '…' + h.slice(-6); };
  var el = function (t, c, x) { var n = document.createElement(t); if (c) { n.className = c; } if (x != null) { n.textContent = x; } return n; };

  function hitung() {
    var prev = data.genesis, jalan = Promise.resolve(), hasil = [];
    kini.forEach(function (l, i) {
      jalan = jalan.then(function () { return sha(prev + '|' + l.aksi + '|' + l.pelaku + '|' + l.waktu + '|' + l.ringkasan + '|' + l.status + '|' + l.catatan_digest + '|' + l.konten_digest); })
        .then(function (h) {
          hasil.push({ hitung: h });
          prev = h;
        });
    });
    return jalan.then(function () { return hasil; });
  }

  var LABEL_SEGEL = { tersegel: '✓ sudah tersegel', belum: 'belum tersegel', tidak_cocok: '✗ tidak cocok dengan segel harian' };

  function gambar(hasil) {
    var tb = $('vf-tabel').tBodies[0], putus = -1; tb.textContent = '';
    var srv = data.pemeriksaan || { tampilan: { utuh: true }, segel: { status: 'belum' } };
    hasil.forEach(function (h, i) {
      var l = kini[i], ok = h.hitung === asli[i].hash, sg = asli[i].segel || 'belum';
      if (!ok && putus < 0) { putus = i; }
      var tr = el('tr', (ok && sg !== 'tidak_cocok') ? '' : 'rusak');
      [[i + 1, '#'], [l.waktu, 'Waktu'], [l.aksi, 'Tahap'], [l.pelaku, 'Peran'], [l.status, 'Status'], [l.ringkasan, 'Catatan'], [pendek(l.prev), 'Hash sebelumnya', 'mo'], [pendek(asli[i].hash), 'Hash tercatat', 'mo']]
        .forEach(function (c) { var td = el('td', c[2] || '', c[0]); td.setAttribute('data-l', c[1]); tr.appendChild(td); });
      var cek = el('td', ok ? 'cek-ok' : 'cek-er', ok ? '✓ cocok' : '✗ tidak cocok'); cek.setAttribute('data-l', 'Cek'); tr.appendChild(cek);
      var seg = el('td', sg === 'tersegel' ? 'cek-ok' : (sg === 'tidak_cocok' ? 'cek-er' : 'cek-belum'), LABEL_SEGEL[sg] || LABEL_SEGEL.belum); seg.setAttribute('data-l', 'Segel harian'); tr.appendChild(seg);
      tb.appendChild(tr);
    });
    var st = $('vf-status'), n = hasil.length, sv = srv.segel || {};
    var tampilanOk = !srv.tampilan || srv.tampilan.utuh !== false, segelOk = sv.status !== 'tidak_cocok';
    var kontenOk = !srv.konten || srv.konten.utuh !== false;
    if (putus >= 0) {
      st.className = 'vf-status er'; st.textContent = '✗ Rantai terputus di langkah ' + (putus + 1);
      $('vf-ket').textContent = 'Catatan langkah ' + (putus + 1) + ' tidak lagi menghasilkan hash yang tercatat, sehingga langkah itu dan semua sesudahnya tidak bisa dipercaya.';
    } else if (!tampilanOk || !segelOk) {
      st.className = 'vf-status er'; st.textContent = '✗ Riwayat tidak cocok dengan segel';
      $('vf-ket').textContent = 'Hubungi sekretariat dengan menyebut nomor resi ' + data.resi + '. ' +
        (!kontenOk ? 'Judul atau isi aspirasi yang tersimpan tidak cocok dengan segelnya. ' : '') +
        (!tampilanOk && kontenOk ? 'Riwayat yang tampil di aplikasi tidak sama dengan log yang tersegel. ' : '') +
        (!segelOk ? 'Ada langkah yang tidak cocok dengan segel harian (diperiksa di server). ' : '') +
        'Hash di peramban Anda sendiri tetap cocok, karena pemeriksaan ini dilakukan terhadap data yang dikirim server.';
    } else {
      st.className = 'vf-status ok'; st.textContent = '✓ Riwayat utuh · ' + n + ' langkah';
      $('vf-ket').textContent = 'Semua hash dihitung ulang di peramban Anda dan cocok dengan yang tercatat. Server juga memastikan judul dan isi aspirasi cocok dengan digest berkunci di log. ' +
        (sv.status === 'utuh' ? 'Semua langkah juga cocok dengan segel harian (diperiksa di server).' :
          (sv.status === 'sebagian' ? 'Langkah yang sudah tersegel harian cocok (diperiksa di server). Langkah terbaru belum tersegel karena segel terbit setelah hari berganti.' :
            'Belum ada langkah yang tersegel harian. Itu wajar untuk tiket baru: segel terbit setelah hari (UTC) berganti.'));
    }
    return putus;
  }

  function periksaKartu(putus) {
    var v = $('vh').value.trim().toLowerCase(), p = $('vf-kartu');
    if (!v) { p.hidden = true; return; }
    p.hidden = false;
    var i = asli.map(function (l) { return l.hash; }).indexOf(v);
    if (i < 0) { p.textContent = '✗ Hash dari Kartu Resi tidak ditemukan di rantai ini. Periksa kembali salinannya.'; p.className = 'cek-er'; return; }
    var utuh = putus < 0 || putus > i;
    p.className = utuh ? 'cek-ok' : 'cek-er';
    p.textContent = utuh
      ? '✓ Hash Kartu Resi ada di langkah ' + (i + 1) + ' dan rantai sampai titik itu utuh. ' + (asli.length - i - 1) + ' langkah dicatat setelah kartu Anda dicetak.'
      : '✗ Hash Kartu Resi ada di langkah ' + (i + 1) + ', tetapi rantai sampai titik itu sudah terputus.';
  }

  function tampil() {
    return hitung().then(function (h) { var putus = gambar(h); periksaKartu(putus); });
  }

  function isiPilihan() {
    var s = $('vu-langkah'); s.textContent = '';
    asli.forEach(function (l, i) { s.appendChild(new Option((i + 1) + '. ' + l.aksi, i)); });
    $('vu-teks').value = asli[+s.value || 0].ringkasan;
  }

  $('vu-langkah').addEventListener('change', function () { $('vu-teks').value = kini[+this.value].ringkasan; });
  $('vu-terapkan').addEventListener('click', function () {
    kini[+$('vu-langkah').value].ringkasan = $('vu-teks').value; tampil();
  });
  $('vu-kembali').addEventListener('click', function () {
    kini = asli.map(function (l) { return Object.assign({}, l); }); isiPilihan(); tampil();
  });
  var contoh = $('vf-contoh');
  if (contoh) {
    contoh.addEventListener('click', function () { $('vr').value = contoh.getAttribute('data-resi') || ''; form.requestSubmit(); });
  }

  function ambil(resi) {
    return fetch('verifikasi-data.php?resi=' + encodeURIComponent(resi), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var g = $('vf-galat'), r = $('vr').value.trim().toUpperCase(); g.hidden = true;
    if (!subtle) { g.hidden = false; g.textContent = 'Peramban ini memerlukan HTTPS atau localhost untuk menghitung hash.'; return; }
    if (!r) { g.hidden = false; g.textContent = 'Isi nomor resi dulu.'; $('vr').focus(); return; }
    ambil(r).then(function (h) {
      if (!h.ok) { g.hidden = false; g.textContent = h.j.galat || 'Resi tidak ditemukan.'; $('vf-hasil').hidden = true; return; }
      data = h.j; asli = data.langkah.map(function (l) { return Object.assign({}, l); });
      kini = asli.map(function (l) { return Object.assign({}, l); });
      $('vf-hasil').hidden = false; isiPilihan();
      return tampil().then(function () { $('vf-status').scrollIntoView({ behavior: 'smooth', block: 'center' }); });
    }).catch(function () { g.hidden = false; g.textContent = 'Gagal mengambil data. Coba lagi.'; });
  });

  var awal = new URLSearchParams(window.location.search).get('resi');
  if (awal) { $('vr').value = awal; form.requestSubmit(); }
})();

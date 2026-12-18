(function () {
  'use strict';
  var M = window.Mandat || {}, norm = M.norm || function (s) { return String(s).toLowerCase(); };
  var skor = M.skor || function () { return 1; };
  var el = function (t, c, x) { var n = document.createElement(t); if (c) { n.className = c; } if (x != null) { n.textContent = x; } return n; };

  function Tabel(tbl) {
    var id = tbl.id, body = tbl.tBodies[0];
    var kepala = [].slice.call(tbl.tHead.rows[0].cells);
    var nama = kepala.map(function (th) { return norm(th.textContent); });
    var kontrol = function (sel) { return [].slice.call(document.querySelectorAll(sel.replace('@', '[data-untuk="' + id + '"]'))); };
    var s = { q: '', f: {}, urut: -1, arah: 1, hal: 1, per: parseInt(tbl.getAttribute('data-per'), 10) || 10 };
    var pakaiUrl = tbl.hasAttribute('data-url'), cetak = false;
    var baris = [];

    function baca() {
      var urutanAsli = 0;
      [].slice.call(body.rows).forEach(function (r) { var v = parseInt(r.getAttribute('data-i'), 10); if (v >= urutanAsli) { urutanAsli = v + 1; } });
      baris = [].slice.call(body.rows).filter(function (r) { return !r.classList.contains('kosong'); }).map(function (r) {
        if (r.getAttribute('data-i') == null) { r.setAttribute('data-i', urutanAsli++); }
        var i = parseInt(r.getAttribute('data-i'), 10), sel = [].slice.call(r.cells);
        sel.forEach(function (c) { if (!c.children.length && c.getAttribute('data-asal') == null) { c.setAttribute('data-asal', c.textContent); } });
        return { el: r, i: i, sel: sel, teks: sel.map(function (c) { return c.textContent; }).join(' '), skor: 1 };
      });
    }
    baca();

    kepala.forEach(function (th, k) {
      if (!th.hasAttribute('data-urut')) { return; }
      var b = el('button', 'urut-btn'); b.type = 'button';
      b.appendChild(document.createTextNode(th.textContent)); b.appendChild(el('span', 'ar'));
      th.textContent = ''; th.appendChild(b); th.setAttribute('aria-sort', 'none');
      b.addEventListener('click', function () {
        if (s.urut === k) { s.arah = -s.arah; } else { s.urut = k; s.arah = 1; }
        s.hal = 1; tampil();
      });
    });
    var pm = null, opsiUrut = kepala.map(function (th, k) { return th.hasAttribute('data-urut') ? k : -1; }).filter(function (k) { return k >= 0; });
    if (opsiUrut.length) {
      var lb = el('label', 'urut-mobil'); lb.appendChild(document.createTextNode('Urutkan '));
      pm = el('select', 'in'); pm.appendChild(new Option('Urutan asli', ''));
      opsiUrut.forEach(function (k) {
        pm.appendChild(new Option(kepala[k].textContent.trim() + ' ↑', k + ':1')); pm.appendChild(new Option(kepala[k].textContent.trim() + ' ↓', k + ':-1'));
      });
      lb.appendChild(pm); tbl.parentNode.insertBefore(lb, tbl);
      pm.addEventListener('change', function () {
        if (!pm.value) { s.urut = -1; } else { var p = pm.value.split(':'); s.urut = +p[0]; s.arah = +p[1]; }
        s.hal = 1; tampil();
      });
    }

    var nav = el('nav', 'hal'); nav.setAttribute('aria-label', 'Halaman tabel ' + (id || ''));
    var info = el('p', 'hal-info'); info.setAttribute('aria-live', 'polite');
    var kanan = el('div', 'hal-kanan');
    var lbPer = el('label', 'hal-per'); lbPer.appendChild(document.createTextNode('Baris per halaman '));
    var sp = el('select', 'in'); [10, 25, 50].forEach(function (n) { sp.appendChild(new Option(n, n)); });
    if (![10, 25, 50].some(function (n) { return n === s.per; })) { sp.insertBefore(new Option(s.per, s.per), sp.firstChild); }
    sp.value = s.per; lbPer.appendChild(sp);
    var daftarHal = el('div', 'hal-no');
    kanan.appendChild(lbPer); kanan.appendChild(daftarHal);
    nav.appendChild(info); nav.appendChild(kanan);
    tbl.parentNode.insertBefore(nav, tbl.nextSibling);
    sp.addEventListener('change', function () { s.per = +sp.value; s.hal = 1; tampil(); });

    function tombol(teks, hal, opsi) {
      var b = el('button', 'btn', teks); b.type = 'button'; opsi = opsi || {};
      if (opsi.label) { b.setAttribute('aria-label', opsi.label); }
      if (opsi.aktif) { b.className += ' p'; b.setAttribute('aria-current', 'page'); }
      if (opsi.mati) { b.disabled = true; }
      b.addEventListener('click', function () { s.hal = hal; tampil(); var t = tbl.getBoundingClientRect().top; if (t < 0) { tbl.scrollIntoView({ block: 'start' }); } });
      return b;
    }

    function cocokFilter(r) {
      for (var nm in s.f) {
        if (!s.f[nm]) { continue; }
        var k = nama.indexOf(norm(nm)); if (k < 0) { continue; }
        var sel = norm(r.sel[k] ? r.sel[k].textContent : '').split(' '), want = norm(s.f[nm]).split(' ');
        if (!want.every(function (w) { return sel.indexOf(w) >= 0; })) { return false; }
      }
      return true;
    }
    function kunci(r) {
      var c = r.sel[s.urut]; if (!c) { return ''; }
      var v = c.getAttribute('data-nilai'); if (v == null) { v = c.textContent.trim(); }
      var th = kepala[s.urut];
      return th.getAttribute('data-urut') === 'angka' ? (parseFloat(String(v).replace(',', '.')) || 0) : v;
    }
    function hasil() {
      var l = baris.filter(function (r) { r.skor = s.q ? skor(s.q, r.teks) : 1; return r.skor > 0 && cocokFilter(r); });
      if (s.urut >= 0) {
        l.sort(function (a, b) {
          var x = kunci(a), y = kunci(b);
          var c = typeof x === 'number' ? x - y : String(x).localeCompare(String(y), 'id', { numeric: true, sensitivity: 'base' });
          return c * s.arah || a.i - b.i;
        });
      } else if (s.q) { l.sort(function (a, b) { return b.skor - a.skor || a.i - b.i; }); }
      else { l.sort(function (a, b) { return a.i - b.i; }); }
      return l;
    }

    function sorot(c, kata) {
      var asal = c.getAttribute('data-asal'); if (asal == null) { return; }
      c.textContent = '';
      if (!kata.length) { c.textContent = asal; return; }
      var re = new RegExp('(' + kata.map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'ig');
      asal.split(re).forEach(function (bag, n) { if (n % 2) { c.appendChild(el('mark', '', bag)); } else if (bag) { c.appendChild(document.createTextNode(bag)); } });
    }

    function tampil() {
      var l = hasil(), total = l.length, per = cetak ? total || 1 : s.per;
      var hal = Math.max(1, Math.ceil(total / per)); if (s.hal > hal) { s.hal = hal; }
      var dari = (s.hal - 1) * per, ke = Math.min(total, dari + per), tampilSet = l.slice(dari, ke);
      var kata = norm(s.q).split(' ').filter(function (k) { return k.length > 1; });
      var lama = body.querySelector('.kosong'); if (lama) { lama.remove(); }
      var tampak = {}; tampilSet.forEach(function (r) { tampak[r.i] = true; });
      l.forEach(function (r) { body.appendChild(r.el); });
      baris.filter(function (r) { return l.indexOf(r) < 0; }).forEach(function (r) { body.appendChild(r.el); });
      baris.forEach(function (r) {
        r.el.hidden = !tampak[r.i];
        if (!tampak[r.i]) { var cb = r.el.querySelector('[data-baris]'); if (cb) { cb.checked = false; } }
        else { r.sel.forEach(function (c) { if (c.getAttribute('data-asal') != null) { sorot(c, kata); } }); }
      });
      if (!total) {
        var tr = el('tr', 'kosong'), td = el('td'); td.colSpan = kepala.length;
        td.appendChild(document.createTextNode(baris.length ? 'Tidak ada baris yang cocok dengan pencarian dan filter ini. ' : 'Belum ada data. '));
        if (baris.length) { var rb = el('button', 'btn', 'Atur ulang'); rb.type = 'button'; rb.addEventListener('click', aturUlang); td.appendChild(rb); }
        tr.appendChild(td); body.appendChild(tr);
      }
      kepala.forEach(function (th, k) { if (th.hasAttribute('aria-sort')) { th.setAttribute('aria-sort', s.urut === k ? (s.arah > 0 ? 'ascending' : 'descending') : 'none'); } });
      if (pm) { pm.value = s.urut >= 0 ? s.urut + ':' + s.arah : ''; }
      var aktif = (s.q ? 1 : 0) + Object.keys(s.f).filter(function (k) { return s.f[k]; }).length;
      info.textContent = total ? 'Menampilkan ' + (dari + 1) + '-' + ke + ' dari ' + total + ' baris' + (total !== baris.length ? ' (disaring dari ' + baris.length + ')' : '') : '0 baris';
      daftarHal.textContent = '';
      if (hal > 1 && !cetak) {
        daftarHal.appendChild(tombol('‹', s.hal - 1, { label: 'Halaman sebelumnya', mati: s.hal === 1 }));
        var tampilNo = [1, s.hal - 1, s.hal, s.hal + 1, hal].filter(function (n, i, a) { return n >= 1 && n <= hal && a.indexOf(n) === i; }).sort(function (a, b) { return a - b; });
        tampilNo.forEach(function (n, i) {
          if (i && n - tampilNo[i - 1] > 1) { daftarHal.appendChild(el('span', 'hal-titik', '…')); }
          daftarHal.appendChild(tombol(String(n), n, { aktif: n === s.hal, label: 'Halaman ' + n }));
        });
        daftarHal.appendChild(tombol('›', s.hal + 1, { label: 'Halaman berikutnya', mati: s.hal === hal }));
      }
      kontrol('[data-reset]@').forEach(function (b) { b.hidden = !aktif && s.urut < 0; });
      perbaruiMassal();
      if (pakaiUrl && !cetak) { simpanUrl(); }
    }

    function terpilih() { return [].slice.call(tbl.querySelectorAll('[data-baris]:checked')); }
    function perbaruiMassal() {
      var n = terpilih().length;
      kontrol('[data-massal]@').forEach(function (m) { m.hidden = !n; var c = m.querySelector('.massal-n'); if (c) { c.textContent = n + ' dipilih'; } });
      var semua = tbl.querySelector('[data-semua]');
      if (semua) { var vis = [].slice.call(tbl.querySelectorAll('tbody tr:not([hidden]) [data-baris]')); semua.checked = vis.length > 0 && vis.every(function (c) { return c.checked; }); }
    }
    tbl.addEventListener('change', function (ev) {
      if (ev.target.matches('[data-semua]')) {
        tbl.querySelectorAll('tbody tr:not([hidden]) [data-baris]').forEach(function (c) { c.checked = ev.target.checked; });
      }
      if (ev.target.matches('[data-baris],[data-semua]')) { perbaruiMassal(); }
    });

    function simpanUrl() {
      var p = new URLSearchParams();
      if (s.q) { p.set('q', s.q); }
      Object.keys(s.f).forEach(function (k) { if (s.f[k]) { p.set('f.' + k, s.f[k]); } });
      if (s.urut >= 0) { p.set('urut', nama[s.urut]); p.set('arah', s.arah > 0 ? 'naik' : 'turun'); }
      if (s.hal > 1) { p.set('hal', s.hal); }
      if (s.per !== (parseInt(tbl.getAttribute('data-per'), 10) || 10)) { p.set('per', s.per); }
      var q = p.toString(); try { history.replaceState(null, '', location.pathname + (q ? '?' + q : '') + location.hash); } catch (e) { }
    }
    function bacaUrl() {
      var p = new URLSearchParams(location.search);
      if (p.get('q')) { s.q = p.get('q'); }
      p.forEach(function (v, k) { if (k.indexOf('f.') === 0) { s.f[k.slice(2)] = v; } });
      if (p.get('urut')) { var k = nama.indexOf(norm(p.get('urut'))); if (k >= 0) { s.urut = k; s.arah = p.get('arah') === 'turun' ? -1 : 1; } }
      if (+p.get('per')) { s.per = +p.get('per'); sp.value = s.per; }
      if (+p.get('hal')) { s.hal = +p.get('hal'); }
    }
    function sinkronKontrol() {
      kontrol('input[data-cari]@').forEach(function (i) { i.value = s.q; });
      kontrol('select[data-filter]@').forEach(function (x) { x.value = s.f[x.getAttribute('data-filter')] || ''; });
    }
    function aturUlang() { s.q = ''; s.f = {}; s.urut = -1; s.arah = 1; s.hal = 1; sinkronKontrol(); tampil(); }

    var tunda;
    kontrol('input[data-cari]@').forEach(function (i) {
      i.addEventListener('input', function () { clearTimeout(tunda); tunda = setTimeout(function () { s.q = i.value; s.hal = 1; tampil(); }, 120); });
    });
    kontrol('select[data-filter]@').forEach(function (x) {
      x.addEventListener('change', function () { s.f[x.getAttribute('data-filter')] = x.value; s.hal = 1; tampil(); });
    });
    kontrol('[data-reset]@').forEach(function (b) { b.addEventListener('click', aturUlang); });
    document.querySelectorAll('[data-terap][data-untuk="' + id + '"]').forEach(function (b) {
      b.addEventListener('click', function () {
        var d = {}; try { d = JSON.parse(b.getAttribute('data-terap')); } catch (e) { return; }
        s.q = d.q || ''; s.f = d.filter || {}; s.hal = 1; sinkronKontrol(); tampil(); tbl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });
    tbl.addEventListener('tabel:segar', function () { baca(); tampil(); });

    kontrol('[data-unduh-csv]@').forEach(function (b) {
      b.addEventListener('click', function () {
        var kolom = kepala.map(function (th, k) { return th.hasAttribute('data-abaikan') ? -1 : k; }).filter(function (k) { return k >= 0; });
        var kutip = function (v) {
          v = String(v).replace(/\s+/g, ' ').trim();
          if (/^[=+\-@]/.test(v)) { v = "'" + v; }
          return '"' + v.replace(/"/g, '""') + '"';
        };
        var t = [kolom.map(function (k) { return kutip(kepala[k].textContent); }).join(',')];
        hasil().forEach(function (r) { t.push(kolom.map(function (k) { var c = r.sel[k]; return kutip(c ? (c.getAttribute('data-asal') != null ? c.getAttribute('data-asal') : c.textContent) : ''); }).join(',')); });
        var blob = new Blob(['\ufeff' + t.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = (id || 'tabel') + '-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
      });
    });
    kontrol('[data-cetak]@').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
    window.addEventListener('beforeprint', function () { cetak = true; tampil(); });
    window.addEventListener('afterprint', function () { cetak = false; tampil(); });

    if (pakaiUrl) { bacaUrl(); }
    sinkronKontrol(); tampil();
  }

  document.querySelectorAll('table[data-tabel]').forEach(Tabel);
})();

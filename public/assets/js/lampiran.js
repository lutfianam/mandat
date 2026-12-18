(function () {
  'use strict';
  var TIPE = ['image/jpeg', 'image/png', 'image/webp'];

  function ukuran(b) {
    return b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1) + ' MB';
  }
  function el(tag, cls, teks) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (teks) { n.textContent = teks; }
    return n;
  }
  function ikon(path) {
    var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('width', '20'); s.setAttribute('height', '20');
    s.setAttribute('fill', 'none'); s.setAttribute('stroke', 'currentColor'); s.setAttribute('stroke-width', '2.2');
    s.setAttribute('stroke-linecap', 'round'); s.setAttribute('aria-hidden', 'true');
    var p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    p.setAttribute('d', path); s.appendChild(p);
    return s;
  }

  var dlg;
  function perbesar(src, ket) {
    if (!dlg) {
      dlg = el('dialog', 'lamp-dlg');
      dlg.setAttribute('aria-label', 'Pratinjau gambar');
      var img = el('img'); var cap = el('p');
      var x = el('button', 'lamp-tutup'); x.type = 'button'; x.setAttribute('aria-label', 'Tutup');
      x.appendChild(ikon('M6 6l12 12M18 6L6 18'));
      x.addEventListener('click', function () { dlg.close(); });
      dlg.addEventListener('click', function (ev) { if (ev.target === dlg) { dlg.close(); } });
      dlg.appendChild(x); dlg.appendChild(img); dlg.appendChild(cap);
      document.body.appendChild(dlg);
    }
    dlg.querySelector('img').src = src;
    dlg.querySelector('img').alt = ket || 'Gambar lampiran';
    dlg.querySelector('p').textContent = ket || '';
    if (dlg.showModal) { dlg.showModal(); } else { window.open(src, '_blank', 'noopener'); }
  }
  document.addEventListener('click', function (ev) {
    var g = ev.target.closest('img[data-zoom]');
    if (g) { perbesar(g.currentSrc || g.src, g.getAttribute('alt')); }
  });

  function pasang(box) {
    var input = box.querySelector('input[type=file]');
    var daftar = box.querySelector('.lamp-daftar');
    var galat = box.querySelector('.lamp-galat');
    var hit = box.querySelector('.lamp-hit');
    var maks = parseInt(box.getAttribute('data-maks'), 10) || 3;
    var mb = parseInt(box.getAttribute('data-mb'), 10) || 10;
    var sisiMaks = parseInt(box.getAttribute('data-sisi'), 10) || 2000;
    var item = [];

    function sinkron() {
      try {
        var dt = new DataTransfer();
        item.forEach(function (i) { dt.items.add(i.file); });
        input.files = dt.files;
      } catch (e) { }
    }
    function lapor(daftarGalat) {
      var t = daftarGalat.filter(function (v, i, a) { return a.indexOf(v) === i; }).join(' ');
      galat.hidden = !t; galat.textContent = t;
    }
    function gambar() {
      daftar.textContent = '';
      item.forEach(function (i, n) {
        var li = el('li', 'lamp-item');
        var tb = el('button', 'lamp-thumb'); tb.type = 'button';
        tb.setAttribute('aria-label', 'Perbesar ' + i.file.name);
        var im = el('img'); im.src = i.url; im.alt = 'Pratinjau ' + i.file.name;
        tb.appendChild(im);
        tb.addEventListener('click', function () { perbesar(i.url, i.file.name); });
        var meta = el('span', 'lamp-meta');
        meta.appendChild(el('b', '', i.file.name));
        meta.appendChild(el('small', '', ukuran(i.file.size)));
        var hp = el('button', 'lamp-hapus'); hp.type = 'button';
        hp.setAttribute('aria-label', 'Hapus ' + i.file.name);
        hp.appendChild(ikon('M6 6l12 12M18 6L6 18'));
        hp.addEventListener('click', function () {
          URL.revokeObjectURL(i.url); item.splice(n, 1); lapor([]); sinkron(); gambar();
        });
        li.appendChild(tb); li.appendChild(meta); li.appendChild(hp);
        daftar.appendChild(li);
      });
      if (hit) { hit.textContent = item.length + ' dari ' + maks + ' gambar dipilih'; }
    }
    function kompres(f) {
      return new Promise(function (selesai) {
        if (!window.createImageBitmap || f.size < 600 * 1024) { selesai(f); return; }
        createImageBitmap(f).then(function (bm) {
          var skala = Math.min(1, sisiMaks / Math.max(bm.width, bm.height));
          var c = document.createElement('canvas');
          c.width = Math.max(1, Math.round(bm.width * skala)); c.height = Math.max(1, Math.round(bm.height * skala));
          var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bm, 0, 0, c.width, c.height);
          if (bm.close) { bm.close(); }
          c.toBlob(function (b) {
            if (!b || b.size >= f.size) { selesai(f); return; }
            var nama = f.name.replace(/\.[^.]+$/, '') + '.jpg';
            try { selesai(new File([b], nama, { type: 'image/jpeg', lastModified: f.lastModified })); } catch (e) { selesai(f); }
          }, 'image/jpeg', 0.82);
        }).catch(function () { selesai(f); });
      });
    }
    function tambah(berkas) {
      var g = [];
      var daftarBerkas = Array.prototype.slice.call(berkas);
      if (!daftarBerkas.length) { return; }
      if (galat) { galat.hidden = false; galat.textContent = 'Memproses gambar…'; }
      Promise.all(daftarBerkas.map(function (f) { return TIPE.indexOf(f.type) < 0 ? f : kompres(f); })).then(function (hasil) { proses(hasil, g); });
    }
    function proses(berkas, g) {
      if (maks === 1 && berkas.length) {
        item.forEach(function (i) { URL.revokeObjectURL(i.url); }); item = [];
      }
      Array.prototype.forEach.call(berkas, function (f) {
        if (TIPE.indexOf(f.type) < 0) { g.push(f.name + ': hanya JPG, PNG, atau WebP.'); return; }
        if (f.size > mb * 1048576) { g.push(f.name + ': terlalu besar (lebih dari ' + mb + ' MB).'); return; }
        var kembar = item.some(function (i) {
          return i.file.name === f.name && i.file.size === f.size && i.file.lastModified === f.lastModified;
        });
        if (kembar) { return; }
        if (item.length >= maks) { g.push('Maksimal ' + maks + ' gambar.'); return; }
        item.push({ file: f, url: URL.createObjectURL(f) });
      });
      lapor(g); sinkron(); gambar();
    }

    input.addEventListener('change', function () {
      var baru = Array.prototype.slice.call(input.files);
      tambah(baru);
    });
    ['dragenter', 'dragover'].forEach(function (n) {
      box.addEventListener(n, function (ev) { ev.preventDefault(); box.classList.add('seret'); });
    });
    ['dragleave', 'drop'].forEach(function (n) {
      box.addEventListener(n, function () { box.classList.remove('seret'); });
    });
    box.addEventListener('drop', function (ev) {
      ev.preventDefault();
      if (ev.dataTransfer && ev.dataTransfer.files.length) { tambah(ev.dataTransfer.files); }
    });

    box.lampiran = {
      daftar: function () { return item.slice(); },
      kosongkan: function (simpanUrl) {
        if (!simpanUrl) { item.forEach(function (i) { URL.revokeObjectURL(i.url); }); }
        item = []; lapor([]); sinkron(); gambar();
      }
    };
    gambar();
  }

  document.querySelectorAll('[data-lampiran]').forEach(pasang);
})();

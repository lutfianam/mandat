(function (w) {
  'use strict';
  var M = w.Mandat = w.Mandat || {};
  var node = document.getElementById('data-wilayah'), data = {};
  try { data = JSON.parse(node.textContent); } catch (e) { data = {}; }
  M.data = data; M.foto = node ? (node.getAttribute('data-foto') || '') : '';

  M.dapilDari = function (kec) {
    return (data.dapil || []).filter(function (d) { return (d.kecamatan || []).indexOf(kec) >= 0; })[0] || null;
  };
  M.komisiKode = function (kode) {
    return (data.komisi || []).filter(function (k) { return k.kode === kode; })[0] || null;
  };
  M.komisiDari = function (kategori) {
    var k = (data.kategori || []).filter(function (x) { return x.nama === kategori; })[0];
    return k ? M.komisiKode(k.komisi) : null;
  };
  M.wakilDapil = function (nomor) {
    return (data.wakil || []).filter(function (x) { return x.dapil === nomor; });
  };

  M.renderWakil = function (wadah, dapil, maks) {
    wadah.textContent = '';
    var p = function (t, c) { var n = document.createElement('p'); if (c) { n.className = c; } n.textContent = t; return n; };
    if (!dapil) { wadah.appendChild(p('Pilih kecamatan untuk melihat wakilnya.', 'tag')); return; }
    var list = M.wakilDapil(dapil.nomor);
    if (!list.length) { wadah.appendChild(p('Belum ada data wakil untuk ' + dapil.nama + '.', 'tag')); return; }
    list.slice(0, maks || list.length).forEach(function (x) {
      var d = document.createElement('div'); d.className = 'wk';
      var im = document.createElement('img'); im.className = 'foto foto-sedang'; im.src = x.foto || M.foto;
      im.alt = x.foto ? 'Foto ' + x.nama : 'Foto ' + x.nama + ' (belum ada foto)';
      var t = document.createElement('div'), b = p(x.nama); b.style.fontWeight = '700';
      var k = M.komisiKode(x.komisi), s = p((k ? k.nama : 'Komisi ' + x.komisi) + ' · Fraksi ' + x.fraksi); s.style.cssText = 'margin:2px 0 0;color:var(--teks-2)';
      t.appendChild(b); t.appendChild(s); d.appendChild(im); d.appendChild(t); wadah.appendChild(d);
    });
    if (maks && list.length > maks) { wadah.appendChild(p('dan ' + (list.length - maks) + ' wakil lain di ' + dapil.nama, 'tag')); }
  };
})(window);

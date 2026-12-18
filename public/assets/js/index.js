(function () {
  'use strict';
  var M = window.Mandat, sel = document.getElementById('kec'), isi = document.getElementById('wakil-isi');
  if (!M || !M.data || !sel || !isi) { return; }
  var cap = document.getElementById('stamp'), tautan = document.getElementById('kirim-dapil');
  var dasar = tautan ? tautan.getAttribute('href').split('?')[0] : '';

  function segarkan() {
    var d = M.dapilDari(sel.value), nama = d ? d.nama : 'Dapil belum diatur';
    if (cap) { cap.textContent = nama.toUpperCase(); }
    if (tautan) {
      tautan.textContent = 'Kirim aspirasi untuk ' + nama + ' →';
      tautan.setAttribute('href', dasar + '?kecamatan=' + encodeURIComponent(sel.value));
    }
    M.renderWakil(isi, d, 3);
  }
  sel.addEventListener('change', segarkan);
  segarkan();
})();

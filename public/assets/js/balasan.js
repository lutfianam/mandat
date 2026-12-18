(function () {
  'use strict';
  document.querySelectorAll('select[data-templat-ke]').forEach(function (sel) {
    var tujuan = document.getElementById(sel.getAttribute('data-templat-ke'));
    if (!tujuan) { return; }
    sel.addEventListener('change', function () {
      var o = sel.options[sel.selectedIndex];
      var isi = o ? o.getAttribute('data-isi') : '';
      if (isi) { tujuan.value = isi; tujuan.focus(); }
    });
  });
})();

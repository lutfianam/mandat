(function () {
  'use strict';
  var kotak = document.getElementById('gl-cari');
  if (!kotak) { return; }
  var item = [].slice.call(document.querySelectorAll('.gl-item')), grup = [].slice.call(document.querySelectorAll('.gl-grup')), kosong = document.getElementById('gl-kosong');
  function cocok(q, t) {
    if (window.Mandat && window.Mandat.skor) { return window.Mandat.skor(q, t) > 0; }
    return t.toLowerCase().indexOf(q.toLowerCase()) !== -1;
  }
  function saring() {
    var q = kotak.value.trim(), ada = 0;
    item.forEach(function (el) { var ok = q === '' || cocok(q, el.dataset.t); el.hidden = !ok; if (ok) { ada++; } });
    grup.forEach(function (g) { g.hidden = !g.querySelector('.gl-item:not([hidden])'); });
    kosong.hidden = ada > 0;
  }
  kotak.addEventListener('input', saring);
  function sorot() {
    var h = location.hash.slice(1), el = h && document.getElementById(h);
    if (el && el.classList.contains('gl-item')) { el.style.outline = '3px solid var(--biru-radar)'; setTimeout(function () { el.style.outline = ''; }, 2500); }
  }
  window.addEventListener('hashchange', sorot); sorot();
})();

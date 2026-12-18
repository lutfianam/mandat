(function () {
  'use strict';
  var jdl = document.getElementById('t'), isi = document.getElementById('d'), kat = document.getElementById('c');
  var pii = document.getElementById('pii-info'), saran = document.getElementById('saran-kat');
  if (!isi) { return; }

  function cariPii(t) {
    var h = [];
    if (/(?:^|[^0-9])(?:[0-9][ .\-]?){15}[0-9](?![0-9])/.test(t)) { h.push('NIK/nomor 16 angka'); }
    if (/(?:^|[^0-9])(?:\+62|62|0)[ .\-]?8[1-9](?:[ .\-]?[0-9]){7,10}(?![0-9])/.test(t)) { h.push('nomor telepon'); }
    if (/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i.test(t)) { h.push('alamat surel'); }
    return h;
  }
  function periksaPii() {
    if (!pii) { return; }
    var h = cariPii((jdl ? jdl.value : '') + '\n' + isi.value);
    pii.hidden = !h.length;
    pii.textContent = h.length ? 'Tampaknya ada data pribadi (' + h.join(', ') + '). Samarkan sebelum mengirim, atau matikan pilihan tampil di Dinding Transparansi; bila tidak, aspirasi akan ditolak.' : '';
  }

  var kamus = [];
  try { kamus = JSON.parse((document.getElementById('data-kategori') || {}).textContent || '[]'); } catch (e) { kamus = []; }
  function hitung(teks, kata) {
    var n = 0; teks = ' ' + teks.toLowerCase() + ' ';
    kata.forEach(function (k) { if (k && teks.indexOf(k) !== -1) { n++; } });
    return n;
  }
  function sarankan() {
    if (!saran || !kat) { return; }
    var teks = (jdl ? jdl.value : '') + ' ' + isi.value, terbaik = null, skor = 0;
    kamus.forEach(function (k) { var s = hitung(teks, k.kata || []); if (s > skor) { skor = s; terbaik = k; } });
    if (!terbaik || terbaik.nama === kat.value) { saran.hidden = true; return; }
    saran.hidden = false; saran.textContent = '';
    saran.appendChild(document.createTextNode('Saran kategori: ' + terbaik.nama + '. '));
    var b = document.createElement('button'); b.type = 'button'; b.className = 'btn'; b.style.minHeight = '36px'; b.textContent = 'Pakai saran';
    b.addEventListener('click', function () {
      for (var i = 0; i < kat.options.length; i++) { if (kat.options[i].value === terbaik.nama) { kat.selectedIndex = i; kat.dispatchEvent(new Event('change', { bubbles: true })); break; } }
      saran.hidden = true;
    });
    saran.appendChild(b);
  }

  var tunda;
  function saatMengetik() { clearTimeout(tunda); tunda = setTimeout(function () { periksaPii(); sarankan(); }, 300); }
  isi.addEventListener('input', saatMengetik); if (jdl) { jdl.addEventListener('input', saatMengetik); }
  if (kat) { kat.addEventListener('change', sarankan); }
  saatMengetik();
})();

(function () {
  'use strict';
  var an = document.getElementById('anonim'), idn = document.getElementById('identitas');
  var nama = document.getElementById('nama');
  if (an && idn) {
    var atur = function () { idn.hidden = an.checked; if (nama) { nama.required = !an.checked; } };
    an.addEventListener('change', atur); atur();
  }
  var st = document.getElementById('setuju'), tb = document.getElementById('tombol-kirim');
  if (st && tb) {
    var info = document.getElementById('info-kirim'), kotak = document.getElementById('setuju-kotak'), bungkus = document.getElementById('bungkus-kirim');
    var cek = function () {
      tb.disabled = !st.checked; tb.setAttribute('aria-disabled', st.checked ? 'false' : 'true');
      if (info) { info.hidden = st.checked; }
      if (kotak) { kotak.classList.toggle('perlu', !st.checked); }
    };
    st.addEventListener('change', cek); cek();
    if (bungkus) {
      bungkus.addEventListener('click', function () {
        if (!tb.disabled) { return; }
        if (kotak) { kotak.scrollIntoView({ block: 'center', behavior: 'smooth' }); kotak.classList.remove('sorot'); void kotak.offsetWidth; kotak.classList.add('sorot'); }
        st.focus({ preventScroll: true });
      });
    }
  }
})();

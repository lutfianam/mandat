(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var el = function (t, c, x) { var n = document.createElement(t); if (c) { n.className = c; } if (x) { n.textContent = x; } return n; };

  var toastT;
  function toast(teks) {
    var t = $('.toast'); if (t) { t.remove(); }
    t = el('div', 'toast', teks); t.setAttribute('role', 'status'); document.body.appendChild(t);
    clearTimeout(toastT); toastT = setTimeout(function () { t.remove(); }, 3600);
  }

  function tanya(judul, teks, perluAlasan, ok) {
    var d = el('dialog', 'aksi-dlg'), f = el('form'); f.method = 'dialog';
    f.appendChild(el('h2', '', judul)); f.appendChild(el('p', '', teks));
    var ta;
    if (perluAlasan) {
      var l = el('label', '', 'Alasan (dicatat di riwayat)'); l.setAttribute('for', 'aksi-alasan');
      ta = el('textarea'); ta.id = 'aksi-alasan'; ta.rows = 3; ta.required = true; ta.maxLength = 255;
      f.appendChild(l); f.appendChild(ta);
    }
    var b = el('div', 'tombol');
    var batal = el('button', 'btn', 'Batal'); batal.type = 'button';
    var lanjut = el('button', 'btn p', 'Ya, lanjutkan'); lanjut.type = 'submit';
    b.appendChild(batal); b.appendChild(lanjut); f.appendChild(b); d.appendChild(f); document.body.appendChild(d);
    batal.addEventListener('click', function () { d.close(); });
    f.addEventListener('submit', function (ev) {
      ev.preventDefault(); if (ta && !ta.value.trim()) { ta.focus(); return; }
      var alasan = ta ? ta.value.trim() : ''; d.close(); ok(alasan);
    });
    d.addEventListener('close', function () { d.remove(); });
    if (d.showModal) { d.showModal(); } else if (window.confirm(judul)) { ok(''); }
    if (ta) { ta.focus(); }
  }

  function kirimAksi(a, alasan) {
    var f = document.getElementById('form-aksi'); if (!f) { toast('Formulir aksi tidak ditemukan.'); return; }
    f.querySelectorAll('[data-tmp]').forEach(function (n) { n.remove(); });
    function isi(nama, nilai) { var i = document.createElement('input'); i.type = 'hidden'; i.name = nama; i.value = nilai; i.setAttribute('data-tmp', ''); f.appendChild(i); }
    isi('aksi', a.getAttribute('data-aksi'));
    if (a.hasAttribute('data-id')) { isi('id', a.getAttribute('data-id')); }
    if (alasan) { isi('alasan', alasan); }
    var massal = a.closest('[data-massal]');
    if (massal) {
      var tbl = document.getElementById(massal.getAttribute('data-untuk'));
      tbl.querySelectorAll('[data-baris]:checked').forEach(function (c) { isi('ids[]', c.value); });
    }
    f.submit();
  }
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('[data-aksi]'); if (!a) { return; }
    ev.preventDefault();
    var massal = a.closest('[data-massal]');
    if (massal && !document.getElementById(massal.getAttribute('data-untuk')).querySelector('[data-baris]:checked')) { toast('Pilih minimal satu tiket.'); return; }
    tanya('Konfirmasi', a.getAttribute('data-konfirm') || 'Lanjutkan?', a.hasAttribute('data-alasan'), function (alasan) { kirimAksi(a, alasan); });
  });

  document.addEventListener('submit', function (ev) {
    var f = ev.target; if (!f.checkValidity || f.checkValidity()) { return; }
    ev.preventDefault(); f.reportValidity();
  });

  function judulAsal(f) { var j = f.querySelector('[data-judul]'); if (j && !j.hasAttribute('data-asal')) { j.setAttribute('data-asal', j.textContent); } return j; }
  function keluarUbah(f) {
    var j = f.querySelector('[data-judul]'); if (j && j.hasAttribute('data-asal')) { j.textContent = j.getAttribute('data-asal'); }
    f.querySelectorAll('[data-saat-ubah]').forEach(function (n) { n.hidden = true; });
    f.reset(); f.dispatchEvent(new CustomEvent('ubah:isi', { detail: { reses: [] } }));
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-batal]'); if (!b) { return; }
    ev.preventDefault(); keluarUbah(b.closest('form'));
  });
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('[data-ubah]'); if (!a) { return; }
    ev.preventDefault();
    var f = $(a.getAttribute('data-form')), data = {};
    try { data = JSON.parse(a.getAttribute('data-isi') || '{}'); } catch (e) { return; }
    if (!f) { return; }
    f.reset();
    Object.keys(data).forEach(function (k) {
      var c = f.elements[k]; if (!c || c.length > 1 && !c.tagName) { return; }
      if (c.type === 'checkbox') { c.checked = !!data[k]; } else if (c.type !== 'file') { c.value = data[k]; }
    });
    var j = judulAsal(f); if (j) { j.textContent = 'Ubah: ' + (a.getAttribute('data-judul-ubah') || ''); }
    f.querySelectorAll('[data-saat-ubah]').forEach(function (n) { n.hidden = false; });
    f.dispatchEvent(new CustomEvent('ubah:isi', { detail: { reses: data.reses || [] } }));
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
    var p = f.querySelector('input:not([type=hidden]):not([readonly]),select'); if (p) { setTimeout(function () { p.focus({ preventScroll: true }); }, 350); }
  });

  var s1 = $('[data-kekuatan]'), s2 = $('[data-ulang-sandi]'), kt = $('#kekuatan');
  if (s1) {
    s1.addEventListener('input', function () {
      var v = s1.value, skor = (v.length >= 10) + (v.length >= 14) + /[A-Z]/.test(v) + /[0-9]/.test(v) + /[^A-Za-z0-9]/.test(v);
      var k = v.length < 10 ? ['lemah', 'Terlalu pendek (minimal 10 karakter)'] : skor >= 4 ? ['kuat-ok', 'Kuat'] : ['sedang', 'Cukup; tambah huruf besar, angka, atau simbol'];
      if (kt) { kt.className = 'kuat ' + k[0]; kt.textContent = v ? k[1] : ''; }
      if (s2) { s2.dispatchEvent(new Event('input')); }
    });
  }
  if (s2 && s1) {
    s2.addEventListener('input', function () { s2.setCustomValidity(s2.value && s2.value !== s1.value ? 'Kata sandi tidak sama.' : ''); });
  }
})();

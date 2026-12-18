(function () {
  'use strict';
  var form = document.getElementById('form-pesan');
  var chat = document.getElementById('chat');
  if (chat) { chat.scrollTop = chat.scrollHeight; }
  if (!form) { return; }
  var teks = document.getElementById('ps');
  var box = form.querySelector('[data-lampiran]');
  var galat = document.getElementById('ps-galat');

  form.addEventListener('submit', function (ev) {
    var gbr = box && box.lampiran ? box.lampiran.daftar() : [];
    if (!teks.value.trim() && !gbr.length) {
      ev.preventDefault();
      galat.hidden = false; galat.textContent = 'Tulis pesan atau lampirkan gambar dulu.'; teks.focus();
    }
  });
})();

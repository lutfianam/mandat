<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Cek Dulu',
    'nav'   => '',
    'css'   => ['pages/cek-dulu', 'components/lampiran'],
    'js'    => ['cek-dulu'],
];

require INC . '/layout/head.php';
?>
<script type="application/json" id="data-wilayah" data-foto="<?= asset('img/foto-contoh.svg') ?>"><?= wilayah_json() ?></script>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">CEK DULU</p>
  <h1>Ke mana aspirasi saya?</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Beberapa pertanyaan singkat untuk menentukan jalur yang tepat.</p>
  <div class="g2" style="grid-template-columns:1.2fr 1fr;align-items:start">
    <div class="card" id="cek-soal">
      <p class="tag" id="cek-nomor">PERTANYAAN 1 DARI 3</p>
      <div class="pb"><span id="cek-bar" style="width:33%"></span></div>
      <h2 id="cek-judul" tabindex="-1">Apa yang ingin Anda sampaikan?</h2>
      <div id="cek-isi" aria-live="polite">Memuat pertanyaan...</div>
      <p id="cek-galat" class="lamp-galat" role="alert" hidden></p>
      <div style="display:flex;gap:8px;margin-top:20px"><button class="btn" type="button" id="cek-kembali" disabled>Kembali</button><button class="btn p" type="button" id="cek-lanjut">Lanjut</button></div>
      <noscript><p class="b wn" style="display:block;padding:10px">Cek Dulu membutuhkan JavaScript. Tanpa itu, langsung <a href="<?= url('kirim.php') ?>">kirim aspirasi</a>; Sekretariat akan mengarahkan jalurnya.</p></noscript>
    </div>
    <div class="card" id="cek-hasil" aria-live="polite">
      <p class="tag">HASIL</p>
      <h2 id="hasil-judul">Jawab dulu tiga pertanyaan</h2>
      <p id="hasil-dapil" style="margin:0 0 6px" hidden><span class="b ok"></span></p>
      <p id="hasil-teks" style="margin:0 0 16px;color:var(--teks-2)">Hasil muncul di sini setelah pertanyaan terakhir.</p>
      <div id="hasil-aksi" style="display:flex;gap:8px;flex-wrap:wrap" hidden><a class="btn p" id="hasil-kirim" href="<?= url('kirim.php') ?>">Lanjut kirim aspirasi</a><button class="btn" type="button" id="hasil-ulang">Ulangi</button></div>
    </div>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

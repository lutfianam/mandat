<nav class="tb" aria-label="Menu bawah">
<a class="tab" href="<?= url('index.php') ?>"<?= aria_current('beranda') ?>><?= icon('beranda', 24) ?><span>Beranda</span></a>
<a class="tab" href="<?= url('kirim.php') ?>"<?= aria_current('kirim') ?>><?= icon('kirim', 24) ?><span>Kirim</span></a>
<a class="tab" href="<?= url('lacak.php') ?>"<?= aria_current('lacak') ?>><?= icon('lacak', 24) ?><span>Lacak</span></a>
<a class="tab" href="<?= url('transparansi.php') ?>"<?= aria_current('transparansi') ?>><?= icon('transparansi', 24) ?><span>Transparansi</span></a>
<a class="tab" href="<?= url('lainnya.php') ?>" data-lainnya<?= aria_current('lainnya') ?> aria-haspopup="dialog" aria-controls="lembar-lainnya"><?= icon('menu', 24) ?><span>Lainnya</span></a>
</nav>
<div class="lainnya" id="lembar-lainnya" role="dialog" aria-modal="true" aria-label="Menu lainnya" hidden>
  <div class="lainnya-isi">
    <h2>Lainnya</h2>
    <?php require INC . '/layout/lainnya.php'; ?>
    <p class="lainnya-judul">Tampilan</p>
    <div class="tema-pilih" role="group" aria-label="Pilih tema">
      <button type="button" class="btn" data-tema="otomatis" aria-pressed="false">Otomatis</button>
      <button type="button" class="btn" data-tema="terang" aria-pressed="false">Terang</button>
      <button type="button" class="btn" data-tema="gelap" aria-pressed="false">Gelap</button>
    </div>
    <div class="lainnya-alat">
      <button type="button" class="btn" data-kontras aria-pressed="false"><?= icon('kontras', 18) ?>Kontras</button>
      <button type="button" class="btn" data-teks-besar aria-pressed="false">A+</button>
      <button type="button" class="btn" data-tutup-lainnya style="margin-left:auto">Tutup</button>
    </div>
  </div>
</div>

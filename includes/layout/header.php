<?php if (!terpasang()): ?>
<div class="ban" role="status"><span class="w"><?= icon('peringatan', 18) ?> MANDAT belum dipasang. <a href="<?= url('install/') ?>">Jalankan installer →</a></span></div>
<?php endif; ?>
<header class="w bar">
<a href="<?= url() ?>" aria-label="MANDAT, ke beranda" class="logo"><img src="<?= asset('img/logo-horizontal.png') ?>" alt="MANDAT" width="118" height="48"></a>
<nav class="nv" aria-label="Navigasi utama">
<a href="<?= url('index.php') ?>"<?= aria_current('beranda') ?>><?= icon('beranda') ?><span>Beranda</span></a>
<a href="<?= url('kirim.php') ?>"<?= aria_current('kirim') ?>><?= icon('kirim') ?><span>Kirim</span></a>
<a href="<?= url('lacak.php') ?>"<?= aria_current('lacak') ?>><?= icon('lacak') ?><span>Lacak</span></a>
<a href="<?= url('transparansi.php') ?>"<?= aria_current('transparansi') ?>><?= icon('transparansi') ?><span>Transparansi</span></a>
<a href="<?= url('aspirasi.php') ?>"<?= aria_current('aspirasi') ?>><?= icon('berkas') ?><span>Aspirasi</span></a>
<details class="turun">
  <summary<?= in_array($page['nav'] ?? '', ['kenali', 'bantuan', 'tentang', 'lainnya'], true) ? ' class="aktif"' : '' ?>><span>Lainnya</span><?= icon('panah-bawah', 16) ?></summary>
  <div class="turun-isi turun-lebar"><?php $lainnya_ringkas = true; require INC . '/layout/lainnya.php'; ?></div>
</details>
</nav>
<div class="alat-a11y">
<?php if (!empty($_COOKIE['mandat_s'])): ?><a class="btn-dasbor" href="<?= url('dasbor.php') ?>"><?= icon('masuk', 18) ?>Dasbor</a><?php endif; ?>
<details class="turun turun-kanan">
  <summary class="btn btn-ikon" aria-label="Tampilan dan aksesibilitas: tema, kontras, ukuran teks" title="Tampilan: tema, kontras, ukuran teks"><?= icon('gir', 18) ?></summary>
  <div class="turun-isi tampilan">
    <p class="lainnya-judul">Tema</p>
    <div class="tema-pilih" role="group" aria-label="Pilih tema">
      <button type="button" class="btn" data-tema="otomatis" aria-pressed="false">Otomatis</button>
      <button type="button" class="btn" data-tema="terang" aria-pressed="false">Terang</button>
      <button type="button" class="btn" data-tema="gelap" aria-pressed="false">Gelap</button>
    </div>
    <p class="lainnya-judul">Keterbacaan</p>
    <button type="button" class="btn blok" data-kontras aria-pressed="false">Kontras tinggi</button>
    <button type="button" class="btn blok" data-teks-besar aria-pressed="false" aria-label="Perbesar teks">Teks lebih besar (A+)</button>
  </div>
</details>
</div>
</header>

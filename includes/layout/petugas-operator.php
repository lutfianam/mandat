<nav class="w petugas" aria-label="Menu operator">
<a href="<?= url('operator/index.php') ?>"<?= aria_current('op-tiket') ?>><?= icon('berkas', 18) ?>Tiket masuk <?php $pesan_baru = tiket_ringkasan_operator()['pesan_baru']; if ($pesan_baru > 0): ?><span class="lencana" aria-label="<?= $pesan_baru ?> pesan baru"><?= $pesan_baru ?></span><?php endif; ?></a>
<a href="<?= url('operator/balasan.php') ?>"<?= aria_current('op-balasan') ?>><?= icon('pesan', 18) ?>Balasan siap pakai</a>
<?php $nv_o = $page['nav'] ?? ''; ?>
<details class="turun">
  <summary class="<?= in_array($nv_o, ['op-wakil', 'op-dapil', 'op-komisi'], true) ? 'aktif' : '' ?>"><?= icon('peta', 18) ?><span>Data master</span><?= icon('panah-bawah', 16) ?></summary>
  <div class="turun-isi">
    <a href="<?= url('operator/wakil.php') ?>"<?= aria_current('op-wakil') ?>><?= icon('masuk', 18) ?>Data wakil</a>
    <a href="<?= url('operator/dapil.php') ?>"<?= aria_current('op-dapil') ?>><?= icon('peta', 18) ?>Dapil &amp; kecamatan</a>
    <a href="<?= url('operator/komisi.php') ?>"<?= aria_current('op-komisi') ?>><?= icon('kenali', 18) ?>Komisi &amp; kategori</a>
  </div>
</details>
<details class="turun">
  <summary class="<?= in_array($nv_o, ['op-atur', 'op-akun'], true) ? 'aktif' : '' ?>"><?= icon('gir', 18) ?><span>Sistem</span><?= icon('panah-bawah', 16) ?></summary>
  <div class="turun-isi">
    <a href="<?= url('operator/pengaturan.php') ?>"<?= aria_current('op-atur') ?>><?= icon('gir', 18) ?>Pengaturan</a>
    <a href="<?= url('operator/akun.php') ?>"<?= aria_current('op-akun') ?>><?= icon('perisai', 18) ?>Akun petugas</a>
  </div>
</details>
<details class="turun turun-kanan akun-menu">
  <summary class="<?= $nv_o === 'ganti-sandi' ? 'aktif' : '' ?>"><?= icon('perisai', 18) ?><span>Akun saya</span><?= icon('panah-bawah', 16) ?></summary>
  <div class="turun-isi">
    <a href="<?= url('ganti-sandi.php') ?>"<?= aria_current('ganti-sandi') ?>><?= icon('perisai', 18) ?>Ganti sandi</a>
    <form method="post" action="<?= url('keluar.php') ?>" class="form-keluar"><?= kolom_csrf() ?><button type="submit" class="keluar"><?= icon('keluar', 18) ?>Keluar</button></form>
  </div>
</details>
</nav>

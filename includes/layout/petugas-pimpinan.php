<nav class="w petugas" aria-label="Menu pimpinan">
<a href="<?= url('pimpinan/index.php') ?>"<?= aria_current('pm-dasbor') ?>><?= icon('transparansi', 18) ?>Dasbor</a>
<a href="<?= url('pimpinan/log.php') ?>"<?= aria_current('pm-log') ?>><?= icon('perisai', 18) ?>Log rantai</a>
<a href="<?= url('pimpinan/laporan-bulanan.php') ?>"<?= aria_current('pm-laporan') ?>><?= icon('berkas', 18) ?>Laporan bulanan</a>
<details class="turun turun-kanan akun-menu">
  <summary class="<?= ($page['nav'] ?? '') === 'ganti-sandi' ? 'aktif' : '' ?>"><?= icon('perisai', 18) ?><span>Akun saya</span><?= icon('panah-bawah', 16) ?></summary>
  <div class="turun-isi">
    <a href="<?= url('ganti-sandi.php') ?>"<?= aria_current('ganti-sandi') ?>><?= icon('perisai', 18) ?>Ganti sandi</a>
    <form method="post" action="<?= url('keluar.php') ?>" class="form-keluar"><?= kolom_csrf() ?><button type="submit" class="keluar"><?= icon('keluar', 18) ?>Keluar</button></form>
  </div>
</details>
</nav>

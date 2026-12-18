<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Daftar Wakil per Dapil',
    'nav'   => '',
    'css'   => ['pages/lacak', 'components/wakil'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">RADAR DAPIL › SEMUA WAKIL</p>
  <h1>Wakil rakyat per Dapil</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Seluruh Dapil <?= e(situs('lembaga')) ?>. Pilih Dapil untuk melihat kecamatan dan wakilnya.<?= situs('simulasi') === '0' ? '' : ' Data simulasi.' ?></p>
  <div class="g3" style="margin-bottom:20px">
<?= kartu_dapil() ?>  </div>
  <p class="tag">Tidak tahu Dapil Anda? <a href="<?= url('index.php#radar') ?>">Pilih kecamatan di Radar Dapil</a>.</p>
</main>
<?php require INC . '/layout/foot.php'; ?>

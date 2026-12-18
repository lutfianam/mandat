<?php
require __DIR__ . '/../includes/bootstrap.php';
http_response_code(404);

$page = [
    'title' => 'Halaman Tidak Ditemukan',
    'nav'   => '',
    'css'   => [],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:32px;padding-bottom:56px;max-width:720px;text-align:center">
  <p class="mo" style="font-size:72px;font-weight:700;margin:0;color:var(--tinta)">404</p>
  <h1>Halaman tidak ditemukan</h1>
  <p style="margin:0 0 24px;color:var(--teks-2);font-size:17px">Tautan mungkin salah atau halamannya sudah dipindah. Coba salah satu jalan pintas ini.</p>
  <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a class="btn p" href="<?= url('index.php') ?>"><?= icon('beranda') ?>Ke beranda</a>
    <a class="btn" href="<?= url('lacak.php') ?>"><?= icon('lacak') ?>Lacak resi</a>
    <a class="btn" href="<?= url('bantuan.php') ?>"><?= icon('bantuan') ?>Bantuan</a>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

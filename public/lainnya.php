<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
$page = ['title' => 'Menu Lainnya', 'nav' => 'lainnya', 'css' => []];
require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">LAINNYA</p>
  <h1>Menu lainnya</h1>
  <?php require INC . '/layout/lainnya.php'; ?>
  <div class="card" style="margin-top:20px" data-pasang-kartu hidden>
    <h2>Pasang MANDAT</h2>
    <p style="margin:0 0 12px;color:var(--teks-2)">Buka MANDAT dari layar utama seperti aplikasi biasa, tanpa toko aplikasi.</p>
    <button class="btn p" type="button" data-pasang-app>Pasang aplikasi</button>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

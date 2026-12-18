<?php
$_staf = !empty($_COOKIE['mandat_s']);
$_kelompok = [
    'Kenali' => [
        ['kenali-wakilmu.php', 'kenali', 'Kenali Wakilmu'],
        ['daftar-wakil.php', 'peta', 'Semua Wakil'],
        ['data-terbuka.php', 'transparansi', 'Data Terbuka'],
    ],
    'Bantuan' => [
        ['cara-kerja.php', 'bantuan', 'Cara Kerja'],
        ['bantuan.php', 'bantuan', 'Bantuan'],
        ['verifikasi.php', 'perisai', 'Cek Keaslian Laporan'],
        ['tentang.php', 'kenali', 'Tentang dan Batasan'],
    ],
    'Aturan' => [
        ['privasi.php', 'perisai', 'Kebijakan Privasi'],
        ['syarat.php', 'berkas', 'Ketentuan'],
    ],
    'Petugas' => [
        $_staf ? ['dasbor.php', 'masuk', 'Dasbor petugas'] : ['login.php', 'masuk', 'Masuk petugas'],
    ],
];
if (jdih_url() !== '') {
    $_kelompok['Kenali'][] = [jdih_url(), 'berkas', 'JDIH DPRD (situs luar)'];
}
$_ringkas = !empty($lainnya_ringkas);
?>
<?php foreach ($_kelompok as $_judul => $_tautan): ?>
<div class="lainnya-grup">
  <p class="lainnya-judul"><?= e($_judul) ?></p>
  <ul class="lainnya-daftar">
<?php foreach ($_tautan as [$_u, $_i, $_t]): ?>
    <?php $_luar = str_starts_with($_u, 'https://'); ?>
    <li><a href="<?= $_luar ? e($_u) : url($_u) ?>"<?= $_luar ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $_ringkas ? '' : icon($_i, 20) ?><?= e($_t) ?></a></li>
<?php endforeach; ?>
  </ul>
</div>
<?php endforeach; ?>
<?php unset($lainnya_ringkas); ?>

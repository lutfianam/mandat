<?php
require __DIR__ . '/../includes/bootstrap.php';
sesi_mulai('warga');
$tiket = $_SESSION['kirim_berhasil'] ?? null;
unset($_SESSION['kirim_berhasil']);
if (!is_array($tiket)) {
    alihkan('kirim.php');
}
$lampiran_tiket = lampiran_daftar((int) $tiket['id']);
header('Cache-Control: no-store');

$page = [
    'title' => 'Aspirasi Terkirim',
    'nav'   => 'kirim',
    'css'   => ['pages/lacak', 'components/lampiran'],
    'js'    => ['lampiran', 'push'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:900px">
  <p class="tag">ASPIRASI TERKIRIM</p>
  <h1><?= icon('cek-ok', 34) ?> Aspirasi Anda sudah diterima</h1>
  <p style="margin:0 0 16px;color:var(--teks-2);font-size:17px">Simpan nomor resi dan PIN di bawah. Keduanya satu-satunya cara Anda melacak dan membalas pesan Sekretariat.</p>
  <p class="b wn" style="display:flex;gap:8px;align-items:center;padding:12px 14px;font-size:15px;margin:0 0 20px"><?= icon('peringatan', 20) ?> PIN hanya ditampilkan sekali dan tidak dapat dipulihkan. Tanpa PIN, Anda tidak bisa membaca pertanyaan Sekretariat bila informasi Anda kurang. Catat atau salin sekarang.</p>
<?php if (!empty($tiket['diingat'])): ?>
  <p class="b ok" style="display:block;padding:10px 12px;font-size:15px;margin:0 0 16px">Tiket ini diingat di perangkat ini selama 90 hari. Di halaman Lacak Anda bisa membukanya tanpa PIN. Tetap simpan PIN: PIN diperlukan di perangkat lain.</p>
<?php endif; ?>
  <div class="g2" style="grid-template-columns:1.2fr 1fr;align-items:start">
    <div class="card">
      <span class="st">DITERIMA</span>
      <p class="tag" style="margin:16px 0 4px">NOMOR RESI</p>
      <p class="mo" style="margin:0 0 10px;font-size:26px;font-weight:700;color:var(--tinta)"><?= e($tiket['resi']) ?></p>
      <button class="btn" type="button" data-salin="<?= e($tiket['resi']) ?>"><?= icon('salin', 18) ?><span>Salin resi</span></button>
      <p class="tag" style="margin:18px 0 4px">PIN</p>
      <p class="mo" style="margin:0 0 10px;font-size:26px;font-weight:700;color:var(--tinta)"><?= e($tiket['pin']) ?></p>
      <button class="btn" type="button" data-salin="<?= e($tiket['pin']) ?>"><?= icon('salin', 18) ?><span>Salin PIN</span></button>
      <p style="margin:18px 0 0;color:var(--teks-2);font-size:14px">Dapil <?= (int) $tiket['dapil'] ?> · Komisi <?= e($tiket['komisi']) ?> · Diterima <?= e(waktu_tampil($tiket['dibuat'])) ?></p>
    </div>
    <aside style="display:grid;gap:20px">
<?php if ($lampiran_tiket): ?>
      <div class="card">
        <h2>Lampiran Anda</h2>
        <p class="tag"><?= count($lampiran_tiket) ?> GAMBAR · DATA LOKASI SUDAH DIHAPUS</p>
        <div class="bub-img"><?php foreach ($lampiran_tiket as $i => $l): ?><img src="<?= e(lampiran_url((int) $l['id'])) ?>" alt="Lampiran <?= $i + 1 ?>: <?= e($l['nama_asli']) ?>" data-zoom><?php endforeach; ?></div>
      </div>
<?php endif; ?>
      <div class="card">
        <h2>Langkah berikutnya</h2>
        <ol style="margin:0 0 14px;padding-left:20px;line-height:1.7;color:var(--teks-2)"><li>Simpan resi dan PIN.</li><li>Pantau tahapnya di Lacak.</li><li>Balas bila Sekretariat meminta data tambahan.</li></ol>
        <a class="btn p" href="<?= url('lacak.php') ?>" style="width:100%"><?= icon('lacak') ?>Lacak sekarang</a>
        <a class="btn" href="<?= url('laporan.php?format=pdf') ?>" style="width:100%;margin-top:10px"><?= icon('berkas') ?>Unduh laporan bukti (PDF)</a>
        <p style="margin:12px 0 0"><a href="<?= url('kirim.php') ?>">Kirim aspirasi lain →</a></p>
      </div>
    </aside>
  </div>
  <div style="max-width:900px"><?= push_kartu_html() ?></div>
</main>
<?php require INC . '/layout/foot.php'; ?>

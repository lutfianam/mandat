<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
$tiket = lacak_tiket();
if (!$tiket) {
    flash('galat', 'Masukkan resi dan PIN untuk membuka laporan bukti.');
    alihkan('lacak.php');
}
header('Cache-Control: no-store');
$langkah = rantai_langkah((int) $tiket['id']);
$hash_akhir = $langkah ? (string) $langkah[count($langkah) - 1]['hash'] : '';
$lampiran = lampiran_daftar((int) $tiket['id']);
if (($_GET['format'] ?? '') === 'pdf') {
    $berkas = laporan_bukti_pdf($tiket, $langkah, $lampiran, $hash_akhir);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Laporan-Bukti-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $tiket['resi']) . '.pdf"');
    header('Content-Length: ' . strlen($berkas));
    header('X-Content-Type-Options: nosniff');
    echo $berkas;
    exit;
}

$page = [
    'title' => 'Laporan Bukti Aspirasi',
    'nav'   => '',
    'body'  => 'page-laporan',
    'bare'  => true,
    'css'   => ['pages/laporan', 'components/fitur'],
];

require INC . '/layout/head.php';
?>
<div class="d">
  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0F2942;padding-bottom:14px">
    <div style="display:flex;gap:12px;align-items:center">
      <a href="#" aria-label="MANDAT, ke beranda" style="display:flex"><img src="<?= asset('img/logo-horizontal.png') ?>" alt="MANDAT" width="100" height="41"></a>
      <div><b style="font-size:20px;color:var(--tinta)">Laporan Bukti Aspirasi</b><br><b style="font-size:13px;color:var(--tinta)"><?= e(lembaga_label()) ?></b><br><span style="font-size:12px;color:var(--teks-2)"><?= e(lembaga_wilayah_tambahan() !== '' ? lembaga_wilayah_tambahan() . ' · ' : '') ?>Dibuat <?= e(waktu_tampil(waktu_sekarang())) ?></span></div>
    </div>
    <span class="mo" style="font-size:16px;font-weight:700"><?= e($tiket['resi']) ?></span>
  </div>
  <h2>Ringkasan</h2>
  <table>
    <tr>
      <th>Jalur</th>
      <td><?= e(ucfirst((string) $tiket['jalur'])) ?></td>
      <th>Kategori</th>
      <td><?= e((string) $tiket['kategori']) ?></td>
    </tr>
    <tr>
      <th>Dapil / Komisi</th>
      <td>Dapil <?= (int) $tiket['dapil'] ?> · Komisi <?= e((string) $tiket['komisi_kode']) ?></td>
      <th>Dikirim</th>
      <td><?= e(waktu_tampil((string) $tiket['dibuat_pada'])) ?></td>
    </tr>
    <tr>
      <th>Status terakhir</th>
      <td colspan="3"><?= e($tiket['status']) ?></td>
    </tr>
  </table>
  <h2>Isi aspirasi</h2>
  <p style="margin:0 0 6px"><b><?= e($tiket['judul']) ?></b></p>
  <p style="margin:0 0 8px"><?= nl2br(e($tiket['isi'])) ?></p>
  <?php foreach ($lampiran as $l): ?><p style="margin:0;font-size:12px">Bukti foto: <?= e($l['nama_asli']) ?> · SHA-256 <span class="mo"><?= e($l['sha256']) ?></span><?= $l['dibuang_pada'] !== null ? ' (dibuang oleh Sekretariat)' : '' ?></p><?php endforeach; ?>
  <h2>Riwayat tindak lanjut</h2>
  <table>
    <tr>
      <th>Waktu</th>
      <th>Tahap</th>
      <th>Pelaku</th>
      <th>Catatan</th>
      <th>Segel</th>
    </tr>
<?php foreach ($langkah as $l): ?>
    <tr>
      <td><?= e(waktu_tampil((string) $l['dibuat_pada'])) ?></td>
      <td><?= e($l['aksi']) ?></td>
      <td><?= e($l['pelaku']) ?></td>
      <td><?= e($l['ringkasan']) ?></td>
      <td class="mo"><?= hash_tampil((string) $l['hash']) ?></td>
    </tr>
<?php endforeach; ?>
  </table>
  <h2>Pemeriksaan keaslian</h2>
  <div style="display:flex;gap:16px;align-items:center">
    <div class="qr-svg" style="width:104px;height:104px;flex:none"><?= qr_svg(alamat_mutlak('verifikasi.php?resi=' . rawurlencode((string) $tiket['resi'])), 'Kode QR menuju Verifikasi Mandiri untuk resi ini. PIN tidak ada di dalamnya.') ?></div>
    <div>
      <p style="margin:0 0 4px">Hash terakhir: <span class="mo" style="word-break:break-all"><?= e($hash_akhir) ?></span></p>
      <p style="margin:0;font-size:12px;color:var(--teks-2)">Periksa di halaman Verifikasi Mandiri (<?= e(url('verifikasi.php')) ?>) dengan nomor resi dan hash di atas.</p>
    </div>
  </div>
  <p style="margin:22px 0 0;font-size:11px;color:var(--teks-2);border-top:1px solid #CBD5E1;padding-top:10px">Salinan bukti ini dibuat oleh MANDAT. Rantai log membuat perubahan dapat terdeteksi, bukan mustahil dilakukan; cap waktu adalah waktu server.</p>
</div>
<?php require INC . '/layout/foot.php'; ?>

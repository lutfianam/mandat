<?php
require __DIR__ . '/../includes/bootstrap.php';

batasi_metode();
sesi_mulai('warga');
$resi_minta = strtoupper(trim((string) ($_GET['resi'] ?? '')));
$a = aspirasi_detail($resi_minta);
if (!$a) {
    tampilkan_galat(404, true);
}
if (adalah_post()) {
    periksa_csrf();
    [$galat_dukung] = dukungan_tambah((string) $a['resi']);
    flash($galat_dukung ? 'galat' : 'ok', $galat_dukung ?? 'Terima kasih. Dukungan Anda tercatat.');
    alihkan('aspirasi-detail.php?resi=' . rawurlencode((string) $a['resi']));
}
$jml_dukungan = dukungan_jumlah((int) $a['id']);
$pesan_flash = tampil_flash();
$konten_ok = $a['keutuhan']['konten_utuh'];
$tanggapan = '';
$tanggapan_ditahan = false;
foreach (array_reverse($a['linimasa']) as $l) {
    if ($l['status'] !== 'Diterima') {
        if ($l['catatan_tampil']) { $tanggapan = (string) $l['catatan']; } else { $tanggapan_ditahan = true; }
        break;
    }
}
$page = [
    'title' => 'Detail Aspirasi',
    'nav'   => 'aspirasi',
    'css'   => ['pages/lacak', 'components/lampiran', 'components/fitur'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag"><a href="<?= url('transparansi.php') ?>">DINDING TRANSPARANSI</a> › <a href="<?= url('aspirasi.php') ?>">DAFTAR ASPIRASI</a> › DETAIL</p>
  <?= $pesan_flash ?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <h1 style="margin:0"><?= $konten_ok ? e($a['judul']) : 'Isi ditahan sementara' ?></h1>
    <span class="st"><?= e(strtoupper($a['status'])) ?></span>
  </div>
  <div class="g2" style="grid-template-columns:1.4fr 1fr;align-items:start">
    <div style="display:grid;gap:20px">
      <div class="card">
        <p class="tag mo"><?= e($a['resi']) ?> · DIAJUKAN <?= e(tanggal_lokal((string) $a['dibuat_pada'])) ?> · KECAMATAN <?= e(strtoupper((string) $a['kecamatan'])) ?></p>
        <p class="tag">DAPIL <?= (int) $a['dapil'] ?> · KOMISI <?= e((string) $a['komisi']) ?> · <?= e(strtoupper((string) $a['jalur'])) ?> · KATEGORI <?= e(strtoupper((string) $a['kategori'])) ?></p>
        <h2>Isi aspirasi</h2>
        <p style="margin:0 0 12px;color:var(--teks-2)"><?= $konten_ok ? nl2br(e($a['isi'])) : 'Isi aspirasi ini ditahan sementara sampai Sekretariat memeriksanya, karena tidak cocok dengan segelnya.' ?></p>
        <form class="dukung" method="post" action="<?= e(url('aspirasi-detail.php?resi=' . rawurlencode((string) $a['resi']))) ?>" style="margin:0 0 12px"><?= kolom_csrf() ?>
          <button class="btn" type="submit"><?= icon('cek-ok', 18) ?>Saya juga mengalami ini</button>
          <span><b><?= (int) $jml_dukungan ?></b> <span class="tag">DUKUNGAN · SATU PER JARINGAN, SINYAL KASAR</span></span>
        </form>
        <p class="b" style="display:block;padding:10px 12px;font-size:14px"><?= icon('perisai', 18) ?> Foto lampiran tidak ditampilkan publik, untuk melindungi data lokasi dan orang pada gambar.</p>
      </div>
      <div class="card">
        <h2>Tanggapan resmi</h2>
        <?php if ($tanggapan !== ''): ?>
        <p class="tag">DITULIS SEKRETARIAT · KOMISI <?= e((string) $a['komisi']) ?></p>
        <p style="margin:0;color:var(--teks-2)"><?= e($tanggapan) ?></p>
<?php elseif ($tanggapan_ditahan): ?>
        <p style="margin:0;color:var(--teks-2)">Tanggapan resmi ditahan sementara sampai Sekretariat memeriksa riwayat aspirasi ini.</p>
<?php else: ?>
        <p style="margin:0;color:var(--teks-2)">Belum ada tanggapan resmi.</p>
<?php endif; ?>
      </div>
    </div>
    <aside style="display:grid;gap:20px">
      <div class="card">
        <h2>Tahap dan waktu</h2>
        <ol class="tl">
<?php $sb = (string) $a['dibuat_pada']; foreach ($a['linimasa'] as $i => $l): ?>
          <li class="d"><b><?= e($l['status']) ?></b><br><span class="tag"><?= e(waktu_tampil((string) $l['dibuat_pada'])) ?><?= $i > 0 ? (langkah_tepat_waktu($sb, (string) $l['dibuat_pada']) ? ' · tepat waktu' : ' · melewati SLA') : '' ?></span></li>
<?php $sb = (string) $l['dibuat_pada']; endforeach; if ($a['status'] !== 'Selesai'): ?>
          <li><b>Selesai</b><br><span class="tag">menunggu</span></li>
<?php endif; ?>
        </ol>
      </div>
      <div class="card">
        <h2>Keutuhan riwayat</h2>
        <p style="margin:0 0 10px"><?php if ($a['rantai']['utuh']): ?><span class="b ok">Riwayat utuh</span><?php else: ?><span class="b er">Riwayat tidak cocok dengan segel</span><?php endif; ?> <span class="tag"><?= (int) $a['rantai']['langkah'] ?> langkah tercatat</span></p>
<?php if ($a['rantai']['utuh']): ?>
        <p style="margin:0 0 12px;color:var(--teks-2);font-size:15px"><?= e(segel_ringkasan_teks($a['keutuhan']['segel'])) ?> Siapa pun dapat memeriksa riwayat ini di Verifikasi Mandiri.</p>
<?php else: ?>
        <p style="margin:0 0 12px;color:var(--teks-2);font-size:15px">Riwayat tidak cocok dengan segel. Bila Anda pelapornya, hubungi sekretariat dengan menyebut nomor resi <b class="mo"><?= e($a['resi']) ?></b>.</p>
<?php endif; ?>
        <a class="btn p" href="<?= e(url('verifikasi.php?resi=' . rawurlencode($a['resi']))) ?>" style="width:100%"><?= icon('perisai') ?>Periksa rantai</a>
      </div>
<?php if (jdih_url() !== ''): ?>
      <div class="card">
        <h2>Dasar hukum terkait</h2>
        <p style="margin:0 0 12px;color:var(--teks-2);font-size:15px">Ingin tahu aturan yang berkaitan dengan topik ini? Telusuri Produk Hukum di JDIH <?= e(situs('lembaga')) ?>. Itu situs resmi terpisah yang dikelola DPRD.</p>
        <a class="btn" href="<?= e(jdih_url()) ?>" target="_blank" rel="noopener noreferrer" style="width:100%"><?= icon('berkas') ?>Buka JDIH</a>
      </div>
<?php endif; ?>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

<?php
require __DIR__ . '/../includes/bootstrap.php';

$lap = laporan_hitung('1970-01-01 00:00:00', '2999-01-01 00:00:00')['total'];
$tren = tren_mingguan(8);
$tertunda = tiket_tertunda(2);
$jangkar = segel_terbaru();
$terbaru = aspirasi_publik(6);
$page = [
    'title' => 'Dinding Transparansi',
    'nav'   => 'transparansi',
    'css'   => ['components/table', 'components/tabel'],
    'js'    => ['cari', 'tabel'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">DINDING TRANSPARANSI<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
  <h1>Tindak lanjut aspirasi, terbuka untuk semua</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Angka dihitung otomatis dari data tiket, bukan diketik operator. Dinding ini menyajikan fakta, bukan penilaian terhadap individu.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px"><a class="btn p" href="<?= url('aspirasi.php') ?>"><?= icon('berkas') ?>Lihat daftar aspirasi publik</a><a class="btn" href="<?= url('verifikasi.php') ?>"><?= icon('perisai') ?>Verifikasi Mandiri</a><a class="btn" href="<?= url('data-terbuka.php') ?>"><?= icon('berkas') ?>Data terbuka</a><a class="btn" href="<?= url('cara-kerja.php') ?>"><?= icon('kenali') ?>Cara kerja</a></div>
  <div class="g3" style="margin-bottom:20px">
    <div class="card">
      <p class="tag">TIKET MASUK</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['tiket'] ?></p>
    </div>
    <div class="card">
      <p class="tag">TEPAT WAKTU</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['dalam_sla'] ?>%</p>
    </div>
    <div class="card">
      <p class="tag">DITAHAN MODERASI</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['ditahan'] ?></p>
    </div>
  </div>
  <div class="card" style="margin-bottom:20px">
    <h2>Aspirasi publik terbaru</h2>
    <p class="tag">YANG DIIZINKAN PELAPOR DAN LOLOS MODERASI · TANPA IDENTITAS DAN FOTO</p>
<?php if (!$terbaru): ?><p style="margin:0">Belum ada aspirasi yang tampil publik.</p><?php else: ?>
    <ul style="margin:0 0 12px;padding:0;list-style:none;display:grid;gap:10px">
<?php foreach ($terbaru as $a): ?>
      <li><a href="<?= e(url('aspirasi-detail.php?resi=' . rawurlencode((string) $a['resi']))) ?>"><b><?= e($a['judul']) ?></b></a><br><span class="tag"><?= e((string) $a['tanggal']) ?> · <?= e((string) $a['kecamatan']) ?> · Dapil <?= (int) $a['dapil'] ?> · <?= e((string) $a['status']) ?></span></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
    <a class="btn p" href="<?= url('aspirasi.php') ?>"><?= icon('berkas') ?>Lihat semua aspirasi publik</a>
  </div>
  <div class="card" style="margin-bottom:20px">
    <h2>Tiket masuk per minggu</h2>
    <p class="tag">8 MINGGU TERAKHIR (M8 = terbaru)</p>
    <?= diagram_batang($tren, 'M', 'Diagram batang tiket masuk per minggu, 8 minggu terakhir') ?>
    <details style="margin-top:8px"><summary>Lihat angka dalam tabel</summary><p style="margin:8px 0 0"><?php foreach ($tren as $i => $v): ?>Minggu <?= $i + 1 ?>: <?= (int) $v ?><?= $i < count($tren) - 1 ? ' · ' : '' ?><?php endforeach; ?></p></details>
  </div>
  <div class="card" style="margin-bottom:20px">
    <h2>Per Dapil dan Komisi</h2>
    <div class="tabel-alat"><button class="btn" type="button" data-unduh-csv data-untuk="t-trans"><?= icon('berkas', 18) ?>Unduh CSV</button><button class="btn" type="button" data-cetak data-untuk="t-trans"><?= icon('berkas', 18) ?>Cetak</button></div>
    <table class="rt" id="t-trans" data-tabel data-per="25">
      <thead>
        <tr>
          <th data-urut>Wilayah / Komisi</th><th data-urut="angka">Tiket</th><th data-urut="angka">Lewat batas waktu</th><th data-urut="angka">Umur tertua</th><th data-urut="angka">Ditahan</th>
        </tr>
      </thead>
      <tbody>
        <?= baris_wilayah() ?>
      </tbody>
    </table>
  </div>
  <div class="g2" style="align-items:start">
    <div class="card">
      <h2>Tiket tertunda</h2>
<?php if (!$tertunda): ?>      <p style="margin:0 0 16px;color:var(--teks-2)">Tidak ada tiket yang melewati batas SLA.</p>
<?php endif; foreach ($tertunda as $t): ?>
      <p class="tag mo"><?= e($t['resi']) ?></p>
<?php if ($t['terbuka']): ?>      <p style="margin:0 0 6px"><b><?= e($t['judul']) ?></b></p>
<?php else: ?>      <p style="margin:0 0 6px;color:var(--teks-2)"><i>Isi disembunyikan otomatis demi privasi</i></p>
<?php endif; ?>      <p style="margin:0 0 16px"><span class="b <?= $t['hari'] >= 7 ? 'er' : 'wn' ?>">Tertunda <?= (int) $t['hari'] ?> hari</span> <span class="tag">Dapil <?= (int) $t['dapil'] ?> · <?= e(ucfirst((string) $t['jalur'])) ?></span></p>
<?php endforeach; ?>
      <p style="margin:0;font-size:14px;color:var(--teks-2)">Ditahan moderasi: <?= (int) $lap['ditahan'] ?> tiket. Alasan penahanan hanya dicatat untuk Sekretariat, tidak ditampilkan publik.</p>
    </div>
    <div class="card">
      <h2>Jangkar harian</h2>
      <?php if ($jangkar): ?>
      <p class="tag"><?= e($jangkar['tanggal']) ?> · <?= (int) $jangkar['jumlah_langkah'] ?> langkah</p>
      <p class="mo" style="word-break:break-all;margin:0 0 10px"><?= e($jangkar['hash_akhir']) ?></p>
<?php else: ?>
      <p class="tag">Belum ada segel harian.</p>
<?php endif; ?>
      <p style="margin:0 0 14px;color:var(--teks-2)">Salinan ini dapat disimpan di luar server oleh pihak independen untuk pemeriksaan.</p>
      <a class="btn" href="<?= url('anchors.php') ?>">Unduh anchors.json</a>
    </div>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

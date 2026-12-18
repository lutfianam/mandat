<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();

$agregat = data_terbuka_agregat();
$respon = respon_per_komisi();
$nilai = penilaian_ringkas();
$panas = peta_panas_kecamatan(90);
$didukung = isu_didukung(5);
$page = [
    'title' => 'Data Terbuka',
    'nav'   => 'transparansi',
    'css'   => ['components/table', 'components/fitur'],
];
require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag"><a href="<?= url('transparansi.php') ?>">DINDING TRANSPARANSI</a> › DATA TERBUKA<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
  <h1>Data terbuka</h1>
  <p style="margin:0 0 16px;color:var(--teks-2);font-size:17px">Agregat anonim, tanpa isi aspirasi, resi, atau identitas. Boleh dipakai ulang dengan menyebut sumbernya.</p>
  <div class="card" style="margin:0 0 20px">
    <h2>Set data dan format standar</h2>
    <p class="tag">LISENSI <?= e(DT_LISENSI) ?> · CSV, JSON, JSON SCHEMA, CSVW · TANPA IDENTITAS</p>
    <table class="rt"><thead><tr><th>Set data</th><th>Unduh</th><th>Metadata</th></tr></thead><tbody>
<?php foreach (dt_set() as $kode => $s): ?>
      <tr><td data-l="Set data"><b><?= e($s['judul']) ?></b><br><span class="tag"><?= e($s['deskripsi']) ?></span></td>
      <td data-l="Unduh"><a href="<?= e(url('data-terbuka-unduh.php?set=' . $kode . '&format=csv')) ?>">CSV</a> · <a href="<?= e(url('data-terbuka-unduh.php?set=' . $kode . '&format=json')) ?>">JSON</a></td>
      <td data-l="Metadata"><a href="<?= e(url('data-terbuka-unduh.php?set=' . $kode . '&format=schema')) ?>">JSON Schema</a> · <a href="<?= e(url('data-terbuka-unduh.php?set=' . $kode . '&format=csvw')) ?>">CSVW</a></td></tr>
<?php endforeach; ?>
    </tbody></table>
    <p style="margin:12px 0 0"><a class="btn" href="<?= url('data-terbuka-katalog.php') ?>">Katalog DCAT (JSON-LD)</a> <a class="btn" href="<?= url('data-terbuka-katalog.php?jenis=paket') ?>">Data Package (Frictionless)</a></p>
    <p class="tag" style="margin-top:12px">Berkas ini dapat diambil langsung dari situs atau aplikasi lain (CORS terbuka). Cantumkan sumber: <?= e(situs('lembaga')) ?>.</p>
  </div>
  <div class="g2" style="align-items:start">
    <div class="card">
      <h2>Median waktu selesai per Komisi</h2>
      <p class="tag">DARI DITERIMA SAMPAI SELESAI · TIKET YANG DIGABUNG TIDAK DIHITUNG</p>
      <table class="rt"><thead><tr><th>Komisi</th><th>Bidang</th><th>Selesai</th><th>Median</th></tr></thead><tbody>
<?php foreach ($respon as $r): ?>
        <tr><td data-l="Komisi"><?= e($r['kode']) ?> · <?= e($r['nama']) ?></td><td data-l="Bidang"><?= e($r['bidang']) ?></td><td data-l="Selesai"><?= (int) $r['selesai'] ?></td><td data-l="Median"><?= $r['median'] === null ? '-' : e(number_format((float) $r['median'], 1, ',', '')) . ' hari' ?></td></tr>
<?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="card">
      <h2>Kepuasan pelapor</h2>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= $nilai['rata'] === null ? '-' : e(number_format((float) $nilai['rata'], 1, ',', '')) ?> <span class="tag">/ 5 · <?= (int) $nilai['jumlah'] ?> penilaian</span></p>
      <p class="tag" style="margin-top:12px">SEBARAN</p>
      <ul style="margin:0;padding-left:20px"><?php foreach ($nilai['sebaran'] as $n => $c): ?><li>Nilai <?= (int) $n ?>: <?= (int) $c ?></li><?php endforeach; ?></ul>
    </div>
  </div>
  <div class="card" style="margin-top:20px">
    <h2>Peta panas kecamatan (90 hari terakhir)</h2>
    <p class="tag">BUKAN PETA GEOGRAFIS · ANGKA = JUMLAH ASPIRASI · WARNA HANYA PENGUAT</p>
    <?= peta_panas_html($panas) ?>
  </div>
  <div class="card" style="margin-top:20px">
    <h2>Aspirasi paling didukung</h2>
    <p class="tag">"SAYA JUGA MENGALAMI" · SATU PER JARINGAN · SINYAL KASAR, BUKAN SUARA SAH</p>
<?php if (!$didukung): ?><p style="margin:0">Belum ada dukungan.</p><?php else: ?>
    <ol style="margin:0;padding-left:20px"><?php foreach ($didukung as $d): ?><li><a href="<?= e(url('aspirasi-detail.php?resi=' . rawurlencode((string) $d['resi']))) ?>"><?= e($d['judul']) ?></a> <span class="tag"><?= (int) $d['dukungan'] ?> dukungan</span></li><?php endforeach; ?></ol>
<?php endif; ?>
  </div>
  <div class="card" style="margin-top:20px">
    <h2>Agregat per bulan, Dapil, dan Komisi</h2>
    <table class="rt"><thead><tr><th>Bulan</th><th>Dapil</th><th>Komisi</th><th>Diterima</th><th>Selesai</th></tr></thead><tbody>
<?php foreach (array_slice($agregat, -60) as $b): ?>
      <tr><td data-l="Bulan"><?= e($b['bulan']) ?></td><td data-l="Dapil"><?= (int) $b['dapil'] ?></td><td data-l="Komisi"><?= e((string) $b['komisi']) ?></td><td data-l="Diterima"><?= (int) $b['diterima'] ?></td><td data-l="Selesai"><?= (int) $b['selesai'] ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
    <p class="tag">60 baris terakhir; berkas unduhan memuat semuanya.</p>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

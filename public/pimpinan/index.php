<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('pimpinan');
batasi_metode();

$lap = laporan_hitung('1970-01-01 00:00:00', '2999-01-01 00:00:00')['total'];
$ping = peringatan_dini();
$rantai = rantai_periksa_semua();
$segel = segel_periksa();
$baris_log = (int) db_nilai('SELECT COUNT(*) FROM log_rantai');
$menunggak = tiket_menunggak(8);
$didukung = isu_didukung(5);
$nilai = penilaian_ringkas();
$respon = respon_per_komisi();
$panas = peta_panas_kecamatan(90);

$page = [
    'title' => 'Dasbor Pimpinan',
    'nav'   => 'pm-dasbor',
    'css'   => ['components/radar', 'components/tabel', 'components/fitur'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-pimpinan.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">PIMPINAN / BK · HANYA BACA<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
  <h1>Pemantauan dan audit</h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin:12px 0 0"><a class="btn p" href="<?= url('pimpinan/laporan-bulanan.php') ?>"><?= icon('berkas') ?>Laporan bulanan</a><a class="btn" href="<?= url('pimpinan/log.php') ?>"><?= icon('perisai') ?>Log rantai</a></div>
  <div class="g3" style="margin:16px 0 20px">
    <div class="card">
      <p class="tag">TIKET MASUK</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['tiket'] ?></p>
    </div>
    <div class="card">
      <p class="tag">MELEWATI SLA</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['lewat'] ?></p>
    </div>
    <div class="card">
      <p class="tag">DITAHAN MODERASI</p>
      <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= (int) $lap['ditahan'] ?></p>
    </div>
  </div>
<?php if ((int) ($lap['menunggu_warga'] ?? 0) > 0): ?>
  <p class="tag" style="margin:-8px 0 16px"><?= (int) $lap['menunggu_warga'] ?> TIKET SEDANG DIJEDA MENUNGGU INFORMASI WARGA (PALING LAMA <?= tunggu_warga_hari() ?> HARI). TIDAK DIHITUNG MENUNGGAK SELAMA JEDA.</p>
<?php endif; ?>
  <div class="g2" style="align-items:start">
    <figure style="margin:0;background:#0B1F33;color:#E2F2FF;border-radius:20px;padding:20px">
      <svg viewBox="0 0 400 400" role="img" aria-label="Skema radar Dapil; simpul berdenyut menandai peringatan dini" style="width:100%;display:block">
      <?= radar_dapil($ping ? $ping['dapil'] : null) ?>
      </svg>
      <figcaption style="margin-top:12px"><?php if ($ping): ?><span class="b" style="background:#FBBF24;color:#0B1F33">PERINGATAN</span> <span style="font-size:15px">Dapil <?= (int) $ping['dapil'] ?> · <?= (int) $ping['jumlah'] ?> aspirasi <?= e(strtolower($ping['kategori'])) ?> dalam 7 hari</span><?php else: ?><span style="font-size:15px">Belum ada lonjakan aspirasi dalam 7 hari terakhir.</span><?php endif; ?></figcaption>
    </figure>
    <div style="display:grid;gap:16px">
      <div class="card">
        <h2>Audit rantai log</h2>
        <p style="margin:0 0 14px;color:var(--teks-2)">Hitung ulang seluruh rantai dan cocokkan status tiket dengan log terakhir.</p>
        <a class="btn p" href="<?= url('pimpinan/index.php') ?>">Jalankan audit</a>
      </div>
<?php if ($rantai['utuh']): ?>
      <div class="card" style="border:2px solid #15803D">
        <span class="b ok">RANTAI UTUH</span>
        <p style="margin:10px 0 0"><?= (int) $rantai['tiket'] ?> tiket dan <?= $baris_log ?> baris log dihitung ulang dan cocok, termasuk kecocokan riwayat status, status tiket, serta judul dan isi aspirasi dengan log.</p>
      </div>
<?php endif; ?>
<?php if ($rantai['putus']): ?>
      <div class="card" style="border:2px solid #B91C1C">
        <span class="b er">RANTAI TERPUTUS</span>
<?php foreach (array_slice($rantai['putus'], 0, 5) as $p): ?>
        <p style="margin:10px 0 0">Langkah ke-<?= (int) $p['nomor'] ?> pada tiket <span class="mo"><?= e($p['resi']) ?></span> tidak cocok.</p>
<?php endforeach; ?>
      </div>
<?php endif; ?>
<?php if ($rantai['tidak_cocok']): ?>
      <div class="card" style="border:2px solid #B91C1C">
        <span class="b er">RIWAYAT TIDAK COCOK DENGAN LOG</span>
        <p style="margin:10px 0 0"><?= count($rantai['tidak_cocok']) ?> tiket: riwayat status atau status tiket berbeda dari log yang di-hash.</p>
<?php foreach (array_slice($rantai['tidak_cocok'], 0, 5) as $p): ?>
        <p style="margin:6px 0 0"><span class="mo"><?= e($p['resi']) ?></span>: <?= e($p['masalah'][0]['teks']) ?><?= count($p['masalah']) > 1 ? ' (+' . (count($p['masalah']) - 1) . ' lainnya)' : '' ?></p>
<?php endforeach; ?>
      </div>
<?php endif; ?>
      <div class="card" style="border:2px solid <?= $segel['utuh'] ? '#15803D' : '#B91C1C' ?>">
        <span class="b <?= $segel['utuh'] ? 'ok' : 'er' ?>"><?= $segel['utuh'] ? 'SEGEL HARIAN SAH' : 'SEGEL HARIAN BERMASALAH' ?></span>
        <p style="margin:10px 0 0"><?= (int) $segel['diperiksa'] ?> segel diperiksa (hash dan tanda HMAC).</p>
<?php foreach (array_slice($segel['masalah'], 0, 5) as $m): ?>
        <p style="margin:6px 0 0"><?= e($m) ?></p>
<?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="g2" style="align-items:start;margin-top:20px">
    <div class="card">
      <h2>Menunggak melewati SLA</h2>
      <p class="tag">PALING LAMA LEBIH DULU · BUKA TIKET DARI MEJA OPERATOR</p>
<?php if (!$menunggak): ?><p style="margin:0">Tidak ada tiket yang melewati batas SLA.</p><?php else: ?>
      <table class="rt"><thead><tr><th>Resi</th><th>Judul</th><th>Dapil</th><th>Komisi</th><th>SLA</th></tr></thead><tbody>
<?php foreach ($menunggak as $m): ?>
        <tr><td data-l="Resi" class="mo"><?= e($m['resi']) ?></td><td data-l="Judul"><?= e($m['judul']) ?></td><td data-l="Dapil"><?= (int) $m['dapil'] ?></td><td data-l="Komisi"><?= e((string) $m['komisi']) ?></td><td data-l="SLA"><span class="b <?= e($m['sla']['kelas']) ?>"><?= e($m['sla']['teks']) ?></span></td></tr>
<?php endforeach; ?>
      </tbody></table>
<?php endif; ?>
    </div>
    <div style="display:grid;gap:16px">
      <div class="card">
        <h2>Isu paling didukung</h2>
        <p class="tag">DUKUNGAN "SAYA JUGA MENGALAMI" · SINYAL KASAR</p>
<?php if (!$didukung): ?><p style="margin:0">Belum ada dukungan.</p><?php else: ?>
        <ol style="margin:0;padding-left:20px"><?php foreach ($didukung as $d): ?><li><?= e($d['judul']) ?> <span class="tag mo"><?= e($d['resi']) ?> · <?= (int) $d['dukungan'] ?> dukungan</span></li><?php endforeach; ?></ol>
<?php endif; ?>
      </div>
      <div class="card">
        <h2>Kepuasan pelapor</h2>
        <p style="margin:0;font-size:28px;font-weight:800;color:var(--tinta)"><?= $nilai['rata'] === null ? '-' : e(number_format((float) $nilai['rata'], 1, ',', '')) ?> <span class="tag">/ 5 · <?= (int) $nilai['jumlah'] ?> penilaian</span></p>
      </div>
      <div class="card">
        <h2>Median waktu selesai per Komisi</h2>
        <ul style="margin:0;padding-left:20px"><?php foreach ($respon as $r): ?><li>Komisi <?= e($r['kode']) ?>: <?= $r['median'] === null ? 'belum ada yang selesai' : e(number_format((float) $r['median'], 1, ',', '')) . ' hari (' . (int) $r['selesai'] . ' tiket)' ?></li><?php endforeach; ?></ul>
      </div>
    </div>
  </div>
  <div class="card" style="margin-top:20px">
    <h2>Peta panas kecamatan (90 hari)</h2>
    <p class="tag">BUKAN PETA GEOGRAFIS · ANGKA = JUMLAH ASPIRASI</p>
    <?= peta_panas_html($panas) ?>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

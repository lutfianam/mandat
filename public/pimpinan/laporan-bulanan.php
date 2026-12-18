<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('pimpinan');
batasi_metode();

$bulan = isset($_GET['bulan']) && is_string($_GET['bulan']) ? $_GET['bulan'] : '';
$rentang = bulan_rentang($bulan);
if (!$rentang) {
    $bulan = (new DateTimeImmutable('@' . waktu_ke_detik(waktu_sekarang())))->setTimezone(new DateTimeZone(situs('tz_iana') ?: 'Asia/Jakarta'))->format('Y-m');
    $rentang = bulan_rentang($bulan);
}
[$mulai, $akhir, $awal_lokal] = $rentang;
$lap = laporan_hitung($mulai, $akhir);
$tren = tren_bulan($mulai, $akhir);
$median = laporan_median_selesai($mulai, $akhir);
$rantai = rantai_periksa_semua();
$hash_akhir = (string) db_nilai('SELECT hash FROM log_rantai ORDER BY id DESC LIMIT 1');

$page = [
    'title' => 'Laporan Bulanan',
    'nav'   => 'pm-laporan',
    'css'   => ['components/table', 'pages/laporan-bulanan'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-pimpinan.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <div class="lb">
    <div class="lb-alat" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
      <p class="tag" style="margin:0">PIMPINAN / BK · HANYA BACA<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
      <form method="get" action="" class="lb-alat" style="display:flex;gap:8px;align-items:center"><label for="bln" style="margin:0">Bulan</label><input id="bln" name="bulan" type="month" class="in" value="<?= e($bulan) ?>"><button class="btn" type="submit">Tampilkan</button></form>
      <button class="btn p" type="button" data-cetak-halaman><?= icon('berkas') ?>Cetak / simpan PDF</button>
    </div>
    <div class="lb-kop">
      <p class="tag" style="margin:0"><?= e(situs('lembaga')) ?></p>
      <h1>Laporan bulanan tindak lanjut aspirasi</h1>
      <p style="margin:0;color:var(--teks-2)">Periode: <?= e(bulan_nama($awal_lokal)) ?> · Disusun otomatis dari log MANDAT</p>
    </div>

    <h2>Ringkasan</h2>
    <div class="lb-kartu-baris"><?= laporan_kartu($lap['total']) ?></div>

    <h2>Tiket masuk per minggu</h2>
    <?= diagram_batang($tren, 'M', 'Diagram batang tiket masuk per minggu pada periode ini') ?>

    <h2>Per komisi</h2>
    <table class="rt">
      <thead><tr><th>Komisi</th><th>Tiket</th><th>Selesai</th><th>Melewati SLA</th><th>Umur tertua</th><th>Ditahan</th></tr></thead>
      <tbody>
<?= laporan_tabel($lap['komisi'], 'komisi') ?>      </tbody>
    </table>

    <h2>Per Dapil</h2>
    <table class="rt">
      <thead><tr><th>Dapil</th><th>Tiket</th><th>Selesai</th><th>Melewati SLA</th><th>Umur tertua</th><th>Ditahan</th></tr></thead>
      <tbody>
<?= laporan_tabel($lap['dapil'], 'dapil') ?>      </tbody>
    </table>

    <h2>Kategori terbanyak</h2>
    <ul class="lb-kat"><?= laporan_kategori($mulai, $akhir) ?></ul>

    <h2>Waktu penyelesaian dan integritas</h2>
    <p style="margin:0 0 6px">Median waktu penyelesaian: <b><?= $median === null ? 'belum ada tiket selesai' : e(str_replace('.', ',', (string) $median)) . ' hari' ?></b> · Batas SLA per tahap: <b><?= e(situs('sla_hari')) ?> hari</b></p>
<?php if ($lap['total']['menunggu_warga'] > 0): ?>
    <p style="margin:0 0 6px">Tiket yang sedang dijeda menunggu informasi warga (paling lama <?= tunggu_warga_hari() ?> hari, tidak dihitung menunggak selama jeda): <b><?= (int) $lap['total']['menunggu_warga'] ?></b></p>
<?php endif; ?>
    <p style="margin:0 0 6px"><span class="b <?= $rantai['utuh'] ? 'ok' : 'er' ?>"><?= $rantai['utuh'] ? 'Rantai log utuh' : ($rantai['putus'] ? 'Rantai log terputus' : 'Riwayat tidak cocok dengan log') ?></span> <span class="tag">diperiksa <?= e(waktu_tampil(waktu_sekarang())) ?> · hash log terakhir <?= e(hash_pendek($hash_akhir)) ?></span></p>
    <p class="tag" style="margin:0">Keutuhan dapat diperiksa siapa saja lewat Verifikasi Mandiri.</p>

    <div class="lb-ttd">
      <div></div><div></div>
      <p><?= e(situs('sekretariat')) ?><br>Disusun oleh</p>
      <p>Pimpinan / Badan Kehormatan<br>Mengetahui</p>
    </div>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

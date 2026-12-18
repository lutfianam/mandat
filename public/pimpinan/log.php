<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('pimpinan');
batasi_metode();

$rantai = rantai_periksa_semua();
$segel = segel_periksa();
$baris = db_semua('SELECT l.urutan, l.aksi, l.pelaku, l.hash_sebelumnya, l.hash, l.dibuat_pada, t.resi
    FROM log_rantai l JOIN tiket t ON t.id = l.tiket_id ORDER BY l.id DESC LIMIT 500');
$data_rujukan = riwayat_terakhir('', 40);

$page = [
    'title' => 'Log Rantai',
    'nav'   => 'pm-log',
    'css'   => ['components/table', 'components/tabel'],
    'js'    => ['cari', 'tabel'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-pimpinan.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">PIMPINAN / BK · HANYA BACA<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
  <h1>Log rantai</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Setiap perubahan tiket menambah satu baris. Hash tiap baris memuat hash baris sebelumnya, sehingga perubahan diam-diam terdeteksi.</p>
  <div class="card">
    <div class="tabel-bar">
      <div><label for="lt">Cari resi, aksi, atau pelaku</label><input id="lt" type="search" class="in mo" data-cari data-untuk="t-log" placeholder="MND-… atau status" autocomplete="off"></div>
      <div><label for="la">Aksi</label><select id="la" class="in" data-filter="Aksi" data-untuk="t-log"><option value="">Semua</option><option>Tiket dibuat</option><option>Status diubah</option><option>Moderasi</option><option>Data wakil</option><option>Lampiran dibuang</option><option>Balasan dikirim</option></select></div>
      <div><span class="b <?= $rantai['utuh'] && $segel['utuh'] ? 'ok' : 'er' ?>"><?= $rantai['utuh'] ? 'RANTAI UTUH' : ($rantai['putus'] ? 'RANTAI TERPUTUS' : 'RIWAYAT TIDAK COCOK') ?></span> <span class="b <?= $segel['utuh'] ? 'ok' : 'er' ?>"><?= $segel['utuh'] ? 'SEGEL SAH' : 'SEGEL BERMASALAH' ?></span> <span class="tag">diperiksa <?= e(waktu_tampil(waktu_sekarang())) ?></span></div>
    </div>
    <div class="tabel-alat"><button class="btn" type="button" data-reset data-untuk="t-log" hidden><?= icon('tutup', 18) ?>Atur ulang filter</button><button class="btn" type="button" data-unduh-csv data-untuk="t-log"><?= icon('berkas', 18) ?>Unduh CSV</button><button class="btn" type="button" data-cetak data-untuk="t-log"><?= icon('berkas', 18) ?>Cetak</button></div>
    <table class="rt" id="t-log" data-tabel data-per="10" data-url>
      <thead><tr><th data-urut="angka">#</th><th data-urut>Waktu</th><th data-urut>Tiket</th><th data-urut>Aksi</th><th data-urut>Pelaku</th><th>Hash sebelumnya</th><th>Hash</th></tr></thead>
      <tbody>
<?php foreach ($baris as $l): ?>
        <tr><td data-l="#"><?= (int) $l['urutan'] ?></td><td data-l="Waktu"><?= e(waktu_tampil((string) $l['dibuat_pada'])) ?></td><td data-l="Tiket" class="mo"><?= e($l['resi']) ?></td><td data-l="Aksi"><?= e($l['aksi']) ?></td><td data-l="Pelaku"><?= e($l['pelaku']) ?></td><td data-l="Hash sebelumnya" class="mo"><?= hash_tampil((string) $l['hash_sebelumnya']) ?></td><td data-l="Hash" class="mo"><?= hash_tampil((string) $l['hash']) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
    <p class="tag" style="margin:12px 0 0">Menampilkan 500 langkah terbaru. Log hanya bertambah; tidak ada tombol ubah atau hapus. Pemeriksaan rantai dan segel mencakup seluruh log.</p>
<?php foreach ($rantai['putus'] as $p): ?>
    <p style="margin:8px 0 0;color:#B91C1C"><b>Terputus:</b> tiket <span class="mo"><?= e($p['resi']) ?></span>, langkah ke-<?= (int) $p['nomor'] ?>.</p>
<?php endforeach; ?>
<?php foreach ($rantai['tidak_cocok'] as $p): foreach ($p['masalah'] as $m): ?>
    <p style="margin:8px 0 0;color:#B91C1C"><b>Riwayat tidak cocok:</b> tiket <span class="mo"><?= e($p['resi']) ?></span>. <?= e($m['teks']) ?></p>
<?php endforeach; endforeach; ?>
<?php foreach ($segel['masalah'] as $m): ?>
    <p style="margin:8px 0 0;color:#B91C1C"><?= e($m) ?></p>
<?php endforeach; ?>
  </div>
  <div class="card" style="margin-top:20px">
    <h2>Riwayat data rujukan</h2>
    <p style="margin:0 0 12px;color:var(--teks-2)">Perubahan wakil, Dapil, komisi, akun, dan pengaturan. Tidak masuk rantai tiket; dicatat terpisah.</p>
<?= riwayat_blok($data_rujukan, 5) ?>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

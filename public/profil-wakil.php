<?php
require __DIR__ . '/../includes/bootstrap.php';

$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
if (!isset($_GET['id']) || $_GET['id'] === '') {
    $semua = array_filter(wakil_semua(), fn ($x) => (int) $x['aktif'] === 1);
    $per_dapil = [];
    foreach ($semua as $x) {
        $per_dapil[(int) $x['dapil']][] = $x;
    }
    ksort($per_dapil);
    $page = ['title' => 'Semua Wakil', 'nav' => 'kenali', 'css' => ['components/wakil']];
    require INC . '/layout/head.php';
    ?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">PROFIL WAKIL<?= situs('simulasi') === '0' ? '' : ' · DATA SIMULASI' ?></p>
  <h1>Semua wakil</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Pilih wakil untuk melihat profil, kontak kantor, dan jadwal reses. Untuk mencari wakil di kecamatan Anda, buka <a href="<?= url('daftar-wakil.php') ?>">Radar Dapil</a>.</p>
<?php if (!$per_dapil): ?><p class="tag">Belum ada data wakil.</p><?php endif; ?>
<?php foreach ($per_dapil as $nomor => $daftar_w): ?>
  <h2>Dapil <?= (int) $nomor ?></h2>
  <div class="g3" style="margin-bottom:20px">
<?php foreach ($daftar_w as $x): ?>
    <a class="card wk" href="<?= e(url('profil-wakil.php?id=' . (int) $x['id'])) ?>" style="text-decoration:none;color:inherit">
      <img class="foto foto-sedang" src="<?= e($x['foto'] ? url('foto.php?id=' . (int) $x['id']) : asset('img/foto-contoh.svg')) ?>" alt="Foto <?= e($x['nama']) ?>" loading="lazy">
      <div><b><?= e($x['nama']) ?></b><p class="tag">Komisi <?= e((string) $x['komisi']) ?> · <?= e((string) $x['fraksi']) ?></p></div>
    </a>
<?php endforeach; ?>
  </div>
<?php endforeach; ?>
</main>
<?php
    require INC . '/layout/foot.php';
    exit;
}
$w = $id > 0 ? wakil_profil($id) : null;
if (!$w) {
    tampilkan_galat(404, true);
}
$lap = laporan_hitung('1970-01-01 00:00:00', '2999-01-01 00:00:00');
$agg = ['tiket' => 0, 'dalam_sla' => 0, 'lewat' => 0];
foreach ($lap['dapil'] as $d) {
    if ($d['nama'] === $w['nama_dapil']) {
        $agg = ['tiket' => $d['tiket'], 'lewat' => $d['lewat'], 'dalam_sla' => $d['tiket'] > 0 ? (int) round(100 * ($d['tiket'] - $d['lewat']) / $d['tiket']) : 0];
    }
}
$foto = $w['foto'] ? url('foto.php?id=' . (int) $w['id']) : asset('img/foto-contoh.svg');
$page = [
    'title' => 'Profil Wakil',
    'nav'   => '',
    'css'   => ['components/wakil', 'components/lampiran'],
    'js'    => ['lampiran'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag"><a href="<?= url('daftar-wakil.php') ?>">RADAR DAPIL</a> › DAPIL <?= (int) $w['dapil'] ?> › PROFIL WAKIL</p>
  <div class="g2" style="grid-template-columns:1.5fr 1fr;align-items:start">
    <div class="card">
      <div class="profil">
        <img class="foto foto-besar" src="<?= e($foto) ?>" alt="Foto <?= e($w['nama']) ?>; klik untuk memperbesar" data-zoom>
        <div>
          <h1 style="margin:0 0 8px;font-size:32px"><?= e($w['nama']) ?></h1>
          <p style="margin:0 0 16px"><span class="b ok">Aktif</span> <span class="tag">Dapil <?= (int) $w['dapil'] ?> · Komisi <?= e($w['komisi']) ?> · Fraksi <?= e($w['fraksi']) ?></span></p>
          <p class="tag">JABATAN</p>
          <p style="margin:0 0 14px"><?= e($w['jabatan'] ?: 'Belum diisi') ?></p>
          <p class="tag">PERIODE JABATAN</p>
          <p style="margin:0 0 14px"><?= $w['periode_mulai'] ? e($w['periode_mulai']) . ' – ' . e($w['periode_akhir'] ?: 'sekarang') : 'Belum diisi' ?></p>
          <p class="tag">KONTAK KANTOR RESMI</p>
          <p style="margin:0 0 14px"><?= e($w['kontak_kantor'] ?: 'Belum diisi') ?></p>
          <p class="tag">JADWAL RESES</p>
          <ul class="reses">
<?php foreach ($w['reses'] as $r): ?>
            <li><b><?= e($r['mulai']) ?><?= $r['selesai'] ? ' – ' . e($r['selesai']) : '' ?></b><br><?= e($r['lokasi']) ?></li>
<?php endforeach; if (!$w['reses']): ?>
            <li>Belum ada jadwal reses mendatang.</li>
<?php endif; ?>
          </ul>
        </div>
      </div>
      <h2 style="margin-top:8px">Cakupan Dapil <?= (int) $w['dapil'] ?></h2>
      <p style="margin:0 0 14px;color:var(--teks-2)">Kecamatan: <?= e($w['kecamatan'] ? implode(', ', $w['kecamatan']) : 'belum diisi') ?></p>
      <h2>Bidang Komisi <?= e($w['komisi']) ?></h2>
      <p style="margin:0 0 14px;color:var(--teks-2)"><?= e(nama_komisi($w['komisi'])) ?></p>
      <?php if ($w['rekan']): ?><h2>Wakil lain di Dapil <?= (int) $w['dapil'] ?></h2><p style="margin:0 0 14px"><?php foreach ($w['rekan'] as $r): ?><a href="<?= e(url('profil-wakil.php?id=' . (int) $r['id'])) ?>"><?= e($r['nama']) ?></a> (Komisi <?= e($r['komisi']) ?>)<br><?php endforeach; ?></p><?php endif; ?>
      <p style="margin:0;font-size:14px;color:var(--teks-2)">Profil hanya memuat kanal resmi; alamat rumah dan nomor pribadi tidak ditampilkan.</p>
    </div>
    <aside style="display:grid;gap:20px">
      <div class="card">
        <h2>Aspirasi untuk Dapil <?= (int) $w['dapil'] ?></h2>
        <p class="tag">AGREGAT<?= $w['simulasi'] ? ' · DATA SIMULASI' : '' ?></p>
        <p style="margin:0 0 4px">Tiket masuk: <b><?= (int) $agg['tiket'] ?></b></p>
        <p style="margin:0 0 4px">Dalam SLA: <b><?= (int) $agg['dalam_sla'] ?>%</b></p>
        <p style="margin:0 0 14px">Tertunda: <b><?= (int) $agg['lewat'] ?></b></p>
        <a href="<?= url('transparansi.php') ?>">Lihat di Dinding Transparansi →</a>
        <a class="btn p" href="<?= url('kirim.php') ?>" style="width:100%;margin-top:14px">Kirim aspirasi untuk Dapil <?= (int) $w['dapil'] ?></a>
      </div>
      <div class="card">
        <h2>Tentang data ini</h2>
        <p style="margin:0;color:var(--teks-2)">Dikelola Operator Sekretariat. Terakhir diperbarui: <?= e(tanggal_lokal((string) $w['diubah_pada'])) ?>. Riwayat perubahan data wakil terbuka untuk dibaca.</p>
      </div>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

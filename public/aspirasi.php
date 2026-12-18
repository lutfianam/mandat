<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Daftar Aspirasi Publik',
    'nav'   => 'aspirasi',
    'css'   => ['components/table', 'components/tabel'],
    'js'    => ['cari', 'tabel'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag"><a href="<?= url('transparansi.php') ?>">DINDING TRANSPARANSI</a> › DAFTAR ASPIRASI</p>
  <h1>Aspirasi yang tampil publik</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Hanya aspirasi yang diizinkan pelapornya dan lolos moderasi. Identitas pelapor, PIN, dan foto tidak ditampilkan. Setiap baris dapat diperiksa keutuhan riwayatnya lewat <a href="<?= url('verifikasi.php') ?>">Verifikasi Mandiri</a>.</p>
  <div class="card">
    <div class="tabel-bar">
      <div><label for="q">Cari judul, resi, atau kecamatan</label><input id="q" type="search" class="in" data-cari data-untuk="t-aspirasi" placeholder="mis. jln berlubang" autocomplete="off"></div>
      <div><label for="fd">Dapil</label><select id="fd" class="in" data-filter="Dapil" data-untuk="t-aspirasi"><option value="">Semua</option>
          <?= opsi_dapil() ?>
        </select></div>
      <div><label for="fk">Komisi</label><select id="fk" class="in" data-filter="Komisi" data-untuk="t-aspirasi"><option value="">Semua</option>
          <?= opsi_komisi() ?>
        </select></div>
      <div><label for="fc">Kecamatan</label><select id="fc" class="in" data-filter="Kecamatan" data-untuk="t-aspirasi"><option value="">Semua</option>
          <?= opsi_kecamatan() ?>
        </select></div>
      <div><label for="fs">Status</label><select id="fs" class="in" data-filter="Status" data-untuk="t-aspirasi"><option value="">Semua</option><option>Diterima</option><option>Diverifikasi Komisi</option><option>Dibahas rapat</option><option>Dialihkan ke OPD</option><option>Selesai</option></select></div>
    </div>
    <div class="tabel-alat">
      <button class="btn" type="button" data-reset data-untuk="t-aspirasi" hidden><?= icon('tutup', 18) ?>Atur ulang filter</button>
      <button class="btn" type="button" data-unduh-csv data-untuk="t-aspirasi"><?= icon('berkas', 18) ?>Unduh CSV</button>
    </div>
    <table class="rt" id="t-aspirasi" data-tabel data-per="10" data-url>
      <thead>
        <tr><th data-urut>Tanggal</th><th data-urut>Resi</th><th data-urut>Judul</th><th data-urut>Kecamatan</th><th data-urut="angka">Dapil</th><th data-urut>Komisi</th><th data-urut>Status</th></tr>
      </thead>
      <tbody>
<?= baris_aspirasi() ?>      </tbody>
    </table>
    <p class="tag" style="margin:12px 0 0">Kolom tanggal memakai tanggal tiket dibuat<?= situs('simulasi') === '0' ? '' : '. Data simulasi.' ?></p>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

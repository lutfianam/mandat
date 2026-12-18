<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    $ids = array_slice(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn ($i) => $i > 0)), 0, 100);
    if (!in_array($aksi, ['massal-tayang', 'massal-tahan'], true) || !$ids) {
        flash('galat', 'Pilih minimal satu tiket dan aksi yang sah.');
    } else {
        $jenis = $aksi === 'massal-tayang' ? 'tayang' : 'tahan';
        $alasan = post_teks('alasan');
        $berhasil = 0;
        $gagal = 0;
        foreach ($ids as $id) {
            tiket_moderasi($id, $jenis, $alasan) === null ? $berhasil++ : $gagal++;
        }
        flash($berhasil > 0 ? 'ok' : 'galat', $berhasil . ' tiket diproses.' . ($gagal ? ' ' . $gagal . ' dilewati (tidak diizinkan tampil publik atau sudah berstatus itu).' : ''));
    }
    alihkan('operator/index.php');
}

$ringkas = tiket_ringkasan_operator();
$daftar = tiket_daftar_operator(500);
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Meja Operator',
    'nav'   => 'op-tiket',
    'css'   => ['components/table', 'components/tabel', 'components/aksi'],
    'js'    => ['cari', 'tabel', 'aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <?= form_aksi() ?>
  <p class="tag">MEJA OPERATOR · SEKRETARIAT<?= situs('simulasi') === '0' ? '' : ' [SIMULASI]' ?></p>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <h1 style="margin:0">Tiket masuk</h1>
  </div>
  <?= $pesan_flash ?>
  <div class="dasbor" role="group" aria-label="Pintasan: klik untuk menyaring tabel">
    <button type="button" data-untuk="t-tiket" data-terap='{"filter": {"Publik": "Menunggu moderasi"}}'><b><?= (int) $ringkas['menunggu_moderasi'] ?></b><span>Menunggu moderasi</span></button>
    <button type="button" class="waspada" data-untuk="t-tiket" data-terap='{"filter": {"SLA": "Lewat"}}'><b><?= (int) $ringkas['lewat'] ?></b><span>Lewat batas SLA</span></button>
    <button type="button" data-untuk="t-tiket" data-terap='{"filter": {"SLA": "Mendekati"}}'><b><?= (int) $ringkas['mendekati'] ?></b><span>Mendekati SLA</span></button>
    <button type="button" data-untuk="t-tiket" data-terap='{"filter": {"SLA": "Menunggu"}}'><b><?= (int) $ringkas['menunggu_warga'] ?></b><span>Menunggu informasi warga</span></button>
    <button type="button" data-untuk="t-tiket" data-terap='{"filter": {"Pesan": "Baru"}}'><b><?= (int) $ringkas['pesan_baru'] ?></b><span>Pesan baru dari pelapor</span></button>
  </div>
  <div class="card" style="margin:0 0 20px">
    <div class="tabel-bar">
      <div><label for="q">Cari resi atau judul</label><input id="q" type="search" class="in" data-cari data-untuk="t-tiket" placeholder="mis. jln rusak" autocomplete="off"></div>
      <div><label for="s">Status</label><select id="s" class="in" data-filter="Status" data-untuk="t-tiket"><option value="">Semua</option><option>Diterima</option><option>Diverifikasi Komisi</option><option>Dibahas rapat</option><option>Dialihkan ke OPD</option><option>Selesai</option></select></div>
      <div><label for="dp">Dapil</label><select id="dp" class="in" data-filter="Dapil" data-untuk="t-tiket"><option value="">Semua</option>
          <?= opsi_dapil() ?>
        </select></div>
      <div><label for="km">Komisi</label><select id="km" class="in" data-filter="Komisi" data-untuk="t-tiket"><option value="">Semua</option>
          <?= opsi_komisi() ?>
        </select></div>
      <div><label for="pb">Tampil publik</label><select id="pb" class="in" data-filter="Publik" data-untuk="t-tiket"><option value="">Semua</option><option>Menunggu moderasi</option><option>Tayang</option><option>Ditahan</option><option>Tidak tampil</option></select></div>
      <div><label for="sl">SLA</label><select id="sl" class="in" data-filter="SLA" data-untuk="t-tiket"><option value="">Semua</option><option>Aman</option><option>Mendekati</option><option>Lewat</option><option>Menunggu</option><option>Selesai</option></select></div>
      <div><label for="ps">Pesan</label><select id="ps" class="in" data-filter="Pesan" data-untuk="t-tiket"><option value="">Semua</option><option value="Baru">Baru</option></select></div>
    </div>
    <div class="tabel-alat">
      <button class="btn" type="button" data-reset data-untuk="t-tiket" hidden><?= icon('tutup', 18) ?>Atur ulang filter</button>
      <button class="btn" type="button" data-unduh-csv data-untuk="t-tiket"><?= icon('berkas', 18) ?>Unduh CSV</button>
      <button class="btn" type="button" data-cetak data-untuk="t-tiket"><?= icon('berkas', 18) ?>Cetak ringkasan</button>
    </div>
    <div class="massal" data-massal data-untuk="t-tiket" hidden>
      <span class="massal-n" aria-live="polite">0 dipilih</span>
      <button class="btn p" type="button" data-aksi="massal-tayang" data-konfirm="Tayangkan semua tiket terpilih di Dinding Transparansi?">Tayangkan</button>
      <button class="btn bahaya" type="button" data-aksi="massal-tahan" data-konfirm="Tahan semua tiket terpilih dari Dinding Transparansi? Pelacakannya tetap berjalan." data-alasan>Tahan</button>
    </div>
    <table class="rt" id="t-tiket" data-tabel data-per="10" data-url>
      <thead>
        <tr>
          <th data-abaikan><input type="checkbox" data-semua aria-label="Pilih semua baris di halaman ini"></th>
          <th data-urut>Resi</th>
          <th data-urut>Judul</th>
          <th data-urut="angka">Dapil</th>
          <th data-urut>Komisi</th>
          <th data-urut>Status</th>
          <th data-urut>Publik</th>
          <th data-urut="angka">SLA</th>
          <th data-urut>Pesan</th>
          <th data-urut="angka">Dukungan</th>
        </tr>
      </thead>
      <tbody>
<?php foreach ($daftar as $t): $pub = (int) $t['tampil_publik'] !== 1 ? ['', 'Tidak tampil'] : ($t['moderasi'] === 'tayang' ? ['ok', 'Tayang'] : ($t['moderasi'] === 'ditahan' ? ['er', 'Ditahan'] : ['wn', 'Menunggu moderasi'])); ?>
        <tr>
          <td data-l="Pilih"><input type="checkbox" data-baris value="<?= (int) $t['id'] ?>" aria-label="Pilih <?= e($t['resi']) ?>"></td>
          <td data-l="Resi" class="mo"><a href="<?= e(url('operator/tiket.php?id=' . (int) $t['id'])) ?>"><?= e($t['resi']) ?></a></td>
          <td data-l="Judul"><?= e($t['judul']) ?></td>
          <td data-l="Dapil"><?= (int) $t['dapil'] ?></td>
          <td data-l="Komisi"><?= e((string) $t['komisi_kode']) ?></td>
          <td data-l="Status"><?= e($t['status']) ?></td>
          <td data-l="Publik"><span class="b <?= $pub[0] ?>"><?= e($pub[1]) ?></span></td>
          <td data-l="SLA" data-nilai="<?= (int) $t['sla']['nilai'] ?>"><span class="b <?= e($t['sla']['kelas']) ?>"><?= e($t['sla']['teks']) ?></span></td>
          <td data-l="Pesan"><?= (int) $t['pesan_baru'] > 0 ? '<span class="lencana">Baru</span>' : '-' ?></td>
          <td data-l="Dukungan"><?= (int) $t['dukungan'] ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

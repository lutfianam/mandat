<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    $oleh = $petugas['username'];
    if ($aksi === 'simpan-komisi') {
        $galat = simpan_komisi(false, ['kode' => post_teks('kode'), 'nama' => post_teks('nama'), 'bidang' => post_teks('bidang')], $oleh);
    } elseif ($aksi === 'simpan-kategori') {
        $galat = simpan_kategori(['kategori' => post_teks('kategori'), 'komisi' => post_teks('komisi')], $oleh);
    } elseif ($aksi === 'isi-kategori-bawaan') {
        $galat = isi_kategori_bawaan($oleh);
    } elseif (in_array($aksi, ['nonaktif-komisi', 'aktif-komisi', 'nonaktif-kategori', 'aktif-kategori'], true)) {
        [$arah, $objek] = explode('-', $aksi);
        $galat = ubah_aktif($objek, post_teks('id'), $arah === 'aktif', $oleh);
    } else {
        $galat = 'Aksi tidak dikenal.';
    }
    flash($galat ? 'galat' : 'ok', $galat ?? 'Perubahan disimpan dan dicatat di riwayat.');
    alihkan('operator/komisi.php');
}

$daftar_komisi = komisi_semua();
$daftar_kategori = kategori_semua();
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Komisi & Kategori',
    'nav'   => 'op-komisi',
    'css'   => ['components/table', 'components/aksi', 'components/tabel'],
    'js'    => ['cari', 'tabel', 'aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">MEJA OPERATOR · KELOLA KOMISI DAN KATEGORI</p>
  <h1>Komisi &amp; kategori aspirasi</h1>
  <?= $pesan_flash ?>
  <?= form_aksi() ?>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Kategori menentukan komisi yang menerima tiket. Pembagian komisi berbeda tiap DPRD; samakan dengan peraturan tata tertib setempat.</p>
  <div class="g2" style="align-items:start">
    <div style="display:grid;gap:20px">
      <div class="card">
        <h2>Komisi</h2>
        <table class="rt">
          <thead><tr><th>Kode</th><th>Nama</th><th>Bidang</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
<?php foreach ($daftar_komisi as $k): $isi = ['kode' => $k['kode'], 'nama' => $k['nama'], 'bidang' => (string) $k['bidang']]; ?>
            <tr<?= (int) $k['aktif'] ? '' : ' class="nonaktif"' ?>><td data-l="Kode"><?= e($k['kode']) ?></td><td data-l="Nama"><?= e($k['nama']) ?></td><td data-l="Bidang"><?= e((string) $k['bidang']) ?></td><td data-l="Status"><span class="b <?= (int) $k['aktif'] ? 'ok' : 'wn' ?>"><?= (int) $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td><td data-l="Aksi"><a href="#form-komisi" data-ubah data-form="#form-komisi" data-judul-ubah="<?= e($k['nama']) ?>" data-isi='<?= json_aman($isi) ?>'>Ubah</a> · <?php if ((int) $k['aktif']): ?><a href="#" data-aksi="nonaktif-komisi" data-id="<?= e($k['kode']) ?>" data-konfirm="Nonaktifkan <?= e($k['nama']) ?>?">Nonaktifkan</a><?php else: ?><a href="#" data-aksi="aktif-komisi" data-id="<?= e($k['kode']) ?>" data-konfirm="Aktifkan kembali?">Aktifkan</a><?php endif; ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card">
        <h2>Kategori aspirasi</h2>
<?php if (!array_filter($daftar_kategori, fn ($k) => (int) $k['aktif'])): ?>
        <div class="card" style="background:var(--lembut);margin-bottom:12px">
          <p style="margin:0 0 10px"><b>Belum ada kategori aktif.</b> Warga tidak dapat mengirim aspirasi sebelum ada kategori. Isi 8 kategori umum (jalan, pertanian, pendidikan, kesehatan, layanan, sosial, lingkungan, lainnya) lalu sesuaikan dengan komisi Anda.</p>
          <form method="post" action="<?= url('operator/komisi.php') ?>"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="isi-kategori-bawaan"><button class="btn p" type="submit">Isi kategori bawaan</button></form>
        </div>
<?php endif; ?>
        <div class="tabel-bar">
          <div><label for="cari-t-kat">Cari</label><input id="cari-t-kat" type="search" class="in" data-cari data-untuk="t-kat" placeholder="nama kategori" autocomplete="off"></div>
        </div>
        <table class="rt" id="t-kat" data-tabel data-per="10">
          <thead><tr><th data-urut>Kategori</th><th data-urut>Komisi</th><th data-urut>Status</th><th data-abaikan>Aksi</th></tr></thead>
          <tbody>
<?php foreach ($daftar_kategori as $k): $isi = ['kategori' => $k['nama'], 'komisi' => $k['komisi_kode']]; ?>
            <tr<?= (int) $k['aktif'] ? '' : ' class="nonaktif"' ?>><td data-l="Kategori"><?= e($k['nama']) ?></td><td data-l="Komisi"><?= e($k['komisi_kode']) ?></td><td data-l="Status"><span class="b <?= (int) $k['aktif'] ? 'ok' : 'wn' ?>"><?= (int) $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td><td data-l="Aksi"><a href="#form-kategori" data-ubah data-form="#form-kategori" data-judul-ubah="<?= e($k['nama']) ?>" data-isi='<?= json_aman($isi) ?>'>Ubah</a> · <?php if ((int) $k['aktif']): ?><a href="#" data-aksi="nonaktif-kategori" data-id="<?= (int) $k['id'] ?>" data-konfirm="Nonaktifkan kategori ini?">Nonaktifkan</a><?php else: ?><a href="#" data-aksi="aktif-kategori" data-id="<?= (int) $k['id'] ?>" data-konfirm="Aktifkan kembali?">Aktifkan</a><?php endif; ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
        <p style="margin:12px 0 0;font-size:14px;color:var(--teks-2)">Komisi dan kategori tidak dihapus; nonaktifkan bila tidak dipakai lagi, agar tiket lama tetap terbaca. Kategori pada komisi yang dinonaktifkan perlu dipindahkan dulu.</p>
      </div>
    </div>
    <aside style="display:grid;gap:20px">
      <form class="card" id="form-komisi" method="post" action="<?= url('operator/komisi.php') ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan-komisi">
        <h2 data-judul>Tambah / ubah komisi</h2>
        <label for="mk" style="margin-top:0">Kode (1-2 huruf)</label>
        <input id="mk" name="kode" class="in mo" maxlength="2" required>
        <label for="mn">Nama</label>
        <input id="mn" name="nama" class="in" placeholder="Komisi A" required>
        <label for="mb">Bidang tugas (ringkas)</label>
        <input id="mb" name="bidang" class="in" maxlength="255">
        <button class="btn p" type="submit" style="width:100%;margin-top:16px"><?= icon('tambah') ?>Simpan komisi</button>
        <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal ubah</button>
      </form>
      <form class="card" id="form-kategori" method="post" action="<?= url('operator/komisi.php') ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan-kategori">
        <h2 data-judul>Tambah / ubah kategori</h2>
        <label for="gn" style="margin-top:0">Nama kategori</label>
        <input id="gn" name="kategori" class="in" required>
        <label for="gk">Diteruskan ke komisi</label>
        <select id="gk" name="komisi" class="in"><?= opsi_komisi() ?></select>
        <button class="btn p" type="submit" style="width:100%;margin-top:16px"><?= icon('tambah') ?>Simpan kategori</button>
        <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal ubah</button>
      </form>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

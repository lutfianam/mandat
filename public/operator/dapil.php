<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    $oleh = $petugas['username'];
    $galat = null;
    $sukses = 'Perubahan disimpan dan dicatat di riwayat.';
    if ($aksi === 'simpan-dapil') {
        $id = ctype_digit(post_teks('id')) && post_teks('id') !== '' ? (int) post_teks('id') : null;
        $galat = simpan_dapil($id, ['nomor' => post_teks('nomor'), 'nama' => post_teks('nama'), 'kursi' => post_teks('kursi')], $oleh);
    } elseif ($aksi === 'simpan-kecamatan') {
        $kid = ctype_digit(post_teks('id')) && post_teks('id') !== '' ? (int) post_teks('id') : null;
        $galat = simpan_kecamatan(['kecamatan' => post_teks('kecamatan'), 'dapil' => post_teks('dapil')], $oleh, $kid);
    } elseif ($aksi === 'nonaktif-dapil' || $aksi === 'aktif-dapil') {
        $galat = ubah_aktif('dapil', post_teks('id'), $aksi === 'aktif-dapil', $oleh);
    } elseif ($aksi === 'hapus-kecamatan') {
        $galat = hapus_kecamatan((int) post_teks('id'), $oleh);
    } else {
        $galat = 'Aksi tidak dikenal.';
    }
    flash($galat ? 'galat' : 'ok', $galat ?? $sukses);
    alihkan('operator/dapil.php');
}

$daftar_dapil = dapil_semua();
$daftar_kec = kecamatan_semua();
$riwayat = array_merge(riwayat_terakhir('dapil', 20), riwayat_terakhir('kecamatan', 20));
usort($riwayat, fn ($a, $b) => strcmp((string) $b['dibuat_pada'], (string) $a['dibuat_pada']));
$riwayat = array_slice($riwayat, 0, 30);
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Dapil & Kecamatan',
    'nav'   => 'op-dapil',
    'css'   => ['components/table', 'components/aksi', 'components/tabel'],
    'js'    => ['cari', 'tabel', 'aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">MEJA OPERATOR · KELOLA DAPIL DAN KECAMATAN</p>
  <h1>Dapil &amp; kecamatan</h1>
  <?= $pesan_flash ?>
  <?= form_aksi() ?>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Jumlah Dapil dan pembagian kecamatan berbeda tiap daerah. Isi sesuai keputusan KPU setempat; Radar, formulir Kirim, dan Cek Dulu mengikuti data ini.</p>
  <div class="g2" style="grid-template-columns:1.3fr 1fr;align-items:start">
    <div style="display:grid;gap:20px">
      <div class="card">
        <h2>Daftar Dapil</h2>
        <div class="tabel-bar">
          <div><label for="cari-t-dapil">Cari</label><input id="cari-t-dapil" type="search" class="in" data-cari data-untuk="t-dapil" placeholder="nama Dapil" autocomplete="off"></div>
        </div>
        <table class="rt" id="t-dapil" data-tabel data-per="10">
          <thead><tr><th data-urut="angka">No.</th><th data-urut>Nama</th><th data-urut="angka">Kursi</th><th data-urut>Kecamatan</th><th data-urut>Status</th><th data-abaikan>Aksi</th></tr></thead>
          <tbody>
<?php foreach ($daftar_dapil as $d): $isi = ['id' => (int) $d['id'], 'nomor' => (string) $d['nomor'], 'nama' => $d['nama'], 'kursi' => (string) ($d['kursi'] ?? '')]; ?>
            <tr<?= (int) $d['aktif'] ? '' : ' class="nonaktif"' ?>><td data-l="No."><?= (int) $d['nomor'] ?></td><td data-l="Nama"><?= e($d['nama']) ?></td><td data-l="Kursi"><?= $d['kursi'] === null ? '-' : (int) $d['kursi'] ?></td><td data-l="Kecamatan"><?= (int) $d['jumlah_kec'] ?> kecamatan</td><td data-l="Status"><span class="b <?= (int) $d['aktif'] ? 'ok' : 'wn' ?>"><?= (int) $d['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td><td data-l="Aksi"><a href="#form-dapil" data-ubah data-form="#form-dapil" data-judul-ubah="<?= e($d['nama']) ?>" data-isi='<?= json_aman($isi) ?>'>Ubah</a> · <?php if ((int) $d['aktif']): ?><a href="#" data-aksi="nonaktif-dapil" data-id="<?= (int) $d['id'] ?>" data-konfirm="Nonaktifkan <?= e($d['nama']) ?>? Data lama tetap tersimpan sebagai rujukan.">Nonaktifkan</a><?php else: ?><a href="#" data-aksi="aktif-dapil" data-id="<?= (int) $d['id'] ?>" data-konfirm="Aktifkan kembali?">Aktifkan</a><?php endif; ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
        <p style="margin:12px 0 0;font-size:14px;color:var(--teks-2)">Dapil tidak dihapus permanen; dinonaktifkan agar tiket lama tetap punya rujukan.</p>
      </div>
      <div class="card">
        <h2>Kecamatan</h2>
        <div class="tabel-bar">
          <div><label for="cari-t-kec">Cari</label><input id="cari-t-kec" type="search" class="in" data-cari data-untuk="t-kec" placeholder="nama kecamatan" autocomplete="off"></div>
          <div><label for="kf">Dapil</label><select id="kf" class="in" data-filter="Dapil" data-untuk="t-kec"><option value="">Semua</option>
                <?= opsi_dapil() ?>
              </select></div>
        </div>
        <div class="tabel-alat">
          <button class="btn" type="button" data-reset data-untuk="t-kec" hidden><?= icon('tutup', 18) ?>Atur ulang filter</button>
          <button class="btn" type="button" data-unduh-csv data-untuk="t-kec"><?= icon('berkas', 18) ?>Unduh CSV</button>
          <button class="btn" type="button" data-cetak data-untuk="t-kec"><?= icon('berkas', 18) ?>Cetak</button>
        </div>
        <table class="rt" id="t-kec" data-tabel data-per="10">
          <thead><tr><th data-urut>Kecamatan</th><th data-urut="angka">Dapil</th><th data-abaikan>Aksi</th></tr></thead>
          <tbody>
<?php foreach ($daftar_kec as $k): $isi = ['id' => (string) $k['id'], 'kecamatan' => $k['nama'], 'dapil' => (string) $k['dapil']]; ?>
            <tr><td data-l="Kecamatan"><?= e($k['nama']) ?></td><td data-l="Dapil"><?= (int) $k['dapil'] ?></td><td data-l="Aksi"><a href="#form-kecamatan" data-ubah data-form="#form-kecamatan" data-judul-ubah="<?= e($k['nama']) ?>" data-isi='<?= json_aman($isi) ?>'>Ubah</a> · <?php if ((int) $k['dipakai'] === 0): ?><a href="#" data-aksi="hapus-kecamatan" data-id="<?= (int) $k['id'] ?>" data-konfirm="Hapus kecamatan <?= e($k['nama']) ?>?">Hapus</a><?php else: ?><span class="tag" title="Kecamatan yang sudah dipakai tiket tidak bisa dihapus; ubah nama atau Dapil-nya saja.">Hapus (terkunci: dipakai <?= (int) $k['dipakai'] ?> tiket)</span><?php endif; ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
        <p style="margin:12px 0 0;font-size:14px;color:var(--teks-2)">Klik Ubah untuk mengganti nama atau memindahkan Dapil. Hapus hanya untuk kecamatan yang belum dipakai tiket; yang sudah dipakai cukup diubah.</p>
      </div>
    </div>
    <aside style="display:grid;gap:20px">
      <form class="card" id="form-dapil" method="post" action="<?= url('operator/dapil.php') ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan-dapil"><input type="hidden" name="id" value="">
        <h2 data-judul>Tambah / ubah Dapil</h2>
        <label for="dn" style="margin-top:0">Nomor Dapil</label>
        <input id="dn" name="nomor" class="in" inputmode="numeric" required>
        <label for="dm">Nama</label>
        <input id="dm" name="nama" class="in" placeholder="Dapil 1" required>
        <label for="dk">Jumlah kursi (opsional)</label>
        <input id="dk" name="kursi" class="in" inputmode="numeric">
        <button class="btn p" type="submit" style="width:100%;margin-top:16px"><?= icon('tambah') ?>Simpan Dapil</button>
        <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal ubah</button>
      </form>
      <form class="card" id="form-kecamatan" method="post" action="<?= url('operator/dapil.php') ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan-kecamatan"><input type="hidden" name="id" value="">
        <h2 data-judul>Tambah kecamatan</h2>
        <label for="kn" style="margin-top:0">Nama kecamatan</label>
        <input id="kn" name="kecamatan" class="in" required>
        <label for="kd">Masuk Dapil</label>
        <select id="kd" name="dapil" class="in"><?= opsi_dapil() ?></select>
        <button class="btn p" type="submit" style="width:100%;margin-top:16px"><?= icon('tambah') ?>Simpan kecamatan</button>
        <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal ubah</button>
      </form>
      <div class="card">
        <h2>Riwayat perubahan</h2>
        <?= riwayat_blok($riwayat) ?>
      </div>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    if ($aksi === 'simpan') {
        $id = ctype_digit(post_teks('id')) && post_teks('id') !== '' ? (int) post_teks('id') : null;
        [$foto, $galat] = foto_simpan_dari_unggahan();
        if ($galat === null) {
            $masukan = [];
            foreach (['nama', 'dapil', 'komisi', 'fraksi', 'jabatan', 'periode_mulai', 'periode_akhir', 'kontak_kantor', 'simulasi'] as $k) {
                $masukan[$k] = post_teks($k);
            }
            foreach (['reses_mulai', 'reses_selesai', 'reses_lokasi'] as $k) {
                $masukan[$k] = is_array($_POST[$k] ?? null) ? $_POST[$k] : [];
            }
            $galat = wakil_simpan($id, $masukan, $foto, $petugas['username']);
            if ($galat !== null && $foto !== null) {
                @unlink(foto_jalur($foto));
            }
        }
        flash($galat ? 'galat' : 'ok', $galat ?? 'Data wakil disimpan dan dicatat di riwayat.');
    } elseif ($aksi === 'nonaktif' || $aksi === 'aktif') {
        $galat = wakil_ubah_aktif((int) post_teks('id'), $aksi === 'aktif', $petugas['username']);
        flash($galat ? 'galat' : 'ok', $galat ?? 'Status wakil diubah.');
    } else {
        flash('galat', 'Aksi tidak dikenal.');
    }
    alihkan('operator/wakil.php');
}

$daftar = wakil_semua();
$riwayat = riwayat_terakhir('wakil', 30);
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Kelola Data Wakil',
    'nav'   => 'op-wakil',
    'css'   => ['components/table', 'components/lampiran', 'components/wakil', 'components/aksi', 'components/tabel'],
    'js'    => ['cari', 'tabel', 'lampiran', 'wakil', 'aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">MEJA OPERATOR · KELOLA DATA WAKIL</p>
  <?= $pesan_flash ?>
  <?= form_aksi() ?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <h1 style="margin:0">Data wakil</h1>
    <a class="btn p" href="#form-wakil"><?= icon('tambah') ?>Tambah wakil</a>
  </div>
  <div class="card" style="margin-bottom:20px">
    <div class="tabel-bar">
      <div><label for="cari-t-wakil">Cari</label><input id="cari-t-wakil" type="search" class="in" data-cari data-untuk="t-wakil" placeholder="nama atau fraksi" autocomplete="off"></div>
      <div><label for="fd">Dapil</label><select id="fd" class="in" data-filter="Dapil" data-untuk="t-wakil"><option value="">Semua</option>
          <?= opsi_dapil() ?>
        </select></div>
      <div><label for="fk">Komisi</label><select id="fk" class="in" data-filter="Komisi" data-untuk="t-wakil"><option value="">Semua</option>
          <?= opsi_komisi() ?>
        </select></div>
      <div><label for="fs">Status</label><select id="fs" class="in" data-filter="Status" data-untuk="t-wakil"><option value="">Semua</option><option>Aktif</option><option>Nonaktif</option></select></div>
    </div>
    <div class="tabel-alat">
      <button class="btn" type="button" data-reset data-untuk="t-wakil" hidden><?= icon('tutup', 18) ?>Atur ulang filter</button>
      <button class="btn" type="button" data-unduh-csv data-untuk="t-wakil"><?= icon('berkas', 18) ?>Unduh CSV</button>
      <button class="btn" type="button" data-cetak data-untuk="t-wakil"><?= icon('berkas', 18) ?>Cetak</button>
    </div>
    <table class="rt" id="t-wakil" data-tabel data-per="10">
      <thead>
        <tr><th data-urut>Nama</th><th data-urut="angka">Dapil</th><th data-urut>Komisi</th><th data-urut>Fraksi</th><th data-urut>Status</th><th data-abaikan>Aksi</th></tr>
      </thead>
      <tbody>
<?php foreach ($daftar as $w):
    $isi = ['id' => (int) $w['id'], 'nama' => $w['nama'], 'dapil' => (string) $w['dapil'], 'komisi' => $w['komisi'], 'fraksi' => $w['fraksi'], 'jabatan' => $w['jabatan'],
        'periode_mulai' => (string) $w['periode_mulai'], 'periode_akhir' => (string) $w['periode_akhir'], 'kontak_kantor' => $w['kontak_kantor'], 'simulasi' => (int) $w['simulasi'], 'reses' => $w['reses']]; ?>
        <tr<?= (int) $w['aktif'] ? '' : ' class="nonaktif"' ?>>
          <td data-l="Nama"><?= e($w['nama']) ?></td><td data-l="Dapil"><?= (int) $w['dapil'] ?></td><td data-l="Komisi"><?= e($w['komisi']) ?></td><td data-l="Fraksi"><?= e($w['fraksi']) ?></td>
          <td data-l="Status"><span class="b <?= (int) $w['aktif'] ? 'ok' : 'wn' ?>"><?= (int) $w['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td data-l="Aksi"><a href="#form-wakil" data-ubah data-form="#form-wakil" data-judul-ubah="<?= e($w['nama']) ?>" data-isi='<?= json_aman($isi) ?>'>Ubah</a> · <?php if ((int) $w['aktif']): ?><a href="#" data-aksi="nonaktif" data-id="<?= (int) $w['id'] ?>" data-konfirm="Nonaktifkan? Data lama tetap tersimpan sebagai rujukan.">Nonaktifkan</a><?php else: ?><a href="#" data-aksi="aktif" data-id="<?= (int) $w['id'] ?>" data-konfirm="Aktifkan kembali?">Aktifkan</a><?php endif; ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="g2" style="grid-template-columns:1.2fr 1fr;align-items:start">
    <form class="card" id="form-wakil" method="post" action="<?= url('operator/wakil.php') ?>" enctype="multipart/form-data">
      <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="">
      <h2 data-judul>Tambah / ubah wakil</h2>
      <label for="nm" style="margin-top:0">Nama</label>
      <input id="nm" name="nama" class="in" required>
      <p data-saat-ubah hidden style="margin:0 0 8px;font-size:14px;color:var(--teks-2)">Pilih berkas foto baru di bawah untuk mengganti foto; kosongkan bila tidak diubah.</p>
      <label for="ft">Foto wakil</label>
      <div class="lamp" data-lampiran data-maks="1" data-mb="10" data-sisi="900">
        <input id="ft" class="lamp-in" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
        <label for="ft" class="lamp-zona"><?= icon('gambar', 28) ?><span>Pilih atau seret foto<small>Wajah menghadap depan, rasio 3:4 disarankan · JPG, PNG, WebP · ukuran besar dikecilkan otomatis</small></span></label>
        <p class="lamp-galat" role="alert" hidden></p>
        <ul class="lamp-daftar" aria-live="polite"></ul>
        <p class="lamp-hit">0 dari 1 gambar dipilih</p>
      </div>
      <p style="margin:6px 0 0;font-size:14px;color:var(--teks-2)">Foto resmi saja, supaya warga mengenali wakilnya. Tampil besar di profil.</p>
      <div class="g2" style="gap:12px">
        <div>
          <label for="dp">Dapil</label>
          <select id="dp" name="dapil" class="in"><?= opsi_dapil() ?></select>
        </div>
        <div>
          <label for="km">Komisi</label>
          <select id="km" name="komisi" class="in"><?= opsi_komisi() ?></select>
        </div>
      </div>
      <label for="fr">Fraksi</label>
      <input id="fr" name="fraksi" class="in">
      <label for="jb">Jabatan</label>
      <input id="jb" name="jabatan" class="in">
      <div class="g2" style="gap:12px">
        <div><label for="pm">Periode mulai (tahun)</label><input id="pm" name="periode_mulai" class="in" inputmode="numeric" maxlength="4"></div>
        <div><label for="pa">Periode akhir (tahun)</label><input id="pa" name="periode_akhir" class="in" inputmode="numeric" maxlength="4"></div>
      </div>
      <label for="kt">Kontak kantor resmi</label>
      <input id="kt" name="kontak_kantor" class="in">
      <fieldset style="border:0;margin:20px 0 0;padding:0">
        <legend style="font-weight:800;font-size:18px;color:var(--tinta);padding:0">Jadwal reses</legend>
        <p style="margin:4px 0 0;font-size:14px;color:var(--teks-2)">Satu baris per jadwal; yang sudah lewat otomatis tidak ditampilkan kepada warga. Kosongkan bila belum ada.</p>
        <div id="reses-daftar">
          <div class="rs-baris">
            <div><label for="rm1">Mulai</label><input id="rm1" name="reses_mulai[]" type="date" class="in"></div>
            <div><label for="rs1">Selesai</label><input id="rs1" name="reses_selesai[]" type="date" class="in"></div>
            <div><label for="rl1">Lokasi / desa dan catatan</label><input id="rl1" name="reses_lokasi[]" class="in" maxlength="255"></div>
            <button class="btn" type="button" data-hapus-reses aria-label="Hapus jadwal ini"><?= icon('tutup', 18) ?></button>
          </div>
        </div>
        <button class="btn" type="button" id="reses-tambah" style="margin-top:12px"><?= icon('tambah', 18) ?>Tambah jadwal reses</button>
      </fieldset>
      <?php if (situs('simulasi') !== '0'): ?><label class="ck"><input type="checkbox" name="simulasi" value="1">Tandai sebagai data simulasi</label><?php endif; ?>
      <button class="btn p" type="submit" style="width:100%;margin-top:16px">Simpan dan catat riwayat</button>
      <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal ubah</button>
      <p style="margin:8px 0 0;font-size:14px;color:var(--teks-2)">Alamat rumah dan nomor pribadi tidak disimpan.</p>
    </form>
    <div class="card">
      <h2>Riwayat perubahan</h2>
      <?= riwayat_blok($riwayat, 3, 'wakil') ?>
      <p style="margin:0;font-size:14px;color:var(--teks-2)">Wakil tidak dihapus permanen; dinonaktifkan agar tiket lama tetap punya rujukan.</p>
    </div>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

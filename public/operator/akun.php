<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    $sukses = 'Perubahan disimpan dan dicatat di riwayat.';
    $sandi = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($aksi === 'tambah') {
        $sandi2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
        $galat = akun_tambah(['username' => post_teks('username'), 'peran' => post_teks('peran'), 'password' => $sandi, 'password2' => $sandi2, 'wajib_ganti' => post_teks('wajib_ganti')], $petugas['username']);
    } elseif ($aksi === 'atur-sandi') {
        $galat = akun_atur_ulang_sandi(post_teks('username'), $sandi, $sandi, $petugas['username']);
    } elseif ($aksi === 'nonaktif' || $aksi === 'aktif') {
        $galat = akun_ubah_aktif((int) post_teks('id'), $aksi === 'aktif', $petugas);
    } else {
        $galat = 'Aksi tidak dikenal.';
    }
    flash($galat ? 'galat' : 'ok', $galat ?? $sukses);
    alihkan('operator/akun.php');
}

$daftar_akun = akun_semua();
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Akun Petugas',
    'nav'   => 'op-akun',
    'css'   => ['components/table', 'components/aksi', 'components/lampiran', 'components/tabel'],
    'js'    => ['cari', 'tabel', 'aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">MEJA OPERATOR · KELOLA AKUN PETUGAS</p>
  <h1>Akun petugas</h1>
  <?= $pesan_flash ?>
  <?= form_aksi() ?>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Operator mengelola tiket dan data; Pimpinan/BK hanya membaca dan menjalankan audit. Akun yang tidak dipakai dinonaktifkan, tidak dihapus, supaya riwayat tetap menunjuk orangnya.</p>
  <div class="g2" style="grid-template-columns:1.3fr 1fr;align-items:start">
    <div class="card">
      <h2>Daftar akun</h2>
      <div class="tabel-bar">
        <div><label for="cari-t-akun">Cari</label><input id="cari-t-akun" type="search" class="in" data-cari data-untuk="t-akun" placeholder="nama pengguna" autocomplete="off"></div>
        <div><label for="af">Peran</label><select id="af" class="in" data-filter="Peran" data-untuk="t-akun"><option value="">Semua</option><option>Operator</option><option>Pimpinan/BK</option></select></div>
        <div><label for="as">Status</label><select id="as" class="in" data-filter="Status" data-untuk="t-akun"><option value="">Semua</option><option>Aktif</option><option>Nonaktif</option></select></div>
      </div>
      <table class="rt" id="t-akun" data-tabel data-per="10">
        <thead><tr><th data-urut>Nama pengguna</th><th data-urut>Peran</th><th data-urut>Status</th><th>Terakhir masuk</th><th data-abaikan>Aksi</th></tr></thead>
        <tbody>
<?php foreach ($daftar_akun as $a): $sendiri = (int) $a['id'] === (int) $petugas['id']; ?>
          <tr<?= (int) $a['aktif'] ? '' : ' class="nonaktif"' ?>><td data-l="Nama pengguna" class="mo"><?= e($a['username']) ?></td><td data-l="Peran"><?= $a['peran'] === 'operator' ? 'Operator' : 'Pimpinan/BK' ?></td><td data-l="Status"><span class="b <?= (int) $a['aktif'] ? 'ok' : 'wn' ?>"><?= (int) $a['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td><td data-l="Terakhir masuk"><?= $a['terakhir_masuk'] ? e(waktu_tampil((string) $a['terakhir_masuk'])) : '-' ?></td><td data-l="Aksi"><?php if ($sendiri): ?><a href="<?= url('ganti-sandi.php') ?>">Ganti sandi saya</a><?php else: ?><a href="#form-sandi" data-ubah data-form="#form-sandi" data-judul-ubah="<?= e($a['username']) ?>" data-isi='<?= json_aman(['username' => $a['username']]) ?>'>Atur ulang sandi</a><?php endif; ?> · <?php if ($sendiri): ?><span class="tag">akun Anda</span><?php elseif ((int) $a['aktif']): ?><a href="#" data-aksi="nonaktif" data-id="<?= (int) $a['id'] ?>" data-konfirm="Nonaktifkan akun <?= e($a['username']) ?>? Ia tidak bisa masuk lagi, riwayatnya tetap tercatat.">Nonaktifkan</a><?php else: ?><a href="#" data-aksi="aktif" data-id="<?= (int) $a['id'] ?>" data-konfirm="Aktifkan kembali akun <?= e($a['username']) ?>?">Aktifkan</a><?php endif; ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table>
      <p style="margin:12px 0 0;font-size:14px;color:var(--teks-2)">Aturan: akun sendiri dan Operator aktif terakhir tidak bisa dinonaktifkan. Percobaan masuk gagal dibatasi.</p>
    </div>
    <aside style="display:grid;gap:20px">
      <form class="card" id="form-akun" method="post" action="<?= url('operator/akun.php') ?>" autocomplete="off">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="tambah">
        <h2>Tambah akun</h2>
        <label for="au" style="margin-top:0">Nama pengguna</label>
        <input id="au" name="username" class="in mo" required pattern="[a-z0-9_.\-]{3,32}" autocomplete="off">
        <p class="tag" style="margin:6px 0 0">3-32 karakter: huruf kecil, angka, titik, garis, garis bawah.</p>
        <label for="ar">Peran</label>
        <select id="ar" name="peran" class="in"><option value="operator">Operator</option><option value="pimpinan">Pimpinan/BK (hanya baca)</option></select>
        <label for="ap">Kata sandi sementara</label>
        <input id="ap" name="password" type="password" class="in" minlength="10" required autocomplete="new-password" data-kekuatan>
        <span id="kekuatan" class="kuat" aria-live="polite"></span>
        <label for="ap2">Ulangi kata sandi</label>
        <input id="ap2" name="password2" type="password" class="in" required autocomplete="new-password" data-ulang-sandi>
        <label class="ck"><input type="checkbox" name="wajib_ganti" value="1" checked="">Wajib ganti sandi saat masuk pertama</label>
        <button class="btn p" type="submit" style="width:100%;margin-top:16px"><?= icon('tambah') ?>Buat akun</button>
      </form>
      <form class="card" id="form-sandi" method="post" action="<?= url('operator/akun.php') ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="atur-sandi">
        <h2 data-judul>Ganti kata sandi</h2>
        <p class="tag" style="margin:0 0 4px">Pilih "Ganti sandi" pada baris akun di daftar.</p>
        <label for="gu" style="margin-top:8px">Akun</label>
        <input id="gu" name="username" class="in mo" readonly required>
        <label for="gp">Kata sandi baru</label>
        <input id="gp" name="password" type="password" class="in" minlength="10" required autocomplete="new-password">
        <button class="btn p" type="submit" style="width:100%;margin-top:16px">Simpan kata sandi</button>
        <button class="btn" type="button" data-batal data-saat-ubah hidden style="margin-top:8px;width:100%">Batal</button>
      </form>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    if (post_teks('aksi') === 'simpan') {
        $galat = balasan_simpan((int) post_teks('id'), post_teks('judul'), post_teks('isi'), post_centang('aktif'));
        flash($galat ? 'galat' : 'ok', $galat ?? 'Templat disimpan.');
    } else {
        flash('galat', 'Aksi tidak dikenal.');
    }
    alihkan('operator/balasan.php');
}

$daftar = balasan_daftar(false);
$pesan_flash = tampil_flash();
$page = ['title' => 'Balasan Siap Pakai', 'nav' => 'op-balasan', 'css' => ['components/table']];
require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">MEJA OPERATOR › BALASAN SIAP PAKAI</p>
  <h1>Balasan siap pakai</h1>
  <p style="margin:0 0 16px;color:var(--teks-2)">Templat ini muncul sebagai pilihan di halaman tiket. Memilihnya hanya mengisi kotak balasan; Anda tetap menyuntingnya sebelum mengirim.</p>
  <?= $pesan_flash ?>
  <form class="card" method="post" action="<?= url('operator/balasan.php') ?>" style="margin-bottom:20px">
    <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="0">
    <h2>Templat baru</h2>
    <label for="nj" style="margin-top:0">Judul</label><input id="nj" name="judul" class="in" required maxlength="80">
    <label for="ni">Isi</label><textarea id="ni" name="isi" class="in" rows="3" required maxlength="1000"></textarea>
    <label class="ck"><input type="checkbox" name="aktif" value="1" checked>Aktif</label>
    <button class="btn p" type="submit" style="margin-top:12px">Tambah templat</button>
  </form>
<?php foreach ($daftar as $b): ?>
  <form class="card" method="post" action="<?= url('operator/balasan.php') ?>" style="margin-bottom:16px">
    <?= kolom_csrf() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
    <label for="j<?= (int) $b['id'] ?>" style="margin-top:0">Judul</label><input id="j<?= (int) $b['id'] ?>" name="judul" class="in" required maxlength="80" value="<?= e($b['judul']) ?>">
    <label for="i<?= (int) $b['id'] ?>">Isi</label><textarea id="i<?= (int) $b['id'] ?>" name="isi" class="in" rows="3" required maxlength="1000"><?= e($b['isi']) ?></textarea>
    <label class="ck"><input type="checkbox" name="aktif" value="1"<?= (int) $b['aktif'] === 1 ? ' checked' : '' ?>>Aktif</label>
    <button class="btn" type="submit" style="margin-top:12px">Simpan perubahan</button>
  </form>
<?php endforeach; ?>
</main>
<?php require INC . '/layout/foot.php'; ?>

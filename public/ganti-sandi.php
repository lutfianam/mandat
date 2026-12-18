<?php
require __DIR__ . '/../includes/bootstrap.php';
sesi_mulai('petugas');
$pengguna = wajib_masuk((string) ($_SESSION['pengguna']['peran'] ?? 'operator'));

$galat = '';
if (adalah_post()) {
    periksa_csrf();
    $galat = ganti_sandi_sendiri($pengguna, (string) ($_POST['lama'] ?? ''), (string) ($_POST['baru'] ?? ''), (string) ($_POST['ulang'] ?? '')) ?? '';
    if ($galat === '') {
        flash('ok', 'Kata sandi berhasil diganti.');
        alihkan(beranda_peran($pengguna['peran']));
    }
}

$wajib = (int) db_nilai('SELECT wajib_ganti FROM pengguna WHERE id = ?', [(int) $pengguna['id']]) === 1;
$page = ['title' => 'Ganti Kata Sandi', 'nav' => 'ganti-sandi', 'css' => ['components/table'], 'js' => ['aksi']];
require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:560px">
<p class="tag">AKUN PETUGAS</p>
<h1>Ganti kata sandi</h1>
<p style="margin:0 0 20px;color:var(--teks-2);font-size:17px"><?= $wajib ? 'Kata sandi Anda baru diatur ulang oleh Operator; ganti dulu sebelum memakai meja kerja.' : 'Masukkan kata sandi saat ini, lalu pilih yang baru. Setelah berhasil, Anda tidak diminta menggantinya lagi.' ?></p>
<form class="card" method="post" action="<?= url('ganti-sandi.php') ?>">
<?= kolom_csrf() ?>
<?php if ($galat !== ''): ?><p role="alert" class="b er" style="display:block;margin:0 0 4px"><?= e($galat) ?></p><?php endif; ?>
<label for="lama" style="margin-top:0">Kata sandi saat ini</label>
<input id="lama" name="lama" class="in" type="password" autocomplete="current-password" required maxlength="1024">
<label for="baru">Kata sandi baru (minimal 10 karakter)</label>
<input id="baru" name="baru" class="in" type="password" autocomplete="new-password" minlength="10" maxlength="128" required data-kekuatan>
<p id="kekuatan" class="kuat" aria-live="polite"></p>
<label for="ulang">Ulangi kata sandi baru</label>
<input id="ulang" name="ulang" class="in" type="password" autocomplete="new-password" required data-ulang-sandi>
<button class="btn p" type="submit" style="width:100%;margin-top:20px;min-height:52px">Simpan kata sandi</button>
</form>
</main>
<?php require INC . '/layout/foot.php'; ?>

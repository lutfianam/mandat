<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
sesi_mulai('petugas');

if (!empty($_SESSION['pengguna']['peran']) && !adalah_post()) {
    alihkan(beranda_peran((string) $_SESSION['pengguna']['peran']));
}

$galat = '';
if (adalah_post()) {
    periksa_csrf();
    $galat = login_coba(post_teks('username'), (string) ($_POST['password'] ?? '')) ?? '';
    if ($galat === '') {
        $lanjut = (string) ($_GET['lanjut'] ?? '');
        $peran = (string) $_SESSION['pengguna']['peran'];
        $boleh = jalur_aman($lanjut) && str_starts_with($lanjut, $peran === 'pimpinan' ? 'pimpinan/' : 'operator/');
        alihkan($boleh ? $lanjut : beranda_peran($peran));
    }
}

$page = [
    'title' => 'Masuk',
    'nav'   => '',
    'css'   => ['components/table'],
];

$tampil_juri = situs('tampil_juri') === '1';
require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:<?= $tampil_juri ? '960' : '560' ?>px">
<p class="tag">MASUK PETUGAS</p>
<h1>Masuk</h1>
<p style="margin:0 0 24px;color:var(--teks-2);font-size:17px">Untuk Operator <?= e(situs('sekretariat')) ?> dan Pimpinan/BK. Warga tidak perlu akun.</p>
<div class="g2" style="align-items:start<?= $tampil_juri ? '' : ';grid-template-columns:1fr' ?>">
<form class="card" method="post" action="<?= url('login.php') . (isset($_GET['lanjut']) && is_string($_GET['lanjut']) && jalur_aman($_GET['lanjut']) ? '?lanjut=' . rawurlencode($_GET['lanjut']) : '') ?>">
<?= kolom_csrf() ?>
<?php if ($galat !== ''): ?><p id="galat" role="alert" class="b er" style="display:block;margin:0 0 4px"><?= e($galat) ?></p><?php endif; ?>
<label for="u" style="margin-top:0">Nama pengguna</label>
<input id="u" name="username" class="in" autocomplete="username" required maxlength="32" value="<?= e(post_teks('username')) ?>">
<label for="pw">Kata sandi</label>
<input id="pw" name="password" class="in" type="password" autocomplete="current-password" required maxlength="1024">
<button class="btn p" type="submit" style="width:100%;margin-top:20px;min-height:52px"><?= icon('masuk') ?>Masuk</button>
<p class="tag" style="margin:12px 0 0">Percobaan gagal dibatasi. Sesi berakhir setelah 30 menit tanpa aktivitas.</p>
</form>
<?php if ($tampil_juri): ?>
<aside class="card">
<h2>Akun uji untuk juri</h2>
<p style="margin:0 0 12px;color:var(--teks-2)">Semua data di situs ini fiktif dan berlabel [Simulasi]. Akun ini hanya untuk percobaan juri. Masuk dengan akun berikut untuk mencoba tiap peran.</p>
<table class="rt">
<thead><tr><th>Peran</th><th>Nama pengguna</th><th>Kata sandi</th></tr></thead>
<tbody>
<tr><td data-l="Peran">Operator</td><td data-l="Nama pengguna" class="mo"><?= e(situs('uji_operator_user') ?: '-') ?></td><td data-l="Kata sandi" class="mo"><?= e(situs('uji_operator_sandi') ?: '-') ?></td></tr>
<tr><td data-l="Peran">Pimpinan/BK</td><td data-l="Nama pengguna" class="mo"><?= e(situs('uji_pimpinan_user') ?: '-') ?></td><td data-l="Kata sandi" class="mo"><?= e(situs('uji_pimpinan_sandi') ?: '-') ?></td></tr>
</tbody>
</table>
<p style="margin:12px 0 0;font-size:14px;color:var(--teks-2)">Pimpinan hanya dapat membaca dan menjalankan audit; tidak dapat mengubah tiket.</p>
</aside>
<?php endif; ?>
</div>
</main>
<?php require INC . '/layout/foot.php'; ?>

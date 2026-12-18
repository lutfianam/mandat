<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
sesi_mulai('petugas');
$peran = (string) ($_SESSION['pengguna']['peran'] ?? '');
if (!in_array($peran, ['operator', 'pimpinan'], true)) {
    penanda_petugas(false);
    alihkan('login.php');
}
alihkan(beranda_peran($peran));

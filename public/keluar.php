<?php
require __DIR__ . '/../includes/bootstrap.php';

if (!adalah_post()) {
    alihkan('login.php');
}
sesi_mulai('petugas');
periksa_csrf();
login_keluar();
alihkan('login.php');

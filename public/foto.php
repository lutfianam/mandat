<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
$id = isset($_GET['id']) && is_string($_GET['id']) && preg_match('/^[0-9]{1,9}$/', $_GET['id']) ? (int) $_GET['id'] : 0;
$w = $id > 0 ? db_satu('SELECT foto FROM anggota WHERE id = ? AND aktif = 1 AND foto IS NOT NULL', [$id]) : null;
$jalur = $w ? foto_jalur((string) $w['foto']) : '';
if (!$w || !is_file($jalur)) {
    tampilkan_galat(404);
}
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');
header('Content-Length: ' . filesize($jalur));
readfile($jalur);

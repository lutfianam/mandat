<?php
require __DIR__ . '/../includes/bootstrap.php';
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="anchors.json"');
echo json_aman(['rumus' => 'hash_akhir = SHA-256(hash_akhir_hari_sebelumnya | hash langkah hari itu berurutan, dipisah "|"); hari pertama memakai 64 karakter 0', 'segel' => segel_semua()]);

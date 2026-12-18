<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
function json_keluar(int $kode, array $data): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_aman($data);
    exit;
}
if (laju_terlampaui('verifikasi', ip_klien(), 30, 300)) {
    json_keluar(429, ['galat' => 'Terlalu banyak permintaan. Tunggu beberapa menit.']);
}
laju_catat('verifikasi', ip_klien());
laju_bersihkan();
$resi = strtoupper(trim((string) ($_GET['resi'] ?? '')));
$data = preg_match('/^[A-Z]{2,5}-[A-Z0-9]{8}$/', $resi) ? rantai_untuk_verifikasi($resi) : null;
if (!$data) {
    json_keluar(404, ['galat' => 'Resi tidak ditemukan.']);
}
json_keluar(200, $data);

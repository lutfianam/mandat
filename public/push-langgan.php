<?php
require __DIR__ . '/../includes/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    tampilkan_galat(405);
}
sesi_mulai('warga');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function push_balas(int $kode, array $isi): never
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

periksa_csrf();
$t = lacak_tiket();
if (!$t) {
    push_balas(401, ['ok' => false, 'pesan' => 'Sesi pelacakan berakhir. Masukkan resi dan PIN lagi.']);
}
if (!push_aktif()) {
    push_balas(403, ['ok' => false, 'pesan' => 'Notifikasi sedang dinonaktifkan oleh Sekretariat.']);
}
if (laju_terlampaui('push', (string) $t['resi'], 20, 3600)) {
    push_balas(429, ['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
}
laju_catat('push', (string) $t['resi']);
$endpoint = post_teks('endpoint');
if (post_teks('aksi') === 'batal') {
    push_hapus((int) $t['id'], $endpoint);
    push_balas(200, ['ok' => true]);
}
$galat = push_simpan((int) $t['id'], $endpoint);
push_balas($galat ? 422 : 200, ['ok' => $galat === null, 'pesan' => $galat ?? 'Notifikasi diaktifkan.']);

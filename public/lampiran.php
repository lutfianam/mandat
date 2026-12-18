<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();

$id = isset($_GET['id']) && is_string($_GET['id']) && preg_match('/^[0-9]{1,9}$/', $_GET['id']) ? (int) $_GET['id'] : 0;
$l = $id > 0 ? db_satu('SELECT id, tiket_id, nama_asli, nama_simpan, mime, dibuang_pada FROM lampiran WHERE id = ?', [$id]) : null;

$boleh = false;
if ($l) {
    if (!empty($_COOKIE['mandat_p'])) {
        sesi_mulai('petugas');
        $s = $_SESSION['pengguna'] ?? null;
        if (is_array($s) && ($s['peran'] ?? '') === 'operator' && time() - (int) ($s['aktif_terakhir'] ?? 0) <= SESI_DIAM_MAKS) {
            $u = db_satu('SELECT aktif, peran FROM pengguna WHERE id = ?', [(int) $s['id']]);
            $boleh = $u && (int) $u['aktif'] === 1 && $u['peran'] === 'operator';
        }
    }
    if (!$boleh) {
        $boleh = lacak_tiket_id() === (int) $l['tiket_id'];
    }
}
if (!$l || !$boleh) {
    tampilkan_galat(404);
}
if ($l['dibuang_pada'] !== null) {
    tampilkan_galat(410);
}
$jalur = lampiran_jalur((string) $l['nama_simpan'], (string) $l['mime']);
if (!is_file($jalur)) {
    tampilkan_galat(404);
}
while (ob_get_level() > 0) {
    ob_end_clean();
}
$nama = lampiran_nama_aman((string) $l['nama_asli']);
$ascii = preg_replace('/[^A-Za-z0-9._\-]+/', '_', $nama) ?? 'gambar';
header('Content-Type: ' . $l['mime']);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nama));
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Content-Length: ' . filesize($jalur));
readfile($jalur);

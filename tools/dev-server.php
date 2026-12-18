<?php
declare(strict_types=1);
require __DIR__ . '/uji-bantu.php';
$dbfile = uji_pasang('dev');
define('MANDAT_UJI', true);
define('DB_DSN', 'sqlite:' . $dbfile);
define('APP_ENV', 'local'); define('BASE_URL', ''); define('CHAIN_KEY', 'kunci-uji'); define('APP_KEY', 'kunci-app-uji'); define('PROXY_TEPERCAYA', false);
ob_start();
require dirname(__DIR__) . '/includes/bootstrap.php';
require INC . '/demo.php';
ob_end_clean();
$pdo = db(); $c = data_contoh();
foreach (['jenis_wilayah', 'jdih_url', 'kabupaten', 'lembaga', 'sekretariat', 'zona_waktu', 'tz_iana', 'awalan_resi', 'sla_hari'] as $k) {
    $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)')->execute([$k, $c['situs'][$k]]);
}
$pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)')->execute(['simulasi', '1']);
foreach ($c['dapil'] as $d) {
    $pdo->prepare('INSERT INTO dapil (nomor, nama, kursi) VALUES (?, ?, ?)')->execute([$d['nomor'], $d['nama'], $d['kursi'] ?? null]);
    $id = (int) $pdo->lastInsertId();
    foreach ($d['kecamatan'] as $kec) { $pdo->prepare('INSERT INTO kecamatan (nama, dapil_id) VALUES (?, ?)')->execute([$kec, $id]); }
}
foreach ($c['komisi'] as $k) { $pdo->prepare('INSERT INTO komisi (kode, nama, bidang) VALUES (?, ?, ?)')->execute([$k['kode'], $k['nama'], $k['bidang']]); }
foreach ($c['kategori'] as $k) { $pdo->prepare('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)')->execute([$k['nama'], $k['komisi']]); }
$pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)')->execute(['push_aktif', '1']);
situs_segarkan(); wilayah(true); balasan_isi_awal(); demo_isi('dev');
$port = (int) ($argv[1] ?? 8099);
echo "Operator: " . situs('uji_operator_user') . ' / ' . situs('uji_operator_sandi') . "\nPimpinan: " . situs('uji_pimpinan_user') . ' / ' . situs('uji_pimpinan_sandi') . "\nWarga: " . situs('uji_warga_resi') . ' / ' . situs('uji_warga_pin') . "\nhttp://127.0.0.1:$port/\n";
putenv('MANDAT_DB=' . $dbfile);
passthru(escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg(dirname(__DIR__) . '/public') . ' ' . escapeshellarg(__DIR__ . '/uji-router.php'));

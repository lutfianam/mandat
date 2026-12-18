<?php
declare(strict_types=1);
require __DIR__ . '/uji-bantu.php';
$dbfile = uji_pasang('demo');
define('MANDAT_UJI', true);
define('DB_DSN', 'sqlite:' . $dbfile);
define('APP_ENV', 'local'); define('BASE_URL', ''); define('CHAIN_KEY', 'kunci-uji'); define('APP_KEY', 'kunci-app-uji'); define('PROXY_TEPERCAYA', false);
ob_start();
require dirname(__DIR__) . '/includes/bootstrap.php';
require INC . '/demo.php';
ob_end_clean();

$pdo = db();
$c = data_contoh();
foreach (['jenis_wilayah', 'jdih_url', 'kabupaten', 'lembaga', 'sekretariat', 'zona_waktu', 'tz_iana', 'awalan_resi', 'sla_hari'] as $k) {
    $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)')->execute([$k, $c['situs'][$k]]);
}
$pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)')->execute(['simulasi', '1']);
foreach ($c['dapil'] as $d) {
    $pdo->prepare('INSERT INTO dapil (nomor, nama, kursi) VALUES (?, ?, ?)')->execute([$d['nomor'], $d['nama'], $d['kursi'] ?? null]);
    $id = (int) $pdo->lastInsertId();
    foreach ($d['kecamatan'] as $kec) {
        $pdo->prepare('INSERT INTO kecamatan (nama, dapil_id) VALUES (?, ?)')->execute([$kec, $id]);
    }
}
foreach ($c['komisi'] as $k) { $pdo->prepare('INSERT INTO komisi (kode, nama, bidang) VALUES (?, ?, ?)')->execute([$k['kode'], $k['nama'], $k['bidang']]); }
foreach ($c['kategori'] as $k) { $pdo->prepare('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)')->execute([$k['nama'], $k['komisi']]); }
situs_segarkan(); wilayah(true);

echo "Data demo\n";
$t0 = microtime(true);
$akun = demo_isi('uji');
echo sprintf("  (selesai dalam %.1f detik)\n", microtime(true) - $t0);

$n_tiket = (int) db_nilai('SELECT COUNT(*) FROM tiket');
cek('26 tiket dibuat', $n_tiket === 26);
cek('9 wakil, 1 nonaktif atau lebih sesuai data contoh', (int) db_nilai('SELECT COUNT(*) FROM anggota') === count($c['anggota']));
cek('semua wakil punya foto di disk', (int) db_nilai('SELECT COUNT(*) FROM anggota WHERE foto IS NULL') === 0);
$semua = rantai_periksa_semua();
cek('rantai semua tiket demo sah', $semua['utuh'] && $semua['tiket'] === $n_tiket);
cek('ada lampiran dan pesan', (int) db_nilai('SELECT COUNT(*) FROM lampiran') > 0 && (int) db_nilai('SELECT COUNT(*) FROM pesan') > 0);
cek('ada pesan pelapor belum dibaca (lencana Operator)', (int) db_nilai("SELECT COUNT(*) FROM pesan WHERE pengirim = 'pelapor' AND dibaca = 0") > 0);
cek('ada tiket Selesai dan tiket terlambat', (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status = 'Selesai'") > 0 && count(tiket_tertunda(1)) > 0);
cek('ada tiket tayang dan ditahan', (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE moderasi = 'tayang'") > 0 && (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE moderasi = 'ditahan'") > 0);
cek('tiket tidak-tampil tidak pernah tayang', (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE tampil_publik = 0 AND moderasi = 'tayang'") === 0);
cek('peringatan dini menyala', peringatan_dini() !== null);

$lap = laporan_hitung('1970-01-01 00:00:00', '2999-01-01 00:00:00')['total'];
cek('laporan: total tiket = COUNT(*)', $lap['tiket'] === $n_tiket);
cek('laporan: selesai = COUNT status Selesai', $lap['selesai'] === (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status = 'Selesai'"));
cek('laporan: lewat SLA = hitungan manual', $lap['lewat'] === (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status <> 'Selesai' AND batas_sla < ?", [waktu_sekarang()]));
cek('aspirasi publik hanya yang tayang', count(aspirasi_publik()) === (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE moderasi = 'tayang' AND tampil_publik = 1"));
cek('akun juri disimpan di pengaturan', situs('uji_operator_user') === 'juri-operator' && situs('uji_operator_sandi') === '@mandatrakyat' && situs('uji_pimpinan_sandi') === '@rakyatkecil' && situs('uji_warga_resi') !== '');

$resi = situs('uji_warga_resi'); $pin = situs('uji_warga_pin');
$t = db_satu('SELECT id, pin_hash FROM tiket WHERE resi = ?', [$resi]);
cek('PIN uji cocok dengan hash tiket uji', $t && password_verify($pin, $t['pin_hash']));

segel_buat_tertunda();
$sp = segel_periksa();
cek('segel harian dibuat dan sah', $sp['diperiksa'] > 0 && $sp['utuh']);

$id_log = (int) db_nilai('SELECT id FROM log_rantai ORDER BY id LIMIT 1 OFFSET 10');
db_jalankan("UPDATE log_rantai SET ringkasan = 'diubah diam-diam' WHERE id = ?", [$id_log]);
cek('mengubah satu baris log membuat rantai terputus', !rantai_periksa_semua()['utuh']);

foreach (glob(ROOT . '/storage/uploads/*') ?: [] as $f) { if (is_file($f)) { @unlink($f); } }
foreach (glob(ROOT . '/storage/uploads/wakil/*') ?: [] as $f) { if (is_file($f)) { @unlink($f); } }
uji_selesai();

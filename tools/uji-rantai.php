<?php
declare(strict_types=1);
require __DIR__ . '/uji-bantu.php';
$dbfile = uji_pasang('rantai');
define('DB_DSN', 'sqlite:' . $dbfile);
define('APP_ENV', 'local'); define('BASE_URL', ''); define('CHAIN_KEY', 'kunci-uji'); define('APP_KEY', 'kunci-app-uji'); define('PROXY_TEPERCAYA', false);
define('ROOT', dirname(__DIR__)); define('INC', ROOT . '/includes');
require INC . '/icons.php'; require INC . '/keamanan.php'; require INC . '/db.php'; require INC . '/pengaturan.php'; require INC . '/tiket.php'; require INC . '/rantai.php';
function terpasang(): bool { return true; }
function e(?string $s): string { return htmlspecialchars((string) $s); }
function url(string $p = ''): string { return '/' . $p; }
db(db_sambung());

function rusak_lalu_pulih(PDO $pdo, callable $rusak, callable $periksa)
{
    $pdo->beginTransaction();
    try {
        $rusak($pdo);
        return $periksa();
    } finally {
        $pdo->rollBack();
    }
}
function hitung_ulang_rantai(PDO $pdo, int $tiket_id): void
{
    $sebelum = HASH_AWAL;
    foreach (rantai_langkah($tiket_id) as $l) {
        $h = rantai_hash($sebelum, $l['aksi'], $l['pelaku'], $l['dibuat_pada'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest']);
        $pdo->prepare('UPDATE log_rantai SET hash_sebelumnya=?, hash=? WHERE id=?')->execute([$sebelum, $h, $l['id']]);
        $sebelum = $h;
    }
}
function kode_masalah(array $hasil): array { return array_column($hasil['masalah'], 'kode'); }

echo "Rumus hash\n";
$konten_vektor = rantai_digest_konten('MND-AAAAAAAA', 'Jalan rusak', 'Isi aspirasi uji yang cukup panjang.');
$v = rantai_hash(HASH_AWAL, 'Tiket dibuat', 'Sistem', '2026-12-01 08:14:22', 'Tiket diterima. Dapil 2, Komisi B.', 'Diterima', rantai_digest_catatan('Tiket diterima sistem.'), $konten_vektor);
cek('vektor tetap (dihitung langsung sha256 dari delapan bidang)', $v === hash('sha256', HASH_AWAL . '|Tiket dibuat|Sistem|2026-12-01 08:14:22|Tiket diterima. Dapil 2, Komisi B.|Diterima|' . hash('sha256', 'Tiket diterima sistem.') . '|' . $konten_vektor));
cek('digest isi = HMAC-SHA256 berkunci CHAIN_KEY (bukan SHA-256 polos), 64 heks', $konten_vektor === hash_hmac('sha256', 'konten-v1|MND-AAAAAAAA|11:Jalan rusak|36:Isi aspirasi uji yang cukup panjang.', CHAIN_KEY) && strlen($konten_vektor) === 64 && $konten_vektor !== hash('sha256', 'Jalan rusak' . "\n" . 'Isi aspirasi uji yang cukup panjang.'));
cek('digest isi terikat resi, judul, isi (satu huruf beda = digest beda)', rantai_digest_konten('MND-AAAAAAAB', 'Jalan rusak', 'Isi aspirasi uji yang cukup panjang.') !== $konten_vektor && rantai_digest_konten('MND-AAAAAAAA', 'Jalan rusaK', 'Isi aspirasi uji yang cukup panjang.') !== $konten_vektor && rantai_digest_konten('MND-AAAAAAAA', 'Jalan rusak', 'Isi aspirasi uji yang cukup panjang!') !== $konten_vektor);
cek('sambungan judul dan isi tidak ambigu (judul "ab"+isi "c" beda dari judul "a"+isi "bc")', rantai_digest_konten('R', 'ab', 'c') !== rantai_digest_konten('R', 'a', 'bc'));
cek('DIGEST_KOSONG = SHA-256 teks kosong', DIGEST_KOSONG === hash('sha256', ''));
cek('tanpa CHAIN_KEY: gagal tegas, bukan diam-diam', (function () { $kode = 'require ' . var_export(INC . '/rantai.php', true) . '; try { rantai_digest_konten("R", "j", "i"); echo "TIDAK-GAGAL"; } catch (RuntimeException $e) { echo "GAGAL-TEGAS"; }'; return trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($kode) . ' 2>&1')) === 'GAGAL-TEGAS'; })());
cek('installer mendefinisikan CHAIN_KEY SEBELUM demo_isi() (pemeriksaan urutan kode, installer butuh MySQL sehingga tidak dijalankan)', (function () { $src = (string) file_get_contents(ROOT . '/public/install/index.php'); $a = strpos($src, "define('CHAIN_KEY', \$kunci);"); $b = strpos($src, '= demo_isi('); return $a !== false && $b !== false && $a < $b; })());
cek('digest catatan kosong = SHA-256 teks kosong', rantai_digest_catatan('') === 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');
cek('status dan catatan memengaruhi hash', rantai_hash('a', 'b', 'c', 'd', 'e', 'Diterima', rantai_digest_catatan('x'), DIGEST_KOSONG) !== rantai_hash('a', 'b', 'c', 'd', 'e', 'Selesai', rantai_digest_catatan('x'), DIGEST_KOSONG)
    && rantai_hash('a', 'b', 'c', 'd', 'e', 'Diterima', rantai_digest_catatan('x'), DIGEST_KOSONG) !== rantai_hash('a', 'b', 'c', 'd', 'e', 'Diterima', rantai_digest_catatan('y'), DIGEST_KOSONG));
$node = trim((string) shell_exec('which node 2>/dev/null'));
if ($node !== '') {
    $js = "const c=require('crypto');const d=c.createHash('sha256').update('Tiket diterima sistem.','utf8').digest('hex');process.stdout.write(c.createHash('sha256').update(['" . HASH_AWAL . "','Tiket dibuat','Sistem','2026-12-01 08:14:22','Tiket diterima. Dapil 2, Komisi B.','Diterima',d,'" . $konten_vektor . "'].join('|'),'utf8').digest('hex'))";
    cek('identik dengan rumus verifikasi.js (Node, UTF-8)', trim((string) shell_exec($node . ' -e ' . escapeshellarg($js))) === $v);
    $js2 = "const c=require('crypto');const d=c.createHash('sha256').update('Catatan Café ñ 日本','utf8').digest('hex');process.stdout.write(c.createHash('sha256').update(['x','Pesan','Pelapor','2026-01-01 00:00:00','Café ñ 日本','Selesai',d,'" . DIGEST_KOSONG . "'].join('|'),'utf8').digest('hex'))";
    cek('identik untuk karakter non-ASCII (ringkasan dan catatan)', trim((string) shell_exec($node . ' -e ' . escapeshellarg($js2))) === rantai_hash('x', 'Pesan', 'Pelapor', '2026-01-01 00:00:00', 'Café ñ 日本', 'Selesai', rantai_digest_catatan('Catatan Café ñ 日本'), DIGEST_KOSONG));
} else {
    echo "  (Node tidak ada: perbandingan dengan JavaScript dilewati; uji manual di docs/KEAMANAN.md)\n";
}

echo "Tiket normal\n";
$pdo = db();
$pin_hash_uji = 'PINHASH-UJI-RAHASIA';
$judul_uji = 'JUDUL-RAHASIA-UJI';
$isi_uji = 'ISI-RAHASIA-UJI aspirasi pribadi';
$cat_verif = 'Catatan resmi uji: diteruskan ke komisi.';
$cat_opd = 'Catatan resmi uji: dialihkan ke OPD.';
$pdo->prepare("INSERT INTO tiket (resi,pin_hash,jalur,judul,isi,status,dibuat_pada,batas_sla) VALUES ('MND-AAAAAAAA',?,'aspirasi',?,?,'Diterima','2026-12-01 08:00:00','2026-12-08 08:00:00')")->execute([$pin_hash_uji, $judul_uji, $isi_uji]);
$pdo->exec("INSERT INTO tiket (resi,pin_hash,jalur,judul,isi,status,dibuat_pada,batas_sla) VALUES ('MND-BBBBBBBB','x','aspirasi','j2','i2','Diterima','2026-12-01 10:00:00','2026-12-08 10:00:00')");
$pdo->beginTransaction();
waktu_sekarang('2026-12-01 08:00:00'); rantai_tambah_status($pdo, 1, 'Tiket dibuat', 'Sistem', 'Tiket diterima. Dapil 2, Komisi B.', 'Diterima', 'Tiket diterima sistem.', rantai_digest_konten('MND-AAAAAAAA', $judul_uji, $isi_uji));
waktu_sekarang('2026-12-01 09:00:00'); rantai_tambah($pdo, 1, 'Balasan dikirim', 'Operator', 'Balasan Sekretariat kepada pelapor.');
waktu_sekarang('2026-12-01 10:00:00'); rantai_tambah_status($pdo, 2, 'Tiket dibuat', 'Sistem', 'Tiket diterima. Dapil 2, Komisi B.', 'Diterima', 'Tiket diterima sistem.', rantai_digest_konten('MND-BBBBBBBB', 'j2', 'i2'));
waktu_sekarang('2026-12-02 09:00:00'); rantai_tambah_status($pdo, 1, 'Status diubah', 'Operator', 'Status menjadi Diverifikasi Komisi.', 'Diverifikasi Komisi', $cat_verif);
$pdo->exec("UPDATE tiket SET status='Diverifikasi Komisi' WHERE id=1");
waktu_sekarang('2026-12-03 09:00:00'); rantai_tambah_status($pdo, 1, 'Status diubah', 'Operator', 'Status menjadi Dialihkan ke OPD.', 'Dialihkan ke OPD', $cat_opd);
$pdo->exec("UPDATE tiket SET status='Dialihkan ke OPD' WHERE id=1");
$pdo->commit();
waktu_sekarang('2026-12-04 01:00:00');
cek('segel dibuat untuk 3 hari (1, 2, 3 Des); hari berjalan 4 Des belum', segel_buat_tertunda() === 3);
$pdo->beginTransaction();
waktu_sekarang('2026-12-04 02:00:00'); rantai_tambah($pdo, 1, 'Moderasi', 'Operator', 'Isi ditayangkan di Dinding Transparansi.');
$pdo->commit();

$langkah1 = rantai_langkah(1);
cek('langkah non-status mewarisi status tiket saat itu', $langkah1[1]['status'] === 'Diterima' && $langkah1[4]['status'] === 'Dialihkan ke OPD' && $langkah1[1]['catatan_digest'] === rantai_digest_catatan(''));
cek('rantai utuh', rantai_periksa($langkah1)['utuh'] && count($langkah1) === 5);
cek('kecocokan tampilan utuh', rantai_cocokkan_tampilan(1)['utuh'] && rantai_cocokkan_tampilan(2)['utuh']);
$k = rantai_periksa_tiket(1);
cek('tiket normal: utuh gabungan', $k['utuh'] === true && $k['masalah'] === []);
cek('hari yang sudah lewat tersegel dan cocok, hari berjalan "belum tersegel" (bukan salah)', $k['segel']['status'] === 'sebagian' && $k['segel']['per_langkah'] === [1 => 'tersegel', 2 => 'tersegel', 3 => 'tersegel', 4 => 'tersegel', 5 => 'belum'] && $k['segel']['tidak_cocok'] === 0);
cek('tiket yang semua harinya belum tersegel: status "belum" dan tetap utuh', (function () { $s = segel_periksa_tiket([['dibuat_pada' => '2026-12-04 05:00:00', 'urutan' => 1]]); return $s['status'] === 'belum' && $s['per_langkah'][1] === 'belum'; })());
cek('segel_periksa (global) sah', segel_periksa()['utuh']);
$sem = rantai_periksa_semua();
cek('rantai_periksa_semua: utuh, 2 tiket', $sem['utuh'] && $sem['tiket'] === 2 && $sem['putus'] === [] && $sem['tidak_cocok'] === []);
cek('linimasa dari log: 3 tahap berstatus, catatan tampil setelah lolos pemeriksaan', count($k['linimasa']) === 3 && $k['linimasa'][1]['status'] === 'Diverifikasi Komisi' && $k['linimasa'][1]['catatan'] === $cat_verif && $k['linimasa'][1]['catatan_tampil'] === true && $k['linimasa'][0]['hash'] === $langkah1[0]['hash']);
cek('tiket_linimasa() meneruskan hasil pemeriksaan yang sama', tiket_linimasa(1) === $k['linimasa']);
cek('rantai_tambah di luar transaksi ditolak', (function () use ($pdo) { try { rantai_tambah($pdo, 1, 'x', 'y', 'z'); return false; } catch (LogicException $e) { return true; } })());
cek('rantai_tambah_status menolak aksi non-status', (function () use ($pdo) { $pdo->beginTransaction(); try { rantai_tambah_status($pdo, 1, 'Moderasi', 'Operator', 'z', 'Diterima', ''); return false; } catch (LogicException $e) { return true; } finally { $pdo->rollBack(); } })());
cek('rantai_tambah menolak tiket yang tidak ada', (function () use ($pdo) { $pdo->beginTransaction(); try { rantai_tambah($pdo, 999, 'x', 'y', 'z'); return false; } catch (RuntimeException $e) { return true; } finally { $pdo->rollBack(); } })());
cek('riwayat_status dan log memakai waktu yang SAMA (tanpa selisih satu detik)', (function () { foreach (rantai_riwayat(1) as $r) { $l = db_satu('SELECT dibuat_pada FROM log_rantai WHERE id = ?', [$r['log_id']]); if ($l['dibuat_pada'] !== $r['dibuat_pada']) { return false; } } return true; })());

echo "Mengubah riwayat_status langsung lewat SQL (tanpa menyentuh log)\n";
$id_riw = (int) db_nilai('SELECT id FROM riwayat_status WHERE tiket_id = 1 AND status = ?', ['Diverifikasi Komisi']);
foreach ([['status', 'Selesai', 'riwayat_status'], ['catatan', 'Catatan palsu', 'riwayat_catatan'], ['pelaku', 'Sistem', 'riwayat_pelaku'], ['dibuat_pada', '2026-12-02 09:00:01', 'riwayat_waktu']] as [$kol, $nilai, $kode]) {
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare("UPDATE riwayat_status SET $kol = ? WHERE id = ?")->execute([$nilai, $id_riw]), fn () => rantai_periksa_tiket(1));
    cek("ubah riwayat_status.$kol: terdeteksi ($kode), tidak utuh, rantai hash sendiri masih utuh", !$hasil['utuh'] && in_array($kode, kode_masalah($hasil['tampilan']), true) && $hasil['rantai']['utuh']);
    cek("ubah riwayat_status.$kol: catatan tidak ditampilkan lagi", array_unique(array_column($hasil['linimasa'], 'catatan_tampil')) === [false] && array_unique(array_column($hasil['linimasa'], 'catatan')) === ['']);
    $semua = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare("UPDATE riwayat_status SET $kol = ? WHERE id = ?")->execute([$nilai, $id_riw]), fn () => rantai_periksa_semua());
    cek("ubah riwayat_status.$kol: rantai_periksa_semua menyebut resi", !$semua['utuh'] && $semua['tidak_cocok'][0]['resi'] === 'MND-AAAAAAAA');
}
cek('setelah semua uji, data kembali utuh', rantai_periksa_tiket(1)['utuh'] && rantai_periksa_semua()['utuh']);

echo "Mengubah catatan di SETIAP langkah (termasuk yang pertama)\n";
foreach (db_semua('SELECT id, log_id FROM riwayat_status WHERE tiket_id = 1 ORDER BY id') as $r) {
    $nomor = (int) db_nilai('SELECT urutan FROM log_rantai WHERE id = ?', [$r['log_id']]);
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare('UPDATE riwayat_status SET catatan = ? WHERE id = ?')->execute(['diubah diam-diam', $r['id']]), fn () => rantai_periksa_tiket(1));
    cek("catatan di riwayat_status pada langkah $nomor diubah: terdeteksi", !$hasil['utuh'] && in_array('riwayat_catatan', kode_masalah($hasil['tampilan']), true));
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare('UPDATE log_rantai SET catatan_digest = ? WHERE id = ?')->execute([rantai_digest_catatan('diubah diam-diam'), $r['log_id']]), fn () => rantai_periksa_tiket(1));
    cek("catatan_digest di log_rantai pada langkah $nomor diubah tanpa hitung ulang: rantai putus tepat di langkah itu", !$hasil['utuh'] && $hasil['rantai']['putus_di'] === $nomor);
}
cek('catatan_digest langkah NON-status (Balasan dikirim) diubah: rantai putus di langkah 2', (function () use ($pdo) { $h = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE log_rantai SET catatan_digest = 'x' WHERE tiket_id = 1 AND urutan = 2"), fn () => rantai_periksa(rantai_langkah(1))); return !$h['utuh'] && $h['putus_di'] === 2; })());

echo "Mengubah tiket.status langsung lewat SQL\n";
foreach (['Selesai', 'Diterima', 'Dibahas rapat'] as $baru) {
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare('UPDATE tiket SET status = ? WHERE id = 1')->execute([$baru]), fn () => rantai_periksa_tiket(1));
    cek("tiket.status diubah ke $baru: terdeteksi (status_tiket)", !$hasil['utuh'] && in_array('status_tiket', kode_masalah($hasil['tampilan']), true));
}
cek('rantai_periksa_semua juga mendeteksi tiket.status yang diubah', (function () use ($pdo) { $h = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE tiket SET status = 'Selesai' WHERE id = 2"), fn () => rantai_periksa_semua()); return !$h['utuh'] && $h['tidak_cocok'][0]['resi'] === 'MND-BBBBBBBB'; })());

echo "Mengubah satu baris log_rantai tanpa menghitung ulang hash\n";
foreach ([['ringkasan', 'diubah', 2], ['status', 'Selesai', 3], ['pelaku', 'Sistem', 4], ['aksi', 'Dilanjutkan', 5], ['dibuat_pada', '2026-12-01 09:00:01', 2], ['ringkasan', 'diubah', 1]] as [$kol, $nilai, $no]) {
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare("UPDATE log_rantai SET $kol = ? WHERE tiket_id = 1 AND urutan = ?")->execute([$nilai, $no]), fn () => rantai_periksa_tiket(1));
    cek("ubah log_rantai.$kol pada langkah $no: rantai putus di langkah $no, tidak utuh", !$hasil['utuh'] && $hasil['rantai']['putus_di'] === $no);
}
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec('UPDATE log_rantai SET ringkasan = ringkasan WHERE tiket_id = 1'), fn () => rantai_periksa_tiket(1));
cek('menyentuh baris tanpa mengubah isi tidak memicu alarm palsu', $hasil['utuh']);

echo "Riwayat hilang, ganda, atau menunjuk tiket lain\n";
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("DELETE FROM riwayat_status WHERE tiket_id = 1 AND status = 'Dialihkan ke OPD'"), fn () => rantai_periksa_tiket(1));
cek('baris riwayat dihapus: terdeteksi (jumlah dan langkah tanpa riwayat)', !$hasil['utuh'] && array_intersect(['riwayat_jumlah', 'riwayat_hilang'], kode_masalah($hasil['tampilan'])) === ['riwayat_jumlah', 'riwayat_hilang']);
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("INSERT INTO riwayat_status (tiket_id,status,catatan,pelaku,log_id,dibuat_pada) SELECT tiket_id,status,catatan,pelaku,log_id,dibuat_pada FROM riwayat_status WHERE tiket_id = 1 AND status = 'Diterima'"), fn () => rantai_periksa_tiket(1));
cek('baris riwayat digandakan: terdeteksi (riwayat_ganda)', !$hasil['utuh'] && in_array('riwayat_ganda', kode_masalah($hasil['tampilan']), true));
$log_tiket2 = (int) db_nilai('SELECT id FROM log_rantai WHERE tiket_id = 2 LIMIT 1');
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare("UPDATE riwayat_status SET log_id = ? WHERE tiket_id = 1 AND status = 'Diterima'")->execute([$log_tiket2]), fn () => rantai_periksa_tiket(1));
cek('riwayat menunjuk langkah log milik tiket lain: terdeteksi (riwayat_log_id)', !$hasil['utuh'] && in_array('riwayat_log_id', kode_masalah($hasil['tampilan']), true));
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE riwayat_status SET log_id = NULL WHERE tiket_id = 1 AND status = 'Diterima'"), fn () => rantai_periksa_tiket(1));
cek('riwayat tanpa log_id: terdeteksi', !$hasil['utuh'] && in_array('riwayat_log_id', kode_masalah($hasil['tampilan']), true));
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE riwayat_status SET log_id = (SELECT id FROM log_rantai WHERE tiket_id = 1 AND urutan = 2) WHERE tiket_id = 1 AND status = 'Diterima'"), fn () => rantai_periksa_tiket(1));
cek('riwayat menunjuk langkah non-status (Balasan dikirim): terdeteksi', !$hasil['utuh'] && in_array('riwayat_aksi', kode_masalah($hasil['tampilan']), true));
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec('DELETE FROM log_rantai WHERE tiket_id = 2'), fn () => rantai_periksa_semua());
cek('tiket yang SELURUH langkah lognya dihapus: terdeteksi (tanpa_langkah)', !$hasil['utuh'] && $hasil['tidak_cocok'][0]['resi'] === 'MND-BBBBBBBB' && $hasil['tidak_cocok'][0]['masalah'][0]['kode'] === 'tanpa_langkah');

echo "Pemalsuan canggih: rantai dihitung ulang secara konsisten\n";
$palsu = function (PDO $p) use ($id_riw) {
    $log_id = (int) db_nilai('SELECT log_id FROM riwayat_status WHERE id = ?', [$id_riw]);
    $p->prepare('UPDATE riwayat_status SET catatan = ? WHERE id = ?')->execute(['Catatan hasil pemalsuan', $id_riw]);
    $p->prepare('UPDATE log_rantai SET catatan_digest = ? WHERE id = ?')->execute([rantai_digest_catatan('Catatan hasil pemalsuan'), $log_id]);
    hitung_ulang_rantai($p, 1);
};
$hasil = rusak_lalu_pulih($pdo, $palsu, fn () => rantai_periksa_tiket(1) + ['global_segel' => segel_periksa()]);
cek('(prasyarat) pemalsuan konsisten lolos hash berantai dan kecocokan tampilan', $hasil['rantai']['utuh'] && $hasil['tampilan']['utuh']);
cek('segel harian yang sudah ada MENOLAKNYA (tidak cocok dengan segel harian)', !$hasil['utuh'] && $hasil['segel']['status'] === 'tidak_cocok' && $hasil['segel']['per_hari']['2026-12-02'] === 'tidak_cocok' && $hasil['segel']['per_hari']['2026-12-01'] === 'tersegel');
cek('...dan segel_periksa global (Pimpinan) juga menolaknya', !$hasil['global_segel']['utuh']);
cek('...catatan hasil pemalsuan tidak ditampilkan', array_unique(array_column($hasil['linimasa'], 'catatan_tampil')) === [false]);
cek('...langkah yang tidak tersentuh hari tersegel tetap ditandai tersegel, yang terkena ditandai tidak cocok', $hasil['segel']['per_langkah'][1] === 'tersegel' && $hasil['segel']['per_langkah'][3] === 'tidak_cocok');
cek('...pemalsuan memengaruhi hash akhir seluruh sisa rantai (hari berjalan ikut berubah)', $hasil['langkah'][4]['hash'] !== $langkah1[4]['hash']);
cek('...setelah dibatalkan, tiket kembali utuh', rantai_periksa_tiket(1)['utuh'] && segel_periksa()['utuh']);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) use ($palsu) {
    $palsu($p);
    $sebelum = HASH_AWAL;
    foreach (db_semua('SELECT tanggal FROM segel_harian ORDER BY tanggal') as $s) {
        $hash_akhir = segel_hitung($sebelum, segel_langkah_hari((string) $s['tanggal']));
        $p->prepare('UPDATE segel_harian SET hash_akhir = ?, jumlah_langkah = ? WHERE tanggal = ?')->execute([$hash_akhir, count(segel_langkah_hari((string) $s['tanggal'])), $s['tanggal']]);
        $sebelum = $hash_akhir;
    }
}, fn () => rantai_periksa_tiket(1) + ['global_segel' => segel_periksa()]);
cek('segel ikut dihitung ulang tanpa kunci: tanda HMAC tetap menolaknya (hanya HMAC yang tersisa)', !$hasil['utuh'] && $hasil['segel']['status'] === 'tidak_cocok' && str_contains(implode(' ', $hasil['segel']['masalah']), 'HMAC') && !$hasil['global_segel']['utuh']);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) { $p->exec("UPDATE log_rantai SET ringkasan = 'Isi ditayangkan (dipalsukan hari ini)' WHERE tiket_id = 1 AND urutan = 5"); hitung_ulang_rantai($p, 1); }, fn () => rantai_periksa_tiket(1));
cek('BATAS DIAKUI: pemalsuan konsisten pada langkah HARI BERJALAN belum terdeteksi (segel belum terbit)', $hasil['utuh'] === true && $hasil['segel']['per_langkah'][5] === 'belum');
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE segel_harian SET hash_akhir = '" . str_repeat('a', 64) . "' WHERE tanggal = '2026-12-02'"), fn () => rantai_periksa_tiket(1));
cek('segel diubah tanpa kunci: tanda HMAC tidak sah, terdeteksi', !$hasil['utuh'] && $hasil['segel']['per_hari']['2026-12-02'] === 'tidak_cocok');
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("DELETE FROM segel_harian WHERE tanggal = '2026-12-02'"), fn () => rantai_periksa_tiket(1));
cek('BATAS DIAKUI: baris segel yang dihapus menjadi "belum tersegel" untuk tiket ini (hari berikutnya tetap menolak karena rantai segel putus)', $hasil['segel']['per_hari']['2026-12-02'] === 'belum' && $hasil['segel']['per_hari']['2026-12-03'] === 'tidak_cocok');

$hasil = rusak_lalu_pulih($pdo, function (PDO $p) use ($palsu) {
    $palsu($p);
    $p->exec("DELETE FROM segel_harian WHERE tanggal >= '2026-12-02'");
    segel_buat_tertunda();
}, fn () => rantai_periksa_tiket(1) + ['global_segel' => segel_periksa()]);
cek('BATAS DIAKUI: pemalsuan konsisten + segel dihapus lalu disegel ulang server lolos semua pemeriksaan (pertahanan: simpan salinan anchors.php di pihak independen)', $hasil['utuh'] && $hasil['global_segel']['utuh'] && $hasil['segel']['status'] === 'sebagian');

echo "Judul dan isi aspirasi (HMAC berkunci)\n";
$k0 = rantai_periksa_tiket(1);
cek('tiket normal: isi cocok, konten_utuh true, tidak ada kode konten', $k0['konten_utuh'] === true && !array_intersect(['konten', 'konten_langkah'], kode_masalah($k0['tampilan'])));
foreach ([['isi', 'Isi aspirasi diganti langsung di basis data'], ['judul', 'Judul diganti langsung'], ['isi', $isi_uji . ' '], ['isi', mb_strtolower($isi_uji)]] as [$kol, $nilai]) {
    $hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare("UPDATE tiket SET $kol = ? WHERE id = 1")->execute([$nilai]), fn () => rantai_periksa_tiket(1));
    cek("ubah tiket.$kol (" . mb_substr($nilai, 0, 24) . "...): terdeteksi (konten), tidak utuh, rantai hash dan riwayat sendiri masih utuh", !$hasil['utuh'] && $hasil['konten_utuh'] === false && in_array('konten', kode_masalah($hasil['tampilan']), true) && $hasil['rantai']['utuh'] && $hasil['segel']['status'] === 'sebagian' && in_array('Judul atau isi aspirasi tidak cocok dengan segelnya.', $hasil['masalah'], true));
}
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE tiket SET isi = 'x' WHERE id = 1"), fn () => rantai_periksa_semua());
cek('rantai_periksa_semua menyebut resi dan kode konten', !$hasil['utuh'] && $hasil['tidak_cocok'][0]['resi'] === 'MND-AAAAAAAA' && $hasil['tidak_cocok'][0]['masalah'][0]['kode'] === 'konten' && $hasil['putus'] === []);
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE tiket SET judul = (SELECT judul FROM tiket WHERE id = 2), isi = (SELECT isi FROM tiket WHERE id = 2) WHERE id = 1"), fn () => rantai_periksa_tiket(1));
cek('isi tiket lain ditempel ke tiket ini: terdeteksi', !$hasil['utuh'] && !$hasil['konten_utuh']);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) { $a = $p->query('SELECT judul, isi FROM tiket WHERE id = 1')->fetch(); $b = $p->query('SELECT judul, isi FROM tiket WHERE id = 2')->fetch(); $p->prepare('UPDATE tiket SET judul=?, isi=? WHERE id=1')->execute([$b['judul'], $b['isi']]); $p->prepare('UPDATE tiket SET judul=?, isi=? WHERE id=2')->execute([$a['judul'], $a['isi']]); }, fn () => [rantai_periksa_tiket(1), rantai_periksa_tiket(2)]);
cek('isi dua tiket ditukar: KEDUANYA terdeteksi (digest terikat pada resi)', !$hasil[0]['konten_utuh'] && !$hasil[1]['konten_utuh']);
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE tiket SET resi = 'MND-ZZZZZZZZ' WHERE id = 1"), fn () => rantai_periksa_tiket(1));
cek('resi tiket diganti: terdeteksi lewat digest isi', !$hasil['utuh'] && !$hasil['konten_utuh']);
$hasil = rusak_lalu_pulih($pdo, fn ($p) => $p->prepare('UPDATE log_rantai SET konten_digest = ? WHERE tiket_id = 1 AND urutan = 1')->execute([DIGEST_KOSONG]), fn () => rantai_periksa_tiket(1));
cek('digest isi di langkah pertama diganti tanpa hitung ulang: rantai putus di langkah 1 dan isi tidak cocok', !$hasil['utuh'] && $hasil['rantai']['putus_di'] === 1 && !$hasil['konten_utuh']);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) { $p->exec("UPDATE log_rantai SET konten_digest = '" . str_repeat('b', 64) . "' WHERE tiket_id = 1 AND urutan = 3"); hitung_ulang_rantai($p, 1); }, fn () => rantai_cocokkan_tampilan(1));
cek('digest isi diselipkan di langkah selain pertama (rantai dihitung ulang): terdeteksi (konten_langkah)', !$hasil['utuh'] && in_array('konten_langkah', kode_masalah($hasil), true));

$buat_hari_ini = function (PDO $p): void {
    $p->exec("INSERT INTO tiket (id,resi,pin_hash,jalur,judul,isi,status,dibuat_pada,batas_sla) VALUES (3,'MND-CCCCCCCC','x','aspirasi','Judul asli','Isi asli aspirasi hari ini','Diterima','2026-12-04 02:30:00','2026-12-11 02:30:00')");
    waktu_sekarang('2026-12-04 02:30:00');
    rantai_tambah_status($p, 3, 'Tiket dibuat', 'Sistem', 'Tiket diterima. Dapil 2, Komisi B.', 'Diterima', 'Tiket diterima sistem.', rantai_digest_konten('MND-CCCCCCCC', 'Judul asli', 'Isi asli aspirasi hari ini'));
};
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) use ($buat_hari_ini) { $p->exec('UPDATE tiket SET id = id'); $buat_hari_ini($p); }, fn () => rantai_periksa_tiket(3));
cek('(prasyarat) tiket hari ini normal: utuh dan "belum tersegel"', $hasil['utuh'] && $hasil['segel']['status'] === 'belum');
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) use ($buat_hari_ini) {
    $buat_hari_ini($p);
    $p->exec("UPDATE tiket SET isi = 'Isi PALSU yang dipasang penyerang' WHERE id = 3");
    $kode = 'define("CHAIN_KEY", "kunci-tebakan-penyerang"); require ' . var_export(INC . '/rantai.php', true) . '; echo rantai_digest_konten("MND-CCCCCCCC", "Judul asli", "Isi PALSU yang dipasang penyerang");';
    $digest_penyerang = trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($kode) . ' 2>&1'));
    $p->prepare('UPDATE log_rantai SET konten_digest = ? WHERE tiket_id = 3 AND urutan = 1')->execute([$digest_penyerang]);
    hitung_ulang_rantai($p, 3);
}, fn () => rantai_periksa_tiket(3));
cek('pemalsuan isi KONSISTEN pada tiket HARI INI oleh penyerang tanpa kunci: hash berantai lolos tetapi isi TERTANGKAP (hari belum tersegel, HMAC yang menangkapnya)', $hasil['rantai']['utuh'] && $hasil['segel']['status'] === 'belum' && !$hasil['utuh'] && !$hasil['konten_utuh']);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) use ($buat_hari_ini) {
    $buat_hari_ini($p);
    $p->exec("UPDATE tiket SET isi = 'Isi PALSU yang dipasang penyerang' WHERE id = 3");
    $p->prepare('UPDATE log_rantai SET konten_digest = ? WHERE tiket_id = 3 AND urutan = 1')->execute([rantai_digest_konten('MND-CCCCCCCC', 'Judul asli', 'Isi PALSU yang dipasang penyerang')]);
    hitung_ulang_rantai($p, 3);
}, fn () => rantai_periksa_tiket(3));
cek('BATAS DIAKUI: penyerang yang MEMEGANG CHAIN_KEY (akses ke config.php) dapat memalsukan isi tiket hari ini tanpa terdeteksi', $hasil['utuh'] === true);
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) {
    $p->exec("UPDATE tiket SET isi = 'Isi PALSU yang dipasang penyerang' WHERE id = 1");
    $p->prepare('UPDATE log_rantai SET konten_digest = ? WHERE tiket_id = 1 AND urutan = 1')->execute([rantai_digest_konten('MND-AAAAAAAA', $GLOBALS['judul_uji'], 'Isi PALSU yang dipasang penyerang')]);
    hitung_ulang_rantai($p, 1);
}, fn () => rantai_periksa_tiket(1));
cek('...tetapi pada tiket di hari yang sudah tersegel, segel harian tetap menolaknya walau penyerang memegang kunci HMAC isi (segel dihitung dari hash yang tersimpan)', !$hasil['utuh'] && $hasil['segel']['per_hari']['2026-12-01'] === 'tidak_cocok');
cek('setelah semua pembatalan, data kembali utuh', rantai_periksa_tiket(1)['utuh'] && rantai_periksa_tiket(2)['utuh'] && rantai_periksa_semua()['utuh'] && db_nilai('SELECT COUNT(*) FROM tiket') == 2);

echo "Transisi status dan status tersembunyi pada log (dipalsukan konsisten)\n";
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) { $p->exec("UPDATE log_rantai SET status = 'Selesai' WHERE tiket_id = 1 AND urutan = 5"); $p->exec("UPDATE tiket SET status = 'Selesai' WHERE id = 1"); hitung_ulang_rantai($p, 1); }, fn () => rantai_cocokkan_tampilan(1));
cek('langkah non-status yang mengubah status diam-diam: terdeteksi (status_tersembunyi)', !$hasil['utuh'] && in_array('status_tersembunyi', kode_masalah($hasil), true));
$hasil = rusak_lalu_pulih($pdo, function (PDO $p) { $p->exec("UPDATE log_rantai SET status = 'Selesai' WHERE tiket_id = 1 AND urutan = 3"); $p->exec("UPDATE riwayat_status SET status = 'Selesai' WHERE tiket_id = 1 AND status = 'Diverifikasi Komisi'"); hitung_ulang_rantai($p, 1); }, fn () => rantai_cocokkan_tampilan(1));
cek('lompatan status yang tidak sah (Diterima langsung Selesai) lewat aksi Status diubah: terdeteksi (transisi)', !$hasil['utuh'] && in_array('transisi', kode_masalah($hasil), true));
cek('Digabung dari status mana pun menjadi Selesai dianggap wajar', (function () { $l = fn ($id, $no, $aksi, $st) => ['id' => $id, 'urutan' => $no, 'aksi' => $aksi, 'pelaku' => 'Operator', 'status' => $st, 'catatan_digest' => rantai_digest_catatan('c'), 'konten_digest' => $no === 1 ? rantai_digest_konten('R', 'j', 'i') : DIGEST_KOSONG, 'dibuat_pada' => '2026-12-01 00:00:0' . $no]; $r = fn ($id) => ['status' => 'Selesai', 'catatan' => 'c', 'pelaku' => 'Operator', 'log_id' => $id, 'dibuat_pada' => '2026-12-01 00:00:0' . $id]; $lg = [$l(1, 1, 'Tiket dibuat', 'Diterima'), $l(2, 2, 'Digabung', 'Selesai')]; $lg[0]['pelaku'] = 'Sistem'; $rw = [['status' => 'Diterima', 'catatan' => 'c', 'pelaku' => 'Sistem', 'log_id' => 1, 'dibuat_pada' => '2026-12-01 00:00:01'], $r(2)]; $rw[1]['dibuat_pada'] = '2026-12-01 00:00:02'; return rantai_cocokkan_data(['resi' => 'R', 'status' => 'Selesai', 'judul' => 'j', 'isi' => 'i'], $lg, $rw)['utuh']; })());

echo "Verifikasi publik tidak membocorkan data\n";
$vd = rantai_untuk_verifikasi('MND-AAAAAAAA');
$json = json_encode($vd, JSON_UNESCAPED_UNICODE);
cek('tanpa PIN, hash PIN, judul, isi aspirasi', !str_contains($json, $pin_hash_uji) && !str_contains($json, $judul_uji) && !str_contains($json, 'ISI-RAHASIA') && !str_contains(strtolower($json), 'pin') && !str_contains($json, 'sandi'));
cek('tanpa isi catatan resmi (hanya digest-nya)', !str_contains($json, 'Catatan resmi uji') && str_contains($json, rantai_digest_catatan($cat_verif)));
cek('digest isi ada di JSON, berkunci: tidak sama dengan SHA-256 polos judul+isi, sehingga tidak bisa ditebak tanpa CHAIN_KEY', str_contains($json, rantai_digest_konten('MND-AAAAAAAA', $judul_uji, $isi_uji)) && !str_contains($json, hash('sha256', $judul_uji . "\n" . $isi_uji)) && !str_contains($json, hash('sha256', $isi_uji)) && !str_contains($json, hash('sha256', $judul_uji)));
cek('tanpa CHAIN_KEY maupun tanda HMAC', !str_contains($json, CHAIN_KEY) && !str_contains($json, 'tanda_hmac') && !str_contains($json, db_nilai('SELECT tanda_hmac FROM segel_harian ORDER BY tanggal LIMIT 1')));
cek('memuat hasil server: tampilan, segel, dan status per langkah', $vd['pemeriksaan']['tampilan']['utuh'] === true && $vd['pemeriksaan']['segel']['status'] === 'sebagian' && array_column($vd['langkah'], 'segel') === ['tersegel', 'tersegel', 'tersegel', 'tersegel', 'belum']);
$vd_rusak = rusak_lalu_pulih($pdo, fn ($p) => $p->exec("UPDATE tiket SET isi = 'diganti' WHERE id = 1"), fn () => rantai_untuk_verifikasi('MND-AAAAAAAA'));
cek('JSON setelah isi diganti: pemeriksaan.konten.utuh false dan tampilan.utuh false, tanpa membocorkan isi asli maupun isi baru', $vd_rusak['pemeriksaan']['konten']['utuh'] === false && $vd_rusak['pemeriksaan']['tampilan']['utuh'] === false && !str_contains(json_encode($vd_rusak), 'diganti') && !str_contains(json_encode($vd_rusak), 'ISI-RAHASIA'));
cek('JSON memuat pemeriksaan isi dari server', $vd['pemeriksaan']['konten']['utuh'] === true && $vd['langkah'][0]['konten_digest'] === rantai_digest_konten('MND-AAAAAAAA', $judul_uji, $isi_uji) && $vd['langkah'][1]['konten_digest'] === DIGEST_KOSONG);
cek('data JSON cukup untuk menghitung ulang rantai di klien', (function () use ($vd) { $prev = $vd['genesis']; foreach ($vd['langkah'] as $l) { if (rantai_hash($prev, $l['aksi'], $l['pelaku'], $l['waktu'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest']) !== $l['hash']) { return false; } $prev = $l['hash']; } return true; })());
cek('resi tidak ada: null', rantai_untuk_verifikasi('MND-ZZZZZZZZ') === null);

if ($node !== '') {
    echo "verifikasi.js sungguhan (Node + DOM tiruan)\n";
    $jalankan_js = function (array $data) use ($node): array {
        $f = tempnam(sys_get_temp_dir(), 'vfj'); file_put_contents($f, json_encode($data));
        $keluar = (string) shell_exec($node . ' ' . escapeshellarg(__DIR__ . '/uji-verifikasi-js.js') . ' ' . escapeshellarg($f) . ' 2>&1');
        @unlink($f);
        return json_decode($keluar, true) ?: ['galat' => $keluar];
    };
    $r = $jalankan_js($vd);
    cek('JS: tiket normal tampil hijau "Riwayat utuh" dan hari berjalan "belum tersegel"', ($r['kelas'] ?? '') === 'vf-status ok' && str_contains($r['status'] ?? '', 'Riwayat utuh') && count($r['baris'] ?? []) === 5 && ($r['baris'][4][9] ?? '') === 'belum tersegel' && ($r['baris'][0][9] ?? '') === '✓ sudah tersegel' && ($r['baris'][0][8] ?? '') === '✓ cocok');
    $x = $vd; $x['pemeriksaan']['tampilan']['utuh'] = false;
    $r = $jalankan_js($x);
    cek('JS: tampilan tidak cocok -> merah, pesan "tidak cocok dengan segel" menyebut resi', ($r['kelas'] ?? '') === 'vf-status er' && str_contains($r['status'] ?? '', 'Riwayat tidak cocok dengan segel') && str_contains($r['ket'] ?? '', 'Hubungi sekretariat dengan menyebut nomor resi MND-AAAAAAAA'));
    $x = $vd; $x['langkah'][2]['segel'] = 'tidak_cocok'; $x['pemeriksaan']['segel']['status'] = 'tidak_cocok';
    $r = $jalankan_js($x);
    cek('JS: segel harian tidak cocok -> merah, baris ditandai "tidak cocok dengan segel harian"', ($r['kelas'] ?? '') === 'vf-status er' && str_contains($r['ket'] ?? '', 'segel harian') && ($r['baris'][2][9] ?? '') === '✗ tidak cocok dengan segel harian');
    $x = $vd; $x['pemeriksaan']['tampilan']['utuh'] = false; $x['pemeriksaan']['konten']['utuh'] = false;
    $r = $jalankan_js($x);
    cek('JS: isi aspirasi tidak cocok -> merah, pesan menyebut judul atau isi dan resi', ($r['kelas'] ?? '') === 'vf-status er' && str_contains($r['ket'] ?? '', 'Judul atau isi aspirasi yang tersimpan tidak cocok dengan segelnya') && str_contains($r['ket'] ?? '', 'MND-AAAAAAAA'));
    $x = $vd; $x['langkah'][0]['konten_digest'] = str_repeat('c', 64);
    $r = $jalankan_js($x);
    cek('JS: digest isi di langkah pertama diubah -> rantai terputus di langkah 1 (digest ikut rumus di peramban)', str_contains($r['status'] ?? '', 'Rantai terputus di langkah 1'));
    $x = $vd; $x['langkah'][1]['ringkasan'] = 'diubah';
    $r = $jalankan_js($x);
    cek('JS: ringkasan diubah -> rantai terputus tepat di langkah 2 (hash dihitung ulang di peramban)', ($r['kelas'] ?? '') === 'vf-status er' && str_contains($r['status'] ?? '', 'Rantai terputus di langkah 2'));
    $x = $vd; $x['langkah'][2]['catatan_digest'] = rantai_digest_catatan('lain');
    $r = $jalankan_js($x);
    cek('JS: catatan_digest diubah -> rantai terputus di langkah 3', str_contains($r['status'] ?? '', 'Rantai terputus di langkah 3'));
    $x = $vd; $x['langkah'][3]['status'] = 'Selesai';
    $r = $jalankan_js($x);
    cek('JS: status langkah diubah -> rantai terputus di langkah 4', str_contains($r['status'] ?? '', 'Rantai terputus di langkah 4'));
}

echo "Pemeriksaan harian (tools/segel-harian.php)\n";
$def = tempnam(sys_get_temp_dir(), 'def'); file_put_contents($def, "<?php define('MANDAT_UJI', true); define('DB_DSN', 'sqlite:' . getenv('MANDAT_DB')); define('APP_ENV', 'local'); define('BASE_URL', ''); define('CHAIN_KEY', 'kunci-uji'); define('APP_KEY', 'kunci-app-uji'); define('PROXY_TEPERCAYA', false);");
$cron = function () use ($def, $dbfile): array {
    $keluar = []; exec('MANDAT_DB=' . escapeshellarg($dbfile) . ' ' . escapeshellarg(PHP_BINARY) . ' -d auto_prepend_file=' . escapeshellarg($def) . ' ' . escapeshellarg(__DIR__ . '/segel-harian.php') . ' 2>&1', $keluar, $kode);
    return [$kode, implode("\n", $keluar)];
};
[$kode, $teks] = $cron();
cek('data normal: kode keluar 0 dan "Rantai: 2 tiket | UTUH"', $kode === 0 && str_contains($teks, 'Rantai: 2 tiket | UTUH'));
$pdo->exec("UPDATE riwayat_status SET catatan = 'diubah lewat SQL' WHERE id = " . $id_riw);
[$kode, $teks] = $cron();
cek('riwayat_status diubah: kode keluar 1 dan menyebut resi serta masalahnya', $kode === 1 && str_contains($teks, 'MND-AAAAAAAA') && str_contains($teks, 'tidak cocok dengan digest'));
$pdo->prepare('UPDATE riwayat_status SET catatan = ? WHERE id = ?')->execute([$cat_verif, $id_riw]);
[$kode] = $cron();
cek('setelah dipulihkan: kode keluar 0 lagi', $kode === 0);
@unlink($def);
uji_selesai();

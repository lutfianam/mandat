<?php
declare(strict_types=1);
require __DIR__ . '/uji-bantu.php';
$dbfile = uji_pasang('http');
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
situs_segarkan(); wilayah(true);
demo_isi('uji');
waktu_sekarang(null, true); segel_buat_tertunda();
$OP = [situs('uji_operator_user'), situs('uji_operator_sandi')];
$PM = [situs('uji_pimpinan_user'), situs('uji_pimpinan_sandi')];

$port = 18000 + random_int(0, 900);
$proses = proc_open([PHP_BINARY, '-d', 'expose_php=0', '-S', "127.0.0.1:$port", __DIR__ . '/uji-router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipa, dirname(__DIR__) . '/public', ['MANDAT_DB' => $dbfile, 'PATH' => getenv('PATH')]);
register_shutdown_function(function () use ($proses) { proc_terminate($proses); });
for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', $port)) { break; } usleep(100000); }
$BASE = "http://127.0.0.1:$port";

function klien(): string { return tempnam(sys_get_temp_dir(), 'kuki'); }
function req(string $jar, string $metode, string $jalur, array $data = [], array $berkas = [], array $hdr = []): array
{
    global $BASE;
    $ch = curl_init($BASE . $jalur);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_CUSTOMREQUEST => $metode, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $hdr]);
    if ($metode === 'POST') {
        $post = $data;
        foreach ($berkas as $nama => $lst) {
            foreach ($lst as $n => [$isi, $nm, $mime]) {
                $tmp = tempnam(sys_get_temp_dir(), 'up'); file_put_contents($tmp, $isi);
                $post[$nama . '[' . $n . ']'] = new CURLFile($tmp, $mime, $nm);
            }
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $berkas ? $post : http_build_query($post));
    }
    $out = (string) curl_exec($ch);
    $st = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $head = []; foreach (explode("\r\n", substr($out, 0, $hs)) as $l) { if (str_contains($l, ':')) { [$k, $v] = explode(':', $l, 2); $head[strtolower(trim($k))] = trim($v); } }
    return ['s' => $st, 'h' => $head, 'b' => substr($out, $hs)];
}
function token(string $html): string { return preg_match('/name="_token" value="([^"]+)"/', $html, $m) ? $m[1] : ''; }
function masuk(array $akun): string
{
    $jar = klien();
    $r = req($jar, 'GET', '/login.php');
    $r = req($jar, 'POST', '/login.php', ['_token' => token($r['b']), 'username' => $akun[0], 'password' => $akun[1]]);
    return $jar;
}
function gambar_jpeg(int $w = 64, int $h = 64, string $tambah = ''): string
{
    $im = imagecreatetruecolor($w, $h); imagefill($im, 0, 0, imagecolorallocate($im, 30, 120, 200));
    ob_start(); imagejpeg($im); $d = (string) ob_get_clean();
    $exif = "Exif\0\0" . 'GPSLatitude=-7.3 GPSLongitude=110.1 Make=SecretCam';
    $app1 = "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif;
    return substr($d, 0, 2) . $app1 . substr($d, 2) . $tambah;
}
function reset_laju(): void { db_jalankan('DELETE FROM percobaan'); }
function alih(array $r): bool { return in_array($r['s'], [302, 303], true); }
function lokasi(array $r): string { return $r['h']['location'] ?? ''; }

$ANON = klien();
echo "Header keamanan\n";
$r = req($ANON, 'GET', '/');
cek('beranda 200', $r['s'] === 200);
cek('CSP memuat script-src \'self\' dan frame-ancestors \'none\'', str_contains($r['h']['content-security-policy'] ?? '', "script-src 'self'") && str_contains($r['h']['content-security-policy'] ?? '', "frame-ancestors 'none'"));
cek('nosniff + Referrer-Policy + Permissions-Policy', ($r['h']['x-content-type-options'] ?? '') === 'nosniff' && isset($r['h']['referrer-policy']) && isset($r['h']['permissions-policy']));
cek('tanpa skrip inline atau onclick di beranda', !preg_match('/<script(?![^>]*(src=|type="application\/json"))[^>]*>/i', $r['b']) && !preg_match('/\son(click|load|error)=/i', $r['b']));
cek('X-Powered-By tidak bocor', !isset($r['h']['x-powered-by']));

echo "Matriks peran x halaman\n";
$op_hal = ['/operator/index.php', '/operator/tiket.php?id=1', '/operator/wakil.php', '/operator/dapil.php', '/operator/komisi.php', '/operator/pengaturan.php', '/operator/akun.php'];
$pm_hal = ['/pimpinan/index.php', '/pimpinan/log.php', '/pimpinan/laporan-bulanan.php'];
$bocor = [];
foreach (array_merge($op_hal, $pm_hal) as $h) {
    $r = req($ANON, 'GET', $h);
    if (!alih($r) || !str_contains(lokasi($r), 'login.php') || str_contains($r['b'], 'MEJA OPERATOR') || str_contains($r['b'], 'PIMPINAN / BK')) { $bocor[] = "$h({$r['s']})"; }
}
cek('anonim: semua halaman petugas dialihkan ke login tanpa isi bocor', !$bocor);
if ($bocor) { echo '       ' . implode(', ', $bocor) . "\n"; }
$jar_op = masuk($OP); $jar_pm = masuk($PM);
$gagal = [];
foreach ($op_hal as $h) { $r = req($jar_op, 'GET', $h); if ($r['s'] !== 200) { $gagal[] = "$h({$r['s']})"; } }
cek('Operator: semua halaman Operator 200', !$gagal); if ($gagal) { echo '       ' . implode(', ', $gagal) . "\n"; }
$gagal = [];
foreach ($pm_hal as $h) { $r = req($jar_op, 'GET', $h); if ($r['s'] === 200) { $gagal[] = $h; } }
cek('Operator tidak bisa membuka halaman Pimpinan', !$gagal);
$gagal = [];
foreach ($pm_hal as $h) { $r = req($jar_pm, 'GET', $h); if ($r['s'] !== 200) { $gagal[] = "$h({$r['s']})"; } }
cek('Pimpinan: semua halaman Pimpinan 200', !$gagal); if ($gagal) { echo '       ' . implode(', ', $gagal) . "\n"; }
$gagal = [];
foreach ($op_hal as $h) { $r = req($jar_pm, 'GET', $h); if ($r['s'] === 200) { $gagal[] = $h; } }
cek('Pimpinan tidak bisa membuka halaman Operator', !$gagal);
$r = req($jar_pm, 'GET', '/pimpinan/index.php');
$r = req($jar_pm, 'POST', '/operator/wakil.php', ['_token' => token($r['b']), 'aksi' => 'nonaktif', 'id' => '1']);
cek('Pimpinan POST ke Operator ditolak (tidak mengubah data)', $r['s'] !== 200 && !alih($r) || (int) db_nilai('SELECT aktif FROM anggota WHERE id = 1') === 1);
$tk = token(req($jar_pm, 'GET', '/pimpinan/log.php')['b']);
$r = req($jar_pm, 'POST', '/pimpinan/log.php', ['_token' => $tk]);
cek('Pimpinan hanya-baca dipaksa di server (POST ke halaman Pimpinan = 403)', $r['s'] === 403);

echo "CSRF dan sesi\n";
$r = req($jar_op, 'POST', '/operator/akun.php', ['aksi' => 'tambah', 'username' => 'tanpa.token', 'peran' => 'operator', 'password' => 'sandi-panjang-1', 'password2' => 'sandi-panjang-1']);
cek('POST tanpa token CSRF ditolak (403)', $r['s'] === 403 && !db_satu("SELECT id FROM pengguna WHERE username = 'tanpa.token'"));
$tk = token(req($jar_op, 'GET', '/operator/akun.php')['b']);
$r = req($jar_op, 'POST', '/operator/akun.php', ['_token' => 'salah', 'aksi' => 'tambah', 'username' => 'token.salah', 'peran' => 'operator', 'password' => 'sandi-panjang-1', 'password2' => 'sandi-panjang-1']);
cek('token CSRF salah ditolak', $r['s'] === 403);
$r = req($jar_op, 'POST', '/operator/akun.php', ['_token' => $tk, 'aksi' => 'tambah', 'username' => 'akun.uji', 'peran' => 'operator', 'password' => 'sandi-panjang-1', 'password2' => 'sandi-panjang-1']);
cek('POST dengan token sah berhasil dan tercatat di riwayat', alih($r) && db_satu("SELECT id FROM pengguna WHERE username = 'akun.uji'") && db_satu("SELECT id FROM riwayat_data WHERE objek = 'akun' AND objek_id = 'akun.uji'") !== null);
$r = req($jar_op, 'GET', '/keluar.php');
cek('Operator masih masuk setelah GET /keluar.php', req($jar_op, 'GET', '/operator/index.php')['s'] === 200);
$r = req($jar_op, 'POST', '/keluar.php');
cek('POST /keluar.php tanpa token ditolak', $r['s'] === 403 && req($jar_op, 'GET', '/operator/index.php')['s'] === 200);
$tk = token(req($jar_op, 'GET', '/operator/index.php')['b']);
$r = req($jar_op, 'POST', '/keluar.php', ['_token' => $tk]);
cek('POST /keluar.php dengan token mengakhiri sesi', req($jar_op, 'GET', '/operator/index.php')['s'] === 303);
$jar_op = masuk($OP);

echo "Login: enumerasi, open redirect, pembatas laju\n";
$j = klien(); $tk = token(req($j, 'GET', '/login.php')['b']);
$a = req($j, 'POST', '/login.php', ['_token' => $tk, 'username' => $OP[0], 'password' => 'salah-sekali']);
$tk = token(req($j, 'GET', '/login.php')['b']);
$b = req($j, 'POST', '/login.php', ['_token' => $tk, 'username' => 'tidak-ada-akun', 'password' => 'salah-sekali']);
$ambil = fn (array $r): string => preg_replace('/name="_token" value="[^"]+"/', '', $r['b']);
$a2 = req($j, 'GET', '/login.php'); 
cek('login gagal: status dan lokasi sama untuk akun ada vs tidak ada', $a['s'] === $b['s'] && lokasi($a) === lokasi($b));
$j2 = klien(); $tk = token(req($j2, 'GET', '/login.php')['b']);
req($j2, 'POST', '/login.php', ['_token' => $tk, 'username' => $OP[0], 'password' => 'x1']);
$pa = req($j2, 'GET', '/login.php')['b'];
$j3 = klien(); $tk = token(req($j3, 'GET', '/login.php')['b']);
req($j3, 'POST', '/login.php', ['_token' => $tk, 'username' => 'orang-asing', 'password' => 'x1']);
$pb = req($j3, 'GET', '/login.php')['b'];
cek('pesan galat login identik (akun ada vs tidak ada)', preg_replace('/value="[^"]*"/', '', $pa) === preg_replace('/value="[^"]*"/', '', $pb));
foreach (['https://evil.example/', '//evil.example/', '/\\evil.example', 'javascript:alert(1)', '../includes/bootstrap.php', 'install/index.php'] as $lanjut) {
    $j = klien(); $tk = token(req($j, 'GET', '/login.php?lanjut=' . rawurlencode($lanjut))['b']);
    $r = req($j, 'POST', '/login.php?lanjut=' . rawurlencode($lanjut), ['_token' => $tk, 'username' => $OP[0], 'password' => $OP[1], 'lanjut' => $lanjut]);
    $lok = lokasi($r);
    cek('open redirect ditolak: ' . $lanjut, alih($r) && !str_contains($lok, 'evil') && !str_contains($lok, 'javascript') && !str_contains($lok, '..') && !str_contains($lok, 'install'));
}
$j = klien(); $kode = [];
for ($i = 0; $i < 8; $i++) {
    $tk = token(req($j, 'GET', '/login.php')['b']);
    $r = req($j, 'POST', '/login.php', ['_token' => $tk, 'username' => 'korban', 'password' => 'salah' . $i]);
    $kode[] = $r['s'];
}
$tk = token(req($j, 'GET', '/login.php')['b']);
$r = req($j, 'POST', '/login.php', ['_token' => $tk, 'username' => 'korban', 'password' => 'salah-lagi']);
cek('percobaan login berulang dibatasi (akhirnya 429 atau pesan batas)', in_array(429, $kode, true) || $r['s'] === 429 || str_contains($r['b'], 'Terlalu banyak') || str_contains(req($j, 'GET', '/login.php')['b'], 'Terlalu banyak'));
cek('IP mentah tidak tersimpan di tabel percobaan', (int) db_nilai("SELECT COUNT(*) FROM percobaan WHERE kunci_hash LIKE '%127.0.0.1%'") === 0);

echo "Kirim tiket dan unggahan\n";
$jar_w = klien();
$form = req($jar_w, 'GET', '/kirim.php'); $tk = token($form['b']);
$dasar = ['_token' => $tk, 'kecamatan' => 'Parakan', 'jalur' => 'aspirasi', 'kategori' => 'Pertanian, irigasi, UMKM', 'judul' => 'Uji <script>alert(1)</script> XSS', 'isi' => 'Isi uji HTTP, cukup panjang untuk lolos validasi <img src=x onerror=alert(2)>.', 'setuju' => '1', 'tampil_publik' => '1', 'anonim' => '1', 'dapil' => '99', 'komisi' => 'Z'];
reset_laju(); $r = req($jar_w, 'POST', '/kirim.php', $dasar, ['lampiran' => [[gambar_jpeg(), 'foto.jpg', 'image/jpeg']]]);
cek('kirim dengan 1 gambar: dialihkan ke kirim-berhasil', alih($r) && str_contains(lokasi($r), 'kirim-berhasil'));
$ok = req($jar_w, 'GET', '/kirim-berhasil.php');
preg_match('/(MND-[A-Z2-9]{8})/', $ok['b'], $m1); $resi_uji = $m1[1] ?? '';
cek('halaman berhasil menampilkan resi dan PIN 8 angka', $resi_uji !== '' && preg_match('/\b[0-9]{8}\b/', $ok['b']) === 1);
preg_match_all('/\b([0-9]{8})\b/', $ok['b'], $pm); $pin_uji = $pm[1][0] ?? '';
$lagi = req($jar_w, 'GET', '/kirim-berhasil.php');
cek('PIN hanya tampil sekali (muat ulang: hilang)', $pin_uji !== '' && !str_contains($lagi['b'], $pin_uji));
$t_uji = db_satu('SELECT id, dapil_id, komisi_kode, judul FROM tiket WHERE resi = ?', [$resi_uji]);
cek('Dapil dan Komisi diturunkan server (nilai klien dapil=99/komisi=Z diabaikan)', $t_uji && (int) db_nilai('SELECT nomor FROM dapil WHERE id = ?', [$t_uji['dapil_id']]) === 2 && $t_uji['komisi_kode'] === 'B');
$lamp = db_satu('SELECT id, nama_simpan, mime, sha256 FROM lampiran WHERE tiket_id = ?', [$t_uji['id'] ?? 0]);
$isi_berkas = $lamp ? (string) file_get_contents(lampiran_jalur((string) $lamp['nama_simpan'], (string) $lamp['mime'])) : '';
cek('lampiran tersimpan 40-heks tanpa EXIF/GPS', $lamp && preg_match('/^[0-9a-f]{40}$/', (string) $lamp['nama_simpan']) && !str_contains($isi_berkas, 'GPSLatitude') && !str_contains($isi_berkas, 'SecretCam') && !str_contains($isi_berkas, 'Exif'));
cek('sha256 tercatat sama dengan isi berkas', $lamp && hash('sha256', $isi_berkas) === $lamp['sha256']);
cek('log memuat langkah "Tiket dibuat" dan "Lampiran diterima"', (int) db_nilai("SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ? AND aksi IN ('Tiket dibuat','Lampiran diterima')", [$t_uji['id'] ?? 0]) === 2);
cek('rantai tiket baru utuh', rantai_periksa_semua()['utuh']);

$tolak = [
    'berkas PHP bernama .jpg' => ["<?php system('id'); ?>", 'x.php.jpg', 'image/jpeg'],
    'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'x.svg', 'image/svg+xml'],
    'GIF' => [base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 'x.gif', 'image/gif'],
    'teks berkedok png' => ['bukan gambar sama sekali', 'x.png', 'image/png'],
];
foreach ($tolak as $nama => $berkas) {
    $f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji tolak ' . substr($nama, 0, 6);
    $sebelum = (int) db_nilai('SELECT COUNT(*) FROM tiket');
    reset_laju(); $r = req($jar_w, 'POST', '/kirim.php', $d, ['lampiran' => [$berkas]]);
    cek("ditolak: $nama (kembali ke formulir, tidak ada tiket baru)", alih($r) && str_contains(lokasi($r), 'kirim.php') && !str_contains(lokasi($r), 'berhasil') && (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);
}
$f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji poliglot';
reset_laju(); req($jar_w, 'POST', '/kirim.php', $d, ['lampiran' => [[gambar_jpeg(64, 64, '<?php echo "PWNED"; ?>'), 'poli.jpg', 'image/jpeg']]]);
$poli = db_satu("SELECT l.nama_simpan, l.mime FROM lampiran l JOIN tiket t ON t.id = l.tiket_id WHERE t.judul = 'Uji poliglot'");
cek('poliglot JPEG+PHP: diterima sebagai gambar murni, payload PHP tidak ada di berkas tersimpan', $poli && !str_contains((string) file_get_contents(lampiran_jalur((string) $poli['nama_simpan'], (string) $poli['mime'])), '<?php'));
$f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji raksasa';
$im = imagecreatetruecolor(4100, 10); ob_start(); imagejpeg($im); $raksasa = (string) ob_get_clean();
$sebelum = (int) db_nilai('SELECT COUNT(*) FROM tiket');
reset_laju(); req($jar_w, 'POST', '/kirim.php', $d, ['lampiran' => [[$raksasa, 'lebar.jpg', 'image/jpeg']]]);
$bsr = db_satu("SELECT l.nama_simpan, l.mime FROM lampiran l JOIN tiket t ON t.id = l.tiket_id WHERE t.judul = 'Uji raksasa'");
$ukuran = $bsr ? getimagesize(lampiran_jalur((string) $bsr['nama_simpan'], (string) $bsr['mime'])) : false;
cek('gambar 4100 px diterima dan diperkecil otomatis (sisi terpanjang <= 2000 px)', $ukuran && max($ukuran[0], $ukuran[1]) <= 2000);
cek('nama berkas hasil diacak (40 hex), bukan nama asli', $bsr && preg_match('/^[0-9a-f]{40}/', (string) $bsr['nama_simpan']) === 1);
$sebelum = (int) db_nilai('SELECT COUNT(*) FROM tiket');
$f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji besar';
$besar = gambar_jpeg() . str_repeat("\0", 11 * 1048576);
reset_laju(); req($jar_w, 'POST', '/kirim.php', $d, ['lampiran' => [[$besar, 'besar.jpg', 'image/jpeg']]]);
cek('berkas > 10 MB ditolak', (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);
$f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji empat';
reset_laju(); req($jar_w, 'POST', '/kirim.php', $d, ['lampiran' => array_fill(0, 4, [gambar_jpeg(), 'a.jpg', 'image/jpeg'])]);
cek('4 gambar ditolak (maks. 3)', (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);
$d = $dasar; $d['_token'] = 'salah'; $d['judul'] = 'Uji tanpa token';
$r = req($jar_w, 'POST', '/kirim.php', $d);
cek('kirim tanpa token CSRF ditolak', $r['s'] === 403 && (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);

echo "Lacak: enumerasi dan pembatas laju\n";
$jl = klien(); $tk = token(req($jl, 'GET', '/lacak.php')['b']);
$salah_pin = req($jl, 'POST', '/lacak.php', ['_token' => $tk, 'aksi' => 'masuk', 'resi' => $resi_uji, 'pin' => '00000000']);
$ra = req($jl, 'GET', '/lacak.php')['b'];
$jl2 = klien(); $tk = token(req($jl2, 'GET', '/lacak.php')['b']);
$tak_ada = req($jl2, 'POST', '/lacak.php', ['_token' => $tk, 'aksi' => 'masuk', 'resi' => 'MND-AAAAAAAA', 'pin' => '00000000']);
$rb = req($jl2, 'GET', '/lacak.php')['b'];
$norm = fn (string $h): string => preg_replace(['/value="[^"]*"/', '/MND-[A-Z0-9]{8}/'], ['', 'MND-X'], $h);
cek('PIN salah vs resi tidak ada: respons identik', $salah_pin['s'] === $tak_ada['s'] && lokasi($salah_pin) === lokasi($tak_ada) && $norm($ra) === $norm($rb));
$jl3 = klien(); $tk = token(req($jl3, 'GET', '/lacak.php')['b']);
$r = req($jl3, 'POST', '/lacak.php', ['_token' => $tk, 'aksi' => 'masuk', 'resi' => $resi_uji, 'pin' => $pin_uji]);
$p = req($jl3, 'GET', '/lacak.php');
cek('resi + PIN benar: tampil linimasa dan hash', str_contains($p['b'], $resi_uji) && str_contains($p['b'], 'Diterima') && preg_match('/[0-9a-f]{4}…[0-9a-f]{4}/', $p['b']) === 1);
$lap = req($jl3, 'GET', '/laporan.php');
cek('laporan bukti memuat resi dan hash terakhir 64 heks', $lap['s'] === 200 && str_contains($lap['b'], $resi_uji) && preg_match('/[0-9a-f]{64}/', $lap['b']) === 1);
cek('laporan bukti tanpa sesi pelacakan dialihkan', req(klien(), 'GET', '/laporan.php')['s'] === 303);
$pdf = req($jl3, 'GET', '/laporan.php?format=pdf');
cek('unduh laporan bukti = PDF sungguhan (application/pdf, attachment, awalan %PDF)', $pdf['s'] === 200 && str_contains($pdf['h']['content-type'] ?? '', 'application/pdf') && str_contains($pdf['h']['content-disposition'] ?? '', 'attachment') && str_starts_with($pdf['b'], '%PDF-') && str_contains($pdf['b'], '%%EOF'));
cek('PDF tanpa sesi pelacakan ditolak (dialihkan)', req(klien(), 'GET', '/laporan.php?format=pdf')['s'] === 303);
cek('laporan layar memuat QR SVG sungguhan (bukan kotak kosong)', str_contains($lap['b'], '<svg') && str_contains($lap['b'], 'shape-rendering') || str_contains($lap['b'], '<path'));
$lc = req($jl3, 'GET', '/lacak.php');
cek('Lacak: tombol unduh PDF dan QR SVG ada', str_contains($lc['b'], 'format=pdf') && str_contains($lc['b'], '<svg'));
$tk = token($p['b']);
$r = req($jl3, 'POST', '/lacak.php', ['_token' => $tk, 'aksi' => 'pesan', 'pesan' => 'Pesan uji dari pelapor <b>tebal</b>'], ['lampiran' => [[gambar_jpeg(), 'b.jpg', 'image/jpeg']]]);
cek('balasan warga + gambar tersimpan', (int) db_nilai("SELECT COUNT(*) FROM pesan WHERE tiket_id = ? AND pengirim = 'pelapor'", [$t_uji['id']]) === 1);
$p2 = req($jl3, 'GET', '/lacak.php')['b'];
cek('XSS: isi pesan di halaman lacak di-escape', !str_contains($p2, '<b>tebal</b>') && str_contains($p2, '&lt;b&gt;tebal&lt;/b&gt;'));
$op_t = req($jar_op, 'GET', '/operator/tiket.php?id=' . $t_uji['id'])['b'];
cek('XSS: judul, isi, dan pesan di meja Operator di-escape', !str_contains($op_t, '<script>alert(1)</script>') && !str_contains($op_t, '<img src=x onerror') && !str_contains($op_t, '<b>tebal</b>') && str_contains($op_t, '&lt;script&gt;'));
$op_l = req($jar_op, 'GET', '/operator/index.php')['b'];
cek('XSS: judul di daftar Operator di-escape', !str_contains($op_l, '<script>alert(1)</script>') && str_contains($op_l, '&lt;script&gt;'));
$jb = klien(); $kode = [];
for ($i = 0; $i < 12; $i++) {
    $tk = token(req($jb, 'GET', '/lacak.php')['b']);
    $kode[] = req($jb, 'POST', '/lacak.php', ['_token' => $tk, 'aksi' => 'masuk', 'resi' => 'MND-BBBBBBBB', 'pin' => sprintf('%08d', $i)])['s'];
}
$akhir = req($jb, 'GET', '/lacak.php')['b'];
cek('tebakan PIN berulang dibatasi', in_array(429, $kode, true) || str_contains($akhir, 'Terlalu banyak') || str_contains($akhir, 'beberapa menit'));

echo "IDOR dan penyaji berkas\n";
$lamp_demo = db_satu('SELECT l.id, l.tiket_id FROM lampiran l WHERE l.tiket_id <> ? AND l.dibuang_pada IS NULL ORDER BY l.id LIMIT 1', [$t_uji['id']]);
$lamp_sendiri = $lamp['id'];
cek('lampiran: anonim = 404', req(klien(), 'GET', '/lampiran.php?id=' . $lamp_sendiri)['s'] === 404);
$r = req($jl3, 'GET', '/lampiran.php?id=' . $lamp_sendiri);
cek('lampiran: pemilik (sesi lacak) = 200 image/jpeg + nosniff + no-store', $r['s'] === 200 && str_starts_with($r['h']['content-type'] ?? '', 'image/jpeg') && ($r['h']['x-content-type-options'] ?? '') === 'nosniff' && str_contains($r['h']['cache-control'] ?? '', 'no-store'));
cek('lampiran milik tiket lain dari sesi lacak warga = 404 (IDOR)', req($jl3, 'GET', '/lampiran.php?id=' . $lamp_demo['id'])['s'] === 404);
cek('lampiran: Operator = 200', req($jar_op, 'GET', '/lampiran.php?id=' . $lamp_demo['id'])['s'] === 200);
cek('lampiran: Pimpinan = 404 (bukan hak Pimpinan)', req($jar_pm, 'GET', '/lampiran.php?id=' . $lamp_demo['id'])['s'] === 404);
foreach (['../../config/config.sample.php', '1;DROP TABLE tiket', '-1', '99999', '1%00', 'abc'] as $x) {
    cek("lampiran id aneh ditolak: $x", in_array(req($jar_op, 'GET', '/lampiran.php?id=' . rawurlencode($x))['s'], [400, 404], true));
}
cek('tabel tiket masih ada setelah percobaan injeksi', (int) db_nilai('SELECT COUNT(*) FROM tiket') > 0);
$tkop = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $t_uji['id'])['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $t_uji['id'], ['_token' => $tkop, 'aksi' => 'buang', 'id' => (string) $lamp_sendiri, 'alasan' => 'Uji pembuangan lampiran']);
cek('lampiran dibuang: berkas hilang dari disk, akses = 410', !is_file(lampiran_jalur((string) $lamp['nama_simpan'], (string) $lamp['mime'])) && req($jl3, 'GET', '/lampiran.php?id=' . $lamp_sendiri)['s'] === 410);
cek('Operator tidak bisa membuang lampiran lewat tiket lain (IDOR antar tiket)', (function () use ($jar_op, $lamp_demo, $t_uji) {
    $tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $t_uji['id'])['b']);
    req($jar_op, 'POST', '/operator/tiket.php?id=' . $t_uji['id'], ['_token' => $tk, 'aksi' => 'buang', 'id' => (string) $lamp_demo['id'], 'alasan' => 'coba silang']);
    return db_satu('SELECT dibuang_pada FROM lampiran WHERE id = ?', [$lamp_demo['id']])['dibuang_pada'] === null;
})());
cek('foto wakil publik: 200 image/jpeg', ($r = req(klien(), 'GET', '/foto.php?id=1'))['s'] === 200 && str_starts_with($r['h']['content-type'] ?? '', 'image/jpeg'));
cek('foto.php id tak ada dan jalur aneh = 404', req(klien(), 'GET', '/foto.php?id=9999')['s'] === 404 && req(klien(), 'GET', '/foto.php?id=../../etc/passwd')['s'] === 404);

echo "Halaman publik dan verifikasi\n";
$tayang = db_satu("SELECT resi FROM tiket WHERE moderasi = 'tayang' AND tampil_publik = 1 LIMIT 1");
$tahan = db_satu("SELECT resi FROM tiket WHERE moderasi = 'ditahan' LIMIT 1");
$privat = db_satu('SELECT resi FROM tiket WHERE tampil_publik = 0 LIMIT 1');
$r = req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $tayang['resi']);
cek('aspirasi-detail tayang = 200, tanpa PIN/hash PIN/foto', $r['s'] === 200 && !str_contains($r['b'], 'pin_hash') && !str_contains($r['b'], 'lampiran.php'));
cek('aspirasi-detail ditahan = 404', req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $tahan['resi'])['s'] === 404);
cek('aspirasi-detail tidak-tampil-publik = 404', req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $privat['resi'])['s'] === 404);
cek('aspirasi-detail resi sembarang = 404', req(klien(), 'GET', '/aspirasi-detail.php?resi=' . rawurlencode("' OR 1=1 --"))['s'] === 404);
$ag = req(klien(), 'GET', '/aspirasi.php');
cek('daftar aspirasi tidak memuat tiket ditahan atau tidak-tampil', $ag['s'] === 200 && !str_contains($ag['b'], $tahan['resi']) && !str_contains($ag['b'], $privat['resi']));
$vd = req(klien(), 'GET', '/verifikasi-data.php?resi=' . $tayang['resi']);
$js = json_decode($vd['b'], true);
cek('verifikasi-data: JSON tanpa PIN/hash PIN/isi aspirasi', $vd['s'] === 200 && is_array($js) && !str_contains($vd['b'], 'pin') && !str_contains($vd['b'], 'Mohon ditindaklanjuti'));
cek('verifikasi-data: resi tak ada = 404', req(klien(), 'GET', '/verifikasi-data.php?resi=MND-ZZZZZZZZ')['s'] === 404);
cek('anchors.json bisa diunduh publik', req(klien(), 'GET', '/anchors.php')['s'] === 200);
$tr = req(klien(), 'GET', '/transparansi.php');
cek('transparansi 200 dan tanpa placeholder [N]', $tr['s'] === 200 && !str_contains($tr['b'], '[N]'));
foreach (['/', '/aspirasi.php', '/daftar-wakil.php', '/profil-wakil.php?id=1', '/cara-kerja.php', '/verifikasi.php', '/kirim.php', '/lacak.php', '/login.php', '/bantuan.php', '/tentang.php'] as $h) {
    $r = req(klien(), 'GET', $h); $bad = $r['s'] !== 200 || preg_match('/(Warning|Notice|Fatal error|Stack trace|Deprecated):/', $r['b']);
    cek("halaman publik $h 200 tanpa galat PHP", !$bad);
}
cek('profil-wakil id tak ada = 404', req(klien(), 'GET', '/profil-wakil.php?id=9999')['s'] === 404);

echo "Meja Operator: aksi nyata\n";
$tiket_b = db_satu("SELECT id FROM tiket WHERE status = 'Diterima' AND resi <> ? LIMIT 1", [$resi_uji]);
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $tiket_b['id'])['b']);
$r = req($jar_op, 'POST', '/operator/tiket.php?id=' . $tiket_b['id'], ['_token' => $tk, 'aksi' => 'status', 'status' => 'Selesai', 'catatan' => 'lompat']);
cek('transisi status lompat (Diterima -> Selesai) ditolak', db_satu('SELECT status FROM tiket WHERE id = ?', [$tiket_b['id']])['status'] === 'Diterima');
$r = req($jar_op, 'POST', '/operator/tiket.php?id=' . $tiket_b['id'], ['_token' => $tk, 'aksi' => 'status', 'status' => 'Diverifikasi Komisi', 'catatan' => 'Sudah diverifikasi komisi terkait.']);
cek('transisi sah diterima, masuk log dan riwayat', db_satu('SELECT status FROM tiket WHERE id = ?', [$tiket_b['id']])['status'] === 'Diverifikasi Komisi' && (int) db_nilai("SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ? AND aksi = 'Status diubah'", [$tiket_b['id']]) === 1);
$r = req($jar_op, 'POST', '/operator/tiket.php?id=' . $tiket_b['id'], ['_token' => $tk, 'aksi' => 'status', 'status' => 'Dibahas rapat', 'catatan' => '']);
cek('catatan resmi wajib diisi', db_satu('SELECT status FROM tiket WHERE id = ?', [$tiket_b['id']])['status'] === 'Diverifikasi Komisi');
$r = req($jar_op, 'POST', '/operator/tiket.php?id=' . $tiket_b['id'], ['_token' => $tk, 'aksi' => 'balas', 'pesan' => 'Balasan uji Sekretariat']);
cek('balasan Operator tersimpan', (int) db_nilai("SELECT COUNT(*) FROM pesan WHERE tiket_id = ? AND pengirim = 'sekretariat' AND isi = 'Balasan uji Sekretariat'", [$tiket_b['id']]) === 1);
$menunggu = db_satu("SELECT id FROM tiket WHERE moderasi = 'menunggu' AND tampil_publik = 1 LIMIT 1");
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $menunggu['id'])['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $menunggu['id'], ['_token' => $tk, 'aksi' => 'tahan', 'alasan' => '']);
cek('menahan tanpa alasan ditolak', db_satu('SELECT moderasi FROM tiket WHERE id = ?', [$menunggu['id']])['moderasi'] === 'menunggu');
req($jar_op, 'POST', '/operator/tiket.php?id=' . $menunggu['id'], ['_token' => $tk, 'aksi' => 'tahan', 'alasan' => 'Perlu disamarkan']);
cek('menahan dengan alasan berhasil', db_satu('SELECT moderasi FROM tiket WHERE id = ?', [$menunggu['id']])['moderasi'] === 'ditahan');
$hal = req($jar_op, 'GET', '/operator/tiket.php?id=' . $menunggu['id'])['b'];
cek('tiket ditahan: tombol Tahan nonaktif, Tayangkan aktif', preg_match('/data-aksi="tahan"[^>]*\sdisabled/', $hal) === 1 && preg_match('/data-aksi="tayang"[^>]*\sdisabled/', $hal) === 0);
$tayang_id = db_satu("SELECT id FROM tiket WHERE moderasi = 'tayang' AND tampil_publik = 1 LIMIT 1");
$hal = req($jar_op, 'GET', '/operator/tiket.php?id=' . $tayang_id['id'])['b'];
cek('tiket tayang: tombol Tayangkan nonaktif, Tahan aktif', preg_match('/data-aksi="tayang"[^>]*\sdisabled/', $hal) === 1 && preg_match('/data-aksi="tahan"[^>]*\sdisabled/', $hal) === 0);
$privat_id = db_satu('SELECT id FROM tiket WHERE tampil_publik = 0 LIMIT 1');
$tk = token(req($jar_op, 'GET', '/operator/index.php')['b']);
req($jar_op, 'POST', '/operator/index.php', ['_token' => $tk, 'aksi' => 'massal-tayang', 'ids' => [(string) $privat_id['id']]]);
cek('aksi massal tidak bisa menayangkan tiket yang tidak diizinkan pelapornya', db_satu('SELECT moderasi FROM tiket WHERE id = ?', [$privat_id['id']])['moderasi'] !== 'tayang');
$tk = token(req($jar_op, 'GET', '/operator/wakil.php')['b']);
$sebelum = (int) db_nilai('SELECT COUNT(*) FROM anggota');
$r = req($jar_op, 'POST', '/operator/wakil.php', ['_token' => $tk, 'aksi' => 'simpan', 'id' => '', 'nama' => 'Wakil Uji <b>x</b>', 'dapil' => '1', 'komisi' => 'A', 'fraksi' => 'F', 'jabatan' => '', 'periode_mulai' => '2024', 'periode_akhir' => '2029', 'kontak_kantor' => '', 'reses_mulai' => ['2030-01-01'], 'reses_selesai' => ['2030-01-05'], 'reses_lokasi' => ['Aula']], ['foto' => [[gambar_jpeg(90, 120), 'f.jpg', 'image/jpeg']]]);
cek('tambah wakil + foto + reses', (int) db_nilai('SELECT COUNT(*) FROM anggota') === $sebelum + 1);
$r = req($jar_op, 'POST', '/operator/wakil.php', ['_token' => $tk, 'aksi' => 'simpan', 'id' => '', 'nama' => 'Wakil Salah', 'dapil' => '77', 'komisi' => 'A']);
cek('wakil dengan Dapil tak ada ditolak', (int) db_nilai('SELECT COUNT(*) FROM anggota') === $sebelum + 1);
$tk = token(req($jar_op, 'GET', '/operator/akun.php')['b']);
$id_op = (int) db_nilai('SELECT id FROM pengguna WHERE username = ?', [$OP[0]]);
req($jar_op, 'POST', '/operator/akun.php', ['_token' => $tk, 'aksi' => 'nonaktif', 'id' => (string) $id_op]);
cek('Operator tidak bisa menonaktifkan akun sendiri', (int) db_nilai('SELECT aktif FROM pengguna WHERE id = ?', [$id_op]) === 1);
$tk = token(req($jar_op, 'GET', '/operator/pengaturan.php')['b']);
req($jar_op, 'POST', '/operator/pengaturan.php', ['_token' => $tk, 'awalan_resi' => 'mnd', 'sla_hari' => '0', 'zona_waktu' => 'XYZ', 'jenis_wilayah' => 'Kabupaten', 'kabupaten' => 'X', 'lembaga' => 'Y', 'sekretariat' => 'Z']);
cek('pengaturan tidak sah ditolak (awalan huruf kecil, SLA 0, zona palsu)', situs('awalan_resi', false) !== 'mnd');
cek('rantai tetap utuh setelah semua aksi Operator', rantai_periksa_semua()['utuh']);

echo "Keutuhan riwayat: Lacak, Detail Operator, Detail publik, Verifikasi\n";
function lacak_buka(string $resi, string $pin): string
{
    $j = klien(); reset_laju();
    $r = req($j, 'GET', '/lacak.php');
    req($j, 'POST', '/lacak.php', ['_token' => token($r['b']), 'aksi' => 'masuk', 'resi' => $resi, 'pin' => $pin]);
    return $j;
}
function snap_tiket(int $id): array
{
    return ['tiket' => db_satu('SELECT status, judul, isi FROM tiket WHERE id = ?', [$id]), 'log' => db_semua('SELECT * FROM log_rantai WHERE tiket_id = ? ORDER BY id', [$id]), 'riw' => db_semua('SELECT * FROM riwayat_status WHERE tiket_id = ? ORDER BY id', [$id])];
}
function pulih_tiket(int $id, array $s): void
{
    db_jalankan('UPDATE tiket SET status = ?, judul = ?, isi = ? WHERE id = ?', [$s['tiket']['status'], $s['tiket']['judul'], $s['tiket']['isi'], $id]);
    foreach ($s['log'] as $l) {
        db_jalankan('UPDATE log_rantai SET aksi=?, pelaku=?, ringkasan=?, status=?, catatan_digest=?, konten_digest=?, hash_sebelumnya=?, hash=?, dibuat_pada=? WHERE id=?',
            [$l['aksi'], $l['pelaku'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest'], $l['hash_sebelumnya'], $l['hash'], $l['dibuat_pada'], $l['id']]);
    }
    db_jalankan('DELETE FROM riwayat_status WHERE tiket_id = ?', [$id]);
    foreach ($s['riw'] as $r) {
        db_jalankan('INSERT INTO riwayat_status (id, tiket_id, status, catatan, pelaku, log_id, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?, ?)', [$r['id'], $r['tiket_id'], $r['status'], $r['catatan'], $r['pelaku'], $r['log_id'], $r['dibuat_pada']]);
    }
}
function hitung_ulang_tiket(int $id): void
{
    $sebelum = HASH_AWAL;
    foreach (rantai_langkah($id) as $l) {
        $h = rantai_hash($sebelum, $l['aksi'], $l['pelaku'], $l['dibuat_pada'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest']);
        db_jalankan('UPDATE log_rantai SET hash_sebelumnya = ?, hash = ? WHERE id = ?', [$sebelum, $h, $l['id']]);
        $sebelum = $h;
    }
}
function tiga_tampilan(string $resi, string $pin, int $id): array
{
    global $jar_op;
    return ['lacak' => req(lacak_buka($resi, $pin), 'GET', '/lacak.php')['b'], 'operator' => req($jar_op, 'GET', '/operator/tiket.php?id=' . $id)['b'],
        'json' => json_decode(req(klien(), 'GET', '/verifikasi-data.php?resi=' . $resi)['b'], true)];
}
$resiA = (string) situs('uji_warga_resi'); $pinA = (string) situs('uji_warga_pin');
$idA = (int) db_nilai('SELECT id FROM tiket WHERE resi = ?', [$resiA]);
$ka = rantai_periksa_tiket($idA);
cek('(prasyarat) tiket demo untuk juri ada dan SELURUH langkahnya sudah tersegel', $idA > 0 && $ka['segel']['status'] === 'utuh' && $ka['utuh']);
$v = tiga_tampilan($resiA, $pinA, $idA);
cek('tiket normal: Lacak "Riwayat utuh" tanpa peringatan', str_contains($v['lacak'], 'Riwayat utuh') && !str_contains($v['lacak'], 'tidak cocok dengan segel') && str_contains($v['lacak'], 'sudah tersegel harian'));
cek('tiket normal: Detail Operator "Riwayat utuh"', str_contains($v['operator'], 'Riwayat utuh') && !str_contains($v['operator'], 'Riwayat tidak cocok dengan segel'));
cek('tiket normal: Verifikasi (JSON) tampilan utuh dan semua langkah tersegel', $v['json']['pemeriksaan']['tampilan']['utuh'] === true && $v['json']['pemeriksaan']['segel']['status'] === 'utuh' && array_unique(array_column($v['json']['langkah'], 'segel')) === ['tersegel']);
cek('tiket normal: catatan resmi tahap tampil di Lacak', str_contains($v['lacak'], 'Catatan: Tiket diterima sistem.'));

$vb = tiga_tampilan($resi_uji, $pin_uji, (int) $t_uji['id']);
cek('tiket baru hari ini: Lacak tetap "Riwayat utuh" dan menyebut "belum tersegel"', str_contains($vb['lacak'], 'Riwayat utuh') && str_contains($vb['lacak'], 'belum tersegel') && !str_contains($vb['lacak'], 'tidak cocok dengan segel'));
cek('tiket baru hari ini: Detail Operator utuh', str_contains($vb['operator'], 'Riwayat utuh') && !str_contains($vb['operator'], 'Riwayat tidak cocok dengan segel'));
cek('tiket baru hari ini: Verifikasi menandai "belum", bukan "tidak_cocok"', $vb['json']['pemeriksaan']['segel']['status'] === 'belum' && $vb['json']['pemeriksaan']['tampilan']['utuh'] === true && array_unique(array_column($vb['json']['langkah'], 'segel')) === ['belum']);

$snapA = snap_tiket($idA);
$id_riw_a = (int) $snapA['riw'][count($snapA['riw']) - 1]['id'];
$catatan_a = (string) $snapA['riw'][count($snapA['riw']) - 1]['catatan'];
$ubahan = [
    'riwayat_status.status' => fn () => db_jalankan("UPDATE riwayat_status SET status = 'Selesai' WHERE id = ?", [$id_riw_a]),
    'riwayat_status.catatan' => fn () => db_jalankan("UPDATE riwayat_status SET catatan = 'CATATAN-PALSU-UJI' WHERE id = ?", [$id_riw_a]),
    'riwayat_status.pelaku' => fn () => db_jalankan("UPDATE riwayat_status SET pelaku = 'Pelapor' WHERE id = ?", [$id_riw_a]),
    'riwayat_status.dibuat_pada' => fn () => db_jalankan("UPDATE riwayat_status SET dibuat_pada = '2026-01-01 00:00:00' WHERE id = ?", [$id_riw_a]),
    'riwayat_status (baris dihapus)' => fn () => db_jalankan('DELETE FROM riwayat_status WHERE id = ?', [$id_riw_a]),
    'tiket.status' => fn () => db_jalankan("UPDATE tiket SET status = 'Selesai' WHERE id = ?", [$idA]),
    'tiket.isi' => fn () => db_jalankan("UPDATE tiket SET isi = 'ISI-PALSU-UJI diganti langsung di basis data' WHERE id = ?", [$idA]),
    'tiket.judul' => fn () => db_jalankan("UPDATE tiket SET judul = 'JUDUL-PALSU-UJI' WHERE id = ?", [$idA]),
    'log_rantai.ringkasan (hash tidak dihitung ulang)' => fn () => db_jalankan("UPDATE log_rantai SET ringkasan = 'diubah langsung di DB' WHERE tiket_id = ? AND urutan = 1", [$idA]),
    'log_rantai.catatan_digest langkah pertama (hash tidak dihitung ulang)' => fn () => db_jalankan("UPDATE log_rantai SET catatan_digest = ? WHERE tiket_id = ? AND urutan = 1", [rantai_digest_catatan('lain'), $idA]),
];
foreach ($ubahan as $nama => $rusak) {
    $rusak();
    $v = tiga_tampilan($resiA, $pinA, $idA);
    $json = $v['json'];
    $prev = $json['genesis']; $rantai_ok = true;
    foreach ($json['langkah'] as $l) { if (rantai_hash($prev, $l['aksi'], $l['pelaku'], $l['waktu'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest']) !== $l['hash']) { $rantai_ok = false; } $prev = $l['hash']; }
    $verif_tidak_utuh = !$rantai_ok || $json['pemeriksaan']['tampilan']['utuh'] === false || $json['pemeriksaan']['segel']['status'] === 'tidak_cocok';
    cek("ubah $nama: Lacak menyatakan tidak cocok, menyebut resi, dan tidak lagi berkata utuh", str_contains($v['lacak'], 'Riwayat tidak cocok dengan segel. Hubungi sekretariat dengan menyebut nomor resi') && str_contains($v['lacak'], $resiA) && !str_contains($v['lacak'], 'Riwayat utuh'));
    cek("ubah $nama: Detail Operator menyatakan tidak cocok", str_contains($v['operator'], 'Riwayat tidak cocok dengan segel') && !str_contains($v['operator'], '>Riwayat utuh<'));
    cek("ubah $nama: Verifikasi menyatakan tidak utuh", $verif_tidak_utuh);
    cek("ubah $nama: teks palsu tidak pernah tampil di Lacak maupun Operator", !str_contains($v['lacak'], 'CATATAN-PALSU-UJI') && !str_contains($v['operator'], 'CATATAN-PALSU-UJI'));
    if (str_starts_with($nama, 'tiket.isi') || str_starts_with($nama, 'tiket.judul')) {
        cek("ubah $nama: Verifikasi menyebut isi/judul tidak cocok (konten), Operator menjelaskan sebabnya", $json['pemeriksaan']['konten']['utuh'] === false && str_contains($v['operator'], 'Judul atau isi aspirasi tidak cocok dengan digest berkunci') && str_contains($v['lacak'], 'Judul atau isi aspirasi tidak cocok dengan segelnya'));
    } else {
        cek("ubah $nama: bukan masalah isi, jadi Verifikasi tidak menuduh isi", ($json['pemeriksaan']['konten']['utuh'] ?? null) === true);
    }
    pulih_tiket($idA, $snapA);
}
cek('setelah semua pemalsuan dipulihkan, tiket demo kembali utuh di Lacak dan Operator', (function () use ($resiA, $pinA, $idA) { $v = tiga_tampilan($resiA, $pinA, $idA); return str_contains($v['lacak'], 'Riwayat utuh') && str_contains($v['operator'], 'Riwayat utuh'); })());

db_jalankan("UPDATE riwayat_status SET catatan = 'CATATAN-PALSU-UJI' WHERE id = ?", [(int) $snapA['riw'][0]['id']]);
db_jalankan('UPDATE log_rantai SET catatan_digest = ? WHERE id = ?', [rantai_digest_catatan('CATATAN-PALSU-UJI'), (int) $snapA['riw'][0]['log_id']]);
hitung_ulang_tiket($idA);
$kp = rantai_periksa_tiket($idA);
$v = tiga_tampilan($resiA, $pinA, $idA);
cek('(prasyarat) pemalsuan konsisten lolos hash berantai dan kecocokan tampilan', $kp['rantai']['utuh'] && $kp['tampilan']['utuh']);
cek('pemalsuan konsisten: Lacak menyatakan "tidak cocok dengan segel harian"', str_contains($v['lacak'], 'tidak cocok dengan segel harian') && str_contains($v['lacak'], 'Riwayat tidak cocok dengan segel') && !str_contains($v['lacak'], 'CATATAN-PALSU-UJI'));
cek('pemalsuan konsisten: Detail Operator dan Verifikasi (segel dari server) menolaknya', str_contains($v['operator'], 'Riwayat tidak cocok dengan segel') && $v['json']['pemeriksaan']['segel']['status'] === 'tidak_cocok' && in_array('tidak_cocok', array_column($v['json']['langkah'], 'segel'), true));
cek('pemalsuan konsisten: Pimpinan menolak lewat segel harian', str_contains(req($jar_pm, 'GET', '/pimpinan/index.php')['b'], 'SEGEL HARIAN BERMASALAH'));
pulih_tiket($idA, $snapA);
cek('...dipulihkan: kembali utuh dan Pimpinan RANTAI UTUH', str_contains(tiga_tampilan($resiA, $pinA, $idA)['lacak'], 'Riwayat utuh') && str_contains(req($jar_pm, 'GET', '/pimpinan/index.php')['b'], 'RANTAI UTUH'));

$pub = db_satu("SELECT t.id, t.resi, r.id AS riw FROM tiket t JOIN riwayat_status r ON r.tiket_id = t.id AND r.status <> 'Diterima' WHERE t.tampil_publik = 1 AND t.moderasi = 'tayang' ORDER BY t.id LIMIT 1");
cek('(prasyarat) ada aspirasi publik dengan tanggapan resmi', (bool) $pub);
$snapP = snap_tiket((int) $pub['id']);
$normal = req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $pub['resi'])['b'];
cek('Detail publik normal: tanggapan resmi tampil dan riwayat utuh', str_contains($normal, 'DITULIS SEKRETARIAT') && str_contains($normal, 'Riwayat utuh'));
db_jalankan("UPDATE riwayat_status SET catatan = 'CATATAN-PALSU-UJI' WHERE id = ?", [(int) $pub['riw']]);
$rusak = req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $pub['resi'])['b'];
cek('Detail publik: catatan diubah lewat SQL -> teks palsu tidak tampil, tanggapan ditahan, riwayat tidak cocok', !str_contains($rusak, 'CATATAN-PALSU-UJI') && str_contains($rusak, 'ditahan sementara') && str_contains($rusak, 'Riwayat tidak cocok dengan segel'));
pulih_tiket((int) $pub['id'], $snapP);
db_jalankan("UPDATE tiket SET isi = 'ISI-PALSU-UJI diganti langsung di basis data', judul = 'JUDUL-PALSU-UJI' WHERE id = ?", [(int) $pub['id']]);
$rusak_isi = req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $pub['resi'])['b'];
cek('Detail publik: judul dan isi diubah lewat SQL -> teks palsu TIDAK tampil, isi ditahan, riwayat tidak cocok dengan segel', !str_contains($rusak_isi, 'ISI-PALSU-UJI') && !str_contains($rusak_isi, 'JUDUL-PALSU-UJI') && str_contains($rusak_isi, 'Isi ditahan sementara') && str_contains($rusak_isi, 'Riwayat tidak cocok dengan segel'));
cek('Pimpinan menyebut tiket yang isinya tidak cocok dengan log', str_contains(req($jar_pm, 'GET', '/pimpinan/index.php')['b'], 'RIWAYAT TIDAK COCOK DENGAN LOG') && str_contains(req($jar_pm, 'GET', '/pimpinan/index.php')['b'], 'Judul atau isi aspirasi tidak cocok'));
pulih_tiket((int) $pub['id'], $snapP);
cek('isi dipulihkan: Detail publik tampil normal lagi', str_contains(req(klien(), 'GET', '/aspirasi-detail.php?resi=' . $pub['resi'])['b'], 'Riwayat utuh'));

$tA = db_satu('SELECT judul, isi FROM tiket WHERE id = ?', [$idA]);
foreach ([[$resiA, $pinA, (string) $tA['judul'], (string) $tA['isi'], $catatan_a], [$resi_uji, $pin_uji, 'XSS', 'Isi uji HTTP', 'Tiket diterima sistem.']] as [$rs, $pn, $judul, $isi, $cat]) {
    $mentah = req(klien(), 'GET', '/verifikasi-data.php?resi=' . $rs)['b'];
    cek("Verifikasi publik $rs: tanpa PIN, judul, dan isi aspirasi", !str_contains($mentah, $pn) && !str_contains($mentah, $judul) && !str_contains($mentah, $isi) && !str_contains($mentah, 'pin_hash') && !str_contains($mentah, 'nama_pelapor') && !str_contains($mentah, 'kontak'));
    cek("Verifikasi publik $rs: isi catatan tidak dikirim (hanya digest), tanpa CHAIN_KEY atau tanda HMAC", ($cat === '' || !str_contains($mentah, $cat)) && str_contains($mentah, '"catatan_digest"') && !str_contains($mentah, CHAIN_KEY) && !str_contains($mentah, 'tanda_hmac'));
}
$js_publik = req(klien(), 'GET', '/assets/js/verifikasi.js')['b']; $hal_vf = req(klien(), 'GET', '/verifikasi.php')['b'];
cek('verifikasi.js dan verifikasi.php tidak memuat CHAIN_KEY; JS memakai status dan catatan_digest dalam rumus', !str_contains($js_publik, CHAIN_KEY) && !str_contains($hal_vf, CHAIN_KEY) && str_contains($js_publik, "l.status + '|' + l.catatan_digest + '|' + l.konten_digest") && str_contains($hal_vf, 'Segel harian'));

echo "Pimpinan: deteksi pemutusan\n";
$r = req($jar_pm, 'GET', '/pimpinan/index.php');
cek('Pimpinan melihat RANTAI UTUH', str_contains($r['b'], 'RANTAI UTUH') && !str_contains($r['b'], 'RANTAI TERPUTUS'));
$baris = db_satu('SELECT id, tiket_id FROM log_rantai ORDER BY id LIMIT 1 OFFSET 7');
db_jalankan("UPDATE log_rantai SET ringkasan = 'diubah langsung di DB' WHERE id = ?", [$baris['id']]);
$resi_rusak = db_satu('SELECT resi FROM tiket WHERE id = ?', [$baris['tiket_id']])['resi'];
$r = req($jar_pm, 'GET', '/pimpinan/index.php'); $lg = req($jar_pm, 'GET', '/pimpinan/log.php');
cek('Pimpinan melihat RANTAI TERPUTUS menyebut resi yang diubah', str_contains($r['b'], 'RANTAI TERPUTUS') && str_contains($r['b'], $resi_rusak) && str_contains($lg['b'], 'RANTAI TERPUTUS'));
$vd = json_decode(req(klien(), 'GET', '/verifikasi-data.php?resi=' . $resi_rusak)['b'], true);
$hitung_ulang = true; $prev = $vd['genesis'] ?? HASH_AWAL;
foreach ($vd['langkah'] ?? $vd['rantai'] ?? [] as $l) { if (rantai_hash($prev, $l['aksi'], $l['pelaku'], $l['waktu'] ?? $l['dibuat_pada'], $l['ringkasan'], $l['status'], $l['catatan_digest'], $l['konten_digest']) !== $l['hash']) { $hitung_ulang = false; } $prev = $l['hash']; }
cek('Verifikasi publik (hitung ulang dari data JSON) juga menemukan rantai terputus', $hitung_ulang === false);
$lb = req($jar_pm, 'GET', '/pimpinan/laporan-bulanan.php?bulan=2026-12'); $lb2 = req($jar_pm, 'GET', "/pimpinan/laporan-bulanan.php?bulan=" . rawurlencode("' OR 1=1"));
cek('laporan bulanan 200; parameter bulan buruk jatuh ke bulan berjalan', $lb['s'] === 200 && $lb2['s'] === 200 && !preg_match('/(Warning|Notice|Fatal error):/', $lb2['b']));

echo "Fitur tambahan: data pribadi, dukungan, gabung, catatan, templat, data terbuka, PWA\n";
balasan_isi_awal();
$f = req($jar_w, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji data pribadi'; $d['isi'] = 'Hubungi saya di 081234567890 atau budi@example.com soal saluran irigasi yang tersumbat.';
$sebelum = (int) db_nilai('SELECT COUNT(*) FROM tiket'); reset_laju();
$r = req($jar_w, 'POST', '/kirim.php', $d);
cek('data pribadi + tampil publik ditolak server', (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);
$f = req($jar_w, 'GET', '/kirim.php'); $d['_token'] = token($f['b']); unset($d['tampil_publik']); reset_laju();
$r = req($jar_w, 'POST', '/kirim.php', $d);
cek('data pribadi tanpa tampil publik tetap diterima (tidak dipajang)', (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum + 1);
cek('pii_deteksi: NIK, telepon, surel, dan teks biasa', pii_deteksi('NIK 3323 0112 3456 7890') === ['NIK/nomor 16 angka'] && in_array('nomor telepon', pii_deteksi('+62 812-3456-7890'), true) && pii_deteksi('a@b.id') === ['alamat surel'] && pii_deteksi('Jalan rusak 12 meter di RT 03 sejak 2025') === []);
$kir = req($jar_w, 'GET', '/kirim.php');
cek('formulir memuat data kategori JSON + skrip bantu tanpa inline', str_contains($kir['b'], 'id="data-kategori"') && str_contains($kir['b'], 'kirim-bantu.js') && str_contains($kir['b'], 'irigasi'));

$r = req($ANON, 'GET', '/data-terbuka.php');
cek('data terbuka 200 memuat median, peta panas, dan unduhan', $r['s'] === 200 && str_contains($r['b'], 'Median waktu selesai') && str_contains($r['b'], 'class="panas"') && str_contains($r['b'], 'format=csv'));
$csv = req($ANON, 'GET', '/data-terbuka-unduh.php?format=csv');
cek('CSV agregat: header benar, ada baris, tanpa resi/judul', $csv['s'] === 200 && str_starts_with($csv['b'], "bulan,dapil,komisi,diterima,selesai") && substr_count($csv['b'], "\n") > 2 && !preg_match('/MND-|http|@/', $csv['b']));
$js = json_decode(req($ANON, 'GET', '/data-terbuka-unduh.php?format=json')['b'], true);
cek('JSON agregat valid dan jumlahnya sama dengan jumlah tiket', is_array($js) && array_sum(array_column($js['data'], 'diterima')) === (int) db_nilai('SELECT COUNT(*) FROM tiket'));
cek('format tak dikenal = 404', req($ANON, 'GET', '/data-terbuka-unduh.php?format=sql')['s'] === 404);
cek('peta panas: jumlah semua kecamatan = jumlah tiket', array_sum(array_column(peta_panas_kecamatan(3650), 'jumlah')) === (int) db_nilai('SELECT COUNT(*) FROM tiket WHERE kecamatan_id IS NOT NULL'));
$rk = respon_per_komisi();
cek('median respons per Komisi tidak negatif', $rk && !array_filter($rk, fn ($x) => $x['median'] !== null && $x['median'] < 0));
$mf = json_decode(req($ANON, 'GET', '/manifest.php')['b'], true);
cek('manifest PWA valid dengan ikon 192 dan 512', ($mf['display'] ?? '') === 'standalone' && count($mf['icons'] ?? []) === 4 && in_array('512x512', array_column($mf['icons'], 'sizes'), true));
$sw = req($ANON, 'GET', '/sw.js');
cek('service worker hanya menyimpan /assets/ dan tidak menyimpan halaman dinamis', $sw['s'] === 200 && str_contains($sw['b'], "'/assets/'") && !preg_match('/(lacak|operator|pimpinan)\.php/i', explode("addEventListener('push'", $sw['b'])[0]));
cek('halaman offline dan ikon PNG tersaji', req($ANON, 'GET', '/offline.html')['s'] === 200 && str_starts_with(req($ANON, 'GET', '/assets/img/ikon-192.png')['b'], "\x89PNG"));

$pub = db_satu("SELECT id, resi FROM tiket WHERE tampil_publik = 1 AND moderasi = 'tayang' AND digabung_ke IS NULL ORDER BY id LIMIT 1");
$jar_d = klien(); reset_laju();
$hal = req($jar_d, 'GET', '/aspirasi-detail.php?resi=' . $pub['resi']);
cek('halaman detail memuat tombol dukungan', str_contains($hal['b'], 'Saya juga mengalami'));
$tk = token($hal['b']); $sebelum = dukungan_jumlah((int) $pub['id']);
req($jar_d, 'POST', '/aspirasi-detail.php?resi=' . $pub['resi'], ['_token' => $tk]);
req($jar_d, 'POST', '/aspirasi-detail.php?resi=' . $pub['resi'], ['_token' => $tk]);
cek('dukungan dihitung satu kali per jaringan', dukungan_jumlah((int) $pub['id']) === $sebelum + 1);
cek('POST dukungan tanpa token CSRF = 403', req($jar_d, 'POST', '/aspirasi-detail.php?resi=' . $pub['resi'], [])['s'] === 403);
cek('IP mentah tidak tersimpan di tabel dukungan', (int) db_nilai("SELECT COUNT(*) FROM dukungan WHERE kunci_hash LIKE '%127.0.0.1%'") === 0);
$priv = db_satu('SELECT id, resi FROM tiket WHERE tampil_publik = 0 LIMIT 1');
$r = req($jar_d, 'POST', '/aspirasi-detail.php?resi=' . $priv['resi'], ['_token' => $tk]);
cek('aspirasi non-publik tidak bisa didukung (404, tak ada baris)', $r['s'] === 404 && dukungan_jumlah((int) $priv['id']) === 0);
cek('laju dukungan: lewat batas ditolak', (function () { reset_laju(); for ($i = 0; $i < DUKUNG_MAKS_PER_JAM; $i++) { laju_catat('dukung', ip_klien()); } return laju_terlampaui('dukung', ip_klien(), DUKUNG_MAKS_PER_JAM, 3600); })());
reset_laju();

$kandidat = db_semua("SELECT id, resi FROM tiket WHERE status <> 'Selesai' AND tampil_publik = 1 AND moderasi = 'tayang' AND digabung_ke IS NULL ORDER BY id LIMIT 3");
[$ta, $tb, $tc] = [$kandidat[0], $kandidat[1], $kandidat[2]];
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $ta['id'])['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $ta['id'], ['_token' => $tk, 'aksi' => 'catatan', 'isi' => 'RAHASIA-INTERNAL-XYZ <b>x</b>']);
$op = req($jar_op, 'GET', '/operator/tiket.php?id=' . $ta['id']);
cek('catatan internal tampil di Operator (di-escape)', str_contains($op['b'], 'RAHASIA-INTERNAL-XYZ') && !str_contains($op['b'], '<b>x</b>'));
$publik = req($ANON, 'GET', '/aspirasi-detail.php?resi=' . $ta['resi']); $ver = req($ANON, 'GET', '/verifikasi-data.php?resi=' . $ta['resi']);
cek('catatan internal TIDAK bocor ke halaman publik atau data verifikasi', !str_contains($publik['b'] . $ver['b'], 'RAHASIA-INTERNAL'));
cek('Pimpinan tidak bisa menambah catatan (403)', req($jar_pm, 'POST', '/operator/tiket.php?id=' . $ta['id'], ['_token' => $tk, 'aksi' => 'catatan', 'isi' => 'x'])['s'] !== 200);
cek('catatan kosong ditolak', catatan_tambah((int) $ta['id'], 'Operator', '   ') !== null);
cek('tiket Operator memuat pilihan templat balasan', str_contains($op['b'], 'data-templat-ke="ps"') && str_contains($op['b'], 'Diterima, sedang diverifikasi'));
$tk = token(req($jar_op, 'GET', '/operator/balasan.php')['b']);
req($jar_op, 'POST', '/operator/balasan.php', ['_token' => $tk, 'aksi' => 'simpan', 'id' => '0', 'judul' => 'Templat uji', 'isi' => 'Isi templat uji', 'aktif' => '1']);
cek('templat baru tersimpan', (int) db_nilai("SELECT COUNT(*) FROM balasan_siap WHERE judul = 'Templat uji'") === 1);
req($jar_op, 'POST', '/operator/balasan.php', ['_token' => $tk, 'aksi' => 'simpan', 'id' => '0', 'judul' => '', 'isi' => 'x']);
cek('templat tanpa judul ditolak', (int) db_nilai("SELECT COUNT(*) FROM balasan_siap WHERE isi = 'x'") === 0);
cek('Pimpinan tidak bisa membuka halaman balasan', req($jar_pm, 'GET', '/operator/balasan.php')['s'] !== 200);

$lb = (int) db_nilai('SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ?', [$ta['id']]); $lbb = (int) db_nilai('SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ?', [$tb['id']]);
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $ta['id'])['b']);
cek('Pimpinan tidak bisa menggabungkan', req($jar_pm, 'POST', '/operator/tiket.php?id=' . $ta['id'], ['_token' => $tk, 'aksi' => 'gabung', 'resi_tujuan' => $tb['resi']])['s'] !== 200 && db_satu('SELECT digabung_ke FROM tiket WHERE id = ?', [$ta['id']])['digabung_ke'] === null);
foreach (['gabung ke diri sendiri' => $ta['resi'], 'resi tak ada' => 'MND-AAAAAAAA', 'format salah' => "x' OR 1=1"] as $nama => $nilai_resi) {
    req($jar_op, 'POST', '/operator/tiket.php?id=' . $ta['id'], ['_token' => $tk, 'aksi' => 'gabung', 'resi_tujuan' => $nilai_resi]);
    cek("gabung ditolak: $nama", db_satu('SELECT digabung_ke FROM tiket WHERE id = ?', [$ta['id']])['digabung_ke'] === null);
}
req($jar_op, 'POST', '/operator/tiket.php?id=' . $ta['id'], ['_token' => $tk, 'aksi' => 'gabung', 'resi_tujuan' => strtolower($tb['resi'])]);
$a = db_satu('SELECT status, digabung_ke, moderasi FROM tiket WHERE id = ?', [$ta['id']]);
cek('gabung berhasil: ditutup, ditahan, menunjuk tiket utama', $a['status'] === 'Selesai' && (int) $a['digabung_ke'] === (int) $tb['id'] && $a['moderasi'] === 'ditahan');
cek('rantai kedua tiket bertambah satu langkah dan tetap utuh', (int) db_nilai('SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ?', [$ta['id']]) === $lb + 1 && (int) db_nilai('SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ?', [$tb['id']]) === $lbb + 1 && rantai_periksa(rantai_langkah((int) $ta['id']))['utuh'] && rantai_periksa(rantai_langkah((int) $tb['id']))['utuh']);
$kg_a = rantai_periksa_tiket((int) $ta['id']); $kg_b = rantai_periksa_tiket((int) $tb['id']);
cek('gabung tiket lewat alur nyata: kedua tiket utuh penuh (hash, kecocokan riwayat, tiket.status Selesai untuk yang digabung)', $kg_a['utuh'] && $kg_b['utuh'] && db_satu('SELECT status FROM tiket WHERE id = ?', [$ta['id']])['status'] === 'Selesai' && in_array('Digabung', array_column($kg_a['langkah'], 'aksi'), true) && end($kg_a['linimasa'])['status'] === 'Selesai' && end($kg_a['linimasa'])['catatan_tampil'] === true);
cek('log publik tidak memuat resi tiket utama', !str_contains(req($ANON, 'GET', '/verifikasi-data.php?resi=' . $ta['resi'])['b'], $tb['resi']));
cek('tiket yang digabung hilang dari etalase publik', req($ANON, 'GET', '/aspirasi-detail.php?resi=' . $ta['resi'])['s'] === 404);
cek('tiket utama menghitung laporan yang digabung', tiket_jumlah_gabungan((int) $tb['id']) === 1);
cek('menggabung tiket yang sudah digabung ditolak', tiket_gabung((int) $ta['id'], (string) $tc['resi']) !== null);
cek('menggabung ke tiket yang sudah digabung ditolak', tiket_gabung((int) $tc['id'], (string) $ta['resi']) !== null);
cek('tiket yang digabung tidak bisa dinilai', penilaian_simpan((int) $ta['id'], 5) !== null);

$sel = db_satu("SELECT id FROM tiket WHERE status = 'Selesai' AND digabung_ke IS NULL LIMIT 1");
$belum = db_satu("SELECT id FROM tiket WHERE status <> 'Selesai' LIMIT 1");
cek('penilaian: tiket belum selesai ditolak', penilaian_simpan((int) $belum['id'], 5) !== null);
cek('penilaian: nilai di luar 1-5 ditolak', penilaian_simpan((int) $sel['id'], 6) !== null && penilaian_simpan((int) $sel['id'], 0) !== null);
cek('penilaian: sah sekali, kedua kali ditolak', penilaian_simpan((int) $sel['id'], 4) === null && penilaian_simpan((int) $sel['id'], 1) !== null);
$pr = penilaian_ringkas();
cek('ringkasan penilaian benar', $pr['jumlah'] === 1 && $pr['rata'] === 4.0);

$mt = tiket_menunggak(50);
cek('semua tiket menunggak memang melewati batas SLA dan belum selesai', !array_filter($mt, fn ($x) => $x['status'] === 'Selesai' || $x['batas_sla'] >= waktu_sekarang()));
$pm = req($jar_pm, 'GET', '/pimpinan/index.php');
cek('dasbor Pimpinan memuat menunggak, isu didukung, kepuasan, peta panas', $pm['s'] === 200 && str_contains($pm['b'], 'Menunggak melewati SLA') && str_contains($pm['b'], 'Isu paling didukung') && str_contains($pm['b'], 'Kepuasan pelapor') && str_contains($pm['b'], 'class="panas"'));
$kol = req($jar_op, 'GET', '/operator/index.php');
cek('daftar Operator punya kolom Dukungan', str_contains($kol['b'], '<th data-urut="angka">Dukungan</th>'));
cek('info juri tampil saat tampil_juri=1', str_contains(req($ANON, 'GET', '/login.php')['b'], 'Akun uji untuk juri'));
db_jalankan("UPDATE pengaturan SET nilai = '0' WHERE kunci = 'tampil_juri'");
$l1 = req($ANON, 'GET', '/login.php')['b']; $l2 = req(klien(), 'GET', '/lacak.php')['b'];
cek('info juri hilang dari Masuk dan Lacak saat tampil_juri=0 (tanpa resi/PIN bocor)', !str_contains($l1, 'Akun uji untuk juri') && !str_contains($l1, situs('uji_operator_sandi', false)) && !str_contains($l2, 'Untuk juri') && !str_contains($l2, situs('uji_warga_pin', false)));
db_jalankan("UPDATE pengaturan SET nilai = '1' WHERE kunci = 'tampil_juri'");
$l3 = req(klien(), 'GET', '/lacak.php?resi=' . $pub['resi']); $l4 = req(klien(), 'GET', '/lacak.php?resi=%22%3E%3Cscript%3E');
cek('Lacak mengisi resi dari QR; nilai jahat tidak dicetak', str_contains($l3['b'], 'value="' . $pub['resi'] . '"') && !str_contains($l4['b'], '<script>'));

echo "Temuan pengujian lanjutan\n";
$f = req(klien(), 'GET', '/kirim.php');
cek('Kirim: kotak anonim tercentang bawaan, blok identitas tersembunyi, tombol kirim ada id', preg_match('/name="anonim"[^>]*checked/', $f['b']) === 1 && str_contains($f['b'], 'id="identitas"') && str_contains($f['b'], 'id="tombol-kirim"'));
$jn = klien(); $f = req($jn, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); unset($d['anonim']); $d['judul'] = 'Uji identitas tanpa nama'; $d['nama'] = '';
$sebelum = (int) db_nilai('SELECT COUNT(*) FROM tiket'); reset_laju(); req($jn, 'POST', '/kirim.php', $d);
cek('tidak anonim tanpa nama ditolak', (int) db_nilai('SELECT COUNT(*) FROM tiket') === $sebelum);
$f = req($jn, 'GET', '/kirim.php'); $d['_token'] = token($f['b']); $d['judul'] = 'Uji identitas dengan nama'; $d['nama'] = 'Budi Uji'; $d['kontak'] = '081234567890';
reset_laju(); req($jn, 'POST', '/kirim.php', $d);
$t_id = db_satu("SELECT id, resi, nama_pelapor, kontak_pelapor, anonim FROM tiket WHERE judul = 'Uji identitas dengan nama'");
cek('tidak anonim + nama: tersimpan', $t_id && $t_id['nama_pelapor'] === 'Budi Uji' && (int) $t_id['anonim'] === 0);
$ot = req($jar_op, 'GET', '/operator/tiket.php?id=' . (int) $t_id['id']);
cek('Operator melihat nama pelapor', str_contains($ot['b'], 'Budi Uji'));
$pubh = req(klien(), 'GET', '/aspirasi.php') ['b'] . req(klien(), 'GET', '/transparansi.php')['b'] . req(klien(), 'GET', '/data-terbuka-unduh.php')['b'];
cek('nama pelapor tidak bocor ke halaman publik / data terbuka', !str_contains($pubh, 'Budi Uji') && !str_contains($pubh, '081234567890'));
$f = req($jn, 'GET', '/kirim.php'); $d['_token'] = token($f['b']); $d['judul'] = 'Uji anonim abaikan nama'; $d['anonim'] = '1'; $d['nama'] = 'Seharusnya Hilang';
reset_laju(); req($jn, 'POST', '/kirim.php', $d);
$an = db_satu("SELECT nama_pelapor, kontak_pelapor FROM tiket WHERE judul = 'Uji anonim abaikan nama'");
cek('anonim: nama dan kontak dari klien dibuang server', $an && ($an['nama_pelapor'] === null || $an['nama_pelapor'] === '') && ($an['kontak_pelapor'] === null || $an['kontak_pelapor'] === ''));
$pw = req(klien(), 'GET', '/profil-wakil.php');
cek('profil-wakil.php tanpa id = direktori semua wakil (200)', $pw['s'] === 200 && str_contains($pw['b'], 'foto.php?id='));
cek('profil-wakil.php?id=999999 tetap 404', req(klien(), 'GET', '/profil-wakil.php?id=999999')['s'] === 404);
cek('Kenali Wakilmu memuat tautan ke semua profil', str_contains(req(klien(), 'GET', '/kenali-wakilmu.php')['b'], 'profil-wakil.php'));
cek('lainnya.php (cadangan tanpa JS) 200 memuat Aspirasi Publik', ($ln = req(klien(), 'GET', '/lainnya.php'))['s'] === 200 && str_contains($ln['b'], 'Aspirasi Publik'));
cek('dasbor.php tanpa sesi petugas dialihkan ke login', ($ds = req(klien(), 'GET', '/dasbor.php'))['s'] === 303 && str_contains(lokasi($ds), 'login.php'));
cek('dasbor.php dengan sesi Operator menuju meja Operator', str_contains(lokasi(req($jar_op, 'GET', '/dasbor.php')), 'operator'));
$tabbar = req(klien(), 'GET', '/')['b'];
cek('tab bar HP: "Lainnya" menggantikan "Bantuan"', str_contains($tabbar, 'data-lainnya') && str_contains($tabbar, 'lembar-lainnya'));
$tr = req(klien(), 'GET', '/transparansi.php');
cek('Transparansi memuat blok aspirasi publik dan tautan semuanya', str_contains($tr['b'], 'Aspirasi publik terbaru') && str_contains($tr['b'], 'aspirasi.php'));
$pjar = klien(); $f = req($pjar, 'GET', '/login.php');
$ga = req($jar_op, 'GET', '/ganti-sandi.php');
cek('Ganti sandi: ada kolom kata sandi saat ini dan tautan di menu Operator', str_contains($ga['b'], 'name="lama"') && str_contains(req($jar_op, 'GET', '/operator/index.php')['b'], 'ganti-sandi.php') && str_contains(req($jar_pm, 'GET', '/pimpinan/index.php')['b'], 'ganti-sandi.php'));
$ak = req($jar_op, 'GET', '/operator/akun.php');
$r = req($jar_op, 'POST', '/operator/akun.php', ['_token' => token($ak['b']), 'aksi' => 'atur-sandi', 'username' => $OP[0], 'password' => 'Sandi-Baru-Uji-77']);
cek('Operator tidak bisa mengatur ulang sandi akunnya sendiri tanpa sandi lama', (int) db_nilai('SELECT wajib_ganti FROM pengguna WHERE username = ?', [$OP[0]]) === 0 && password_verify($OP[1], (string) db_nilai('SELECT sandi_hash FROM pengguna WHERE username = ?', [$OP[0]])));
$ga = req($jar_op, 'GET', '/ganti-sandi.php');
$r = req($jar_op, 'POST', '/ganti-sandi.php', ['_token' => token($ga['b']), 'lama' => 'sandi-lama-salah', 'baru' => 'Sandi-Baru-Uji-77', 'ulang' => 'Sandi-Baru-Uji-77']);
cek('sandi lama salah: ditolak, sandi tidak berubah', password_verify($OP[1], (string) db_nilai('SELECT sandi_hash FROM pengguna WHERE username = ?', [$OP[0]])));
$ga = req($jar_op, 'GET', '/ganti-sandi.php');
$r = req($jar_op, 'POST', '/ganti-sandi.php', ['_token' => token($ga['b']), 'lama' => $OP[1], 'baru' => 'Sandi-Baru-Uji-77', 'ulang' => 'Sandi-Baru-Uji-77']);
$jb = klien(); $tk = token(req($jb, 'GET', '/login.php')['b']);
$r = req($jb, 'POST', '/login.php', ['_token' => $tk, 'username' => $OP[0], 'password' => 'Sandi-Baru-Uji-77']);
$h = req($jb, 'GET', '/operator/index.php');
cek('setelah ganti sandi sendiri: masuk lagi langsung ke meja kerja (tidak dipaksa ganti)', $h['s'] === 200 && (int) db_nilai('SELECT wajib_ganti FROM pengguna WHERE username = ?', [$OP[0]]) === 0);
db_jalankan('UPDATE pengguna SET sandi_hash = ? WHERE username = ?', [sandi_hash($OP[1]), $OP[0]]);
$jar_op = masuk($OP);
$dp = req($jar_op, 'GET', '/operator/dapil.php');
$tk = token($dp['b']);
req($jar_op, 'POST', '/operator/dapil.php', ['_token' => $tk, 'aksi' => 'simpan-kecamatan', 'id' => '', 'kecamatan' => 'Kecamatan Uji Baru', 'dapil' => '1']);
$kb = db_satu("SELECT id FROM kecamatan WHERE nama = 'Kecamatan Uji Baru'");
cek('kecamatan baru ditambahkan', (bool) $kb);
$dp = req($jar_op, 'GET', '/operator/dapil.php');
req($jar_op, 'POST', '/operator/dapil.php', ['_token' => token($dp['b']), 'aksi' => 'simpan-kecamatan', 'id' => (string) $kb['id'], 'kecamatan' => 'Kecamatan Uji Ganti', 'dapil' => '1']);
cek('kecamatan bisa diganti namanya (berdasarkan id)', (bool) db_satu("SELECT id FROM kecamatan WHERE id = ? AND nama = 'Kecamatan Uji Ganti'", [$kb['id']]) && !db_satu("SELECT id FROM kecamatan WHERE nama = 'Kecamatan Uji Baru'"));
$dp = req($jar_op, 'GET', '/operator/dapil.php');
req($jar_op, 'POST', '/operator/dapil.php', ['_token' => token($dp['b']), 'aksi' => 'simpan-kecamatan', 'id' => (string) $kb['id'], 'kecamatan' => 'Parakan', 'dapil' => '1']);
cek('ganti nama menjadi nama yang sudah ada ditolak', (bool) db_satu("SELECT id FROM kecamatan WHERE id = ? AND nama = 'Kecamatan Uji Ganti'", [$kb['id']]));
$dp = req($jar_op, 'GET', '/operator/dapil.php');
cek('daftar kecamatan menampilkan tombol Ubah dan Hapus', str_contains($dp['b'], '>Ubah</a>') && str_contains($dp['b'], 'data-aksi="hapus-kecamatan"'));
req($jar_op, 'POST', '/operator/dapil.php', ['_token' => token($dp['b']), 'aksi' => 'hapus-kecamatan', 'id' => (string) $kb['id']]);
cek('kecamatan yang belum dipakai bisa dihapus', !db_satu('SELECT id FROM kecamatan WHERE id = ?', [$kb['id']]));
$dipakai = db_satu('SELECT kecamatan_id AS id FROM tiket LIMIT 1');
$dp = req($jar_op, 'GET', '/operator/dapil.php');
req($jar_op, 'POST', '/operator/dapil.php', ['_token' => token($dp['b']), 'aksi' => 'hapus-kecamatan', 'id' => (string) $dipakai['id']]);
cek('kecamatan yang dipakai tiket tidak bisa dihapus', (bool) db_satu('SELECT id FROM kecamatan WHERE id = ?', [$dipakai['id']]));
for ($i = 1; $i <= 6; $i++) { riwayat_data('wakil', '1', 'uji', 'Riwayat uji nomor ' . $i); }
$wk = req($jar_op, 'GET', '/operator/wakil.php');
cek('riwayat: yang lama dilipat dalam <details> (tidak hilang)', str_contains($wk['b'], 'class="riwayat-lama"') && str_contains($wk['b'], 'Riwayat uji nomor 1') && preg_match('/<details class="riwayat-lama">.*Riwayat uji nomor 1/s', $wk['b']) === 1);
cek('riwayat: 3 terbaru ada di luar lipatan', preg_match('/Riwayat uji nomor 6.*Riwayat uji nomor 5.*Riwayat uji nomor 4.*<details class="riwayat-lama">/s', $wk['b']) === 1);

echo "logo, menu, tema, segel\n";
$ber = req(klien(), 'GET', '/');
cek('header memakai logo gambar final dan menu turun Lainnya (bukan 11 tautan datar)', str_contains($ber['b'], 'logo-horizontal.png') && str_contains($ber['b'], 'class="turun"') && str_contains($ber['b'], 'Kenali') && str_contains($ber['b'], 'Aturan'));
cek('header memuat pilihan tema Otomatis/Terang/Gelap dan kontras', str_contains($ber['b'], 'data-tema="gelap"') && str_contains($ber['b'], 'data-kontras') && str_contains($ber['b'], 'css/tema.css'));
cek('aset logo, favicon, ikon PWA tersaji sebagai PNG', array_reduce(['logo-horizontal', 'logo-tumpuk', 'logo-ikon', 'ikon-192', 'ikon-512', 'favicon-32'], fn($a, $n) => $a && str_starts_with(req(klien(), 'GET', "/assets/img/$n.png")['b'], "\x89PNG"), true));
cek('tema.css tersaji dan awal.js memasang tema sebelum render', str_contains(req(klien(), 'GET', '/assets/css/tema.css')['b'], 'prefers-color-scheme') && str_contains(req(klien(), 'GET', '/assets/js/awal.js')['b'], 'mandat.tema'));
$op = req($jar_op, 'GET', '/operator/index.php');
cek('menu Operator dikelompokkan (Data master, Sistem, Akun saya) dan ada Keluar via POST', str_contains($op['b'], 'Data master') && str_contains($op['b'], 'Akun saya') && str_contains($op['b'], 'action="/keluar.php"') || str_contains($op['b'], 'keluar.php'));
$lc = req($jl3, 'GET', '/lacak.php');
cek('Lacak: segel bisa dibuka utuh dan disalin (64 heksadesimal)', str_contains($lc['b'], 'class="segel-lengkap"') && preg_match('/class="mo segel-penuh">[0-9a-f]{64}</', $lc['b']) === 1 && str_contains($lc['b'], 'Salin segel lengkap'));
cek('teks warga memakai bahasa awam (tanpa "DALAM SLA" di Transparansi)', !str_contains(req(klien(), 'GET', '/transparansi.php')['b'], 'DALAM SLA'));
cek('JS menandai kolom wajib dengan * (CSS .wajib)', str_contains(req(klien(), 'GET', '/assets/js/app.js')['b'], 'ket-wajib') && str_contains(req(klien(), 'GET', '/assets/css/base.css')['b'], '.wajib::after'));
cek('lembar Lainnya HP memuat pilihan tema', str_contains($ber['b'], 'lembar-lainnya') && substr_count($ber['b'], 'data-tema=') >= 6);

cek('pengunjung biasa TIDAK melihat tombol Dasbor di header', !str_contains(req(klien(), 'GET', '/')['b'], 'btn-dasbor'));
req($jar_op, 'GET', '/operator/index.php');
cek('setelah login petugas, header publik menampilkan Dasbor (penanda sesi)', str_contains(req($jar_op, 'GET', '/')['b'], 'btn-dasbor'));
$jx = masuk($OP); $tx = token(req($jx, 'GET', '/operator/index.php')['b']);
req($jx, 'POST', '/keluar.php', ['_token' => $tx]);
cek('setelah keluar, tombol Dasbor hilang dari header publik', !str_contains(req($jx, 'GET', '/')['b'], 'btn-dasbor'));
cek('header publik tidak memuat tautan Ganti sandi/Keluar petugas', !str_contains(req(klien(), 'GET', '/')['b'], 'ganti-sandi.php'));
cek('tidak ada logo lama (svg lingkaran) di halaman publik dan installer', !str_contains(req(klien(), 'GET', '/')['b'], 'viewBox="0 0 40 40"') && !file_exists(__DIR__ . '/../public/assets/img/logo-mandat.svg'));

$tt = req(klien(), 'GET', '/tentang.php')['b'];
cek('Tentang menjelaskan hubungan dengan JDIH DPRD (tautan luar aman)', str_contains($tt, 'MANDAT dan JDIH DPRD') && preg_match('#href="https://jdihdprd\.temanggungkab\.go\.id/frontend"[^>]*rel="noopener noreferrer"#', $tt) === 1);
$apub = aspirasi_publik(1); $ad = $apub[0]['resi'] ?? null;
if ($ad) { $adh = req(klien(), 'GET', '/aspirasi-detail.php?resi=' . rawurlencode((string) $ad))['b']; cek('Detail aspirasi punya tautan JDIH dengan rel noopener', str_contains($adh, 'Dasar hukum terkait') && str_contains($adh, 'noopener noreferrer')); }
cek('menu Lainnya memuat tautan JDIH bertanda situs luar', str_contains(req(klien(), 'GET', '/lainnya.php')['b'], 'JDIH DPRD (situs luar)'));

echo "Penanganan galat\n";
$r = req(klien(), 'GET', '/tidak-ada.php');
cek('404 halaman sendiri', $r['s'] === 404 && !str_contains($r['b'], 'Stack trace'));
$r = req(klien(), 'DELETE', '/kirim.php');
cek('metode DELETE ditolak (405)', $r['s'] === 405);

echo "kerapian dan mode production\n";
$semua = ['/', '/kirim.php', '/lacak.php', '/verifikasi.php', '/tentang.php', '/cara-kerja.php', '/privasi.php', '/syarat.php', '/kenali-wakilmu.php', '/daftar-wakil.php', '/login.php'];
$gab = '';
foreach ($semua as $h) { $gab .= req(klien(), 'GET', $h)['b']; }
cek('tidak ada penanda [ISI] atau [Kecamatan contoh] di halaman publik', !str_contains($gab, '[ISI') && !str_contains($gab, '[Kecamatan contoh'));
cek('tidak ada teks Sub-Tema atau Techcomfest di halaman publik', stripos($gab, 'Sub-Tema') === false && stripos($gab, 'Techcomfest') === false);
$vf = req(klien(), 'GET', '/verifikasi.php')['b'];
cek('Verifikasi: label resi dan segel sama-sama margin-top 0', substr_count($vf, 'for="vr" style="margin-top:0"') === 1 && substr_count($vf, 'for="vh" style="margin-top:0"') === 1);
cek('mode simulasi: kotak "data simulasi" tampil di form Wakil', str_contains(req($jar_op, 'GET', '/operator/wakil.php')['b'], 'Tandai sebagai data simulasi'));
$pdo->exec("UPDATE pengaturan SET nilai = '0' WHERE kunci = 'simulasi'"); situs_segarkan();
cek('mode production: kotak "data simulasi" disembunyikan', !str_contains(req($jar_op, 'GET', '/operator/wakil.php')['b'], 'Tandai sebagai data simulasi'));
$tt = req(klien(), 'GET', '/tentang.php')['b'] . req(klien(), 'GET', '/cara-kerja.php')['b'];
cek('mode production: kalimat "data simulasi" hilang dari Tentang dan Cara Kerja', stripos($tt, 'adalah simulasi') === false && stripos($tt, 'data pada situs ini simulasi') === false);
$pdo->exec("UPDATE pengaturan SET nilai = '0' WHERE kunci = 'tampil_juri'"); situs_segarkan();
$lg = req(klien(), 'GET', '/login.php')['b'];
cek('login tanpa kartu juri: kartu tunggal, lebar 560 px', !str_contains($lg, 'Akun uji untuk juri') && str_contains($lg, 'max-width:560px') && str_contains($lg, 'grid-template-columns:1fr'));
$pdo->exec("UPDATE pengaturan SET nilai = '1' WHERE kunci = 'tampil_juri'"); situs_segarkan();
$pdo->exec("UPDATE pengaturan SET nilai = '1' WHERE kunci = 'simulasi'"); situs_segarkan();
cek('login dengan kartu juri: dua kolom 960 px', str_contains(req(klien(), 'GET', '/login.php')['b'], 'max-width:960px'));

echo "PWA, data terbuka berstandar, Web Push\n";
$mf = json_decode(req(klien(), 'GET', '/manifest.php')['b'], true);
cek('manifest: id, shortcuts (3), ikon maskable', isset($mf['id']) && count($mf['shortcuts'] ?? []) === 3 && in_array('maskable', array_column($mf['icons'] ?? [], 'purpose'), true));
cek('ikon maskable ada', req(klien(), 'GET', '/assets/img/ikon-maskable-512.png')['s'] === 200);
$sw = req(klien(), 'GET', '/sw.js')['b'];
cek('sw.js: menangani push dan notificationclick, tanpa data pribadi di notifikasi', str_contains($sw, "addEventListener('push'") && str_contains($sw, 'notificationclick') && !str_contains($sw, 'e.data'));
$lj = req(klien(), 'GET', '/lainnya.php')['b'];
cek('Lainnya: kartu pasang aplikasi tersembunyi bawaan', str_contains($lj, 'data-pasang-kartu hidden'));
$ok_dt = true; $bocor = false;
foreach (['agregat', 'respon-komisi', 'kecamatan'] as $kd) {
    $c = req(klien(), 'GET', '/data-terbuka-unduh.php?set=' . $kd . '&format=csv');
    $j = req(klien(), 'GET', '/data-terbuka-unduh.php?set=' . $kd . '&format=json');
    $sc = req(klien(), 'GET', '/data-terbuka-unduh.php?set=' . $kd . '&format=schema');
    $cw = req(klien(), 'GET', '/data-terbuka-unduh.php?set=' . $kd . '&format=csvw');
    $jd = json_decode($j['b'], true);
    $ok_dt = $ok_dt && $c['s'] === 200 && str_starts_with($c['h']['content-type'] ?? '', 'text/csv') && ($c['h']['access-control-allow-origin'] ?? '') === '*'
        && is_array($jd) && isset($jd['data'], $jd['lisensi']) && json_decode($sc['b'], true)['type'] === 'object' && isset(json_decode($cw['b'], true)['tableSchema']) && isset($c['h']['link']);
    $bocor = $bocor || preg_match('/MND-[A-Z2-9]{8}/', $c['b'] . $j['b']) === 1;
}
cek('data terbuka: 3 set x (CSV, JSON, JSON Schema, CSVW) valid + CORS + Link describedby', $ok_dt);
cek('data terbuka: tidak memuat resi', !$bocor);
$agr = array_values(array_filter(explode("\r\n", req(klien(), 'GET', '/data-terbuka-unduh.php')['b'])));
cek('data terbuka: tanpa parameter = set agregat, baris judul benar, tiap baris 5 kolom', ($agr[0] ?? '') === 'bulan,dapil,komisi,diterima,selesai' && count(array_unique(array_map(fn ($l) => count(str_getcsv($l)), $agr))) === 1);
cek('data terbuka: set atau format asing = 404', req(klien(), 'GET', '/data-terbuka-unduh.php?set=tiket')['s'] === 404 && req(klien(), 'GET', '/data-terbuka-unduh.php?set=agregat&format=xml')['s'] === 404);
$dc = json_decode(req(klien(), 'GET', '/data-terbuka-katalog.php')['b'], true);
cek('katalog DCAT: Catalog dengan 3 Dataset, tiap Dataset 2 Distribution berlisensi', ($dc['@type'] ?? '') === 'dcat:Catalog' && count($dc['dcat:dataset'] ?? []) === 3 && count($dc['dcat:dataset'][0]['dcat:distribution'] ?? []) === 2);
$dp = json_decode(req(klien(), 'GET', '/data-terbuka-katalog.php?jenis=paket')['b'], true);
cek('Data Package: 3 resource bertabel-skema', ($dp['profile'] ?? '') === 'tabular-data-package' && count($dp['resources'] ?? []) === 3 && isset($dp['resources'][0]['schema']['fields']));
cek('csv: sel berawalan rumus dinetralkan', dt_sel('=HYPERLINK("x")') === '"\'=HYPERLINK(""x"")"' && dt_sel(-3) === '-3');
$vk = push_kunci();
cek('VAPID: kunci dibuat, titik publik 65 byte', $vk && strlen((string) base64_decode(strtr($vk['pub'], '-_', '+/'))) === 65);
$jwt = push_jwt('https://fcm.googleapis.com', 1000000000); [$h64, $p64, $s64] = explode('.', (string) $jwt);
$raw = base64_decode(strtr($s64, '-_', '+/'));
$kk = fn (string $x) => ltrim($x, "\0"); $int = function (string $x) { $x = ltrim($x, "\0"); if ($x === '' || ord($x[0]) > 127) { $x = "\0" . $x; } return "\x02" . chr(strlen($x)) . $x; };
$der = (function () use ($raw, $int) { $b = $int(substr($raw, 0, 32)) . $int(substr($raw, 32)); return "\x30" . chr(strlen($b)) . $b; })();
cek('VAPID: JWT ES256 sah (tanda tangan terverifikasi dengan kunci publik)', strlen($raw) === 64 && openssl_verify($h64 . '.' . $p64, $der, openssl_pkey_get_public(openssl_pkey_get_details(openssl_pkey_get_private($vk['pem']))['key']), OPENSSL_ALGO_SHA256) === 1
    && json_decode(base64_decode(strtr($p64, '-_', '+/')), true)['aud'] === 'https://fcm.googleapis.com');
$sahs = ['https://fcm.googleapis.com/fcm/send/abc', 'https://updates.push.services.mozilla.com/wpush/v2/abc', 'https://web.push.apple.com/abc', 'https://wns2.notify.windows.com/x'];
$salah = ['http://fcm.googleapis.com/x', 'https://evil.com/x', 'https://fcm.googleapis.com.evil.com/x', 'https://u:p@fcm.googleapis.com/x', 'https://fcm.googleapis.com:8443/x', 'https://127.0.0.1/x', 'javascript:alert(1)', 'https://notgoogleapis.com/x'];
cek('endpoint push: hanya layanan push yang dikenal (SSRF tertutup)', !in_array(false, array_map('push_endpoint_sah', $sahs), true) && !in_array(true, array_map('push_endpoint_sah', $salah), true));
cek('mode otomatis: HTTP = mati', push_mode() === 'auto' && push_aktif() === false);
$jw = klien(); $tkw = token(req($jw, 'GET', '/lacak.php')['b']); reset_laju();
req($jw, 'POST', '/lacak.php', ['_token' => $tkw, 'aksi' => 'masuk', 'resi' => $resi_uji, 'pin' => $pin_uji]);
$lc = req($jw, 'GET', '/lacak.php')['b'];
cek('push mati: kartu notifikasi tidak ada di Lacak', !str_contains($lc, 'id="push-kartu"'));
$tkw = token($lc); reset_laju();
cek('push mati: endpoint langganan 403', req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[0]])['s'] === 403);
$pdo->exec("INSERT INTO pengaturan (kunci, nilai) VALUES ('push_aktif', '1')"); situs_segarkan();
$lc = req($jw, 'GET', '/lacak.php')['b']; $tkw = token($lc);
cek('push aktif: kartu notifikasi muncul bersama kunci publik, tersembunyi bawaan', preg_match('/id="push-kartu" data-kunci="[A-Za-z0-9_-]{87}"[^>]* hidden/', $lc) === 1);
$tiket_p = db_satu('SELECT id, status FROM tiket WHERE resi = ?', [$resi_uji]);
cek('langganan tanpa sesi = 401', req(klien(), 'POST', '/push-langgan.php', ['_token' => 'x', 'aksi' => 'daftar', 'endpoint' => $sahs[0]])['s'] === 401 || req(klien(), 'POST', '/push-langgan.php', ['_token' => 'x'])['s'] === 403);
cek('langganan tanpa CSRF = 403', req($jw, 'POST', '/push-langgan.php', ['aksi' => 'daftar', 'endpoint' => $sahs[0]])['s'] === 403);
cek('langganan via GET = 405', req($jw, 'GET', '/push-langgan.php')['s'] === 405);
$r = req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => 'https://evil.com/x']);
cek('endpoint asing ditolak 422', $r['s'] === 422);
$r = req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[0]]); $r2 = req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[0]]);
cek('langganan sah tersimpan, ganda tidak dobel', $r['s'] === 200 && $r2['s'] === 200 && (int) db_nilai('SELECT COUNT(*) FROM push_langganan WHERE tiket_id = ?', [$tiket_p['id']]) === 1);
req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[1]]); req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[2]]);
$r = req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[3]]);
cek('batas 3 perangkat per tiket', $r['s'] === 422 && (int) db_nilai('SELECT COUNT(*) FROM push_langganan WHERE tiket_id = ?', [$tiket_p['id']]) === 3);
$stub = sys_get_temp_dir() . '/uji-push-' . getmypid() . '.log'; @unlink($stub); @unlink($stub . '.kode');
putenv('MANDAT_UJI_PUSH=' . $stub);
$gal = tiket_ubah_status((int) $tiket_p['id'], status_berikut((string) $tiket_p['status'])[0], 'Uji notifikasi push.');
$baris = is_file($stub) ? array_filter(explode("\n", (string) file_get_contents($stub))) : [];
cek('ubah status mengirim 3 pemberitahuan VAPID (tanpa isi) ke layanan push', $gal === null && count($baris) === 3 && str_starts_with((string) (json_decode(reset($baris), true)['auth'] ?? ''), 'Authorization: vapid t='));
@unlink($stub); file_put_contents($stub . '.kode', '410');
pesan_tambah((int) $tiket_p['id'], 'sekretariat', 'Balasan uji', []);
cek('balasan Sekretariat memicu push; layanan menjawab 410 = langganan dihapus', (int) db_nilai('SELECT COUNT(*) FROM push_langganan WHERE tiket_id = ?', [$tiket_p['id']]) === 0);
@unlink($stub); @unlink($stub . '.kode');
pesan_tambah((int) $tiket_p['id'], 'pelapor', 'Pesan uji pelapor', []);
cek('pesan dari pelapor tidak memicu push', !is_file($stub));
$pdo->exec("UPDATE pengaturan SET nilai = '0' WHERE kunci = 'push_aktif'"); situs_segarkan();
req($jw, 'POST', '/push-langgan.php', ['_token' => $tkw, 'aksi' => 'daftar', 'endpoint' => $sahs[0]]);
$pdo->exec("INSERT INTO push_langganan (tiket_id, endpoint_hash, endpoint, dibuat_pada) VALUES (" . (int) $tiket_p['id'] . ", '" . hash('sha256', 'x') . "', '" . $sahs[0] . "', '2026-01-01 00:00:00')");
push_beri_tahu((int) $tiket_p['id']);
cek('mode Nonaktif: tidak ada pengiriman sama sekali', !is_file($stub));
$pdo->exec("DELETE FROM push_langganan"); $pdo->exec("DELETE FROM pengaturan WHERE kunci = 'push_aktif'"); situs_segarkan(); putenv('MANDAT_UJI_PUSH');
$tkop = token(req($jar_op, 'GET', '/operator/pengaturan.php')['b']);
$pg = req($jar_op, 'GET', '/operator/pengaturan.php')['b'];
cek('Pengaturan: pilihan notifikasi Otomatis/Aktif/Nonaktif tampil dengan status', str_contains($pg, 'name="push_aktif"') && str_contains($pg, 'Otomatis (aktif bila situs HTTPS)') && str_contains($pg, 'NONAKTIF'));
$dasar_pg = ['_token' => $tkop, 'jenis_wilayah' => 'Kabupaten', 'kabupaten' => 'Temanggung', 'lembaga' => 'DPRD Kabupaten Temanggung', 'sekretariat' => 'Sekretariat', 'zona_waktu' => 'WIB', 'awalan_resi' => 'MND', 'sla_hari' => '7'];
req($jar_op, 'POST', '/operator/pengaturan.php', $dasar_pg + ['push_aktif' => '1']); situs_segarkan();
cek('Pengaturan: Aktif tersimpan', push_mode() === '1' && push_aktif() === true);
req($jar_op, 'POST', '/operator/pengaturan.php', $dasar_pg + ['push_aktif' => 'ngawur']); situs_segarkan();
cek('Pengaturan: nilai asing menjadi Otomatis', push_mode() === 'auto');
@unlink(ROOT . '/storage/vapid.json');

echo "glosarium di Kenali Wakilmu\n";
$kw = req(klien(), 'GET', '/kenali-wakilmu.php')['b'];
cek('glosarium: ada pencarian, kelompok, dan istilah inti (Dapil, Komisi, Reses, Pokir, APBD)', str_contains($kw, 'id="gl-cari"') && substr_count($kw, 'class="card gl-item"') >= 30 && preg_match_all('/id="(dapil|komisi|reses|pokir|apbd|paw|fraksi)" data-t=/', $kw) === 7);
cek('glosarium: pembagian Dapil dan daftar Komisi diambil dari data situs', str_contains($kw, 'Pembagian Dapil di') && str_contains($kw, 'Komisi di ') && str_contains($kw, 'Parakan'));
cek('glosarium: tanpa [ISI], tanpa skrip inline, id unik', !str_contains($kw, '[ISI') && !preg_match('/<script(?![^>]*src=)/i', $kw) && preg_match_all('/class="card gl-item" id="([a-z]+)"/', $kw, $gm) && count($gm[1]) === count(array_unique($gm[1])));
cek('Kirim: tautan "Apa itu Dapil/Komisi" ke glosarium', str_contains(req(klien(), 'GET', '/kirim.php')['b'], 'kenali-wakilmu.php#dapil'));
cek('glosarium.js dilayani', req(klien(), 'GET', '/assets/js/glosarium.js')['s'] === 200);

echo "kategori kosong tidak lagi membuntukan formulir\n";
$kr = req(klien(), 'GET', '/kirim.php')['b'];
cek('Kirim: kategori wajib dan diawali pilihan kosong', str_contains($kr, '<select id="c" name="kategori" class="in" required>') && str_contains($kr, '<option value="">Pilih kategori'));
$pdo->exec('UPDATE kategori SET aktif = 0'); wilayah(true);
$kr0 = req(klien(), 'GET', '/kirim.php')['b'];
cek('tanpa kategori aktif: formulir menjelaskan, bukan diam', str_contains($kr0, 'Daftar kategori belum disiapkan'));
$tko = token(req($jar_op, 'GET', '/operator/komisi.php')['b']);
$pk = req($jar_op, 'GET', '/operator/komisi.php')['b'];
cek('Operator: pesan kosong dan tombol "Isi kategori bawaan" tampil', str_contains($pk, 'Belum ada kategori aktif') && str_contains($pk, 'Isi kategori bawaan'));
req($jar_op, 'POST', '/operator/komisi.php', ['_token' => $tko, 'aksi' => 'isi-kategori-bawaan']);
$n_baru = (int) db_nilai("SELECT COUNT(*) FROM kategori WHERE aktif = 1 AND nama IN ('Pendidikan', 'Kesehatan', 'Lainnya atau belum tahu', 'Lingkungan dan kebersihan')");
cek('kategori bawaan terisi dan terpetakan ke komisi aktif', $n_baru === 4 && (int) db_nilai('SELECT COUNT(*) FROM kategori k JOIN komisi m ON m.kode = k.komisi_kode WHERE k.aktif = 1 AND m.aktif = 1') >= 8);
req($jar_op, 'POST', '/operator/komisi.php', ['_token' => $tko, 'aksi' => 'isi-kategori-bawaan']);
cek('isi kategori bawaan dua kali tidak menggandakan', (int) db_nilai("SELECT COUNT(*) FROM kategori WHERE nama = 'Pendidikan'") === 1);
$pdo->exec("DELETE FROM kategori WHERE nama IN ('Jalan, jembatan, dan drainase','Pertanian dan pengairan','Pendidikan','Kesehatan','Layanan administrasi dan perizinan','Sosial dan kesejahteraan','Lingkungan dan kebersihan','Lainnya atau belum tahu')");
$pdo->exec('UPDATE kategori SET aktif = 1'); wilayah(true);

echo "Cek Dulu dan jenis wilayah\n";
$cd = req(klien(), 'GET', '/cek-dulu.php')['b'];
cek('Cek Dulu: kartu tidak kosong sebelum JS (teks "Memuat")', str_contains($cd, 'Memuat pertanyaan'));
$cjs = req(klien(), 'GET', '/assets/js/cek-dulu.js')['b'];
cek('cek-dulu.js: lewati pertanyaan tanpa data dan tidak diam saat data gagal dimuat', str_contains($cjs, 'SOAL.filter') && str_contains($cjs, 'Pemandu belum bisa dimuat'));
cek('Pengaturan: jenis wilayah hanya Kabupaten dan Kota (Provinsi belum didukung)', !str_contains(req($jar_op, 'GET', '/operator/pengaturan.php')['b'], 'value="Provinsi"'));

echo "JDIH sebagai pengaturan, bukan Temanggung tetap\n";
$pdo->exec("UPDATE pengaturan SET nilai = '' WHERE kunci = 'jdih_url'"); situs_segarkan();
$kosong = req(klien(), 'GET', '/tentang.php')['b'] . req(klien(), 'GET', '/lainnya.php')['b'];
cek('JDIH kosong: tidak ada tautan atau kartu JDIH di Tentang dan Lainnya', !str_contains($kosong, 'JDIH') && !str_contains($kosong, 'temanggungkab'));
$pdo->exec("UPDATE pengaturan SET nilai = 'https://jdih.contoh-kabupaten.go.id/' WHERE kunci = 'jdih_url'"); situs_segarkan();
$isi_j = req(klien(), 'GET', '/tentang.php')['b'] . req(klien(), 'GET', '/lainnya.php')['b'];
cek('JDIH diisi daerah lain: tautan memakai alamat itu, tanpa nama Temanggung tetap', str_contains($isi_j, 'https://jdih.contoh-kabupaten.go.id/') && !str_contains($isi_j, 'temanggungkab.go.id'));
$tkj = token(req($jar_op, 'GET', '/operator/pengaturan.php')['b']);
$dasar_j = ['_token' => $tkj, 'jenis_wilayah' => 'Kabupaten', 'kabupaten' => 'Temanggung', 'lembaga' => 'DPRD Kabupaten Temanggung', 'sekretariat' => 'Sekretariat', 'zona_waktu' => 'WIB', 'awalan_resi' => 'MND', 'sla_hari' => '7', 'push_aktif' => 'auto'];
req($jar_op, 'POST', '/operator/pengaturan.php', $dasar_j + ['jdih_url' => 'javascript:alert(1)']); situs_segarkan();
cek('JDIH: alamat bukan https ditolak', situs('jdih_url') === 'https://jdih.contoh-kabupaten.go.id/');
req($jar_op, 'POST', '/operator/pengaturan.php', $dasar_j + ['jdih_url' => 'https://jdihdprd.temanggungkab.go.id/frontend']); situs_segarkan();
cek('JDIH: alamat https tersimpan dari Pengaturan', situs('jdih_url') === 'https://jdihdprd.temanggungkab.go.id/frontend');

echo "Menunggu informasi warga (SLA dijeda)\n";
$wr = situs('uji_warga_resi'); $wp = situs('uji_warga_pin');
$tw = db_satu('SELECT id, status FROM tiket WHERE resi = ?', [$wr]); $twid = (int) $tw['id'];
db_jalankan("UPDATE tiket SET status = 'Diverifikasi Komisi', menunggu_warga = 0, batas_sla = ? WHERE id = ?", ['2000-01-01 00:00:00', $twid]);
$lewat0 = tiket_ringkasan_operator()['lewat'];
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $twid)['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'minta_info', 'pesan_info' => '   ']);
cek('minta informasi tanpa pesan ditolak', (int) db_nilai('SELECT menunggu_warga FROM tiket WHERE id = ?', [$twid]) === 0);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'minta_info', 'pesan_info' => 'Mohon sebutkan nama desa.']);
cek('minta informasi: penanda menyala dan pesan masuk percakapan', (int) db_nilai('SELECT menunggu_warga FROM tiket WHERE id = ?', [$twid]) === 1 && (int) db_nilai("SELECT COUNT(*) FROM pesan WHERE tiket_id = ? AND pengirim = 'sekretariat' AND isi LIKE '%nama desa%'", [$twid]) === 1);
cek('minta informasi: tiket yang menunggak tidak lagi dihitung lewat SLA', tiket_ringkasan_operator()['lewat'] === $lewat0 - 1 && !in_array($twid, array_map('intval', array_column(tiket_menunggak(100), 'id')), true));
cek('minta informasi tercatat di rantai log dan rantai tetap utuh', (int) db_nilai("SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ? AND aksi = 'Menunggu informasi warga'", [$twid]) === 1 && rantai_periksa(rantai_langkah($twid))['utuh'] === true);
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $twid)['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'minta_info', 'pesan_info' => 'Dua kali']);
cek('minta informasi dua kali ditolak (tidak ada pesan ganda)', (int) db_nilai("SELECT COUNT(*) FROM pesan WHERE tiket_id = ? AND pengirim = 'sekretariat' AND isi = 'Dua kali'", [$twid]) === 0);
$hal = req($jar_op, 'GET', '/operator/tiket.php?id=' . $twid)['b'];
cek('meja Operator: lencana "Menunggu warga" dan tombol lanjutkan', str_contains($hal, 'Menunggu warga') && str_contains($hal, 'value="lanjut"'));
$jwl = klien(); $tkw = token(req($jwl, 'GET', '/lacak.php')['b']);
req($jwl, 'POST', '/lacak.php', ['_token' => $tkw, 'aksi' => 'masuk', 'resi' => $wr, 'pin' => $wp]);
$hw = req($jwl, 'GET', '/lacak.php')['b'];
cek('Lacak: warga melihat bahwa Sekretariat menunggu informasi', str_contains($hw, 'menunggu informasi tambahan dari Anda') && str_contains($hw, 'Mohon sebutkan nama desa'));
cek('Lacak: tiket publik tidak membocorkan penanda (Dinding Transparansi)', !str_contains(req(klien(), 'GET', '/aspirasi.php')['b'], 'menunggu informasi tambahan'));
pesan_tambah($twid, 'pelapor', 'Desa Tegalrejo.', []);
cek('pelapor membalas: penanda lepas dan SLA berjalan lagi', (int) db_nilai('SELECT menunggu_warga FROM tiket WHERE id = ?', [$twid]) === 0 && (string) db_nilai('SELECT batas_sla FROM tiket WHERE id = ?', [$twid]) > waktu_sekarang());
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'minta_info', 'pesan_info' => 'Satu lagi, foto?']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'lanjut']);
cek('Operator melanjutkan tanpa menunggu: penanda lepas, SLA baru, tercatat di log', (int) db_nilai('SELECT menunggu_warga FROM tiket WHERE id = ?', [$twid]) === 0 && (int) db_nilai("SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ? AND aksi = 'Dilanjutkan'", [$twid]) === 1);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'minta_info', 'pesan_info' => 'Ketiga']);
cek('jeda memakai batas tunggu: batas_sla ~14 hari ke depan', (string) db_nilai('SELECT batas_sla FROM tiket WHERE id = ?', [$twid]) > gmdate('Y-m-d H:i:s', time() + 13 * 86400));
$lap_p = laporan_hitung('2000-01', '2100-01');
cek('Pimpinan: laporan menghitung tiket yang sedang dijeda', ($lap_p['total']['menunggu_warga'] ?? 0) >= 1);
cek('Pimpinan: dasbor dan laporan bulanan menyebut tiket yang dijeda', str_contains(req(masuk($PM), 'GET', '/pimpinan/index.php')['b'], 'DIJEDA MENUNGGU INFORMASI WARGA'));
db_jalankan('UPDATE tiket SET batas_sla = ? WHERE id = ?', ['2000-01-01 00:00:00', $twid]);
cek('batas tunggu habis: tiket dihitung menunggak lagi di daftar dan ringkasan', in_array($twid, array_map('intval', array_column(tiket_menunggak(100), 'id')), true) && sla_info('Diverifikasi Komisi', '2000-01-01 00:00:00', null, true)['kunci'] === 'Lewat');
cek('batas tunggu habis: Lacak tidak lagi menampilkan pemberitahuan menunggu', !str_contains((function () use ($wr, $wp) { $j = klien(); $t = token(req($j, 'GET', '/lacak.php')['b']); req($j, 'POST', '/lacak.php', ['_token' => $t, 'aksi' => 'masuk', 'resi' => $wr, 'pin' => $wp]); return req($j, 'GET', '/lacak.php')['b']; })(), 'menunggu informasi tambahan dari Anda'));
cek('permintaan ke-4 ditolak (maksimal 3 kali per tiket)', str_contains((string) tiket_minta_info($twid, 'Keempat'), '3 kali'));
$tk = token(req($jar_op, 'GET', '/operator/tiket.php?id=' . $twid)['b']);
req($jar_op, 'POST', '/operator/tiket.php?id=' . $twid, ['_token' => $tk, 'aksi' => 'status', 'status' => 'Selesai', 'catatan' => 'Ditutup: informasi tidak lengkap, pelapor tidak menjawab.']);
cek('status berubah (ditutup): penanda dilepas', (int) db_nilai('SELECT menunggu_warga FROM tiket WHERE id = ?', [$twid]) === 0 && db_nilai('SELECT status FROM tiket WHERE id = ?', [$twid]) === 'Selesai');
cek('tiket selesai: tidak bisa diminta informasi lagi', tiket_minta_info($twid, 'x') === 'Tiket sudah selesai.');
cek('Lacak (tanpa sesi): peringatan lupa PIN tampil di formulir', str_contains(req(klien(), 'GET', '/lacak.php')['b'], 'PIN tidak dapat dipulihkan'));
cek('Kirim: pengingat PIN tampil sebelum tombol kirim', str_contains(req(klien(), 'GET', '/kirim.php')['b'], 'PIN hanya tampil sekali'));

echo "Ingat tiket di perangkat ini dan identitas DPRD di laporan\n";
$jar_i = klien();
$f = req($jar_i, 'GET', '/kirim.php'); $d = $dasar; $d['_token'] = token($f['b']); $d['judul'] = 'Uji ingat perangkat'; $d['ingat'] = '1';
reset_laju(); $r = req($jar_i, 'POST', '/kirim.php', $d, ['lampiran' => [[gambar_jpeg(), 'foto.jpg', 'image/jpeg']]]);
$ok_i = req($jar_i, 'GET', '/kirim-berhasil.php')['b'];
preg_match('/(MND-[A-Z2-9]{8})/', $ok_i, $mi); $resi_i = $mi[1] ?? '';
preg_match_all('/\b([0-9]{8})\b/', $ok_i, $pmi); $pin_i = $pmi[1][0] ?? '';
$tid_i = (int) db_nilai('SELECT id FROM tiket WHERE resi = ?', [$resi_i]);
$isi_jar = (string) file_get_contents($jar_i);
preg_match('/^(#HttpOnly_)?\S+\t\S+\t\S+\t(\S+)\t\d+\tmandat_i\t(\S+)$/m', $isi_jar, $mc);
$token_i = $mc[3] ?? '';
cek('Ingat: kirim dengan kotak dicentang menyimpan satu baris dan memberi tahu warga', $resi_i !== '' && (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]) === 1 && str_contains($ok_i, 'diingat di perangkat ini'));
cek('Ingat: cookie HttpOnly, berisi 43 karakter acak, bukan PIN', ($mc[1] ?? '') === '#HttpOnly_' && strlen($token_i) === 43 && !str_contains($token_i, $pin_i));
cek('Ingat: server hanya menyimpan hash token (bukan token, bukan PIN)', db_nilai('SELECT token_hash FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]) === hash('sha256', $token_i) && (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket WHERE token_hash = ? OR token_hash = ?', [$token_i, $pin_i]) === 0);
$kedaluwarsa = (string) db_nilai('SELECT kedaluwarsa FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]);
cek('Ingat: kedaluwarsa kira-kira 90 hari', $kedaluwarsa > gmdate('Y-m-d H:i:s', time() + 89 * 86400) && $kedaluwarsa < gmdate('Y-m-d H:i:s', time() + 91 * 86400));
$d2 = $dasar; $f = req($jar_w, 'GET', '/kirim.php'); $d2['_token'] = token($f['b']); $d2['judul'] = 'Uji tanpa ingat'; reset_laju(); req($jar_w, 'POST', '/kirim.php', $d2, ['lampiran' => [[gambar_jpeg(), 'foto.jpg', 'image/jpeg']]]);
cek('Ingat: bawaan mati (tanpa centang tidak ada baris baru)', (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket') === 1);
cek('Ingat: peramban tanpa cookie tidak melihat daftar tiket', !str_contains(req(klien(), 'GET', '/lacak.php')['b'], 'Tiket di perangkat ini'));
function jar_dari_cookie(string $token): string { $j = klien(); file_put_contents($j, "# Netscape HTTP Cookie File\n#HttpOnly_127.0.0.1\tFALSE\t/\tFALSE\t" . (time() + 86400) . "\tmandat_i\t" . $token . "\n"); return $j; }
$jt = jar_dari_cookie($token_i);
$hl = req($jt, 'GET', '/lacak.php');
cek('Ingat: Lacak menampilkan tiket yang diingat tanpa meminta PIN', str_contains($hl['b'], 'Tiket di perangkat ini') && str_contains($hl['b'], $resi_i));
$r = req($jt, 'POST', '/lacak.php', ['_token' => token($hl['b']), 'aksi' => 'buka_ingat', 'id' => (string) $tid_i]);
$buka = req($jt, 'GET', '/lacak.php')['b'];
cek('Ingat: tombol Buka membuka tiket tanpa PIN', str_contains($buka, 'Pesan dengan Sekretariat') && str_contains($buka, 'Riwayat utuh'));
cek('Ingat: tiket yang diingat tidak membocorkan PIN di halaman', !str_contains($buka, $pin_i));
$lain_id = (int) db_nilai('SELECT id FROM tiket WHERE id <> ? ORDER BY id LIMIT 1', [$tid_i]);
$jt2 = jar_dari_cookie($token_i); $h2 = req($jt2, 'GET', '/lacak.php');
req($jt2, 'POST', '/lacak.php', ['_token' => token($h2['b']), 'aksi' => 'buka_ingat', 'id' => (string) $lain_id]);
cek('Ingat: token satu tiket tidak membuka tiket lain', !str_contains(req($jt2, 'GET', '/lacak.php')['b'], 'Pesan dengan Sekretariat'));
$jf = jar_dari_cookie(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
$hf = req($jf, 'GET', '/lacak.php');
req($jf, 'POST', '/lacak.php', ['_token' => token($hf['b']), 'aksi' => 'buka_ingat', 'id' => (string) $tid_i]);
cek('Ingat: token palsu ditolak dan tidak ada daftar', !str_contains($hf['b'], 'Tiket di perangkat ini') && !str_contains(req($jf, 'GET', '/lacak.php')['b'], 'Pesan dengan Sekretariat'));
cek('Ingat: tombol aksi memakai CSRF (tanpa token ditolak)', req($jt2, 'POST', '/lacak.php', ['aksi' => 'lupa_semua'])['s'] === 403 || (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]) === 1);
db_jalankan('UPDATE perangkat_tiket SET kedaluwarsa = ? WHERE tiket_id = ?', ['2000-01-01 00:00:00', $tid_i]);
cek('Ingat: token kedaluwarsa tidak dipakai lagi', !str_contains(req(jar_dari_cookie($token_i), 'GET', '/lacak.php')['b'], 'Tiket di perangkat ini'));
db_jalankan('UPDATE perangkat_tiket SET kedaluwarsa = ? WHERE tiket_id = ?', [gmdate('Y-m-d H:i:s', time() + 86400), $tid_i]);
$jt3 = jar_dari_cookie($token_i); $h3 = req($jt3, 'GET', '/lacak.php');
req($jt3, 'POST', '/lacak.php', ['_token' => token($h3['b']), 'aksi' => 'lupa_ingat', 'id' => (string) $tid_i]);
cek('Ingat: Lupakan menghapus baris di server dan cookie', (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]) === 0 && !str_contains(req($jt3, 'GET', '/lacak.php')['b'], 'Tiket di perangkat ini'));
$jp = klien(); $hp = req($jp, 'GET', '/lacak.php');
req($jp, 'POST', '/lacak.php', ['_token' => token($hp['b']), 'aksi' => 'masuk', 'resi' => $resi_i, 'pin' => $pin_i]);
$hp = req($jp, 'GET', '/lacak.php');
cek('Ingat: sesi PIN menawarkan tombol Ingat', str_contains($hp['b'], 'Ingat tiket ini di perangkat ini (90 hari)'));
req($jp, 'POST', '/lacak.php', ['_token' => token($hp['b']), 'aksi' => 'ingat_sekarang']);
$hp = req($jp, 'GET', '/lacak.php');
cek('Ingat: dari sesi PIN tersimpan, lalu tombolnya berganti Lupakan', (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket WHERE tiket_id = ?', [$tid_i]) === 1 && str_contains($hp['b'], 'Lupakan tiket ini di perangkat ini'));
cek('Ingat: tanpa sesi, ingat_sekarang ditolak', (function () use ($tid_i) { $j = klien(); $h = req($j, 'GET', '/lacak.php'); $n = (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket'); req($j, 'POST', '/lacak.php', ['_token' => token($h['b']), 'aksi' => 'ingat_sekarang']); return (int) db_nilai('SELECT COUNT(*) FROM perangkat_tiket') === $n; })());
cek('Privasi: cookie mandat_i dijelaskan', str_contains(req(klien(), 'GET', '/privasi.php')['b'], 'mandat_i'));
$pdf = req($jp, 'GET', '/laporan.php?format=pdf');
$lemb = (string) situs('lembaga');
cek('PDF laporan: kop memuat nama lembaga dan daerah', $pdf['s'] === 200 && str_starts_with($pdf['b'], '%PDF') && str_contains($pdf['b'], '(' . $lemb . ')') && str_contains($pdf['b'], trim(situs('jenis_wilayah') . ' ' . situs('kabupaten'))));
cek('PDF laporan: kaki tiap halaman memuat lembaga, resi, dan nomor halaman', str_contains($pdf['b'], $lemb . '  ·  ' . $resi_i) !== false || (str_contains($pdf['b'], $resi_i) && str_contains($pdf['b'], 'Hal. 1/')));
cek('Laporan layar: memuat nama lembaga', str_contains(req($jp, 'GET', '/laporan.php')['b'], e($lemb)));

echo "cache CSS, tombol Kirim, daftar tiket saat sesi aktif\n";
$beranda = req(klien(), 'GET', '/index.php')['b'];
cek('asset(): CSS dan JS memakai ?v= (cache tidak basi setelah pembaruan)', preg_match('#assets/css/base\.css\?v=[0-9a-f]+#', $beranda) === 1);
$sw = req(klien(), 'GET', '/sw.js')['b'];
cek('sw.js: versi cache baru dan jaringan-dulu untuk berkas statis', str_contains($sw, "mandat-v3") && str_contains($sw, 'ignoreSearch'));
$css = (string) file_get_contents(ROOT . '/public/assets/css/tema.css');
cek('tema.css: kontras tinggi di tema gelap memakai teks terang', str_contains($css, 'html.kontras[data-tema="gelap"]') && str_contains($css, 'html.kontras:not([data-tema="terang"])'));
$kirim = req(klien(), 'GET', '/kirim.php')['b'];
cek('Kirim: persetujuan privasi ditegaskan (kotak langkah terakhir dan info di bawah tombol)', str_contains($kirim, 'LANGKAH TERAKHIR') && str_contains($kirim, 'id="info-kirim"') && str_contains($kirim, 'wajib agar aspirasi dapat dikirim'));
$jd = klien();
foreach (['Uji dua A', 'Uji dua B'] as $jd_judul) {
    $f = req($jd, 'GET', '/kirim.php'); $dd = $dasar; $dd['_token'] = token($f['b']); $dd['judul'] = $jd_judul; $dd['ingat'] = '1';
    reset_laju(); req($jd, 'POST', '/kirim.php', $dd, ['lampiran' => [[gambar_jpeg(), 'foto.jpg', 'image/jpeg']]]);
    req($jd, 'GET', '/kirim-berhasil.php');
}
$daftar_d = req($jd, 'GET', '/lacak.php');
preg_match_all('/name="id" value="(\d+)"/', $daftar_d['b'], $mid); $ids_d = array_values(array_unique($mid[1]));
req($jd, 'POST', '/lacak.php', ['_token' => token($daftar_d['b']), 'aksi' => 'buka_ingat', 'id' => $ids_d[0] ?? '0']);
$dibuka = req($jd, 'GET', '/lacak.php')['b'];
cek('Lacak: saat satu tiket dibuka, ada daftar "Tiket lain di perangkat ini"', count($ids_d) === 2 && str_contains($dibuka, 'Tiket lain di perangkat ini (1)') && str_contains($dibuka, 'name="id" value="' . ($ids_d[1] ?? 'x') . '"'));

echo "data demo (dapil, kecamatan, komisi, wakil) dan kartu Aspirasi Anda\n";
$peta_benar = [1 => ['Temanggung', 'Tembarak', 'Selopampang', 'Tlogomulyo'], 2 => ['Parakan', 'Bulu', 'Bansari', 'Kledung'], 3 => ['Candiroto', 'Bejen', 'Tretep', 'Wonoboyo'],
    4 => ['Ngadirejo', 'Jumo', 'Gemawang'], 5 => ['Kedu', 'Kandangan'], 6 => ['Kranggan', 'Pringsurat', 'Kaloran']];
$peta_db = [];
foreach (db_semua('SELECT d.nomor, k.nama FROM dapil d JOIN kecamatan k ON k.dapil_id = d.id ORDER BY d.nomor, k.nama') as $r) { $peta_db[(int) $r['nomor']][] = $r['nama']; }
foreach ($peta_benar as $n => $l) { sort($l); $peta_benar[$n] = $l; }
cek('data demo: 6 dapil dan 20 kecamatan persis sesuai pembagian (nama dan letak)', $peta_db === $peta_benar);
cek('data demo: kursi per dapil 9, 9, 6, 7, 6, 8 (total 45)', array_map('intval', array_column(db_semua('SELECT kursi FROM dapil ORDER BY nomor'), 'kursi')) === [9, 9, 6, 7, 6, 8]);
cek('data demo: empat komisi dengan bidang yang benar', array_column(db_semua('SELECT kode, bidang FROM komisi ORDER BY kode'), 'bidang', 'kode') === ['A' => 'Pemerintahan dan hukum', 'B' => 'Perekonomian dan pembangunan', 'C' => 'Keuangan dan anggaran', 'D' => 'Kesejahteraan rakyat']);
cek('data demo: 45 wakil aktif sesuai kursi per dapil, satu nonaktif (digantikan)', (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE aktif = 1 AND nama LIKE 'Wakil Contoh %'") === 45 && (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE nama LIKE 'Wakil Contoh %'") === 46
    && array_map('intval', array_column(db_semua("SELECT d.nomor, COUNT(*) AS n FROM anggota a JOIN dapil d ON d.id = a.dapil_id WHERE a.aktif = 1 AND a.nama LIKE 'Wakil Contoh %' GROUP BY d.nomor ORDER BY d.nomor"), 'n')) === [9, 9, 6, 7, 6, 8]);
cek('data demo: nama wakil dan partai samaran (tidak memuat nama asli)', (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE nama NOT LIKE 'Wakil Contoh %' AND nama NOT LIKE 'Wakil Uji%'") === 0 && (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE nama LIKE 'Wakil Contoh %' AND fraksi NOT LIKE 'Partai Contoh %'") === 0);
cek('data demo: ketua, wakil ketua, sekretaris tiap komisi tercatat', (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE jabatan LIKE 'Ketua Komisi %' AND aktif = 1") === 4 && (int) db_nilai("SELECT COUNT(*) FROM anggota WHERE jabatan LIKE 'Sekretaris Komisi %'") === 4);
cek('data demo: kategori Pajak/retribusi ke Komisi C (Keuangan)', db_nilai("SELECT komisi_kode FROM kategori WHERE nama LIKE 'Pajak%'") === 'C');
$tw2 = klien(); $tkk = token(req($tw2, 'GET', '/lacak.php')['b']);
req($tw2, 'POST', '/lacak.php', ['_token' => $tkk, 'aksi' => 'masuk', 'resi' => $wr, 'pin' => $wp]);
$hl = req($tw2, 'GET', '/lacak.php')['b'];
$ti = db_satu('SELECT judul, isi FROM tiket WHERE resi = ?', [$wr]);
cek('Lacak: warga melihat judul dan isi aspirasinya sendiri', str_contains($hl, 'id="aspirasi-anda"') && str_contains($hl, e($ti['judul'])) && str_contains($hl, e(mb_substr($ti['isi'], 0, 30))));
cek('Lacak: kartu Aspirasi Anda tidak tampil tanpa sesi (judul tidak bocor)', !str_contains(req(klien(), 'GET', '/lacak.php')['b'], 'id="aspirasi-anda"'));

foreach (glob(ROOT . '/storage/uploads/*') ?: [] as $f) { if (is_file($f)) { @unlink($f); } }
foreach (glob(ROOT . '/storage/uploads/wakil/*') ?: [] as $f) { if (is_file($f)) { @unlink($f); } }
uji_selesai();

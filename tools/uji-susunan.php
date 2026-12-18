<?php
declare(strict_types=1);
require __DIR__ . '/uji-bantu.php';
$asal = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/mandat-susunan-' . getmypid();
$rm = static function (string $d) { shell_exec('rm -rf ' . escapeshellarg($d)); };
$rm($tmp);
mkdir($tmp . '/akun', 0777, true);
foreach (['includes', 'config', 'database'] as $d) { shell_exec('cp -r ' . escapeshellarg("$asal/$d") . ' ' . escapeshellarg("$tmp/akun/$d")); }
mkdir("$tmp/akun/storage");
shell_exec('cp -r ' . escapeshellarg("$asal/public") . ' ' . escapeshellarg("$tmp/akun/public_html"));

$skrip = <<<'PHP'
<?php
define('ROOT', $argv[1]); define('INC', ROOT . '/includes'); define('BASE_URL', $argv[3] ?? '');
define('PROXY_TEPERCAYA', false);
$_SERVER['DOCUMENT_ROOT'] = $argv[2];
require INC . '/icons.php'; require INC . '/keamanan.php';
echo json_encode([jalur_aman('operator/index.php'), jalur_aman('lacak.php'), jalur_aman('install/index.php'), jalur_aman('../config/config.php'), jalur_aman('tidak-ada.php'), akar_web()]);
PHP;
file_put_contents("$tmp/cek.php", $skrip);
$jalankan = static fn (array $a) => json_decode((string) shell_exec('php ' . escapeshellarg("$tmp/cek.php") . ' ' . implode(' ', array_map('escapeshellarg', $a))), true);

echo "Susunan cPanel (public_html di samping includes)\n";
$r = $jalankan(["$tmp/akun", "$tmp/akun/public_html"]);
cek('halaman petugas lolos daftar putih', ($r[0] ?? null) === true);
cek('lacak.php lolos', ($r[1] ?? null) === true);
cek('install/ tetap ditolak', ($r[2] ?? null) === false);
cek('jalur keluar folder ditolak', ($r[3] ?? null) === false);
cek('berkas tidak ada ditolak', ($r[4] ?? null) === false);
cek('akar web = public_html', isset($r[5]) && str_ends_with($r[5], '/public_html'));

echo "Susunan repo (public/)\n";
$rm("$tmp/akun/public_html");
shell_exec('cp -r ' . escapeshellarg("$asal/public") . ' ' . escapeshellarg("$tmp/akun/public"));
$r = $jalankan(["$tmp/akun", "$tmp/akun/public"]);
cek('halaman petugas lolos', ($r[0] ?? null) === true);
cek('akar web = public', isset($r[5]) && str_ends_with($r[5], '/public'));

$rm($tmp);
uji_selesai();

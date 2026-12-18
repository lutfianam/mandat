<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('INC', __DIR__);

$berkas_config = ROOT . '/config/config.php';
if (!defined('MANDAT_UJI')) {
    require is_file($berkas_config) ? $berkas_config : ROOT . '/config/config.sample.php';
}

defined('APP_KEY') || define('APP_KEY', defined('CHAIN_KEY') ? hash('sha256', 'app|' . CHAIN_KEY) : 'tanpa-kunci');
defined('PROXY_TEPERCAYA') || define('PROXY_TEPERCAYA', false);

require INC . '/icons.php';
require INC . '/keamanan.php';
require INC . '/db.php';
require INC . '/pengaturan.php';
require INC . '/wilayah.php';
require INC . '/rantai.php';
require INC . '/pengguna.php';
require INC . '/lampiran.php';
require INC . '/tiket.php';
require INC . '/pesan.php';
require INC . '/perangkat.php';
require INC . '/wakil.php';
require INC . '/laporan.php';
require INC . '/fitur.php';
require INC . '/push.php';
require INC . '/dataterbuka.php';
require INC . '/qr.php';
require INC . '/pdf.php';

siapkan_galat();
kirim_header_keamanan();

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function alamat_mutlak(string $path = ''): string
{
    $dasar = situs('situs_resmi');
    if (preg_match('#^https?://[^\s<>"\']+$#i', $dasar)) {
        return rtrim($dasar, '/') . '/' . ltrim($path, '/');
    }
    $host = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    return (adalah_https() ? 'https' : 'http') . '://' . $host . url($path);
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $berkas = akar_web() . '/assets/' . $path;
    $v = is_file($berkas) ? '?v=' . dechex((int) filemtime($berkas)) : '';
    return BASE_URL . '/assets/' . $path . $v;
}

function aria_current(string $key): string
{
    global $page;
    return (($page['nav'] ?? '') === $key) ? ' aria-current="page"' : '';
}

function terpasang(): bool
{
    return defined('MANDAT_UJI') || is_file(ROOT . '/storage/installed.lock');
}

if (PHP_SAPI !== 'cli' && !terpasang()) {
    $skrip_ini = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dikecualikan = (bool) preg_match('#(^|/)install/#', $skrip_ini) || (bool) preg_match('#/(403|404|500)\.php$#', $skrip_ini);
    if (!$dikecualikan) {
        header('Location: ' . BASE_URL . '/install/index.php', true, 303);
        exit;
    }
}

segel_jika_perlu();

function form_aksi(): string
{
    return '<form id="form-aksi" method="post" action="" hidden>' . kolom_csrf() . '</form>';
}

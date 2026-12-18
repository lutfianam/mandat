<?php
define('MANDAT_UJI', true);
define('DB_DSN', 'sqlite:' . getenv('MANDAT_DB'));
define('APP_ENV', 'local'); define('BASE_URL', ''); define('CHAIN_KEY', 'kunci-uji'); define('APP_KEY', 'kunci-app-uji'); define('PROXY_TEPERCAYA', false);

$garis = static fn ($p) => $p === false ? false : str_replace('\\', '/', $p);
$public = $garis(realpath(dirname(__DIR__) . '/public'));
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = $garis(realpath($public . $path));
if ($file !== false && is_dir($file)) {
    $file = $garis(realpath($file . '/index.php'));
}
if ($file !== false && str_starts_with($file, $public . '/') && str_ends_with($file, '.php')) {
    chdir(dirname($file));
    $_SERVER['SCRIPT_NAME'] = substr($file, strlen($public));
    require $file;
    return true;
}
if ($file !== false && str_starts_with($file, $public . '/') && is_file($file)) {
    return false;
}
require $public . '/404.php';

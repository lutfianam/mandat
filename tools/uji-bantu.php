<?php
declare(strict_types=1);

function skema_sqlite(string $berkas): array
{
    $t = (string) file_get_contents($berkas);
    $t = preg_replace('/^\s*--.*$/m', '', $t) ?? '';
    $t = preg_replace('/\)\s*ENGINE=InnoDB[^;]*/', ')', $t) ?? '';
    $t = preg_replace('/BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $t) ?? '';
    $t = preg_replace('/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $t) ?? '';
    $t = preg_replace('/ENUM\([^)]*\)/i', 'TEXT', $t) ?? '';
    $t = preg_replace('/ ON UPDATE CURRENT_TIMESTAMP/i', '', $t) ?? '';
    $t = preg_replace('/,\s*INDEX \([^)]*\)/i', '', $t) ?? '';
    $t = preg_replace('/(UNSIGNED|SMALLINT|BIGINT)/i', 'INTEGER', $t) ?? '';
    return array_filter(array_map('trim', explode(';', $t)));
}

function uji_pasang(string $nama): string
{
    $db = sys_get_temp_dir() . '/mandat-uji-' . $nama . '.sqlite';
    @unlink($db);
    $pdo = new PDO('sqlite:' . $db, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    foreach (skema_sqlite(dirname(__DIR__) . '/database/schema.sql') as $s) {
        $pdo->exec($s);
    }
    return $db;
}

$GLOBALS['uji_ok'] = 0;
$GLOBALS['uji_gagal'] = 0;
function cek(string $nama, bool $kondisi): void
{
    if ($kondisi) {
        $GLOBALS['uji_ok']++;
        echo "  ok    $nama\n";
    } else {
        $GLOBALS['uji_gagal']++;
        echo "  GAGAL $nama\n";
    }
}
function uji_selesai(): void
{
    echo "\nLulus: {$GLOBALS['uji_ok']}  Gagal: {$GLOBALS['uji_gagal']}\n";
    exit($GLOBALS['uji_gagal'] ? 1 : 0);
}

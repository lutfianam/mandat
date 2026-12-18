<?php
declare(strict_types=1);

function db(?PDO $pakai = null): ?PDO
{
    static $pdo = null;
    if ($pakai !== null) {
        $pdo = $pakai;
    }
    if ($pdo === null && terpasang()) {
        $pdo = db_sambung();
    }
    return $pdo;
}

function db_sambung(): PDO
{
    $dsn = defined('DB_DSN') ? (string) DB_DSN : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return new PDO($dsn, defined('DB_DSN') ? null : DB_USER, defined('DB_DSN') ? null : DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function db_wajib(): PDO
{
    $db = db();
    if (!$db) {
        throw new RuntimeException('Aplikasi belum dipasang.');
    }
    return $db;
}

function sql_kunci(PDO $db): string
{
    return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
}

function db_satu(string $sql, array $param = []): ?array
{
    $st = db_wajib()->prepare($sql);
    $st->execute($param);
    $baris = $st->fetch();
    return $baris === false ? null : $baris;
}

function db_semua(string $sql, array $param = []): array
{
    $st = db_wajib()->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

function db_nilai(string $sql, array $param = [])
{
    $st = db_wajib()->prepare($sql);
    $st->execute($param);
    return $st->fetchColumn();
}

function db_jalankan(string $sql, array $param = []): int
{
    $st = db_wajib()->prepare($sql);
    $st->execute($param);
    return $st->rowCount();
}

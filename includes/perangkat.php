<?php

const PERANGKAT_COOKIE = 'mandat_i';
const PERANGKAT_HARI = 90;
const PERANGKAT_MAKS = 10;

function perangkat_token_cookie(): array
{
    $hasil = [];
    foreach (explode('.', (string) ($_COOKIE[PERANGKAT_COOKIE] ?? '')) as $t) {
        if (preg_match('/^[A-Za-z0-9_-]{43}$/', $t)) {
            $hasil[$t] = true;
        }
    }
    return array_slice(array_keys($hasil), 0, PERANGKAT_MAKS);
}

function perangkat_tulis_cookie(array $token): void
{
    $nilai = implode('.', $token);
    if (!headers_sent()) {
        setcookie(PERANGKAT_COOKIE, $nilai, [
            'expires'  => $token ? time() + PERANGKAT_HARI * 86400 : time() - 3600,
            'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
            'secure'   => adalah_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    if ($token) {
        $_COOKIE[PERANGKAT_COOKIE] = $nilai;
    } else {
        unset($_COOKIE[PERANGKAT_COOKIE]);
    }
}

function perangkat_hash(string $token): string
{
    return hash('sha256', $token);
}

function perangkat_daftar(): array
{
    $token = perangkat_token_cookie();
    if (!$token) {
        return [];
    }
    $peta = [];
    foreach ($token as $t) {
        $peta[perangkat_hash($t)] = $t;
    }
    $isi = implode(',', array_fill(0, count($peta), '?'));
    $baris = db_semua('SELECT p.token_hash, p.kedaluwarsa, t.id, t.resi, t.judul, t.status, t.dibuat_pada FROM perangkat_tiket p
        JOIN tiket t ON t.id = p.tiket_id WHERE p.token_hash IN (' . $isi . ') AND p.kedaluwarsa > ? ORDER BY t.id DESC',
        array_merge(array_keys($peta), [waktu_sekarang()]));
    foreach ($baris as &$b) {
        $b['token'] = $peta[$b['token_hash']];
    }
    return $baris;
}

function perangkat_ingat(int $tiket_id): bool
{
    db_jalankan('DELETE FROM perangkat_tiket WHERE kedaluwarsa <= ?', [waktu_sekarang()]);
    $ada = perangkat_daftar();
    foreach ($ada as $a) {
        if ((int) $a['id'] === $tiket_id) {
            return true;
        }
    }
    $token = array_column($ada, 'token');
    while (count($token) >= PERANGKAT_MAKS) {
        $lama = array_pop($token);
        db_jalankan('DELETE FROM perangkat_tiket WHERE token_hash = ?', [perangkat_hash((string) $lama)]);
    }
    $baru = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    db_jalankan('INSERT INTO perangkat_tiket (tiket_id, token_hash, dibuat_pada, kedaluwarsa) VALUES (?, ?, ?, ?)',
        [$tiket_id, perangkat_hash($baru), waktu_sekarang(), gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) + PERANGKAT_HARI * 86400)]);
    array_unshift($token, $baru);
    perangkat_tulis_cookie($token);
    return true;
}

function perangkat_buka(int $tiket_id): bool
{
    foreach (perangkat_daftar() as $a) {
        if ((int) $a['id'] === $tiket_id) {
            sesi_mulai('warga');
            sesi_ganti_id();
            $_SESSION['lacak'] = ['tiket_id' => (int) $a['id'], 'resi' => (string) $a['resi'], 'terakhir' => time()];
            return true;
        }
    }
    return false;
}

function perangkat_lupa(int $tiket_id): void
{
    $sisa = [];
    foreach (perangkat_daftar() as $a) {
        if ((int) $a['id'] === $tiket_id) {
            db_jalankan('DELETE FROM perangkat_tiket WHERE token_hash = ?', [$a['token_hash']]);
        } else {
            $sisa[] = $a['token'];
        }
    }
    perangkat_tulis_cookie($sisa);
}

function perangkat_lupa_semua(): void
{
    foreach (perangkat_token_cookie() as $t) {
        db_jalankan('DELETE FROM perangkat_tiket WHERE token_hash = ?', [perangkat_hash($t)]);
    }
    perangkat_tulis_cookie([]);
}

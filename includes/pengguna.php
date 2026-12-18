<?php
declare(strict_types=1);

const SESI_DIAM_MAKS = 1800;
const SESI_HIDUP_MAKS = 28800;
const LOGIN_GAGAL_MAKS = 5;
const LOGIN_GAGAL_IP_MAKS = 20;
const LOGIN_JENDELA = 900;

function sandi_hash(string $sandi): string
{
    $algoritma = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_hash($sandi, $algoritma);
}

function sandi_perlu_hash_ulang(string $hash): bool
{
    $algoritma = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_needs_rehash($hash, $algoritma);
}

function sandi_hash_tiruan(): string
{
    static $h = null;
    if ($h === null) {
        $h = sandi_hash('sandi-tiruan-' . bin2hex(random_bytes(8)));
    }
    return $h;
}

function periksa_kebijakan_sandi(string $sandi, string $username): ?string
{
    if (mb_strlen($sandi) < 10) {
        return 'Kata sandi minimal 10 karakter.';
    }
    if (mb_strlen($sandi) > 128) {
        return 'Kata sandi terlalu panjang (maks. 128 karakter).';
    }
    if (mb_strtolower($sandi) === mb_strtolower($username)) {
        return 'Kata sandi tidak boleh sama dengan nama pengguna.';
    }
    if (preg_match('/^(.)\1+$/u', $sandi)) {
        return 'Kata sandi tidak boleh berupa satu karakter yang diulang.';
    }
    return null;
}

function sandi_versi(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 16);
}

function login_coba(string $username, string $sandi): ?string
{
    $username = strtolower(trim($username));
    $kunci_u = $username . '|' . ip_klien();
    $kunci_ip = ip_klien();
    if (laju_terlampaui('masuk-u', $kunci_u, LOGIN_GAGAL_MAKS, LOGIN_JENDELA) || laju_terlampaui('masuk-ip', $kunci_ip, LOGIN_GAGAL_IP_MAKS, LOGIN_JENDELA)) {
        return 'Terlalu banyak percobaan gagal. Tunggu 15 menit, lalu coba lagi.';
    }
    $u = null;
    if (preg_match('/^[a-z0-9_.\-]{3,32}$/', $username) && mb_strlen($sandi) <= 1024) {
        $u = db_satu('SELECT id, username, sandi_hash, peran, aktif FROM pengguna WHERE username = ?', [$username]);
    }
    $cocok = password_verify($sandi, $u ? (string) $u['sandi_hash'] : sandi_hash_tiruan());
    if (!$u || !$cocok || (int) $u['aktif'] !== 1) {
        laju_catat('masuk-u', $kunci_u);
        laju_catat('masuk-ip', $kunci_ip);
        return 'Nama pengguna atau kata sandi salah.';
    }
    $hash = (string) $u['sandi_hash'];
    if (sandi_perlu_hash_ulang($hash)) {
        $hash = sandi_hash($sandi);
        db_jalankan('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [$hash, $u['id']]);
    }
    db_jalankan('UPDATE pengguna SET terakhir_masuk = ? WHERE id = ?', [waktu_sekarang(), $u['id']]);
    sesi_mulai('petugas');
    sesi_ganti_id();
    $_SESSION['pengguna'] = [
        'id' => (int) $u['id'], 'username' => (string) $u['username'], 'peran' => (string) $u['peran'],
        'masuk_pada' => time(), 'aktif_terakhir' => time(), 'versi' => sandi_versi($hash),
    ];
    unset($_SESSION['csrf']);
    return null;
}

function login_keluar(): void
{
    sesi_mulai('petugas');
    sesi_hancurkan();
    penanda_petugas(false);
}

function wajib_masuk(string $peran): array
{
    batasi_metode();
    sesi_mulai('petugas');
    $s = $_SESSION['pengguna'] ?? null;
    $kini = time();
    $sah = is_array($s) && isset($s['id'], $s['peran'], $s['masuk_pada'], $s['aktif_terakhir'], $s['versi'])
        && ($kini - (int) $s['aktif_terakhir']) <= SESI_DIAM_MAKS
        && ($kini - (int) $s['masuk_pada']) <= SESI_HIDUP_MAKS;
    $baris = null;
    if ($sah) {
        $baris = db_satu('SELECT id, username, sandi_hash, peran, aktif, wajib_ganti FROM pengguna WHERE id = ?', [(int) $s['id']]);
        $sah = $baris !== null && (int) $baris['aktif'] === 1 && $baris['peran'] === $s['peran']
            && hash_equals(sandi_versi((string) $baris['sandi_hash']), (string) $s['versi']);
    }
    if (!$sah) {
        $lanjut = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $lanjut = jalur_dari_permintaan();
        }
        sesi_hancurkan();
        penanda_petugas(false);
        sesi_mulai('petugas');
        alihkan('login.php' . ($lanjut !== '' ? '?lanjut=' . rawurlencode($lanjut) : ''));
    }
    if ($baris['peran'] !== $peran) {
        tampilkan_galat(403);
    }
    $ganti_sandi = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'ganti-sandi.php';
    if ($peran === 'pimpinan' && !$ganti_sandi && !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        tampilkan_galat(403, true, 'Akun Pimpinan hanya dapat membaca.');
    }
    $_SESSION['pengguna']['aktif_terakhir'] = $kini;
    penanda_petugas(true);
    if ((int) $baris['wajib_ganti'] === 1 && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'ganti-sandi.php') {
        alihkan('ganti-sandi.php');
    }
    return ['id' => (int) $baris['id'], 'username' => (string) $baris['username'], 'peran' => (string) $baris['peran']];
}

function jalur_dari_permintaan(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $jalur = ltrim(substr($uri, strlen(BASE_URL)), '/');
    return jalur_aman($jalur) ? $jalur : '';
}

function beranda_peran(string $peran): string
{
    return $peran === 'pimpinan' ? 'pimpinan/index.php' : 'operator/index.php';
}

function ganti_sandi_sendiri(array $pengguna, string $lama, string $baru, string $ulang): ?string
{
    $u = db_satu('SELECT sandi_hash FROM pengguna WHERE id = ?', [$pengguna['id']]);
    if (!$u || !password_verify($lama, (string) $u['sandi_hash'])) {
        return 'Kata sandi lama salah.';
    }
    if ($baru !== $ulang) {
        return 'Kata sandi baru dan pengulangannya tidak sama.';
    }
    if (hash_equals($lama, $baru)) {
        return 'Kata sandi baru harus berbeda dari yang lama.';
    }
    if ($galat = periksa_kebijakan_sandi($baru, $pengguna['username'])) {
        return $galat;
    }
    $hash = sandi_hash($baru);
    db_jalankan('UPDATE pengguna SET sandi_hash = ?, wajib_ganti = 0 WHERE id = ?', [$hash, $pengguna['id']]);
    riwayat_data('akun', (string) $pengguna['id'], $pengguna['username'], 'Kata sandi diganti oleh pemilik akun');
    $_SESSION['pengguna']['versi'] = sandi_versi($hash);
    sesi_ganti_id();
    return null;
}

function akun_semua(): array
{
    return db_semua('SELECT id, username, peran, aktif, terakhir_masuk FROM pengguna ORDER BY username');
}

function akun_tambah(array $in, string $oleh): ?string
{
    $username = strtolower(trim((string) ($in['username'] ?? '')));
    $peran = (string) ($in['peran'] ?? '');
    $sandi = (string) ($in['password'] ?? '');
    $ulang = (string) ($in['password2'] ?? '');
    if (!preg_match('/^[a-z0-9_.\-]{3,32}$/', $username)) {
        return 'Nama pengguna: 3-32 karakter huruf kecil, angka, titik, garis, atau garis bawah.';
    }
    if (!in_array($peran, ['operator', 'pimpinan'], true)) {
        return 'Peran tidak dikenal.';
    }
    if ($sandi !== $ulang) {
        return 'Kata sandi dan pengulangannya tidak sama.';
    }
    if ($galat = periksa_kebijakan_sandi($sandi, $username)) {
        return $galat;
    }
    if (db_satu('SELECT id FROM pengguna WHERE username = ?', [$username])) {
        return 'Nama pengguna itu sudah dipakai.';
    }
    db_jalankan('INSERT INTO pengguna (username, sandi_hash, peran, aktif, wajib_ganti, dibuat_pada) VALUES (?, ?, ?, 1, ?, ?)',
        [$username, sandi_hash($sandi), $peran, (($in['wajib_ganti'] ?? '') === '1') ? 1 : 0, waktu_sekarang()]);
    riwayat_data('akun', $username, $oleh, 'Akun ' . $peran . ' dibuat');
    return null;
}

function akun_atur_ulang_sandi(string $username, string $sandi, string $ulang, string $oleh): ?string
{
    $u = db_satu('SELECT id, username FROM pengguna WHERE username = ?', [strtolower(trim($username))]);
    if (!$u) {
        return 'Akun tidak ditemukan.';
    }
    if ((string) $u['username'] === strtolower($oleh)) {
        return 'Untuk akun Anda sendiri, pakai menu "Ganti sandi" (perlu kata sandi lama).';
    }
    if ($sandi !== $ulang) {
        return 'Kata sandi dan pengulangannya tidak sama.';
    }
    if ($galat = periksa_kebijakan_sandi($sandi, (string) $u['username'])) {
        return $galat;
    }
    db_jalankan('UPDATE pengguna SET sandi_hash = ?, wajib_ganti = 1 WHERE id = ?', [sandi_hash($sandi), $u['id']]);
    riwayat_data('akun', (string) $u['username'], $oleh, 'Kata sandi diatur ulang oleh Operator');
    return null;
}

function akun_ubah_aktif(int $id, bool $aktif, array $pelaku): ?string
{
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $u = db_satu('SELECT id, username, peran, aktif FROM pengguna WHERE id = ?' . sql_kunci($db), [$id]);
        $galat = null;
        if (!$u) {
            $galat = 'Akun tidak ditemukan.';
        } elseif (!$aktif && (int) $u['id'] === (int) $pelaku['id']) {
            $galat = 'Anda tidak bisa menonaktifkan akun sendiri.';
        } elseif (!$aktif && $u['peran'] === 'operator' && (int) $u['aktif'] === 1
            && (int) db_nilai("SELECT COUNT(*) FROM pengguna WHERE peran = 'operator' AND aktif = 1 AND id <> ?", [$id]) < 1) {
            $galat = 'Ini Operator aktif terakhir; tidak bisa dinonaktifkan.';
        }
        if ($galat === null) {
            db_jalankan('UPDATE pengguna SET aktif = ? WHERE id = ?', [$aktif ? 1 : 0, $id]);
            riwayat_data('akun', (string) $u['username'], $pelaku['username'], $aktif ? 'Akun diaktifkan' : 'Akun dinonaktifkan');
        }
        $db->commit();
        return $galat;
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
}

<?php
declare(strict_types=1);

function waktu_sekarang(?string $atur = null, bool $reset = false): string
{
    static $palsu = null;
    if ($reset) {
        $palsu = null;
    }
    if ($atur !== null) {
        $palsu = $atur;
    }
    return $palsu ?? gmdate('Y-m-d H:i:s');
}

function waktu_ke_detik(string $utc): int
{
    return (int) strtotime($utc . ' UTC');
}

function waktu_tampil(string $utc, bool $dengan_jam = true): string
{
    static $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    try {
        $zona = new DateTimeZone(situs('tz_iana') ?: 'Asia/Jakarta');
        $w = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    } catch (Throwable $e) {
        return $utc;
    }
    $w = $w->setTimezone($zona);
    $teks = $w->format('j') . ' ' . $bulan[(int) $w->format('n')] . ' ' . $w->format('Y');
    return $dengan_jam ? $teks . ', ' . $w->format('H.i') . ' ' . situs('zona_waktu') : $teks;
}

function adalah_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (PROXY_TEPERCAYA && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

function ip_klien(): string
{
    if (PROXY_TEPERCAYA && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $daftar = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($daftar[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function ip_hash(): string
{
    return hash_hmac('sha256', ip_klien(), APP_KEY);
}

function kirim_header_keamanan(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Frame-Options: DENY');
    if (APP_ENV === 'production' && adalah_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function catat_log(string $pesan): void
{
    $pesan = preg_replace('/[\r\n]+/', ' ', $pesan) ?? '';
    $baris = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . mb_substr($pesan, 0, 1000) . "\n";
    $berkas = ROOT . '/storage/logs/app-' . gmdate('Y-m-d') . '.log';
    if (@file_put_contents($berkas, $baris, FILE_APPEND | LOCK_EX) === false) {
        error_log('MANDAT: ' . $pesan);
    }
}

function siapkan_galat(): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('html_errors', '0');
    if (PHP_SAPI !== 'cli') {
        ob_start();
    }
    set_error_handler(function (int $no, string $teks, string $berkas, int $baris): bool {
        if (!(error_reporting() & $no)) {
            return false;
        }
        catat_log('PHP[' . $no . '] ' . $teks . ' di ' . basename($berkas) . ':' . $baris);
        return true;
    });
    set_exception_handler(function (Throwable $t): void {
        catat_log(get_class($t) . ': ' . $t->getMessage() . ' di ' . basename($t->getFile()) . ':' . $t->getLine());
        tampilkan_galat(500);
    });
    register_shutdown_function(function (): void {
        $g = error_get_last();
        if ($g && in_array($g['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            catat_log('FATAL ' . $g['message'] . ' di ' . basename($g['file']) . ':' . $g['line']);
            if (!headers_sent()) {
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                tampilkan_galat(500, false);
            }
        }
    });
}

function tampilkan_galat(int $kode, bool $keluar = true, string $pesan = ''): void
{
    $judul = [
        403 => ['Akses ditolak', 'Anda tidak berhak membuka halaman ini, atau permintaan Anda tidak sah.'],
        404 => ['Halaman tidak ditemukan', 'Alamat yang Anda buka tidak ada atau sudah dipindahkan.'],
        405 => ['Metode tidak diizinkan', 'Permintaan ini tidak diizinkan untuk halaman tersebut.'],
        410 => ['Sudah tidak tersedia', 'Berkas ini sudah dibuang oleh Sekretariat.'],
        429 => ['Terlalu banyak permintaan', 'Mohon tunggu beberapa menit, lalu coba lagi.'],
        500 => ['Terjadi gangguan', 'Maaf, ada gangguan di sisi kami. Kejadian ini sudah dicatat. Coba lagi beberapa saat lagi.'],
    ][$kode] ?? ['Terjadi gangguan', 'Maaf, ada gangguan.'];
    if ($pesan !== '') {
        $judul[1] = $pesan;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($kode);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    $dasar = defined('BASE_URL') ? BASE_URL : '';
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . htmlspecialchars($judul[0], ENT_QUOTES, 'UTF-8') . ' · MANDAT</title>'
        . '<link rel="stylesheet" href="' . $dasar . '/assets/css/fonts.css"><link rel="stylesheet" href="' . $dasar . '/assets/css/base.css"></head>'
        . '<body><div class="m"><main class="w" style="padding-top:48px;padding-bottom:48px;max-width:640px">'
        . '<p class="tag">KODE ' . $kode . '</p><h1>' . htmlspecialchars($judul[0], ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p style="color:var(--teks-2);font-size:17px">' . htmlspecialchars($judul[1], ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a class="btn p" href="' . $dasar . '/">Ke beranda</a></p></main></div></body></html>';
    if ($keluar) {
        exit;
    }
}

function penanda_petugas(bool $aktif): void
{
    if (headers_sent()) {
        return;
    }
    setcookie('mandat_s', $aktif ? '1' : '', [
        'expires'  => $aktif ? time() + SESI_DIAM_MAKS : time() - 3600,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => adalah_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function sesi_mulai(string $jenis = 'warga'): void
{
    $nama = $jenis === 'petugas' ? 'mandat_p' : 'mandat_w';
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === $nama) {
            return;
        }
        session_write_close();
    }
    $folder = ROOT . '/storage/sesi';
    if (is_dir($folder) && is_writable($folder)) {
        session_save_path($folder);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', '28800');
    session_name($nama);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => adalah_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function sesi_ganti_id(): void
{
    session_regenerate_id(true);
}

function sesi_hancurkan(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $c['path'], 'secure' => (bool) $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }
}

function sesi_pastikan(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        sesi_mulai('warga');
    }
}

function csrf_token(): string
{
    sesi_pastikan();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function kolom_csrf(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function ukuran_ini(string $kunci): int
{
    $nilai = trim((string) ini_get($kunci));
    if ($nilai === '') {
        return 0;
    }
    $angka = (int) $nilai;
    $satuan = strtolower(substr($nilai, -1));
    if ($satuan === 'g') {
        return $angka * 1073741824;
    }
    if ($satuan === 'm') {
        return $angka * 1048576;
    }
    if ($satuan === 'k') {
        return $angka * 1024;
    }
    return $angka;
}

function periksa_csrf(): void
{
    sesi_pastikan();
    $panjang = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($_POST === [] && $panjang > 0 && $panjang > ukuran_ini('post_max_size')) {
        tampilkan_galat(403, true, 'Ukuran kiriman melebihi batas server. Kecilkan gambar lalu coba lagi.');
    }
    $kirim = $_POST['_token'] ?? '';
    $asli = $_SESSION['csrf'] ?? '';
    if (!is_string($kirim) || !is_string($asli) || $asli === '' || !hash_equals($asli, $kirim)) {
        tampilkan_galat(403, true, 'Sesi Anda sudah kedaluwarsa atau permintaan tidak sah. Muat ulang halaman lalu coba lagi.');
    }
}

function adalah_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function batasi_metode(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'POST'], true)) {
        tampilkan_galat(405);
    }
}

function akar_web(): string
{
    static $r = null;
    if ($r !== null) {
        return $r;
    }
    $calon = [ROOT . '/public'];
    $dr = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($dr !== false) {
        if (BASE_URL !== '') {
            $calon[] = $dr . BASE_URL;
        }
        $calon[] = $dr;
    }
    $calon[] = ROOT . '/public_html';
    foreach ($calon as $c) {
        if (is_file($c . '/index.php') && is_file($c . '/lacak.php')) {
            return $r = rtrim(str_replace('\\', '/', $c), '/');
        }
    }
    return $r = ROOT . '/public';
}

function jalur_aman(string $jalur): bool
{
    if (!preg_match('#^[a-z0-9][a-z0-9\-/]*\.php(\?[A-Za-z0-9=&_.\-%]*)?$#', $jalur)) {
        return false;
    }
    if (str_contains($jalur, '..') || str_contains($jalur, '//')) {
        return false;
    }
    $berkas = explode('?', $jalur)[0];
    if (str_starts_with($berkas, 'install/') || $berkas === 'router.php') {
        return false;
    }
    return is_file(akar_web() . '/' . $berkas);
}

function alihkan(string $jalur = 'index.php'): void
{
    if (!jalur_aman($jalur)) {
        $jalur = 'index.php';
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . url($jalur), true, 303);
    exit;
}

function flash(string $jenis, string $teks): void
{
    sesi_pastikan();
    $_SESSION['flash'][] = [$jenis === 'ok' ? 'ok' : 'er', $teks];
}

function tampil_flash(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return '';
    }
    $h = '';
    foreach ($_SESSION['flash'] as [$kelas, $teks]) {
        $h .= '<p class="b ' . ($kelas === 'ok' ? 'ok' : 'er') . '" role="' . ($kelas === 'ok' ? 'status' : 'alert') . '" style="display:block;padding:12px 14px;margin:0 0 16px;font-size:15px">' . e((string) $teks) . '</p>';
    }
    unset($_SESSION['flash']);
    return $h;
}

function post_teks(string $kunci): string
{
    $v = $_POST[$kunci] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return bersihkan_teks($v);
}

function bersihkan_teks(string $v): string
{
    if (!mb_check_encoding($v, 'UTF-8')) {
        $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    }
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return trim($v);
}

function post_angka(string $kunci): ?int
{
    $v = $_POST[$kunci] ?? '';
    return (is_string($v) && preg_match('/^[0-9]{1,9}$/', $v)) ? (int) $v : null;
}

function post_centang(string $kunci): bool
{
    return ($_POST[$kunci] ?? '') === '1';
}

function json_aman($data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: 'null';
}

function kunci_laju(string $jenis, string $nilai): string
{
    return hash_hmac('sha256', $jenis . '|' . $nilai, APP_KEY);
}

function laju_hitung(string $jenis, string $nilai, int $detik): int
{
    $db = db();
    if (!$db) {
        return 0;
    }
    $batas = gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) - $detik);
    $st = $db->prepare('SELECT COUNT(*) FROM percobaan WHERE kunci_hash = ? AND jenis = ? AND dibuat_pada >= ?');
    $st->execute([kunci_laju($jenis, $nilai), $jenis, $batas]);
    return (int) $st->fetchColumn();
}

function laju_catat(string $jenis, string $nilai): void
{
    $db = db();
    if ($db) {
        $db->prepare('INSERT INTO percobaan (kunci_hash, jenis, dibuat_pada) VALUES (?, ?, ?)')
            ->execute([kunci_laju($jenis, $nilai), $jenis, waktu_sekarang()]);
    }
}

function laju_terlampaui(string $jenis, string $nilai, int $maks, int $detik): bool
{
    return laju_hitung($jenis, $nilai, $detik) >= $maks;
}

function laju_bersihkan(): void
{
    $db = db();
    if ($db && random_int(1, 50) === 1) {
        $db->prepare('DELETE FROM percobaan WHERE dibuat_pada < ?')
            ->execute([gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) - 86400)]);
    }
}

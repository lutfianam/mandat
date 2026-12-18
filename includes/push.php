<?php
declare(strict_types=1);

const PUSH_HOST_BOLEH = ['googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];
const PUSH_MAKS_PER_TIKET = 3;

function b64u(string $b): string
{
    return rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
}

function push_mode(): string
{
    $v = situs('push_aktif');
    return in_array($v, ['1', '0'], true) ? $v : 'auto';
}

function push_mampu(): bool
{
    return function_exists('openssl_sign') && (function_exists('curl_init') || (bool) ini_get('allow_url_fopen'));
}

function push_aktif(): bool
{
    if (!push_mampu()) {
        return false;
    }
    $mode = push_mode();
    return $mode === '1' || ($mode === 'auto' && adalah_https());
}

function push_kunci(): ?array
{
    static $k = false;
    if ($k !== false) {
        return $k;
    }
    $berkas = ROOT . '/storage/vapid.json';
    if (is_file($berkas)) {
        $d = json_decode((string) file_get_contents($berkas), true);
        if (is_array($d) && isset($d['pem'], $d['pub'])) {
            return $k = $d;
        }
    }
    if (!function_exists('openssl_pkey_new')) {
        return $k = null;
    }
    $res = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$res || !openssl_pkey_export($res, $pem)) {
        return $k = null;
    }
    $ec = openssl_pkey_get_details($res)['ec'] ?? null;
    if (!$ec) {
        return $k = null;
    }
    $pub = "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    $d = ['pem' => $pem, 'pub' => b64u($pub)];
    if (@file_put_contents($berkas, json_encode($d), LOCK_EX) === false) {
        return $k = null;
    }
    @chmod($berkas, 0600);
    return $k = $d;
}

function push_der_ke_raw(string $der): ?string
{
    $o = 3;
    if (strlen($der) < 8 || $der[0] !== "\x30") {
        return null;
    }
    $o = (ord($der[1]) & 0x80) ? 2 + (ord($der[1]) & 0x7f) : 2;
    $baca = function () use ($der, &$o): ?string {
        if (($der[$o] ?? '') !== "\x02") {
            return null;
        }
        $n = ord($der[$o + 1]);
        $v = substr($der, $o + 2, $n);
        $o += 2 + $n;
        return str_pad(ltrim($v, "\0"), 32, "\0", STR_PAD_LEFT);
    };
    $r = $baca();
    $s = $baca();
    return ($r !== null && $s !== null && strlen($r) === 32 && strlen($s) === 32) ? $r . $s : null;
}

function push_jwt(string $aud, ?int $sekarang = null): ?string
{
    $k = push_kunci();
    if (!$k) {
        return null;
    }
    $surel = situs('surel');
    $sub = filter_var($surel, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $surel : (preg_match('#^https://#i', situs('situs_resmi')) ? situs('situs_resmi') : 'mailto:admin@example.org');
    $isi = b64u('{"typ":"JWT","alg":"ES256"}') . '.' . b64u(json_encode(['aud' => $aud, 'exp' => ($sekarang ?? time()) + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
    $der = '';
    if (!openssl_sign($isi, $der, $k['pem'], OPENSSL_ALGO_SHA256)) {
        return null;
    }
    $raw = push_der_ke_raw($der);
    return $raw === null ? null : $isi . '.' . b64u($raw);
}

function push_endpoint_sah(string $u): bool
{
    if (strlen($u) > 600 || !preg_match('#^https://[^\s<>"\']+$#', $u)) {
        return false;
    }
    $p = parse_url($u);
    if (!$p || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && $p['port'] !== 443) || empty($p['host'])) {
        return false;
    }
    $h = strtolower($p['host']);
    foreach (PUSH_HOST_BOLEH as $d) {
        if ($h === $d || str_ends_with($h, '.' . $d)) {
            return true;
        }
    }
    return false;
}

function push_kirim(string $endpoint): int
{
    $p = parse_url($endpoint);
    $aud = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
    $k = push_kunci();
    $jwt = push_jwt($aud);
    if (!$k || !$jwt) {
        return 0;
    }
    $hdr = ['Authorization: vapid t=' . $jwt . ', k=' . $k['pub'], 'TTL: 86400', 'Urgency: normal', 'Content-Length: 0'];
    if (defined('MANDAT_UJI') && ($stub = getenv('MANDAT_UJI_PUSH'))) {
        file_put_contents($stub, json_encode(['endpoint' => $endpoint, 'auth' => $hdr[0]]) . "\n", FILE_APPEND);
        return is_file($stub . '.kode') ? (int) file_get_contents($stub . '.kode') : 201;
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_HTTPHEADER => $hdr, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $kode;
    }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $hdr), 'timeout' => 4, 'ignore_errors' => true, 'follow_location' => 0]]);
    @file_get_contents($endpoint, false, $ctx);
    return preg_match('#HTTP/\S+ (\d{3})#', (string) ($http_response_header[0] ?? ''), $m) ? (int) $m[1] : 0;
}

function push_simpan(int $tiket_id, string $endpoint): ?string
{
    if (!push_endpoint_sah($endpoint)) {
        return 'Alamat langganan tidak dikenali.';
    }
    $h = hash('sha256', $endpoint);
    if (db_satu('SELECT id FROM push_langganan WHERE tiket_id = ? AND endpoint_hash = ?', [$tiket_id, $h])) {
        return null;
    }
    if ((int) db_nilai('SELECT COUNT(*) FROM push_langganan WHERE tiket_id = ?', [$tiket_id]) >= PUSH_MAKS_PER_TIKET) {
        return 'Terlalu banyak perangkat untuk tiket ini. Matikan notifikasi di perangkat lain dulu.';
    }
    db_jalankan('INSERT INTO push_langganan (tiket_id, endpoint_hash, endpoint, dibuat_pada) VALUES (?, ?, ?, ?)', [$tiket_id, $h, $endpoint, waktu_sekarang()]);
    return null;
}

function push_hapus(int $tiket_id, string $endpoint): void
{
    db_jalankan('DELETE FROM push_langganan WHERE tiket_id = ? AND endpoint_hash = ?', [$tiket_id, hash('sha256', $endpoint)]);
}

function push_jumlah(): int
{
    return (int) db_nilai('SELECT COUNT(*) FROM push_langganan');
}

function push_beri_tahu(int $tiket_id): void
{
    try {
        if (!push_aktif()) {
            return;
        }
        foreach (db_semua('SELECT id, endpoint FROM push_langganan WHERE tiket_id = ? ORDER BY id LIMIT ' . PUSH_MAKS_PER_TIKET, [$tiket_id]) as $l) {
            $kode = push_kirim((string) $l['endpoint']);
            if ($kode === 404 || $kode === 410) {
                db_jalankan('DELETE FROM push_langganan WHERE id = ?', [$l['id']]);
            }
        }
    } catch (Throwable $t) {
    }
}

function push_kartu_html(): string
{
    $kunci_push = push_aktif() ? push_kunci() : null;
    if (!$kunci_push) {
        return '';
    }
    return '  <div class="card" id="push-kartu" data-kunci="' . e($kunci_push['pub']) . '" data-token="' . e(csrf_token()) . '" data-url="' . e(url('push-langgan.php')) . '" data-sw="' . e(url('sw.js')) . '" hidden style="margin-top:20px">
    <h2>Kabari saya saat ada pembaruan</h2>
    <p class="tag">NOTIFIKASI DI PERANGKAT INI · TANPA ISI DAN TANPA DATA PRIBADI</p>
    <p style="margin:0 0 12px;color:var(--teks-2)">Anda akan menerima pemberitahuan umum ("ada pembaruan") saat status berubah atau Sekretariat membalas. Buka halaman ini lagi untuk membaca isinya.</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn p" type="button" id="push-nyala">' . icon('pesan', 18) . 'Aktifkan notifikasi</button><button class="btn" type="button" id="push-mati" hidden>Matikan notifikasi</button></div>
    <p id="push-info" class="tag" role="status" style="margin:10px 0 0"></p>
  </div>' . "\n";
}

<?php
declare(strict_types=1);

const HASH_AWAL = '0000000000000000000000000000000000000000000000000000000000000000';

const DIGEST_KOSONG = 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855';

const AKSI_STATUS = ['Tiket dibuat', 'Status diubah', 'Digabung'];

function rantai_digest_catatan(string $catatan): string
{
    return hash('sha256', $catatan);
}

function rantai_digest_konten(string $resi, string $judul, string $isi): string
{
    if (!defined('CHAIN_KEY') || (string) CHAIN_KEY === '') {
        throw new RuntimeException('CHAIN_KEY belum diatur, digest isi aspirasi tidak bisa dihitung.');
    }
    return hash_hmac('sha256', 'konten-v1|' . $resi . '|' . strlen($judul) . ':' . $judul . '|' . strlen($isi) . ':' . $isi, (string) CHAIN_KEY);
}

function rantai_hash(string $sebelumnya, string $aksi, string $pelaku, string $waktu, string $ringkasan, string $status, string $catatan_digest, string $konten_digest): string
{
    return hash('sha256', $sebelumnya . '|' . $aksi . '|' . $pelaku . '|' . $waktu . '|' . $ringkasan . '|' . $status . '|' . $catatan_digest . '|' . $konten_digest);
}

function rantai_tambah(PDO $db, int $tiket_id, string $aksi, string $pelaku, string $ringkasan, ?string $status = null, string $catatan = '', ?string $konten_digest = null): array
{
    if (!$db->inTransaction()) {
        throw new LogicException('rantai_tambah() harus dipanggil di dalam transaksi.');
    }
    $st = $db->prepare('SELECT status FROM tiket WHERE id = ?' . sql_kunci($db));
    $st->execute([$tiket_id]);
    $tiket = $st->fetch();
    if (!$tiket) {
        throw new RuntimeException('Tiket tidak ditemukan untuk langkah log.');
    }
    $status = $status ?? (string) $tiket['status'];
    $st = $db->prepare('SELECT urutan, hash FROM log_rantai WHERE tiket_id = ? ORDER BY urutan DESC LIMIT 1' . sql_kunci($db));
    $st->execute([$tiket_id]);
    $akhir = $st->fetch();
    $urutan = $akhir ? (int) $akhir['urutan'] + 1 : 1;
    $sebelumnya = $akhir ? (string) $akhir['hash'] : HASH_AWAL;
    $waktu = waktu_sekarang();
    $digest = rantai_digest_catatan($catatan);
    $konten = $konten_digest ?? DIGEST_KOSONG;
    $hash = rantai_hash($sebelumnya, $aksi, $pelaku, $waktu, $ringkasan, $status, $digest, $konten);
    $db->prepare('INSERT INTO log_rantai (tiket_id, urutan, aksi, pelaku, ringkasan, status, catatan_digest, konten_digest, hash_sebelumnya, hash, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$tiket_id, $urutan, $aksi, $pelaku, $ringkasan, $status, $digest, $konten, $sebelumnya, $hash, $waktu]);
    return ['id' => (int) $db->lastInsertId(), 'hash' => $hash, 'urutan' => $urutan, 'waktu' => $waktu];
}

function rantai_tambah_status(PDO $db, int $tiket_id, string $aksi, string $pelaku, string $ringkasan, string $status, string $catatan, ?string $konten_digest = null): array
{
    if (!in_array($aksi, AKSI_STATUS, true)) {
        throw new LogicException('rantai_tambah_status() hanya untuk aksi yang mengubah status.');
    }
    $log = rantai_tambah($db, $tiket_id, $aksi, $pelaku, $ringkasan, $status, $catatan, $konten_digest);
    $db->prepare('INSERT INTO riwayat_status (tiket_id, status, catatan, pelaku, log_id, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$tiket_id, $status, $catatan, $pelaku, $log['id'], $log['waktu']]);
    return $log;
}

function rantai_langkah(int $tiket_id): array
{
    return db_semua('SELECT id, urutan, aksi, pelaku, ringkasan, status, catatan_digest, konten_digest, hash_sebelumnya, hash, dibuat_pada FROM log_rantai WHERE tiket_id = ? ORDER BY urutan', [$tiket_id]);
}

function rantai_riwayat(int $tiket_id): array
{
    return db_semua('SELECT id, status, catatan, pelaku, log_id, dibuat_pada FROM riwayat_status WHERE tiket_id = ? ORDER BY id', [$tiket_id]);
}

function rantai_periksa(array $langkah): array
{
    $sebelumnya = HASH_AWAL;
    $nomor = 0;
    foreach ($langkah as $l) {
        $nomor++;
        $harap = rantai_hash($sebelumnya, (string) $l['aksi'], (string) $l['pelaku'], (string) $l['dibuat_pada'], (string) $l['ringkasan'], (string) $l['status'], (string) $l['catatan_digest'], (string) $l['konten_digest']);
        $urutan_benar = (int) $l['urutan'] === $nomor;
        if (!$urutan_benar || (string) $l['hash_sebelumnya'] !== $sebelumnya || (string) $l['hash'] !== $harap) {
            return ['utuh' => false, 'langkah' => count($langkah), 'putus_di' => $nomor];
        }
        $sebelumnya = (string) $l['hash'];
    }
    return ['utuh' => true, 'langkah' => count($langkah), 'putus_di' => null];
}

function rantai_cocokkan_data(array $tiket, array $langkah, array $riwayat): array
{
    $status_tiket = (string) $tiket['status'];
    $masalah = [];
    $tambah = static function (string $kode, string $teks) use (&$masalah): void {
        $masalah[] = ['kode' => $kode, 'teks' => $teks];
    };
    $langkah = array_values($langkah);
    if (!$langkah) {
        $tambah('tanpa_langkah', 'Tiket tidak punya satu pun langkah log.');
        return ['utuh' => false, 'masalah' => $masalah];
    }

    $sebelum = '';
    $langkah_status = [];
    foreach ($langkah as $i => $l) {
        $no = $i + 1;
        $aksi = (string) $l['aksi'];
        $st = (string) $l['status'];
        if (!in_array($st, STATUS_TIKET, true)) {
            $tambah('status_tak_dikenal', 'Langkah ' . $no . ' memuat status yang tidak dikenal.');
        } elseif ($no === 1) {
            if ($aksi !== 'Tiket dibuat' || $st !== 'Diterima') {
                $tambah('langkah_awal', 'Langkah pertama bukan pembuatan tiket berstatus Diterima.');
            }
        } elseif ($aksi === 'Tiket dibuat') {
            $tambah('langkah_awal', 'Langkah ' . $no . ' berupa pembuatan tiket padahal bukan langkah pertama.');
        } elseif ($aksi === 'Status diubah') {
            if (!in_array($st, status_berikut($sebelum), true)) {
                $tambah('transisi', 'Langkah ' . $no . ': perubahan status dari ' . $sebelum . ' ke ' . $st . ' tidak sah.');
            }
        } elseif ($aksi === 'Digabung') {
            if ($st !== 'Selesai' || $sebelum === 'Selesai') {
                $tambah('transisi', 'Langkah ' . $no . ': penggabungan tidak menghasilkan status Selesai dari status sebelumnya.');
            }
        } elseif ($st !== $sebelum) {
            $tambah('status_tersembunyi', 'Langkah ' . $no . ' (' . $aksi . ') mengubah status tanpa aksi perubahan status.');
        }
        if (in_array($aksi, AKSI_STATUS, true)) {
            $langkah_status[(int) $l['id']] = $no;
        }
        $sebelum = $st;
    }

    $per_id = [];
    foreach ($langkah as $l) {
        $per_id[(int) $l['id']] = $l;
    }
    $dipakai = [];
    $urutan_terakhir = 0;
    foreach (array_values($riwayat) as $k => $r) {
        $nb = $k + 1;
        $log_id = $r['log_id'] === null ? 0 : (int) $r['log_id'];
        if ($log_id === 0 || !isset($per_id[$log_id])) {
            $tambah('riwayat_log_id', 'Baris riwayat ke-' . $nb . ' tidak menunjuk langkah log milik tiket ini.');
            continue;
        }
        if (isset($dipakai[$log_id])) {
            $tambah('riwayat_ganda', 'Baris riwayat ke-' . $nb . ' menunjuk langkah log yang sudah dipakai baris riwayat lain.');
            continue;
        }
        $dipakai[$log_id] = true;
        $l = $per_id[$log_id];
        if (!in_array((string) $l['aksi'], AKSI_STATUS, true)) {
            $tambah('riwayat_aksi', 'Baris riwayat ke-' . $nb . ' menunjuk langkah log yang bukan perubahan status.');
        }
        if ((string) $r['status'] !== (string) $l['status']) {
            $tambah('riwayat_status', 'Status pada baris riwayat ke-' . $nb . ' berbeda dari log.');
        }
        if ((string) $r['pelaku'] !== (string) $l['pelaku']) {
            $tambah('riwayat_pelaku', 'Pelaku pada baris riwayat ke-' . $nb . ' berbeda dari log.');
        }
        if ((string) $r['dibuat_pada'] !== (string) $l['dibuat_pada']) {
            $tambah('riwayat_waktu', 'Waktu pada baris riwayat ke-' . $nb . ' berbeda dari log.');
        }
        if (!hash_equals((string) $l['catatan_digest'], rantai_digest_catatan((string) $r['catatan']))) {
            $tambah('riwayat_catatan', 'Catatan pada baris riwayat ke-' . $nb . ' tidak cocok dengan digest di log.');
        }
        if ((int) $l['urutan'] <= $urutan_terakhir) {
            $tambah('riwayat_urutan', 'Urutan baris riwayat ke-' . $nb . ' tidak mengikuti urutan langkah log.');
        }
        $urutan_terakhir = max($urutan_terakhir, (int) $l['urutan']);
    }

    if (count($riwayat) !== count($langkah_status)) {
        $tambah('riwayat_jumlah', 'Jumlah baris riwayat (' . count($riwayat) . ') tidak sama dengan jumlah langkah perubahan status di log (' . count($langkah_status) . ').');
    }
    foreach ($langkah_status as $log_id => $no) {
        if (!isset($dipakai[$log_id])) {
            $tambah('riwayat_hilang', 'Langkah ' . $no . ' (perubahan status) tidak punya baris riwayat.');
        }
    }

    $status_akhir = (string) $langkah[count($langkah) - 1]['status'];
    if ($status_tiket !== $status_akhir) {
        $tambah('status_tiket', 'Status tiket (' . $status_tiket . ') berbeda dari status langkah log terakhir (' . $status_akhir . ').');
    }

    $harap_konten = rantai_digest_konten((string) $tiket['resi'], (string) $tiket['judul'], (string) $tiket['isi']);
    if (!hash_equals((string) $langkah[0]['konten_digest'], $harap_konten)) {
        $tambah('konten', 'Judul atau isi aspirasi tidak cocok dengan digest berkunci di log.');
    }
    foreach ($langkah as $i => $l) {
        if ($i > 0 && (string) $l['konten_digest'] !== DIGEST_KOSONG) {
            $tambah('konten_langkah', 'Langkah ' . ($i + 1) . ' memuat digest isi padahal bukan langkah pembuatan tiket.');
        }
    }
    return ['utuh' => !$masalah, 'masalah' => $masalah];
}

function rantai_cocokkan_tampilan(int $tiket_id, ?array $langkah = null): array
{
    $t = db_satu('SELECT resi, status, judul, isi FROM tiket WHERE id = ?', [$tiket_id]);
    if (!$t) {
        return ['utuh' => false, 'masalah' => [['kode' => 'tiket_tidak_ada', 'teks' => 'Tiket tidak ditemukan.']]];
    }
    return rantai_cocokkan_data($t, $langkah ?? rantai_langkah($tiket_id), rantai_riwayat($tiket_id));
}

function rantai_periksa_tiket(int $tiket_id): array
{
    $langkah = rantai_langkah($tiket_id);
    $riwayat = rantai_riwayat($tiket_id);
    $t = db_satu('SELECT resi, status, judul, isi FROM tiket WHERE id = ?', [$tiket_id]);
    $rantai = rantai_periksa($langkah);
    $tampilan = $t ? rantai_cocokkan_data($t, $langkah, $riwayat)
        : ['utuh' => false, 'masalah' => [['kode' => 'tiket_tidak_ada', 'teks' => 'Tiket tidak ditemukan.']]];
    $segel = segel_periksa_tiket($langkah);
    $utuh = $rantai['utuh'] && $tampilan['utuh'] && $segel['status'] !== 'tidak_cocok';
    $masalah = [];
    if (!$rantai['utuh']) {
        $masalah[] = 'Rantai hash terputus di langkah ' . (int) $rantai['putus_di'] . '.';
    }
    $kode_tampilan = array_column($tampilan['masalah'], 'kode');
    $konten_utuh = !in_array('konten', $kode_tampilan, true) && !in_array('konten_langkah', $kode_tampilan, true);
    if (array_diff($kode_tampilan, ['konten', 'konten_langkah'])) {
        $masalah[] = 'Riwayat yang tampil tidak cocok dengan log yang tersegel.';
    }
    if (!$konten_utuh) {
        $masalah[] = 'Judul atau isi aspirasi tidak cocok dengan segelnya.';
    }
    foreach ($segel['masalah'] as $m) {
        $masalah[] = $m;
    }
    return [
        'utuh' => $utuh, 'rantai' => $rantai, 'tampilan' => $tampilan, 'segel' => $segel, 'masalah' => $masalah, 'konten_utuh' => $konten_utuh,
        'langkah' => $langkah,
        'linimasa' => rantai_linimasa($langkah, $riwayat, $segel, $utuh),
    ];
}

function rantai_linimasa(array $langkah, array $riwayat, array $segel, bool $boleh_catatan): array
{
    $catatan = [];
    foreach ($riwayat as $r) {
        if ($r['log_id'] !== null && !isset($catatan[(int) $r['log_id']])) {
            $catatan[(int) $r['log_id']] = (string) $r['catatan'];
        }
    }
    $hasil = [];
    foreach ($langkah as $l) {
        if (!in_array((string) $l['aksi'], AKSI_STATUS, true)) {
            continue;
        }
        $ada = $boleh_catatan && isset($catatan[(int) $l['id']]);
        $hasil[] = [
            'status' => (string) $l['status'], 'aksi' => (string) $l['aksi'], 'pelaku' => (string) $l['pelaku'],
            'dibuat_pada' => (string) $l['dibuat_pada'], 'hash' => (string) $l['hash'],
            'catatan' => $ada ? $catatan[(int) $l['id']] : '', 'catatan_tampil' => $ada,
            'segel' => $segel['per_langkah'][(int) $l['urutan']] ?? 'belum',
        ];
    }
    return $hasil;
}

function rantai_untuk_verifikasi(string $resi): ?array
{
    $t = db_satu('SELECT id, resi FROM tiket WHERE resi = ?', [$resi]);
    if (!$t) {
        return null;
    }
    $k = rantai_periksa_tiket((int) $t['id']);
    $langkah = [];
    foreach ($k['langkah'] as $l) {
        $langkah[] = ['aksi' => $l['aksi'], 'pelaku' => $l['pelaku'], 'waktu' => $l['dibuat_pada'],
            'ringkasan' => $l['ringkasan'], 'status' => $l['status'], 'catatan_digest' => $l['catatan_digest'], 'konten_digest' => $l['konten_digest'],
            'prev' => $l['hash_sebelumnya'], 'hash' => $l['hash'],
            'segel' => $k['segel']['per_langkah'][(int) $l['urutan']] ?? 'belum'];
    }
    return ['resi' => $t['resi'], 'genesis' => HASH_AWAL, 'langkah' => $langkah,
        'pemeriksaan' => [
            'tampilan' => ['utuh' => $k['tampilan']['utuh']],
            'konten' => ['utuh' => $k['konten_utuh']],
            'segel' => ['status' => $k['segel']['status'], 'tersegel' => $k['segel']['tersegel'], 'belum' => $k['segel']['belum'], 'tidak_cocok' => $k['segel']['tidak_cocok']],
        ]];
}

function segel_label(string $status): string
{
    return match ($status) {
        'tersegel' => 'sudah tersegel harian',
        'tidak_cocok' => 'tidak cocok dengan segel harian',
        default => 'belum tersegel',
    };
}

function segel_ringkasan_teks(array $segel): string
{
    return match ($segel['status']) {
        'utuh' => 'Semua langkah sudah tersegel harian dan cocok.',
        'sebagian' => 'Langkah yang sudah tersegel harian cocok. Langkah terbaru belum tersegel, karena segel terbit setelah hari (UTC) berganti.',
        'tidak_cocok' => 'Ada langkah yang tidak cocok dengan segel harian.',
        default => 'Belum ada langkah yang tersegel harian. Segel terbit setelah hari (UTC) berganti, jadi tiket baru memang belum tersegel.',
    };
}

function hash_tampil(string $h): string
{
    if ($h === '') {
        return '';
    }
    return '<details class="segel-lengkap"><summary class="mo" title="Klik untuk melihat segel lengkap">' . e(hash_pendek($h)) . '</summary>'
        . '<code class="mo segel-penuh">' . e($h) . '</code> '
        . '<button type="button" class="btn-kecil" data-salin="' . e($h) . '"><span>Salin segel lengkap</span></button></details>';
}

function hash_pendek(string $h): string
{
    return substr($h, 0, 4) . '…' . substr($h, -4);
}

function segel_hitung(string $segel_sebelumnya, array $hash_langkah): string
{
    return hash('sha256', $segel_sebelumnya . '|' . implode('|', $hash_langkah));
}

function segel_tanda(string $tanggal, int $jumlah, string $hash_akhir): string
{
    return hash_hmac('sha256', $tanggal . '|' . $jumlah . '|' . $hash_akhir, CHAIN_KEY);
}

function segel_langkah_hari(string $tanggal): array
{
    $baris = db_semua('SELECT hash FROM log_rantai WHERE dibuat_pada >= ? AND dibuat_pada < ? ORDER BY id', [$tanggal . ' 00:00:00', gmdate('Y-m-d', waktu_ke_detik($tanggal . ' 00:00:00') + 86400) . ' 00:00:00']);
    return array_map(fn ($r) => (string) $r['hash'], $baris);
}

function segel_buat_tertunda(): int
{
    $db = db();
    if (!$db) {
        return 0;
    }
    $hari_ini = substr(waktu_sekarang(), 0, 10);
    $st = $db->prepare('SELECT DISTINCT SUBSTR(dibuat_pada, 1, 10) AS t FROM log_rantai WHERE dibuat_pada < ? ORDER BY t');
    $st->execute([$hari_ini . ' 00:00:00']);
    $tanggal = $st->fetchAll(PDO::FETCH_COLUMN);
    $dibuat = 0;
    foreach ($tanggal as $t) {
        if (db_satu('SELECT tanggal FROM segel_harian WHERE tanggal = ?', [$t])) {
            continue;
        }
        $sebelumnya = db_satu('SELECT hash_akhir FROM segel_harian WHERE tanggal < ? ORDER BY tanggal DESC LIMIT 1', [$t]);
        $hash_langkah = segel_langkah_hari($t);
        $hash_akhir = segel_hitung($sebelumnya ? (string) $sebelumnya['hash_akhir'] : HASH_AWAL, $hash_langkah);
        try {
            db_jalankan('INSERT INTO segel_harian (tanggal, jumlah_langkah, hash_akhir, tanda_hmac, dibuat_pada) VALUES (?, ?, ?, ?, ?)',
                [$t, count($hash_langkah), $hash_akhir, segel_tanda($t, count($hash_langkah), $hash_akhir), waktu_sekarang()]);
            $dibuat++;
        } catch (PDOException $e) {
        }
    }
    return $dibuat;
}

function segel_jika_perlu(): void
{
    if (!terpasang() || PHP_SAPI === 'cli') {
        return;
    }
    $penanda = ROOT . '/storage/segel.txt';
    $hari_ini = substr(waktu_sekarang(), 0, 10);
    if (@file_get_contents($penanda) === $hari_ini) {
        return;
    }
    $kunci = @fopen($penanda . '.kunci', 'c');
    if ($kunci && flock($kunci, LOCK_EX | LOCK_NB)) {
        try {
            segel_buat_tertunda();
            @file_put_contents($penanda, $hari_ini, LOCK_EX);
        } catch (Throwable $t) {
            catat_log('Segel harian gagal: ' . $t->getMessage());
        }
        flock($kunci, LOCK_UN);
    }
    if ($kunci) {
        fclose($kunci);
    }
}

function segel_periksa(): array
{
    $masalah = [];
    $sebelumnya = HASH_AWAL;
    $diperiksa = 0;
    foreach (db_semua('SELECT tanggal, jumlah_langkah, hash_akhir, tanda_hmac FROM segel_harian ORDER BY tanggal') as $s) {
        $diperiksa++;
        $hash_langkah = segel_langkah_hari((string) $s['tanggal']);
        if (count($hash_langkah) !== (int) $s['jumlah_langkah']) {
            $masalah[] = $s['tanggal'] . ': jumlah langkah sekarang ' . count($hash_langkah) . ', tersegel ' . (int) $s['jumlah_langkah'] . ' (ada langkah dihapus atau ditambah).';
        }
        $harap = segel_hitung($sebelumnya, $hash_langkah);
        if ($harap !== $s['hash_akhir']) {
            $masalah[] = $s['tanggal'] . ': isi log hari itu tidak lagi cocok dengan segelnya.';
        }
        if (!hash_equals(segel_tanda((string) $s['tanggal'], (int) $s['jumlah_langkah'], (string) $s['hash_akhir']), (string) $s['tanda_hmac'])) {
            $masalah[] = $s['tanggal'] . ': tanda HMAC segel tidak sah.';
        }
        $sebelumnya = (string) $s['hash_akhir'];
    }
    return ['utuh' => !$masalah, 'diperiksa' => $diperiksa, 'masalah' => $masalah];
}

function segel_periksa_hari(string $tanggal): array
{
    $s = db_satu('SELECT tanggal, jumlah_langkah, hash_akhir, tanda_hmac FROM segel_harian WHERE tanggal = ?', [$tanggal]);
    if (!$s) {
        return ['status' => 'belum', 'alasan' => ''];
    }
    $alasan = [];
    if (!hash_equals(segel_tanda((string) $s['tanggal'], (int) $s['jumlah_langkah'], (string) $s['hash_akhir']), (string) $s['tanda_hmac'])) {
        $alasan[] = 'tanda HMAC segel tidak sah';
    }
    $hash_langkah = segel_langkah_hari($tanggal);
    if (count($hash_langkah) !== (int) $s['jumlah_langkah']) {
        $alasan[] = 'jumlah langkah sekarang ' . count($hash_langkah) . ', tersegel ' . (int) $s['jumlah_langkah'];
    }
    $sebelumnya = db_satu('SELECT hash_akhir FROM segel_harian WHERE tanggal < ? ORDER BY tanggal DESC LIMIT 1', [$tanggal]);
    $harap = segel_hitung($sebelumnya ? (string) $sebelumnya['hash_akhir'] : HASH_AWAL, $hash_langkah);
    if (!hash_equals((string) $s['hash_akhir'], $harap)) {
        $alasan[] = 'isi log hari itu tidak cocok dengan segelnya';
    }
    return ['status' => $alasan ? 'tidak_cocok' : 'tersegel', 'alasan' => implode(', ', $alasan)];
}

function segel_periksa_tiket(array $langkah): array
{
    $per_hari = [];
    $per_langkah = [];
    $hitung = ['tersegel' => 0, 'belum' => 0, 'tidak_cocok' => 0];
    $masalah = [];
    foreach ($langkah as $l) {
        $hari = substr((string) $l['dibuat_pada'], 0, 10);
        if (!isset($per_hari[$hari])) {
            $h = segel_periksa_hari($hari);
            $per_hari[$hari] = $h['status'];
            if ($h['status'] === 'tidak_cocok') {
                $masalah[] = 'Tidak cocok dengan segel harian tanggal ' . $hari . ' (' . $h['alasan'] . ').';
            }
        }
        $per_langkah[(int) $l['urutan']] = $per_hari[$hari];
        $hitung[$per_hari[$hari]]++;
    }
    if ($hitung['tidak_cocok'] > 0) {
        $status = 'tidak_cocok';
    } elseif ($hitung['tersegel'] > 0 && $hitung['belum'] === 0) {
        $status = 'utuh';
    } elseif ($hitung['tersegel'] > 0) {
        $status = 'sebagian';
    } else {
        $status = 'belum';
    }
    return ['status' => $status] + $hitung + ['per_hari' => $per_hari, 'per_langkah' => $per_langkah, 'masalah' => $masalah];
}

function rantai_periksa_semua(): array
{
    $putus = [];
    $tidak_cocok = [];
    $per_langkah = [];
    foreach (db_semua('SELECT id, tiket_id, urutan, aksi, pelaku, ringkasan, status, catatan_digest, konten_digest, hash_sebelumnya, hash, dibuat_pada FROM log_rantai ORDER BY tiket_id, urutan') as $l) {
        $per_langkah[(int) $l['tiket_id']][] = $l;
    }
    $per_riwayat = [];
    foreach (db_semua('SELECT id, tiket_id, status, catatan, pelaku, log_id, dibuat_pada FROM riwayat_status ORDER BY tiket_id, id') as $r) {
        $per_riwayat[(int) $r['tiket_id']][] = $r;
    }
    $semua = db_semua('SELECT id, resi, status, judul, isi FROM tiket ORDER BY id');
    foreach ($semua as $t) {
        $id = (int) $t['id'];
        $langkah = $per_langkah[$id] ?? [];
        if ($langkah) {
            $p = rantai_periksa($langkah);
            if (!$p['utuh']) {
                $putus[] = ['resi' => $t['resi'], 'nomor' => $p['putus_di']];
            }
        }
        $c = rantai_cocokkan_data($t, $langkah, $per_riwayat[$id] ?? []);
        if (!$c['utuh']) {
            $tidak_cocok[] = ['resi' => $t['resi'], 'masalah' => $c['masalah']];
        }
    }
    return ['utuh' => !$putus && !$tidak_cocok, 'tiket' => count($semua), 'putus' => $putus, 'tidak_cocok' => $tidak_cocok];
}

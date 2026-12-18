<?php
declare(strict_types=1);

const STATUS_TIKET = ['Diterima', 'Diverifikasi Komisi', 'Dibahas rapat', 'Dialihkan ke OPD', 'Selesai'];
const JALUR_TIKET = ['aspirasi', 'aduan', 'informasi'];
const ALFABET_RESI = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const LACAK_SESI_MAKS = 1800;
const KIRIM_MAKS_PER_JAM = 5;

function status_berikut(string $status): array
{
    return match ($status) {
        'Diterima' => ['Diverifikasi Komisi'],
        'Diverifikasi Komisi' => ['Dibahas rapat', 'Dialihkan ke OPD', 'Selesai'],
        'Dibahas rapat' => ['Dialihkan ke OPD', 'Selesai'],
        'Dialihkan ke OPD' => ['Selesai'],
        default => [],
    };
}

function resi_buat(): string
{
    $awalan = situs('awalan_resi') ?: 'MND';
    $acak = '';
    for ($i = 0; $i < 8; $i++) {
        $acak .= ALFABET_RESI[random_int(0, strlen(ALFABET_RESI) - 1)];
    }
    return $awalan . '-' . $acak;
}

function pin_buat(): string
{
    return str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
}

function sla_info(string $status, string $batas_sla, ?int $kini = null, bool $menunggu_warga = false): array
{
    if ($status === 'Selesai') {
        return ['kunci' => 'Selesai', 'kelas' => 'ok', 'teks' => 'Selesai', 'nilai' => 99];
    }
    $kini = $kini ?? waktu_ke_detik(waktu_sekarang());
    if ($menunggu_warga && waktu_ke_detik($batas_sla) >= $kini) {
        return ['kunci' => 'Menunggu', 'kelas' => 'wn', 'teks' => 'Menunggu warga · SLA dijeda', 'nilai' => 98];
    }
    $selisih = waktu_ke_detik($batas_sla) - $kini;
    if ($selisih < 0) {
        $hari = (int) ceil(-$selisih / 86400);
        return ['kunci' => 'Lewat', 'kelas' => 'er', 'teks' => 'Lewat · ' . $hari . ' hari', 'nilai' => -$hari];
    }
    $hari = intdiv($selisih, 86400);
    if ($hari <= 1) {
        return ['kunci' => 'Mendekati', 'kelas' => 'wn', 'teks' => 'Mendekati · ' . $hari . ' hari', 'nilai' => $hari];
    }
    return ['kunci' => 'Aman', 'kelas' => 'ok', 'teks' => 'Aman · ' . $hari . ' hari', 'nilai' => $hari];
}

function tunggu_warga_hari(): int
{
    $h = (int) situs('tunggu_warga_hari');
    return $h >= 1 && $h <= 60 ? $h : 14;
}

function menunggu_aktif(array $tiket): bool
{
    return (int) ($tiket['menunggu_warga'] ?? 0) === 1 && $tiket['status'] !== 'Selesai'
        && waktu_ke_detik((string) $tiket['batas_sla']) >= waktu_ke_detik(waktu_sekarang());
}

function sla_batas_baru(): string
{
    $hari = max(1, (int) situs('sla_hari'));
    return gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) + $hari * 86400);
}

function tanggal_lokal(string $utc): string
{
    try {
        $w = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $w->setTimezone(new DateTimeZone(situs('tz_iana') ?: 'Asia/Jakarta'))->format('Y-m-d');
    } catch (Throwable $e) {
        return substr($utc, 0, 10);
    }
}

function tiket_validasi(array $p): array
{
    $galat = [];
    $kecamatan = isset($p['kecamatan']) && is_string($p['kecamatan']) ? bersihkan_teks($p['kecamatan']) : '';
    $jalur = isset($p['jalur']) && is_string($p['jalur']) ? $p['jalur'] : '';
    $kategori = isset($p['kategori']) && is_string($p['kategori']) ? bersihkan_teks($p['kategori']) : '';
    $judul = isset($p['judul']) && is_string($p['judul']) ? bersihkan_teks($p['judul']) : '';
    $isi = isset($p['isi']) && is_string($p['isi']) ? bersihkan_teks($p['isi']) : '';

    $kec = db_satu('SELECT k.id, k.dapil_id FROM kecamatan k JOIN dapil d ON d.id = k.dapil_id WHERE k.nama = ? AND d.aktif = 1', [$kecamatan]);
    if (!$kec) {
        $galat[] = 'Pilih kecamatan dari daftar.';
    }
    if (!in_array($jalur, JALUR_TIKET, true)) {
        $galat[] = 'Pilih jalur yang tersedia.';
    }
    $kat = db_satu('SELECT k.id, k.komisi_kode FROM kategori k JOIN komisi m ON m.kode = k.komisi_kode WHERE k.nama = ? AND k.aktif = 1 AND m.aktif = 1', [$kategori]);
    if (!$kat) {
        $galat[] = 'Pilih kategori dari daftar.';
    }
    if ($judul === '' || mb_strlen($judul) > 120 || str_contains($judul, "\n")) {
        $galat[] = 'Judul wajib diisi, satu baris, maksimal 120 karakter.';
    }
    if (mb_strlen($isi) < 20 || mb_strlen($isi) > 5000) {
        $galat[] = 'Isi aspirasi 20 sampai 5000 karakter.';
    }
    $anonim = (($p['anonim'] ?? '') === '1');
    $nama = isset($p['nama']) && is_string($p['nama']) ? str_replace("\n", ' ', bersihkan_teks($p['nama'])) : '';
    $kontak = isset($p['kontak']) && is_string($p['kontak']) ? str_replace("\n", ' ', bersihkan_teks($p['kontak'])) : '';
    if (!$anonim) {
        if ($nama === '' || mb_strlen($nama) > 100) {
            $galat[] = 'Isi nama Anda (maksimal 100 karakter), atau centang "Kirim sebagai anonim".';
        }
        if (mb_strlen($kontak) > 100) {
            $galat[] = 'Kontak maksimal 100 karakter.';
        }
    } else {
        $nama = $kontak = '';
    }
    $pii = pii_deteksi($judul . "\n" . $isi);
    if ($pii && (($p['tampil_publik'] ?? '') === '1')) {
        $galat[] = 'Isi aspirasi tampaknya memuat data pribadi (' . implode(', ', $pii) . '). Hapus atau samarkan, atau matikan pilihan "Tampilkan isi aspirasi saya di Dinding Transparansi".';
    }
    if (($p['setuju'] ?? '') !== '1') {
        $galat[] = 'Anda perlu menyetujui Kebijakan Privasi.';
    }
    $bersih = [
        'kecamatan_id' => $kec ? (int) $kec['id'] : null,
        'dapil_id'     => $kec ? (int) $kec['dapil_id'] : null,
        'kategori_id'  => $kat ? (int) $kat['id'] : null,
        'komisi_kode'  => $kat ? (string) $kat['komisi_kode'] : null,
        'jalur'        => $jalur,
        'judul'        => $judul,
        'isi'          => $isi,
        'anonim'       => $anonim ? 1 : 0,
        'nama_pelapor' => $nama !== '' ? $nama : null,
        'kontak_pelapor' => $kontak !== '' ? $kontak : null,
        'tampil_publik' => (($p['tampil_publik'] ?? '') === '1') ? 1 : 0,
    ];
    return [$bersih, $galat];
}

function tiket_buat(array $bersih, array $gambar): array
{
    $db = db_wajib();
    $ditulis = [];
    $pin = pin_buat();
    $pin_hash = sandi_hash($pin);
    $kini = waktu_sekarang();
    for ($coba = 1; $coba <= 6; $coba++) {
        $resi = resi_buat();
        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO tiket (resi, pin_hash, jalur, kategori_id, kecamatan_id, dapil_id, komisi_kode, judul, isi, anonim, nama_pelapor, kontak_pelapor, tampil_publik, status, moderasi, dibuat_pada, batas_sla)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
                $resi, $pin_hash, $bersih['jalur'], $bersih['kategori_id'], $bersih['kecamatan_id'], $bersih['dapil_id'], $bersih['komisi_kode'],
                $bersih['judul'], $bersih['isi'], $bersih['anonim'], $bersih['nama_pelapor'] ?? null, $bersih['kontak_pelapor'] ?? null, $bersih['tampil_publik'], 'Diterima', 'menunggu', $kini, sla_batas_baru(),
            ]);
            $id = (int) $db->lastInsertId();
            $nomor_dapil = (int) db_nilai('SELECT nomor FROM dapil WHERE id = ?', [$bersih['dapil_id']]);
            rantai_tambah_status($db, $id, 'Tiket dibuat', 'Sistem', 'Tiket diterima. Dapil ' . $nomor_dapil . ', Komisi ' . $bersih['komisi_kode'] . '.', 'Diterima', 'Tiket diterima sistem.', rantai_digest_konten($resi, $bersih['judul'], $bersih['isi']));
            foreach ($gambar as $g) {
                lampiran_simpan($db, $id, null, $g, $ditulis);
            }
            if ($gambar) {
                rantai_tambah($db, $id, 'Lampiran diterima', 'Sistem', count($gambar) . ' lampiran gambar diterima; data lokasi dibuang.');
            }
            $db->commit();
            return ['id' => $id, 'resi' => $resi, 'pin' => $pin, 'dapil' => $nomor_dapil, 'komisi' => $bersih['komisi_kode'], 'dibuat' => $kini, 'lampiran' => count($gambar)];
        } catch (PDOException $e) {
            $db->rollBack();
            lampiran_hapus_berkas($ditulis);
            $ditulis = [];
            if ($e->getCode() !== '23000' || $coba === 6) {
                throw $e;
            }
        } catch (Throwable $t) {
            $db->rollBack();
            lampiran_hapus_berkas($ditulis);
            throw $t;
        }
    }
    throw new RuntimeException('Gagal membuat resi unik.');
}

const SQL_TIKET_LENGKAP = 'SELECT t.id, t.resi, t.jalur, t.judul, t.isi, t.anonim, t.nama_pelapor, t.kontak_pelapor, t.tampil_publik, t.status, t.moderasi, t.alasan_tahan, t.dibuat_pada, t.batas_sla, t.digabung_ke, t.menunggu_warga,
    t.komisi_kode, d.nomor AS dapil, k.nama AS kecamatan, c.nama AS kategori
    FROM tiket t LEFT JOIN dapil d ON d.id = t.dapil_id LEFT JOIN kecamatan k ON k.id = t.kecamatan_id LEFT JOIN kategori c ON c.id = t.kategori_id';

function tiket_dari_resi(string $resi): ?array
{
    return db_satu(SQL_TIKET_LENGKAP . ' WHERE t.resi = ?', [$resi]);
}

function tiket_dari_id(int $id): ?array
{
    return db_satu(SQL_TIKET_LENGKAP . ' WHERE t.id = ?', [$id]);
}

function tiket_linimasa(int $tiket_id, ?array $keutuhan = null): array
{
    return ($keutuhan ?? rantai_periksa_tiket($tiket_id))['linimasa'];
}

function langkah_tepat_waktu(string $dari, string $sampai): bool
{
    return waktu_ke_detik($sampai) - waktu_ke_detik($dari) <= max(1, (int) situs('sla_hari')) * 86400;
}

function lacak_masuk(string $resi, string $pin): ?string
{
    $resi = strtoupper(trim($resi));
    $pin = trim($pin);
    $umum = 'Nomor resi atau PIN tidak cocok.';
    $kunci_resi = $resi;
    if (laju_terlampaui('lacak-resi', $kunci_resi, 10, 900) || laju_terlampaui('lacak-ip', ip_klien(), 30, 900)) {
        return 'Terlalu banyak percobaan. Tunggu 15 menit, lalu coba lagi.';
    }
    $t = null;
    if (preg_match('/^[A-Z]{2,5}-[A-Z0-9]{8}$/', $resi) && preg_match('/^[0-9]{8}$/', $pin)) {
        $t = db_satu('SELECT id, resi, pin_hash FROM tiket WHERE resi = ?', [$resi]);
    }
    $cocok = password_verify($pin, $t ? (string) $t['pin_hash'] : sandi_hash_tiruan());
    if (!$t || !$cocok) {
        laju_catat('lacak-resi', $kunci_resi);
        laju_catat('lacak-ip', ip_klien());
        return $umum;
    }
    sesi_mulai('warga');
    sesi_ganti_id();
    $_SESSION['lacak'] = ['tiket_id' => (int) $t['id'], 'resi' => (string) $t['resi'], 'terakhir' => time()];
    return null;
}

function lacak_tiket(): ?array
{
    if (empty($_COOKIE['mandat_w']) && empty($_SESSION['lacak'])) {
        return null;
    }
    sesi_mulai('warga');
    $s = $_SESSION['lacak'] ?? null;
    if (!is_array($s) || !isset($s['tiket_id'], $s['terakhir']) || time() - (int) $s['terakhir'] > LACAK_SESI_MAKS) {
        unset($_SESSION['lacak']);
        return null;
    }
    $_SESSION['lacak']['terakhir'] = time();
    return tiket_dari_id((int) $s['tiket_id']);
}

function lacak_tiket_id(): ?int
{
    if (empty($_COOKIE['mandat_w'])) {
        return null;
    }
    sesi_mulai('warga');
    $s = $_SESSION['lacak'] ?? null;
    if (!is_array($s) || !isset($s['tiket_id'], $s['terakhir']) || time() - (int) $s['terakhir'] > LACAK_SESI_MAKS) {
        return null;
    }
    return (int) $s['tiket_id'];
}

function lacak_keluar(): void
{
    sesi_mulai('warga');
    unset($_SESSION['lacak']);
}

function tiket_ubah_status(int $id, string $status_baru, string $catatan): ?string
{
    $catatan = mb_substr(bersihkan_teks($catatan), 0, 500);
    if ($catatan === '') {
        return 'Catatan resmi wajib diisi.';
    }
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $t = db_satu('SELECT id, status FROM tiket WHERE id = ?' . sql_kunci($db), [$id]);
        $galat = null;
        if (!$t) {
            $galat = 'Tiket tidak ditemukan.';
        } elseif (!in_array($status_baru, status_berikut((string) $t['status']), true)) {
            $galat = 'Perubahan status dari "' . $t['status'] . '" ke "' . $status_baru . '" tidak diizinkan.';
        } else {
            rantai_tambah_status($db, $id, 'Status diubah', 'Operator', 'Status menjadi ' . $status_baru . '.', $status_baru, $catatan);
            db_jalankan('UPDATE tiket SET status = ?, batas_sla = ?, menunggu_warga = 0 WHERE id = ?', [$status_baru, sla_batas_baru(), $id]);
        }
        $db->commit();
        if ($galat === null) {
            push_beri_tahu($id);
        }
        return $galat;
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
}

function tiket_minta_info(int $id, string $pesan): ?string
{
    $pesan = mb_substr(bersihkan_teks($pesan), 0, 1000);
    if ($pesan === '') {
        return 'Tulis informasi apa yang kurang. Pesan ini yang akan dibaca pelapor.';
    }
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $t = db_satu('SELECT id, status, menunggu_warga, batas_sla FROM tiket WHERE id = ?' . sql_kunci($db), [$id]);
        $galat = null;
        if (!$t) {
            $galat = 'Tiket tidak ditemukan.';
        } elseif ($t['status'] === 'Selesai') {
            $galat = 'Tiket sudah selesai.';
        } elseif (menunggu_aktif($t)) {
            $galat = 'Tiket sudah berstatus menunggu informasi warga.';
        } elseif ((int) db_nilai("SELECT COUNT(*) FROM log_rantai WHERE tiket_id = ? AND aksi = 'Menunggu informasi warga'", [$id]) >= 3) {
            $galat = 'Permintaan informasi sudah dilakukan 3 kali untuk tiket ini. Proses dengan data yang ada atau tutup dengan catatan resmi.';
        } else {
            $db->prepare('INSERT INTO pesan (tiket_id, pengirim, isi, dibaca, dibuat_pada) VALUES (?, ?, ?, 1, ?)')
                ->execute([$id, 'sekretariat', $pesan, waktu_sekarang()]);
            rantai_tambah($db, $id, 'Menunggu informasi warga', 'Operator', 'Sekretariat meminta informasi tambahan dari pelapor. SLA dijeda paling lama ' . tunggu_warga_hari() . ' hari.');
            db_jalankan('UPDATE tiket SET menunggu_warga = 1, batas_sla = ? WHERE id = ?', [gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) + tunggu_warga_hari() * 86400), $id]);
        }
        $db->commit();
        if ($galat === null) {
            push_beri_tahu($id);
        }
        return $galat;
    } catch (Throwable $x) {
        $db->rollBack();
        throw $x;
    }
}

function tiket_lanjutkan(int $id): ?string
{
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $t = db_satu('SELECT id, menunggu_warga FROM tiket WHERE id = ?' . sql_kunci($db), [$id]);
        $galat = null;
        if (!$t) {
            $galat = 'Tiket tidak ditemukan.';
        } elseif ((int) $t['menunggu_warga'] !== 1) {
            $galat = 'Tiket ini tidak sedang menunggu informasi warga.';
        } else {
            rantai_tambah($db, $id, 'Dilanjutkan', 'Operator', 'Tiket dilanjutkan tanpa menunggu pelapor. SLA dimulai lagi.');
            db_jalankan('UPDATE tiket SET menunggu_warga = 0, batas_sla = ? WHERE id = ?', [sla_batas_baru(), $id]);
        }
        $db->commit();
        return $galat;
    } catch (Throwable $x) {
        $db->rollBack();
        throw $x;
    }
}

function tiket_moderasi(int $id, string $aksi, string $alasan): ?string
{
    $alasan = mb_substr(str_replace("\n", ' ', bersihkan_teks($alasan)), 0, 255);
    if (!in_array($aksi, ['tayang', 'tahan'], true)) {
        return 'Aksi moderasi tidak dikenal.';
    }
    if ($aksi === 'tahan' && $alasan === '') {
        return 'Alasan menahan wajib diisi.';
    }
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $t = db_satu('SELECT id, tampil_publik, moderasi FROM tiket WHERE id = ?' . sql_kunci($db), [$id]);
        $galat = null;
        $baru = $aksi === 'tayang' ? 'tayang' : 'ditahan';
        if (!$t) {
            $galat = 'Tiket tidak ditemukan.';
        } elseif ((int) $t['tampil_publik'] !== 1) {
            $galat = 'Pelapor tidak mengizinkan isi tiket ini tampil publik.';
        } elseif ($t['moderasi'] === $baru) {
            $galat = 'Tiket sudah berstatus itu.';
        } else {
            db_jalankan('UPDATE tiket SET moderasi = ?, alasan_tahan = ? WHERE id = ?', [$baru, $aksi === 'tahan' ? $alasan : null, $id]);
            rantai_tambah($db, $id, 'Moderasi', 'Operator', $aksi === 'tayang' ? 'Isi ditayangkan di Dinding Transparansi.' : 'Isi ditahan dari Dinding Transparansi.');
        }
        $db->commit();
        return $galat;
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
}

function tiket_daftar_operator(int $maks = 500): array
{
    $maks = max(1, min(500, $maks));
    $baris = db_semua('SELECT t.id, t.resi, t.judul, t.status, t.moderasi, t.tampil_publik, t.batas_sla, t.menunggu_warga, d.nomor AS dapil, t.komisi_kode,
        (SELECT COUNT(*) FROM pesan p WHERE p.tiket_id = t.id AND p.pengirim = ? AND p.dibaca = 0) AS pesan_baru,
        (SELECT COUNT(*) FROM dukungan u WHERE u.tiket_id = t.id) AS dukungan
        FROM tiket t LEFT JOIN dapil d ON d.id = t.dapil_id ORDER BY t.id DESC LIMIT ' . $maks, ['pelapor']);
    $kini = waktu_ke_detik(waktu_sekarang());
    foreach ($baris as &$b) {
        $b['sla'] = sla_info((string) $b['status'], (string) $b['batas_sla'], $kini, (int) $b['menunggu_warga'] === 1);
    }
    return $baris;
}

function tiket_ringkasan_operator(): array
{
    $kini = waktu_sekarang();
    $dekat = gmdate('Y-m-d H:i:s', waktu_ke_detik($kini) + 2 * 86400);
    return [
        'menunggu_moderasi' => (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE tampil_publik = 1 AND moderasi = 'menunggu'"),
        'lewat' => (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status <> 'Selesai' AND batas_sla < ?", [$kini]),
        'mendekati' => (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status <> 'Selesai' AND batas_sla >= ? AND batas_sla < ?", [$kini, $dekat]),
        'menunggu_warga' => (int) db_nilai("SELECT COUNT(*) FROM tiket WHERE status <> 'Selesai' AND menunggu_warga = 1 AND batas_sla >= ?", [$kini]),
        'pesan_baru' => (int) db_nilai("SELECT COUNT(DISTINCT tiket_id) FROM pesan WHERE pengirim = 'pelapor' AND dibaca = 0"),
        'total' => (int) db_nilai('SELECT COUNT(*) FROM tiket'),
    ];
}

const SQL_PUBLIK = " FROM tiket t LEFT JOIN kecamatan k ON k.id = t.kecamatan_id LEFT JOIN kategori c ON c.id = t.kategori_id
    LEFT JOIN dapil d ON d.id = t.dapil_id WHERE t.tampil_publik = 1 AND t.moderasi = 'tayang'";

function aspirasi_publik(int $maks = 1000): array
{
    $maks = max(1, min(2000, $maks));
    $baris = db_semua('SELECT t.resi, t.judul, k.nama AS kecamatan, c.nama AS kategori, t.status, t.dibuat_pada, d.nomor AS dapil, t.komisi_kode AS komisi' . SQL_PUBLIK . ' ORDER BY t.id DESC LIMIT ' . $maks);
    foreach ($baris as &$b) {
        $b['tanggal'] = tanggal_lokal((string) $b['dibuat_pada']);
    }
    return $baris;
}

function aspirasi_serupa(): array
{
    $hasil = [];
    foreach (aspirasi_publik(100) as $a) {
        $hasil[] = ['resi' => $a['resi'], 'judul' => $a['judul'], 'kecamatan' => (string) $a['kecamatan'],
            'kategori' => (string) $a['kategori'], 'status' => $a['status'], 'tanggal' => $a['tanggal']];
    }
    return $hasil;
}

function aspirasi_detail(string $resi): ?array
{
    $t = db_satu('SELECT t.id, t.resi, t.judul, t.isi, t.jalur, t.status, t.dibuat_pada, t.batas_sla, k.nama AS kecamatan, c.nama AS kategori, d.nomor AS dapil, t.komisi_kode AS komisi' . SQL_PUBLIK . ' AND t.resi = ?', [$resi]);
    if (!$t) {
        return null;
    }
    $t['keutuhan'] = rantai_periksa_tiket((int) $t['id']);
    $t['linimasa'] = tiket_linimasa((int) $t['id'], $t['keutuhan']);
    $t['rantai'] = ['utuh' => $t['keutuhan']['utuh'], 'langkah' => count($t['keutuhan']['langkah'])];
    return $t;
}

function peringatan_dini(): ?array
{
    $sejak = gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) - 7 * 86400);
    $b = db_satu('SELECT d.nomor AS dapil, c.nama AS kategori, COUNT(*) AS jumlah FROM tiket t JOIN dapil d ON d.id = t.dapil_id JOIN kategori c ON c.id = t.kategori_id
        WHERE t.dibuat_pada >= ? GROUP BY d.nomor, c.nama ORDER BY jumlah DESC, d.nomor LIMIT 1', [$sejak]);
    return ($b && (int) $b['jumlah'] >= 3) ? ['dapil' => (int) $b['dapil'], 'kategori' => (string) $b['kategori'], 'jumlah' => (int) $b['jumlah']] : null;
}

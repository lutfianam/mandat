<?php
declare(strict_types=1);

function jdih_url(): string
{
    $u = situs('jdih_url');
    return preg_match('#^https://[^\s<>"\']+$#i', $u) ? $u : '';
}

const DUKUNG_MAKS_PER_JAM = 20;

function pii_deteksi(string $teks): array
{
    $ada = [];
    if (preg_match('/(?<![0-9])(?:[0-9][ .\-]?){15}[0-9](?![0-9])/', $teks)) {
        $ada[] = 'NIK/nomor 16 angka';
    }
    if (preg_match('/(?<![0-9])(?:\+62|62|0)[ .\-]?8[1-9](?:[ .\-]?[0-9]){7,10}(?![0-9])/', $teks)) {
        $ada[] = 'nomor telepon';
    }
    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $teks)) {
        $ada[] = 'alamat surel';
    }
    return $ada;
}

function kategori_kata_kunci(): array
{
    $kelompok = [
        ['pemicu' => ['jalan', 'jembatan', 'drainase'], 'kata' => ['jalan', 'jalanan', 'lubang', 'aspal', 'jembatan', 'drainase', 'got', 'selokan', 'banjir', 'trotoar', 'lampu', 'rusak', 'longsor']],
        ['pemicu' => ['irigasi', 'pertanian', 'umkm'], 'kata' => ['irigasi', 'sawah', 'petani', 'pupuk', 'panen', 'tani', 'saluran', 'umkm', 'usaha', 'pasar', 'dagang', 'modal']],
        ['pemicu' => ['pendidikan', 'kesehatan', 'sosial'], 'kata' => ['sekolah', 'guru', 'siswa', 'murid', 'beasiswa', 'puskesmas', 'rumah sakit', 'dokter', 'obat', 'bpjs', 'bansos', 'bantuan', 'posyandu', 'stunting']],
        ['pemicu' => ['administrasi', 'perizinan', 'layanan'], 'kata' => ['izin', 'perizinan', 'ktp', 'kartu keluarga', 'akta', 'surat', 'pungli', 'pelayanan', 'kelurahan', 'desa', 'sertifikat', 'antre']],
    ];
    $hasil = [];
    foreach (db_semua('SELECT k.id, k.nama, m.bidang FROM kategori k JOIN komisi m ON m.kode = k.komisi_kode WHERE k.aktif = 1 AND m.aktif = 1 ORDER BY k.id') as $k) {
        $teks = mb_strtolower($k['nama'] . ' ' . $k['bidang']);
        $kata = [];
        foreach (preg_split('/[^\p{L}]+/u', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $w) {
            if (mb_strlen($w) >= 5) {
                $kata[] = $w;
            }
        }
        foreach ($kelompok as $g) {
            foreach ($g['pemicu'] as $p) {
                if (str_contains($teks, $p)) {
                    $kata = array_merge($kata, $g['kata']);
                    break;
                }
            }
        }
        $hasil[] = ['nama' => (string) $k['nama'], 'kata' => array_values(array_unique($kata))];
    }
    return $hasil;
}

function dukungan_jumlah(int $tiket_id): int
{
    return (int) db_nilai('SELECT COUNT(*) FROM dukungan WHERE tiket_id = ?', [$tiket_id]);
}

function dukungan_tambah(string $resi): array
{
    $t = db_satu("SELECT id FROM tiket WHERE resi = ? AND tampil_publik = 1 AND moderasi = 'tayang' AND digabung_ke IS NULL", [$resi]);
    if (!$t) {
        return ['Aspirasi tidak ditemukan.', 0];
    }
    $id = (int) $t['id'];
    if (laju_terlampaui('dukung', ip_klien(), DUKUNG_MAKS_PER_JAM, 3600)) {
        return ['Terlalu banyak dukungan dari jaringan ini. Coba lagi nanti.', dukungan_jumlah($id)];
    }
    try {
        db_jalankan('INSERT INTO dukungan (tiket_id, kunci_hash, dibuat_pada) VALUES (?, ?, ?)', [$id, kunci_laju('dukung', ip_klien()), waktu_sekarang()]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['Jaringan ini sudah mendukung aspirasi tersebut.', dukungan_jumlah($id)];
        }
        throw $e;
    }
    laju_catat('dukung', ip_klien());
    return [null, dukungan_jumlah($id)];
}

function isu_didukung(int $maks = 5): array
{
    $maks = max(1, min(20, $maks));
    return db_semua("SELECT t.resi, t.judul, COUNT(u.id) AS dukungan FROM tiket t JOIN dukungan u ON u.tiket_id = t.id
        WHERE t.tampil_publik = 1 AND t.moderasi = 'tayang' AND t.digabung_ke IS NULL GROUP BY t.id, t.resi, t.judul ORDER BY dukungan DESC, t.id DESC LIMIT " . $maks);
}

function penilaian_simpan(int $tiket_id, int $nilai): ?string
{
    if ($nilai < 1 || $nilai > 5) {
        return 'Nilai harus 1 sampai 5.';
    }
    $t = db_satu('SELECT status, digabung_ke FROM tiket WHERE id = ?', [$tiket_id]);
    if (!$t || $t['status'] !== 'Selesai' || $t['digabung_ke'] !== null) {
        return 'Penilaian dibuka setelah tiket selesai.';
    }
    try {
        db_jalankan('INSERT INTO penilaian (tiket_id, nilai, dibuat_pada) VALUES (?, ?, ?)', [$tiket_id, $nilai, waktu_sekarang()]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'Anda sudah memberi penilaian.';
        }
        throw $e;
    }
    return null;
}

function penilaian_tiket(int $tiket_id): ?int
{
    $n = db_nilai('SELECT nilai FROM penilaian WHERE tiket_id = ?', [$tiket_id]);
    return $n === false || $n === null ? null : (int) $n;
}

function penilaian_ringkas(): array
{
    $sebaran = array_fill(1, 5, 0);
    foreach (db_semua('SELECT nilai, COUNT(*) AS n FROM penilaian GROUP BY nilai') as $b) {
        if (isset($sebaran[(int) $b['nilai']])) {
            $sebaran[(int) $b['nilai']] = (int) $b['n'];
        }
    }
    $jumlah = array_sum($sebaran);
    $total = 0;
    foreach ($sebaran as $n => $c) {
        $total += $n * $c;
    }
    return ['jumlah' => $jumlah, 'rata' => $jumlah > 0 ? round($total / $jumlah, 2) : null, 'sebaran' => $sebaran];
}

function catatan_daftar(int $tiket_id): array
{
    return db_semua('SELECT penulis, isi, dibuat_pada FROM catatan_internal WHERE tiket_id = ? ORDER BY id DESC', [$tiket_id]);
}

function catatan_tambah(int $tiket_id, string $penulis, string $isi): ?string
{
    $isi = bersihkan_teks($isi);
    if ($isi === '' || mb_strlen($isi) > 1000) {
        return 'Catatan internal wajib diisi, maksimal 1000 karakter.';
    }
    if (!db_nilai('SELECT COUNT(*) FROM tiket WHERE id = ?', [$tiket_id])) {
        return 'Tiket tidak ditemukan.';
    }
    db_jalankan('INSERT INTO catatan_internal (tiket_id, penulis, isi, dibuat_pada) VALUES (?, ?, ?, ?)', [$tiket_id, mb_substr($penulis, 0, 60), $isi, waktu_sekarang()]);
    return null;
}

function balasan_daftar(bool $aktif_saja = true): array
{
    return db_semua('SELECT id, judul, isi, aktif FROM balasan_siap' . ($aktif_saja ? ' WHERE aktif = 1' : '') . ' ORDER BY id');
}

function balasan_simpan(int $id, string $judul, string $isi, bool $aktif): ?string
{
    $judul = str_replace("\n", ' ', bersihkan_teks($judul));
    $isi = bersihkan_teks($isi);
    if ($judul === '' || mb_strlen($judul) > 80) {
        return 'Judul templat wajib diisi, maksimal 80 karakter.';
    }
    if ($isi === '' || mb_strlen($isi) > 1000) {
        return 'Isi templat wajib diisi, maksimal 1000 karakter.';
    }
    if ($id === 0) {
        db_jalankan('INSERT INTO balasan_siap (judul, isi, aktif) VALUES (?, ?, ?)', [$judul, $isi, $aktif ? 1 : 0]);
        return null;
    }
    if (!db_nilai('SELECT COUNT(*) FROM balasan_siap WHERE id = ?', [$id])) {
        return 'Templat tidak ditemukan.';
    }
    db_jalankan('UPDATE balasan_siap SET judul = ?, isi = ?, aktif = ? WHERE id = ?', [$judul, $isi, $aktif ? 1 : 0, $id]);
    return null;
}

function balasan_isi_awal(): void
{
    if ((int) db_nilai('SELECT COUNT(*) FROM balasan_siap') > 0) {
        return;
    }
    foreach ([
        ['Diterima, sedang diverifikasi', 'Terima kasih. Aspirasi Anda sudah kami terima dan sedang diverifikasi oleh Komisi terkait. Kami akan mengabari bila ada perkembangan.'],
        ['Mohon lengkapi informasi', 'Terima kasih atas laporan Anda. Agar bisa ditindaklanjuti, mohon lengkapi lokasi yang tepat (nama jalan atau dusun) dan, bila ada, foto pendukung.'],
        ['Dialihkan ke dinas terkait', 'Laporan Anda berkaitan dengan kewenangan dinas terkait. DPRD telah meneruskannya dan akan memantau tindak lanjutnya.'],
        ['Tindak lanjut selesai', 'Laporan Anda telah ditindaklanjuti. Silakan periksa linimasa pada halaman Lacak, dan berikan penilaian bila berkenan.'],
    ] as [$j, $i]) {
        db_jalankan('INSERT INTO balasan_siap (judul, isi, aktif) VALUES (?, ?, 1)', [$j, $i]);
    }
}

function tiket_gabung(int $id, string $resi_target): ?string
{
    $resi = strtoupper(trim($resi_target));
    if (!preg_match('/^[A-Z]{2,5}-[A-Z0-9]{8}$/', $resi)) {
        return 'Format resi tujuan tidak valid.';
    }
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $a = db_satu('SELECT id, status, digabung_ke FROM tiket WHERE id = ?' . sql_kunci($db), [$id]);
        $b = db_satu('SELECT id, digabung_ke FROM tiket WHERE resi = ?' . sql_kunci($db), [$resi]);
        $galat = null;
        if (!$a) {
            $galat = 'Tiket tidak ditemukan.';
        } elseif (!$b) {
            $galat = 'Resi tujuan tidak ditemukan.';
        } elseif ((int) $a['id'] === (int) $b['id']) {
            $galat = 'Tiket tidak bisa digabung ke dirinya sendiri.';
        } elseif ($a['digabung_ke'] !== null) {
            $galat = 'Tiket ini sudah digabung.';
        } elseif ($a['status'] === 'Selesai') {
            $galat = 'Tiket yang sudah selesai tidak bisa digabung.';
        } elseif ($b['digabung_ke'] !== null) {
            $galat = 'Tiket tujuan sendiri sudah digabung ke tiket lain.';
        } else {
            rantai_tambah_status($db, (int) $a['id'], 'Digabung', 'Operator', 'Digabung dengan laporan lain tentang isu yang sama.', 'Selesai', 'Digabung dengan laporan lain tentang isu yang sama; penanganan dilanjutkan di sana.');
            db_jalankan("UPDATE tiket SET status = 'Selesai', digabung_ke = ?, moderasi = 'ditahan', alasan_tahan = ? WHERE id = ?", [(int) $b['id'], 'Digabung ke laporan lain.', (int) $a['id']]);
            rantai_tambah($db, (int) $b['id'], 'Laporan serupa digabung', 'Operator', 'Satu laporan serupa digabung ke tiket ini.');
        }
        $db->commit();
        return $galat;
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
}

function tiket_jumlah_gabungan(int $tiket_id): int
{
    return (int) db_nilai('SELECT COUNT(*) FROM tiket WHERE digabung_ke = ?', [$tiket_id]);
}

function tiket_menunggak(int $maks = 10): array
{
    $maks = max(1, min(100, $maks));
    $baris = db_semua("SELECT t.id, t.resi, t.judul, t.status, t.batas_sla, d.nomor AS dapil, t.komisi_kode AS komisi FROM tiket t LEFT JOIN dapil d ON d.id = t.dapil_id
        WHERE t.status <> 'Selesai' AND t.batas_sla < ? AND t.digabung_ke IS NULL ORDER BY t.batas_sla ASC, t.id ASC LIMIT " . $maks, [waktu_sekarang()]);
    foreach ($baris as &$b) {
        $b['sla'] = sla_info((string) $b['status'], (string) $b['batas_sla']);
    }
    return $baris;
}

function data_terbuka_agregat(): array
{
    return db_semua("SELECT SUBSTR(t.dibuat_pada, 1, 7) AS bulan, d.nomor AS dapil, t.komisi_kode AS komisi, COUNT(*) AS diterima,
        SUM(CASE WHEN t.status = 'Selesai' AND t.digabung_ke IS NULL THEN 1 ELSE 0 END) AS selesai
        FROM tiket t JOIN dapil d ON d.id = t.dapil_id GROUP BY SUBSTR(t.dibuat_pada, 1, 7), d.nomor, t.komisi_kode ORDER BY bulan, d.nomor, t.komisi_kode");
}

function data_terbuka_csv(): string
{
    $out = "bulan,dapil,komisi,diterima,selesai\r\n";
    foreach (data_terbuka_agregat() as $b) {
        $out .= implode(',', [$b['bulan'], (int) $b['dapil'], preg_replace('/[^A-Z]/', '', (string) $b['komisi']), (int) $b['diterima'], (int) $b['selesai']]) . "\r\n";
    }
    return $out;
}

function respon_per_komisi(): array
{
    $baris = db_semua("SELECT t.komisi_kode AS kode, t.dibuat_pada AS mulai, MAX(r.dibuat_pada) AS selesai FROM tiket t JOIN riwayat_status r ON r.tiket_id = t.id AND r.status = 'Selesai'
        WHERE t.status = 'Selesai' AND t.digabung_ke IS NULL GROUP BY t.id, t.komisi_kode, t.dibuat_pada");
    $per = [];
    foreach ($baris as $b) {
        $per[(string) $b['kode']][] = (waktu_ke_detik((string) $b['selesai']) - waktu_ke_detik((string) $b['mulai'])) / 86400;
    }
    $hasil = [];
    foreach (db_semua('SELECT kode, nama, bidang FROM komisi WHERE aktif = 1 ORDER BY kode') as $k) {
        $d = $per[(string) $k['kode']] ?? [];
        sort($d);
        $n = count($d);
        $median = $n === 0 ? null : ($n % 2 ? $d[intdiv($n, 2)] : ($d[$n / 2 - 1] + $d[$n / 2]) / 2);
        $hasil[] = ['kode' => (string) $k['kode'], 'nama' => (string) $k['nama'], 'bidang' => (string) $k['bidang'], 'selesai' => $n, 'median' => $median === null ? null : round($median, 1)];
    }
    return $hasil;
}

function peta_panas_kecamatan(int $hari = 90): array
{
    $sejak = gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) - max(1, $hari) * 86400);
    return db_semua('SELECT k.nama AS kecamatan, d.nomor AS dapil, COUNT(t.id) AS jumlah FROM kecamatan k JOIN dapil d ON d.id = k.dapil_id
        LEFT JOIN tiket t ON t.kecamatan_id = k.id AND t.dibuat_pada >= ? WHERE d.aktif = 1 GROUP BY k.id, k.nama, d.nomor ORDER BY jumlah DESC, k.nama', [$sejak]);
}

function peta_panas_html(array $baris): string
{
    if (!$baris) {
        return '<p class="tag">Belum ada kecamatan.</p>';
    }
    $maks = max(1, (int) max(array_map(fn ($b) => (int) $b['jumlah'], $baris)));
    $h = '<ul class="panas" aria-label="Jumlah aspirasi per kecamatan">';
    foreach ($baris as $b) {
        $n = (int) $b['jumlah'];
        $tingkat = $n === 0 ? 0 : min(4, 1 + (int) floor(($n - 1) * 4 / $maks));
        $h .= '<li class="ph-' . $tingkat . '"><b>' . $n . '</b><span>' . e((string) $b['kecamatan']) . '</span><small>Dapil ' . (int) $b['dapil'] . '</small></li>';
    }
    return $h . '</ul>';
}


function ringkasan_beranda(): array
{
    $akhir = gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) + 1);
    $mulai = gmdate('Y-m-d H:i:s', waktu_ke_detik(waktu_sekarang()) - 30 * 86400);
    $r = db_satu("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END), 0) AS s FROM tiket WHERE dibuat_pada >= ? AND dibuat_pada < ? AND digabung_ke IS NULL", [$mulai, $akhir]);
    return ['diterima' => (int) ($r['n'] ?? 0), 'selesai' => (int) ($r['s'] ?? 0), 'median' => laporan_median_selesai($mulai, $akhir)];
}

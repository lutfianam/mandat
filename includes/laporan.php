<?php
declare(strict_types=1);

const SQL_LEWAT = "(t.status <> 'Selesai' AND t.batas_sla < ?)";

function laporan_hitung(string $mulai, string $akhir): array
{
    $kini = waktu_sekarang();
    $ke_hari = fn (?string $dibuat): int => $dibuat ? max(0, (int) floor((waktu_ke_detik($kini) - waktu_ke_detik($dibuat)) / 86400)) : 0;
    $hasil = ['dapil' => [], 'komisi' => []];
    $kolom = "COUNT(t.id) AS tiket,
        COALESCE(SUM(CASE WHEN t.status = 'Selesai' THEN 1 ELSE 0 END), 0) AS selesai,
        COALESCE(SUM(CASE WHEN t.status <> 'Selesai' AND t.batas_sla < ? THEN 1 ELSE 0 END), 0) AS lewat,
        COALESCE(SUM(CASE WHEN t.tampil_publik = 1 AND t.moderasi = 'ditahan' THEN 1 ELSE 0 END), 0) AS ditahan,
        MIN(CASE WHEN t.status <> 'Selesai' THEN t.dibuat_pada END) AS tertua";
    $gabung = ' AND t.dibuat_pada >= ? AND t.dibuat_pada < ?';
    foreach (db_semua("SELECT d.nomor, d.nama, $kolom FROM dapil d LEFT JOIN tiket t ON t.dapil_id = d.id $gabung
        WHERE d.aktif = 1 GROUP BY d.id, d.nomor, d.nama ORDER BY d.nomor", [$kini, $mulai, $akhir]) as $r) {
        $hasil['dapil'][] = ['nama' => $r['nama'], 'tiket' => (int) $r['tiket'], 'selesai' => (int) $r['selesai'], 'lewat' => (int) $r['lewat'],
            'ditahan' => (int) $r['ditahan'], 'umur' => $ke_hari($r['tertua'])];
    }
    foreach (db_semua("SELECT m.kode, m.nama, $kolom FROM komisi m LEFT JOIN tiket t ON t.komisi_kode = m.kode $gabung
        WHERE m.aktif = 1 GROUP BY m.kode, m.nama ORDER BY m.kode", [$kini, $mulai, $akhir]) as $r) {
        $hasil['komisi'][] = ['nama' => $r['nama'], 'tiket' => (int) $r['tiket'], 'selesai' => (int) $r['selesai'], 'lewat' => (int) $r['lewat'],
            'ditahan' => (int) $r['ditahan'], 'umur' => $ke_hari($r['tertua'])];
    }
    $t = db_satu("SELECT COUNT(t.id) AS tiket,
        COALESCE(SUM(CASE WHEN t.status = 'Selesai' THEN 1 ELSE 0 END), 0) AS selesai,
        COALESCE(SUM(CASE WHEN t.status <> 'Selesai' AND t.batas_sla < ? THEN 1 ELSE 0 END), 0) AS lewat,
        COALESCE(SUM(CASE WHEN t.status <> 'Selesai' AND t.menunggu_warga = 1 AND t.batas_sla >= ? THEN 1 ELSE 0 END), 0) AS menunggu,
        COALESCE(SUM(CASE WHEN t.tampil_publik = 1 AND t.moderasi = 'ditahan' THEN 1 ELSE 0 END), 0) AS ditahan,
        MIN(CASE WHEN t.status <> 'Selesai' THEN t.dibuat_pada END) AS tertua FROM tiket t WHERE t.dibuat_pada >= ? AND t.dibuat_pada < ?", [$kini, $kini, $mulai, $akhir]);
    $hasil['total'] = ['tiket' => (int) $t['tiket'], 'selesai' => (int) $t['selesai'], 'lewat' => (int) $t['lewat'], 'menunggu_warga' => (int) $t['menunggu'],
        'ditahan' => (int) $t['ditahan'], 'umur' => $ke_hari($t['tertua'])];
    $hasil['total']['dalam_sla'] = $hasil['total']['tiket'] > 0 ? (int) round(100 * ($hasil['total']['tiket'] - $hasil['total']['lewat']) / $hasil['total']['tiket']) : 0;
    return $hasil;
}

function bulan_rentang(string $bulan): ?array
{
    if (!preg_match('/^(20[0-9]{2})-(0[1-9]|1[0-2])$/', $bulan)) {
        return null;
    }
    $zona = new DateTimeZone(situs('tz_iana') ?: 'Asia/Jakarta');
    $utc = new DateTimeZone('UTC');
    $awal = new DateTimeImmutable($bulan . '-01 00:00:00', $zona);
    $depan = $awal->modify('+1 month');
    return [$awal->setTimezone($utc)->format('Y-m-d H:i:s'), $depan->setTimezone($utc)->format('Y-m-d H:i:s'), $awal];
}

function bulan_nama(DateTimeImmutable $w): string
{
    static $nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $nama[(int) $w->format('n')] . ' ' . $w->format('Y');
}

function laporan_kartu(array $t): string
{
    $kartu = [['Tiket masuk', (string) $t['tiket']], ['Selesai', (string) $t['selesai']], ['Dalam SLA', $t['dalam_sla'] . '%'],
        ['Melewati SLA', (string) $t['lewat']], ['Ditahan moderasi', (string) $t['ditahan']]];
    $h = '';
    foreach ($kartu as [$label, $nilai]) {
        $h .= '<div class="lb-kartu"><b>' . e($nilai) . '</b><span>' . e($label) . '</span></div>';
    }
    return $h;
}

function laporan_tabel(array $baris, string $jenis): string
{
    $h = '';
    foreach ($baris as $r) {
        $h .= '<tr><td data-l="' . ($jenis === 'dapil' ? 'Dapil' : 'Komisi') . '">' . e($r['nama']) . '</td><td data-l="Tiket">' . $r['tiket'] . '</td>'
            . '<td data-l="Selesai">' . $r['selesai'] . '</td><td data-l="Melewati SLA">' . $r['lewat'] . '</td>'
            . '<td data-l="Umur tertua">' . $r['umur'] . ' hari</td><td data-l="Ditahan">' . $r['ditahan'] . '</td></tr>' . "\n";
    }
    return $h;
}

function laporan_kategori(string $mulai, string $akhir, int $maks = 8): string
{
    $h = '';
    foreach (db_semua('SELECT c.nama, COUNT(*) AS n FROM tiket t JOIN kategori c ON c.id = t.kategori_id WHERE t.dibuat_pada >= ? AND t.dibuat_pada < ?
        GROUP BY c.id, c.nama ORDER BY n DESC, c.nama LIMIT ' . max(1, $maks), [$mulai, $akhir]) as $r) {
        $h .= '<li><span>' . e($r['nama']) . '</span><b>' . (int) $r['n'] . '</b></li>';
    }
    return $h === '' ? '<li><span>Belum ada tiket pada periode ini.</span><b>0</b></li>' : $h;
}

function laporan_median_selesai(string $mulai, string $akhir): ?float
{
    $lama = [];
    foreach (db_semua("SELECT t.dibuat_pada, s.dibuat_pada AS selesai FROM tiket t JOIN riwayat_status s ON s.tiket_id = t.id AND s.status = 'Selesai'
        WHERE t.dibuat_pada >= ? AND t.dibuat_pada < ?", [$mulai, $akhir]) as $r) {
        $lama[] = (waktu_ke_detik($r['selesai']) - waktu_ke_detik($r['dibuat_pada'])) / 86400;
    }
    if (!$lama) {
        return null;
    }
    sort($lama);
    $n = count($lama);
    $m = $n % 2 ? $lama[intdiv($n, 2)] : ($lama[$n / 2 - 1] + $lama[$n / 2]) / 2;
    return round($m, 1);
}

function tren_mingguan(int $minggu = 8): array
{
    $kini = waktu_ke_detik(waktu_sekarang());
    $awal = $kini - $minggu * 7 * 86400;
    $hitung = array_fill(0, $minggu, 0);
    foreach (db_semua('SELECT dibuat_pada FROM tiket WHERE dibuat_pada >= ?', [gmdate('Y-m-d H:i:s', $awal)]) as $r) {
        $i = (int) floor((waktu_ke_detik($r['dibuat_pada']) - $awal) / (7 * 86400));
        $hitung[max(0, min($minggu - 1, $i))]++;
    }
    return $hitung;
}

function tren_bulan(string $mulai, string $akhir): array
{
    $awal = waktu_ke_detik($mulai);
    $panjang = (int) ceil((waktu_ke_detik($akhir) - $awal) / (7 * 86400));
    $hitung = array_fill(0, max(1, $panjang), 0);
    foreach (db_semua('SELECT dibuat_pada FROM tiket WHERE dibuat_pada >= ? AND dibuat_pada < ?', [$mulai, $akhir]) as $r) {
        $i = (int) floor((waktu_ke_detik($r['dibuat_pada']) - $awal) / (7 * 86400));
        $hitung[max(0, min(count($hitung) - 1, $i))]++;
    }
    return $hitung;
}

function baris_wilayah(): string
{
    $r = laporan_hitung('1970-01-01 00:00:00', '2999-01-01 00:00:00');
    $h = '';
    foreach (array_merge($r['dapil'], $r['komisi']) as $b) {
        $h .= '<tr><td data-l="Wilayah / Komisi">' . e($b['nama']) . '</td><td data-l="Tiket">' . $b['tiket'] . '</td>'
            . '<td data-l="Melewati SLA"><span class="b' . ($b['lewat'] > 0 ? ' er' : '') . '">' . $b['lewat'] . '</span></td>'
            . '<td data-l="Umur tertua">' . $b['umur'] . ' hari</td><td data-l="Ditahan">' . $b['ditahan'] . '</td></tr>' . "\n";
    }
    return $h;
}

function baris_aspirasi(): string
{
    $h = '';
    foreach (aspirasi_publik() as $a) {
        $kelas = $a['status'] === 'Selesai' ? 'b ok' : 'b';
        $h .= '<tr><td data-l="Tanggal" data-nilai="' . e($a['tanggal']) . '">' . e($a['tanggal']) . '</td>'
            . '<td data-l="Resi" class="mo"><a href="' . e(url('aspirasi-detail.php?resi=' . rawurlencode((string) $a['resi']))) . '">' . e($a['resi']) . '</a></td>'
            . '<td data-l="Judul">' . e($a['judul']) . '</td>'
            . '<td data-l="Kecamatan">' . e((string) $a['kecamatan']) . '</td>'
            . '<td data-l="Dapil">' . ($a['dapil'] !== null ? (int) $a['dapil'] : '-') . '</td>'
            . '<td data-l="Komisi">' . e((string) ($a['komisi'] ?? '-')) . '</td>'
            . '<td data-l="Status"><span class="' . $kelas . '">' . e($a['status']) . '</span></td></tr>' . "\n";
    }
    return $h;
}

function tiket_tertunda(int $maks = 2): array
{
    $kini = waktu_sekarang();
    $baris = db_semua("SELECT t.resi, t.judul, t.jalur, t.batas_sla, t.tampil_publik, t.moderasi, d.nomor AS dapil FROM tiket t LEFT JOIN dapil d ON d.id = t.dapil_id
        WHERE t.status <> 'Selesai' AND t.batas_sla < ? ORDER BY t.batas_sla LIMIT " . max(1, $maks), [$kini]);
    foreach ($baris as &$b) {
        $b['hari'] = max(1, (int) ceil((waktu_ke_detik($kini) - waktu_ke_detik($b['batas_sla'])) / 86400));
        $b['terbuka'] = (int) $b['tampil_publik'] === 1 && $b['moderasi'] === 'tayang';
    }
    return $baris;
}

function segel_terbaru(): ?array
{
    return db_satu('SELECT tanggal, jumlah_langkah, hash_akhir FROM segel_harian ORDER BY tanggal DESC LIMIT 1');
}

function segel_semua(): array
{
    return db_semua('SELECT tanggal, jumlah_langkah, hash_akhir FROM segel_harian ORDER BY tanggal');
}

function diagram_batang(array $nilai, string $awalan, string $judul): string
{
    $n = max(1, count($nilai));
    $maks = max(1, max($nilai ?: [1]));
    $lebar = 64 * $n + 30;
    $s = '<svg viewBox="0 0 ' . $lebar . ' 170" role="img" aria-label="' . e($judul . ': ' . implode(', ', array_map(fn ($i, $v) => $awalan . ($i + 1) . ' ' . $v, array_keys($nilai), $nilai))) . '" style="width:100%;max-width:640px;height:auto">';
    foreach (array_values($nilai) as $i => $v) {
        $tinggi = (int) round(110 * $v / $maks);
        $x = 30 + 64 * $i;
        $s .= '<rect x="' . $x . '" y="' . (140 - $tinggi) . '" width="40" height="' . $tinggi . '" rx="4" fill="#0369A1"/>'
            . '<text x="' . ($x + 20) . '" y="' . (134 - $tinggi) . '" text-anchor="middle" font-size="12" font-weight="700" fill="#0F2942">' . (int) $v . '</text>'
            . '<text x="' . ($x + 20) . '" y="162" text-anchor="middle" font-size="11" fill="#475569">' . e($awalan . ($i + 1)) . '</text>';
    }
    return $s . '<path d="M20 140H' . ($lebar - 10) . '" stroke="#CBD5E1"/></svg>';
}

function lembaga_label(): string
{
    $l = trim((string) situs('lembaga'));
    return $l !== '' ? $l : 'DPRD ' . lembaga_wilayah();
}

function lembaga_wilayah(): string
{
    return trim((string) situs('jenis_wilayah') . ' ' . (string) situs('kabupaten'));
}

function lembaga_wilayah_tambahan(): string
{
    $w = lembaga_wilayah();
    return $w !== '' && stripos(lembaga_label(), $w) === false ? $w : '';
}

function lembaga_alamat_web(): string
{
    $h = parse_url(alamat_mutlak(''), PHP_URL_HOST);
    return is_string($h) ? $h : '';
}

function laporan_bukti_pdf(array $tiket, array $langkah, array $lampiran, string $hash_akhir): string
{
    $p = new PdfSederhana();
    $p->kaki(lembaga_label() . '  ·  ' . (string) $tiket['resi'] . '  ·  ' . lembaga_alamat_web());
    $p->paragraf(lembaga_label(), 11, 'F2', 0, null, 0, '0.06 0.16 0.26 rg');
    $p->paragraf(implode('  ·  ', array_filter([lembaga_wilayah_tambahan(), lembaga_alamat_web()])), 8.5, 'F1', 0, null, 8, '0.3 0.35 0.4 rg');
    $p->judul('Laporan Bukti Aspirasi · MANDAT');
    $p->paragraf('Nomor resi: ' . $tiket['resi'] . '    Dibuat: ' . waktu_tampil(waktu_sekarang()), 10, 'F3');
    $p->garis();
    $p->paragraf('Ringkasan', 12, 'F2');
    $p->paragraf('Jalur: ' . ucfirst((string) $tiket['jalur']) . '   |   Kategori: ' . $tiket['kategori'], 10);
    $p->paragraf('Dapil ' . (int) $tiket['dapil'] . ' / Komisi ' . $tiket['komisi_kode'] . '   |   Dikirim: ' . waktu_tampil((string) $tiket['dibuat_pada']), 10);
    $p->paragraf('Status terakhir: ' . $tiket['status'], 10, 'F2');
    $p->paragraf('Isi aspirasi', 12, 'F2');
    $p->paragraf((string) $tiket['judul'], 10, 'F2', 0, null, 2);
    $p->paragraf((string) $tiket['isi'], 10);
    foreach ($lampiran as $l) {
        $p->paragraf('Bukti foto: ' . $l['nama_asli'] . ($l['dibuang_pada'] !== null ? ' (dibuang Sekretariat)' : '') . '  SHA-256 ' . $l['sha256'], 7.5, 'F3');
    }
    $p->paragraf('Riwayat tindak lanjut', 12, 'F2');
    $p->barisTabel([['Waktu', 92, 'F2'], ['Tahap', 88, 'F2'], ['Pelaku', 58, 'F2'], ['Catatan', 187, 'F2'], ['Segel', 70, 'F2']]);
    foreach ($langkah as $l) {
        $p->barisTabel([[waktu_tampil((string) $l['dibuat_pada']), 92, 'F1'], [$l['aksi'], 88, 'F1'], [$l['pelaku'], 58, 'F1'], [$l['ringkasan'], 187, 'F1'], [hash_pendek((string) $l['hash']), 70, 'F3']]);
    }
    $p->turun(8);
    $p->paragraf('Pemeriksaan keaslian', 12, 'F2');
    $mat = qr_matriks(alamat_mutlak('verifikasi.php?resi=' . rawurlencode((string) $tiket['resi'])));
    if ($mat !== null) {
        $p->qr($mat, 92);
    }
    $p->paragraf('Hash terakhir:', 9, 'F2', 0, null, 1);
    $p->paragraf($hash_akhir, 8, 'F3');
    $p->paragraf('Pindai QR atau buka halaman Verifikasi Mandiri dan masukkan nomor resi serta hash di atas. QR tidak memuat PIN.', 9);
    $p->paragraf('Salinan bukti ini dibuat oleh MANDAT. Rantai log membuat perubahan dapat terdeteksi, bukan mustahil dilakukan; cap waktu adalah waktu server.', 8, 'F1', 0, null, 0, '0.3 0.35 0.4 rg');
    return $p->keluarkan();
}

<?php
declare(strict_types=1);

function data_contoh(): array
{
    static $d = null;
    if ($d === null) {
        $d = json_decode((string) @file_get_contents(ROOT . '/database/data-contoh.json'), true) ?: [];
    }
    return $d;
}

function situs(string $kunci, bool $segarkan = false): string
{
    static $s = null;
    if ($segarkan) {
        $s = null;
        return '';
    }
    if ($s === null) {
        $s = data_contoh()['situs'] ?? [];
        if ($db = db()) {
            foreach ($db->query('SELECT kunci, nilai FROM pengaturan') as $r) {
                $s[$r['kunci']] = $r['nilai'];
            }
        }
    }
    return (string) ($s[$kunci] ?? '');
}

function situs_segarkan(): void
{
    situs('', true);
}

const ZONA_WAKTU = ['WIB' => 'Asia/Jakarta', 'WITA' => 'Asia/Makassar', 'WIT' => 'Asia/Jayapura'];

function periksa_pengaturan(array $masukan): array
{
    $bersih = [];
    $galat = [];
    $teks = function (string $k, string $label, int $maks, bool $wajib = false) use ($masukan, &$bersih, &$galat): void {
        $v = isset($masukan[$k]) && is_string($masukan[$k]) ? bersihkan_teks($masukan[$k]) : '';
        $v = str_replace("\n", ' ', $v);
        if ($wajib && $v === '') {
            $galat[] = "$label wajib diisi.";
        }
        if (mb_strlen($v) > $maks) {
            $galat[] = "$label terlalu panjang (maks. $maks karakter).";
        }
        $bersih[$k] = $v;
    };
    $v = (string) ($masukan['jenis_wilayah'] ?? '');
    if (!in_array($v, ['Kabupaten', 'Kota'], true)) {
        $galat[] = 'Jenis wilayah tidak dikenal.';
    }
    $bersih['jenis_wilayah'] = $v;
    $teks('kabupaten', 'Nama daerah', 120, true);
    $teks('lembaga', 'Nama lembaga', 120, true);
    $teks('sekretariat', 'Nama sekretariat', 120, true);
    $teks('alamat', 'Alamat kantor', 255);
    $teks('telepon', 'Telepon', 60);
    $teks('surel', 'Surel resmi', 120);
    $teks('situs_resmi', 'Situs resmi', 200);
    $teks('jam_layanan', 'Jam layanan', 120);
    $teks('retensi', 'Lama penyimpanan data', 120);
    $teks('dasar_hukum', 'Dasar hukum', 255);
    $teks('nama_tim', 'Nama tim pengelola', 120);
    $teks('kontak_tim', 'Kontak tim pengelola', 120);
    $teks('jdih_url', 'Alamat JDIH DPRD', 200);
    $teks('kicker_beranda', 'Teks kecil Beranda', 120);
    $teks('footer_catatan', 'Catatan footer', 200);

    $penanda = fn (string $s): bool => (bool) preg_match('/^\[.*\]$/u', $s);
    if ($bersih['surel'] !== '' && !$penanda($bersih['surel']) && !filter_var($bersih['surel'], FILTER_VALIDATE_EMAIL)) {
        $galat[] = 'Surel resmi tidak valid.';
    }
    if ($bersih['situs_resmi'] !== '' && !$penanda($bersih['situs_resmi']) && !preg_match('#^https?://[^\s<>"\']+$#i', $bersih['situs_resmi'])) {
        $galat[] = 'Situs resmi harus berupa alamat http:// atau https://.';
    }
    if ($bersih['jdih_url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#i', $bersih['jdih_url'])) {
        $galat[] = 'Alamat JDIH harus diawali https://.';
    }
    $zona = (string) ($masukan['zona_waktu'] ?? '');
    if (!isset(ZONA_WAKTU[$zona])) {
        $galat[] = 'Zona waktu harus WIB, WITA, atau WIT.';
    }
    $bersih['zona_waktu'] = $zona;
    $bersih['tz_iana'] = ZONA_WAKTU[$zona] ?? 'Asia/Jakarta';
    $awalan = (string) ($masukan['awalan_resi'] ?? '');
    if (!preg_match('/^[A-Z]{2,5}$/', $awalan)) {
        $galat[] = 'Awalan resi: 2-5 huruf kapital (contoh: MND).';
    }
    $bersih['awalan_resi'] = $awalan;
    $sla = (string) ($masukan['sla_hari'] ?? '');
    if (!preg_match('/^[1-9][0-9]?$/', $sla)) {
        $galat[] = 'Batas SLA: angka 1-99 hari.';
    }
    $bersih['sla_hari'] = $sla;
    $bersih['push_aktif'] = in_array($masukan['push_aktif'] ?? '', ['1', '0'], true) ? (string) $masukan['push_aktif'] : 'auto';
    $bersih['tampil_juri'] = (($masukan['tampil_juri'] ?? '') === '1') ? '1' : '0';
    return [$bersih, $galat];
}

function simpan_pengaturan(array $bersih, string $oleh): int
{
    $db = db_wajib();
    $ubah = [];
    $db->beginTransaction();
    try {
        foreach ($bersih as $kunci => $nilai) {
            $lama = db_satu('SELECT nilai FROM pengaturan WHERE kunci = ?', [$kunci]);
            if ($lama === null) {
                db_jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', [$kunci, $nilai]);
                $ubah[] = $kunci;
            } elseif ($lama['nilai'] !== $nilai) {
                db_jalankan('UPDATE pengaturan SET nilai = ? WHERE kunci = ?', [$nilai, $kunci]);
                $ubah[] = $kunci;
            }
        }
        if ($ubah) {
            riwayat_data('pengaturan', '-', $oleh, 'Pengaturan diubah: ' . implode(', ', array_diff($ubah, ['tz_iana'])));
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    situs_segarkan();
    return count($ubah);
}

function riwayat_data(string $objek, string $objek_id, string $oleh, string $ringkasan): void
{
    db_jalankan(
        'INSERT INTO riwayat_data (objek, objek_id, oleh, ringkasan, dibuat_pada) VALUES (?, ?, ?, ?, ?)',
        [mb_substr($objek, 0, 20), mb_substr($objek_id, 0, 20), mb_substr($oleh, 0, 32), mb_substr($ringkasan, 0, 255), waktu_sekarang()]
    );
}

function riwayat_terakhir(string $objek = '', int $batas = 10): array
{
    $batas = max(1, min(100, $batas));
    if ($objek === '') {
        return db_semua('SELECT objek, objek_id, ringkasan, dibuat_pada FROM riwayat_data ORDER BY id DESC LIMIT ' . $batas);
    }
    return db_semua('SELECT objek, objek_id, ringkasan, dibuat_pada FROM riwayat_data WHERE objek = ? ORDER BY id DESC LIMIT ' . $batas, [$objek]);
}

function riwayat_blok(array $daftar, int $awal = 3, string $awalan_objek = ''): string
{
    if (!$daftar) {
        return '<p class="tag">Belum ada perubahan tercatat.</p>';
    }
    $baris = function (array $r) use ($awalan_objek): string {
        $label = $awalan_objek !== '' ? $awalan_objek . ' ' . $r['objek_id'] : $r['objek'];
        return '<p class="tag mo">' . e(waktu_tampil((string) $r['dibuat_pada'])) . ' · ' . e($label) . '</p>'
            . '<p style="margin:0 0 10px">' . e($r['ringkasan']) . '</p>';
    };
    $html = '';
    foreach (array_slice($daftar, 0, $awal) as $r) {
        $html .= $baris($r);
    }
    $sisa = array_slice($daftar, $awal);
    if ($sisa) {
        $html .= '<details class="riwayat-lama"><summary>Lihat riwayat sebelumnya (' . count($sisa) . ')</summary>';
        foreach ($sisa as $r) {
            $html .= $baris($r);
        }
        $html .= '</details>';
    }
    return $html;
}

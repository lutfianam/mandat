<?php
declare(strict_types=1);

function wilayah(bool $segarkan = false): array
{
    static $w = null;
    if ($segarkan) {
        $w = null;
    }
    if ($w !== null) {
        return $w;
    }
    $c = data_contoh();
    $w = ['dapil' => $c['dapil'] ?? [], 'komisi' => $c['komisi'] ?? [], 'kategori' => $c['kategori'] ?? []];
    if ($db = db()) {
        $dapil = [];
        foreach ($db->query('SELECT id, nomor, nama FROM dapil WHERE aktif = 1 ORDER BY nomor') as $r) {
            $dapil[(int) $r['id']] = ['nomor' => (int) $r['nomor'], 'nama' => $r['nama'], 'kecamatan' => []];
        }
        foreach ($db->query('SELECT nama, dapil_id FROM kecamatan ORDER BY nama') as $r) {
            if (isset($dapil[(int) $r['dapil_id']])) {
                $dapil[(int) $r['dapil_id']]['kecamatan'][] = $r['nama'];
            }
        }
        $komisi = [];
        foreach ($db->query('SELECT kode, nama, bidang FROM komisi WHERE aktif = 1 ORDER BY kode') as $r) {
            $komisi[] = ['kode' => $r['kode'], 'nama' => $r['nama'], 'bidang' => $r['bidang']];
        }
        $kategori = [];
        foreach ($db->query('SELECT k.nama, k.komisi_kode FROM kategori k JOIN komisi m ON m.kode = k.komisi_kode WHERE k.aktif = 1 AND m.aktif = 1 ORDER BY k.id') as $r) {
            $kategori[] = ['nama' => $r['nama'], 'komisi' => $r['komisi_kode']];
        }
        $w = ['dapil' => array_values($dapil), 'komisi' => $komisi, 'kategori' => $kategori];
    }
    return $w;
}

function daftar_kecamatan(): array
{
    $k = [];
    foreach (wilayah()['dapil'] as $d) {
        foreach ($d['kecamatan'] as $n) {
            $k[] = $n;
        }
    }
    sort($k);
    return $k;
}

function nama_komisi(string $kode): string
{
    foreach (wilayah()['komisi'] as $k) {
        if ($k['kode'] === $kode) {
            return $k['nama'];
        }
    }
    return 'Komisi ' . $kode;
}

function opsi(string $nilai, string $teks, bool $dipilih = false): string
{
    return '<option value="' . e($nilai) . '"' . ($dipilih ? ' selected' : '') . '>' . e($teks) . '</option>';
}

function opsi_kecamatan(?string $dipilih = null): string
{
    return implode("\n", array_map(fn ($n) => opsi($n, $n, $n === $dipilih), daftar_kecamatan()));
}

function opsi_kategori(?string $dipilih = null): string
{
    $opsi = array_map(fn ($k) => opsi($k['nama'], $k['nama'] . ' (' . nama_komisi($k['komisi']) . ')', $k['nama'] === $dipilih), wilayah()['kategori']);
    return implode("\n", array_merge(['<option value="">Pilih kategori yang paling dekat...</option>'], $opsi));
}

function opsi_dapil(): string
{
    return implode("\n", array_map(fn ($d) => opsi((string) $d['nomor'], $d['nama']), wilayah()['dapil']));
}

function opsi_komisi(): string
{
    return implode("\n", array_map(fn ($k) => opsi($k['kode'], $k['nama']), wilayah()['komisi']));
}

function dapil_dari_kecamatan(string $kec): ?array
{
    foreach (wilayah()['dapil'] as $d) {
        if (in_array($kec, $d['kecamatan'], true)) {
            return $d;
        }
    }
    return null;
}

function komisi_dari_kategori(string $kat): ?array
{
    foreach (wilayah()['kategori'] as $k) {
        if ($k['nama'] === $kat) {
            foreach (wilayah()['komisi'] as $m) {
                if ($m['kode'] === $k['komisi']) {
                    return $m;
                }
            }
        }
    }
    return null;
}

function wilayah_json(): string
{
    $d = wilayah() + ['wakil' => wakil_publik(), 'serupa' => aspirasi_serupa()];
    return json_aman($d);
}

function radar_dapil(?int $peringatan = null): string
{
    $dapil = wilayah()['dapil'];
    $n = max(1, count($dapil));
    $warna = ['#38BDF8', '#FBBF24', '#4ADE80', '#C084FC', '#FB7185', '#CBD5E1', '#F97316', '#2DD4BF'];
    $jari = [105, 130, 110];
    $simpul = '';
    $ping = '';
    for ($i = 0; $i < $n; $i++) {
        $a = deg2rad(-90 + 360 * $i / $n + 25);
        $x = (int) floor(200 + $jari[$i % 3] * cos($a) + 0.5);
        $y = (int) floor(200 + $jari[$i % 3] * sin($a) + 0.5);
        $c = $warna[$i % count($warna)];
        $nomor = isset($dapil[$i]) ? (int) $dapil[$i]['nomor'] : $i + 1;
        $simpul .= '<circle cx="' . $x . '" cy="' . $y . '" r="14" fill="#0B1F33" stroke="' . $c . '" stroke-width="3"></circle>'
            . '<text x="' . $x . '" y="' . ($y + 5) . '">' . $nomor . '</text>';
        if ($peringatan !== null && $nomor === $peringatan) {
            $ping = '<circle class="pg" cx="' . $x . '" cy="' . $y . '" r="14" fill="none" stroke="#FBBF24" stroke-width="3"></circle>';
        }
    }
    return '<g fill="none" stroke="#38BDF8" stroke-opacity=".35"><circle cx="200" cy="200" r="60"></circle><circle cx="200" cy="200" r="120"></circle><circle cx="200" cy="200" r="180"></circle><path d="M200 20V380M20 200H380"></path></g>'
        . '<g class="sw"><path d="M200 200L380 200A180 180 0 0 0 327 73Z" fill="#38BDF8" fill-opacity=".2"></path></g>'
        . $ping
        . '<g font-size="13" font-weight="700" fill="#fff" text-anchor="middle">' . $simpul . '</g>';
}

function dapil_semua(): array
{
    return db_semua('SELECT d.id, d.nomor, d.nama, d.kursi, d.aktif, (SELECT COUNT(*) FROM kecamatan k WHERE k.dapil_id = d.id) AS jumlah_kec
        FROM dapil d ORDER BY d.nomor');
}

function kecamatan_semua(): array
{
    return db_semua('SELECT k.id, k.nama, d.nomor AS dapil, (SELECT COUNT(*) FROM tiket t WHERE t.kecamatan_id = k.id) AS dipakai
        FROM kecamatan k JOIN dapil d ON d.id = k.dapil_id ORDER BY k.nama');
}

function komisi_semua(): array
{
    return db_semua('SELECT kode, nama, bidang, aktif FROM komisi ORDER BY kode');
}

function kategori_semua(): array
{
    return db_semua('SELECT k.id, k.nama, k.komisi_kode, k.aktif FROM kategori k ORDER BY k.id');
}

function simpan_dapil(?int $id, array $in, string $oleh): ?string
{
    $nomor = isset($in['nomor']) && preg_match('/^[0-9]{1,3}$/', (string) $in['nomor']) ? (int) $in['nomor'] : 0;
    $nama = bersihkan_teks((string) ($in['nama'] ?? ''));
    $kursi = trim((string) ($in['kursi'] ?? ''));
    if ($nomor < 1 || $nomor > 99) {
        return 'Nomor Dapil harus angka 1-99.';
    }
    if ($nama === '' || mb_strlen($nama) > 80) {
        return 'Nama Dapil wajib diisi (maks. 80 karakter).';
    }
    if ($kursi !== '' && !preg_match('/^[0-9]{1,3}$/', $kursi)) {
        return 'Jumlah kursi harus angka.';
    }
    $kursi_db = $kursi === '' ? null : (int) $kursi;
    $ada = db_satu('SELECT id FROM dapil WHERE nomor = ?', [$nomor]);
    if ($ada && (int) $ada['id'] !== (int) $id) {
        return 'Nomor Dapil itu sudah dipakai.';
    }
    if ($id) {
        if (!db_satu('SELECT id FROM dapil WHERE id = ?', [$id])) {
            return 'Dapil tidak ditemukan.';
        }
        db_jalankan('UPDATE dapil SET nomor = ?, nama = ?, kursi = ? WHERE id = ?', [$nomor, $nama, $kursi_db, $id]);
        riwayat_data('dapil', (string) $id, $oleh, 'Dapil ' . $nomor . ' diubah');
    } else {
        db_jalankan('INSERT INTO dapil (nomor, nama, kursi) VALUES (?, ?, ?)', [$nomor, $nama, $kursi_db]);
        riwayat_data('dapil', (string) $nomor, $oleh, 'Dapil ' . $nomor . ' ditambahkan');
    }
    wilayah(true);
    return null;
}

function simpan_kecamatan(array $in, string $oleh, ?int $id = null): ?string
{
    $nama = bersihkan_teks((string) ($in['kecamatan'] ?? ''));
    $nomor = isset($in['dapil']) && preg_match('/^[0-9]{1,3}$/', (string) $in['dapil']) ? (int) $in['dapil'] : 0;
    if ($nama === '' || mb_strlen($nama) > 80) {
        return 'Nama kecamatan wajib diisi (maks. 80 karakter).';
    }
    $dapil = db_satu('SELECT id FROM dapil WHERE nomor = ? AND aktif = 1', [$nomor]);
    if (!$dapil) {
        return 'Pilih Dapil yang aktif.';
    }
    if ($id !== null) {
        $lama = db_satu('SELECT id, nama FROM kecamatan WHERE id = ?', [$id]);
        if (!$lama) {
            return 'Kecamatan tidak ditemukan.';
        }
        $kembar = db_satu('SELECT id FROM kecamatan WHERE nama = ? AND id <> ?', [$nama, $id]);
        if ($kembar) {
            return 'Sudah ada kecamatan dengan nama itu.';
        }
        db_jalankan('UPDATE kecamatan SET nama = ?, dapil_id = ? WHERE id = ?', [$nama, $dapil['id'], $id]);
        riwayat_data('kecamatan', (string) $id, $oleh, 'Kecamatan diubah (nama/Dapil ' . $nomor . ')');
        wilayah(true);
        return null;
    }
    $ada = db_satu('SELECT id FROM kecamatan WHERE nama = ?', [$nama]);
    if ($ada) {
        db_jalankan('UPDATE kecamatan SET dapil_id = ? WHERE id = ?', [$dapil['id'], $ada['id']]);
        riwayat_data('kecamatan', (string) $ada['id'], $oleh, 'Kecamatan dipindah ke Dapil ' . $nomor);
    } else {
        db_jalankan('INSERT INTO kecamatan (nama, dapil_id) VALUES (?, ?)', [$nama, $dapil['id']]);
        riwayat_data('kecamatan', $nama, $oleh, 'Kecamatan ditambahkan ke Dapil ' . $nomor);
    }
    wilayah(true);
    return null;
}

function hapus_kecamatan(int $id, string $oleh): ?string
{
    $k = db_satu('SELECT id, nama FROM kecamatan WHERE id = ?', [$id]);
    if (!$k) {
        return 'Kecamatan tidak ditemukan.';
    }
    if ((int) db_nilai('SELECT COUNT(*) FROM tiket WHERE kecamatan_id = ?', [$id]) > 0) {
        return 'Kecamatan sudah dipakai tiket, tidak bisa dihapus. Pindahkan ke Dapil lain bila perlu.';
    }
    db_jalankan('DELETE FROM kecamatan WHERE id = ?', [$id]);
    riwayat_data('kecamatan', (string) $id, $oleh, 'Kecamatan dihapus');
    wilayah(true);
    return null;
}

function ubah_aktif(string $tabel, string $kunci, bool $aktif, string $oleh): ?string
{
    $daftar = ['dapil' => 'id', 'komisi' => 'kode', 'kategori' => 'id'];
    if (!isset($daftar[$tabel])) {
        return 'Objek tidak dikenal.';
    }
    $kolom = $daftar[$tabel];
    if (!db_satu("SELECT $kolom FROM $tabel WHERE $kolom = ?", [$kunci])) {
        return 'Data tidak ditemukan.';
    }
    if (!$aktif && $tabel === 'komisi' && (int) db_nilai('SELECT COUNT(*) FROM kategori WHERE komisi_kode = ? AND aktif = 1', [$kunci]) > 0) {
        return 'Masih ada kategori aktif pada komisi ini. Pindahkan atau nonaktifkan kategorinya dulu.';
    }
    if (!$aktif && $tabel === 'dapil' && (int) db_nilai('SELECT COUNT(*) FROM anggota WHERE dapil_id = ? AND aktif = 1', [$kunci]) > 0) {
        return 'Masih ada wakil aktif di Dapil ini. Nonaktifkan atau pindahkan wakilnya dulu.';
    }
    db_jalankan("UPDATE $tabel SET aktif = ? WHERE $kolom = ?", [$aktif ? 1 : 0, $kunci]);
    riwayat_data($tabel, $kunci, $oleh, ucfirst($tabel) . ($aktif ? ' diaktifkan' : ' dinonaktifkan'));
    wilayah(true);
    return null;
}

function kategori_bawaan(): array
{
    return ['Jalan, jembatan, dan drainase', 'Pertanian dan pengairan', 'Pendidikan', 'Kesehatan', 'Layanan administrasi dan perizinan',
        'Sosial dan kesejahteraan', 'Lingkungan dan kebersihan', 'Lainnya atau belum tahu'];
}

function isi_kategori_bawaan(string $oleh): ?string
{
    $komisi = array_column(db_semua('SELECT kode FROM komisi WHERE aktif = 1 ORDER BY kode'), 'kode');
    if (!$komisi) {
        return 'Buat minimal satu komisi dulu.';
    }
    foreach (kategori_bawaan() as $i => $nama) {
        if (!db_satu('SELECT id FROM kategori WHERE nama = ?', [$nama])) {
            db_jalankan('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)', [$nama, $komisi[$i % count($komisi)]]);
        }
    }
    riwayat_data('kategori', 'bawaan', $oleh, 'Kategori bawaan diisi');
    wilayah(true);
    return null;
}

function simpan_komisi(bool $baru, array $in, string $oleh): ?string
{
    $kode = strtoupper(trim((string) ($in['kode'] ?? '')));
    $nama = bersihkan_teks((string) ($in['nama'] ?? ''));
    $bidang = str_replace("\n", ' ', bersihkan_teks((string) ($in['bidang'] ?? '')));
    if (!preg_match('/^[A-Z0-9]{1,2}$/', $kode)) {
        return 'Kode komisi: 1-2 huruf atau angka.';
    }
    if ($nama === '' || mb_strlen($nama) > 80) {
        return 'Nama komisi wajib diisi (maks. 80 karakter).';
    }
    if (mb_strlen($bidang) > 255) {
        return 'Bidang terlalu panjang (maks. 255 karakter).';
    }
    $ada = db_satu('SELECT kode FROM komisi WHERE kode = ?', [$kode]);
    if ($ada) {
        db_jalankan('UPDATE komisi SET nama = ?, bidang = ? WHERE kode = ?', [$nama, $bidang, $kode]);
        riwayat_data('komisi', $kode, $oleh, 'Komisi ' . $kode . ' diubah');
    } else {
        db_jalankan('INSERT INTO komisi (kode, nama, bidang) VALUES (?, ?, ?)', [$kode, $nama, $bidang]);
        riwayat_data('komisi', $kode, $oleh, 'Komisi ' . $kode . ' ditambahkan');
    }
    wilayah(true);
    return null;
}

function simpan_kategori(array $in, string $oleh): ?string
{
    $nama = str_replace("\n", ' ', bersihkan_teks((string) ($in['kategori'] ?? '')));
    $kode = strtoupper(trim((string) ($in['komisi'] ?? '')));
    if ($nama === '' || mb_strlen($nama) > 120) {
        return 'Nama kategori wajib diisi (maks. 120 karakter).';
    }
    if (!db_satu('SELECT kode FROM komisi WHERE kode = ? AND aktif = 1', [$kode])) {
        return 'Pilih komisi yang aktif.';
    }
    $ada = db_satu('SELECT id FROM kategori WHERE nama = ?', [$nama]);
    if ($ada) {
        db_jalankan('UPDATE kategori SET komisi_kode = ? WHERE id = ?', [$kode, $ada['id']]);
        riwayat_data('kategori', (string) $ada['id'], $oleh, 'Kategori dipindah ke komisi ' . $kode);
    } else {
        db_jalankan('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)', [$nama, $kode]);
        riwayat_data('kategori', $nama, $oleh, 'Kategori ditambahkan ke komisi ' . $kode);
    }
    wilayah(true);
    return null;
}

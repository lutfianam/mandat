<?php
declare(strict_types=1);

function wakil_publik(): array
{
    $w = [];
    if (!db()) {
        foreach (data_contoh()['anggota'] ?? [] as $a) {
            if (!empty($a['aktif'])) {
                $w[] = ['id' => 0, 'nama' => $a['nama'], 'dapil' => (int) $a['dapil'], 'komisi' => $a['komisi'], 'fraksi' => $a['fraksi'], 'foto' => ''];
            }
        }
        return $w;
    }
    foreach (db_semua('SELECT a.id, a.nama, d.nomor AS dapil, a.komisi_kode AS komisi, a.fraksi, a.foto FROM anggota a JOIN dapil d ON d.id = a.dapil_id
        WHERE a.aktif = 1 AND d.aktif = 1 ORDER BY d.nomor, a.nama') as $r) {
        $w[] = ['id' => (int) $r['id'], 'nama' => $r['nama'], 'dapil' => (int) $r['dapil'], 'komisi' => $r['komisi'], 'fraksi' => $r['fraksi'],
            'foto' => $r['foto'] ? url('foto.php?id=' . (int) $r['id']) : ''];
    }
    return $w;
}

function wakil_semua(): array
{
    $baris = db_semua('SELECT a.id, a.nama, d.nomor AS dapil, a.komisi_kode AS komisi, a.fraksi, a.jabatan, a.periode_mulai, a.periode_akhir, a.kontak_kantor, a.foto, a.aktif, a.simulasi
        FROM anggota a JOIN dapil d ON d.id = a.dapil_id ORDER BY d.nomor, a.nama');
    foreach ($baris as &$b) {
        $b['reses'] = db_semua('SELECT mulai, selesai, lokasi FROM reses WHERE anggota_id = ? ORDER BY mulai', [$b['id']]);
    }
    return $baris;
}

function wakil_profil(int $id): ?array
{
    $w = db_satu('SELECT a.id, a.nama, d.nomor AS dapil, d.nama AS nama_dapil, a.komisi_kode AS komisi, a.fraksi, a.jabatan, a.periode_mulai, a.periode_akhir,
        a.kontak_kantor, a.foto, a.simulasi, a.diubah_pada FROM anggota a JOIN dapil d ON d.id = a.dapil_id WHERE a.id = ? AND a.aktif = 1', [$id]);
    if (!$w) {
        return null;
    }
    $hari_ini = tanggal_lokal(waktu_sekarang());
    $w['reses'] = db_semua('SELECT mulai, selesai, lokasi FROM reses WHERE anggota_id = ? AND COALESCE(selesai, mulai) >= ? ORDER BY mulai', [$id, $hari_ini]);
    $w['kecamatan'] = array_column(db_semua('SELECT k.nama FROM kecamatan k JOIN dapil d ON d.id = k.dapil_id WHERE d.nomor = ? ORDER BY k.nama', [$w['dapil']]), 'nama');
    $w['rekan'] = db_semua('SELECT id, nama, komisi_kode AS komisi FROM anggota WHERE dapil_id = (SELECT dapil_id FROM anggota WHERE id = ?) AND aktif = 1 AND id <> ? ORDER BY nama', [$id, $id]);
    return $w;
}

function wakil_pertama_dapil(int $nomor): ?int
{
    $r = db_satu('SELECT a.id FROM anggota a JOIN dapil d ON d.id = a.dapil_id WHERE d.nomor = ? AND a.aktif = 1 ORDER BY a.nama LIMIT 1', [$nomor]);
    return $r ? (int) $r['id'] : null;
}

function kartu_dapil(): string
{
    $h = '';
    $wakil = wakil_publik();
    foreach (wilayah()['dapil'] as $d) {
        $kec = $d['kecamatan'] ? implode(', ', $d['kecamatan']) : 'Belum didaftarkan';
        $milik = array_values(array_filter($wakil, fn ($w) => $w['dapil'] === $d['nomor']));
        $strip = '';
        foreach (array_slice($milik, 0, 3) as $w) {
            $strip .= '<img class="foto-kecil" src="' . e($w['foto'] !== '' ? $w['foto'] : asset('img/foto-contoh.svg')) . '" alt="">';
        }
        $pertama = db() ? wakil_pertama_dapil($d['nomor']) : null;
        $tautan = $pertama ? url('profil-wakil.php?id=' . $pertama) : url('profil-wakil.php');
        $h .= '<div class="card"><span class="st">' . e(strtoupper($d['nama'])) . '</span>'
            . '<div class="foto-strip" aria-hidden="true">' . $strip . '</div>'
            . '<p style="margin:10px 0 4px;font-weight:700">' . e($kec) . '</p>'
            . '<p class="tag">' . count($milik) . ' wakil' . (situs('simulasi') === '0' ? '' : ' · Data simulasi') . '</p>'
            . '<a href="' . e($tautan) . '">Lihat wakil →</a></div>' . "\n";
    }
    return $h;
}

function wakil_simpan(?int $id, array $in, ?string $foto_baru, string $oleh): ?string
{
    $nama = bersihkan_teks((string) ($in['nama'] ?? ''));
    $nomor = isset($in['dapil']) && preg_match('/^[0-9]{1,3}$/', (string) $in['dapil']) ? (int) $in['dapil'] : 0;
    $komisi = strtoupper(trim((string) ($in['komisi'] ?? '')));
    $fraksi = str_replace("\n", ' ', bersihkan_teks((string) ($in['fraksi'] ?? '')));
    $jabatan = str_replace("\n", ' ', bersihkan_teks((string) ($in['jabatan'] ?? '')));
    $kontak = str_replace("\n", ' ', bersihkan_teks((string) ($in['kontak_kantor'] ?? '')));
    $mulai = trim((string) ($in['periode_mulai'] ?? ''));
    $akhir = trim((string) ($in['periode_akhir'] ?? ''));
    if ($nama === '' || mb_strlen($nama) > 120) {
        return 'Nama wakil wajib diisi (maks. 120 karakter).';
    }
    $dapil = db_satu('SELECT id FROM dapil WHERE nomor = ? AND aktif = 1', [$nomor]);
    if (!$dapil) {
        return 'Pilih Dapil yang aktif.';
    }
    if (!db_satu('SELECT kode FROM komisi WHERE kode = ? AND aktif = 1', [$komisi])) {
        return 'Pilih komisi yang aktif.';
    }
    if (mb_strlen($fraksi) > 80 || mb_strlen($jabatan) > 120 || mb_strlen($kontak) > 255) {
        return 'Fraksi, jabatan, atau kontak terlalu panjang.';
    }
    foreach ([$mulai, $akhir] as $th) {
        if ($th !== '' && (!preg_match('/^[0-9]{4}$/', $th) || (int) $th < 1900 || (int) $th > 2100)) {
            return 'Periode jabatan berupa tahun 4 angka.';
        }
    }
    if ($mulai !== '' && $akhir !== '' && (int) $mulai > (int) $akhir) {
        return 'Periode mulai tidak boleh setelah periode akhir.';
    }
    $reses = [];
    $r_mulai = is_array($in['reses_mulai'] ?? null) ? array_values($in['reses_mulai']) : [];
    $r_selesai = is_array($in['reses_selesai'] ?? null) ? array_values($in['reses_selesai']) : [];
    $r_lokasi = is_array($in['reses_lokasi'] ?? null) ? array_values($in['reses_lokasi']) : [];
    if (count($r_mulai) > 20) {
        return 'Maksimal 20 baris jadwal reses.';
    }
    foreach ($r_mulai as $i => $m) {
        $m = is_string($m) ? trim($m) : '';
        $s = isset($r_selesai[$i]) && is_string($r_selesai[$i]) ? trim($r_selesai[$i]) : '';
        $l = isset($r_lokasi[$i]) && is_string($r_lokasi[$i]) ? str_replace("\n", ' ', bersihkan_teks($r_lokasi[$i])) : '';
        if ($m === '' && $s === '' && $l === '') {
            continue;
        }
        $valid = fn (string $t): bool => (bool) preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $t) && checkdate((int) substr($t, 5, 2), (int) substr($t, 8, 2), (int) substr($t, 0, 4));
        if (!$valid($m) || ($s !== '' && !$valid($s)) || $l === '' || mb_strlen($l) > 255 || ($s !== '' && $s < $m)) {
            return 'Baris reses ke-' . ($i + 1) . ' tidak lengkap atau tanggalnya tidak sah.';
        }
        $reses[] = [$m, $s === '' ? null : $s, $l];
    }

    $db = db_wajib();
    $foto_lama = null;
    $db->beginTransaction();
    try {
        if ($id) {
            $lama = db_satu('SELECT id, foto FROM anggota WHERE id = ?', [$id]);
            if (!$lama) {
                $db->rollBack();
                return 'Wakil tidak ditemukan.';
            }
            $foto_lama = $foto_baru !== null ? $lama['foto'] : null;
            db_jalankan('UPDATE anggota SET nama = ?, dapil_id = ?, komisi_kode = ?, fraksi = ?, jabatan = ?, periode_mulai = ?, periode_akhir = ?, kontak_kantor = ?, simulasi = ?, diubah_pada = ? WHERE id = ?',
                [$nama, $dapil['id'], $komisi, $fraksi, $jabatan, $mulai === '' ? null : (int) $mulai, $akhir === '' ? null : (int) $akhir, $kontak, (($in['simulasi'] ?? '') === '1') ? 1 : 0, waktu_sekarang(), $id]);
            if ($foto_baru !== null) {
                db_jalankan('UPDATE anggota SET foto = ? WHERE id = ?', [$foto_baru, $id]);
            }
            db_jalankan('DELETE FROM reses WHERE anggota_id = ?', [$id]);
        } else {
            db_jalankan('INSERT INTO anggota (nama, dapil_id, komisi_kode, fraksi, jabatan, periode_mulai, periode_akhir, kontak_kantor, foto, aktif, simulasi, diubah_pada) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
                [$nama, $dapil['id'], $komisi, $fraksi, $jabatan, $mulai === '' ? null : (int) $mulai, $akhir === '' ? null : (int) $akhir, $kontak, $foto_baru, (($in['simulasi'] ?? '') === '1') ? 1 : 0, waktu_sekarang()]);
            $id = (int) $db->lastInsertId();
        }
        foreach ($reses as [$m, $s, $l]) {
            db_jalankan('INSERT INTO reses (anggota_id, mulai, selesai, lokasi) VALUES (?, ?, ?, ?)', [$id, $m, $s, $l]);
        }
        riwayat_data('wakil', (string) $id, $oleh, 'Data wakil ' . ($foto_baru !== null ? '(termasuk foto) ' : '') . 'disimpan');
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    if ($foto_lama) {
        @unlink(foto_jalur((string) $foto_lama));
    }
    return null;
}

function wakil_ubah_aktif(int $id, bool $aktif, string $oleh): ?string
{
    if (!db_satu('SELECT id FROM anggota WHERE id = ?', [$id])) {
        return 'Wakil tidak ditemukan.';
    }
    db_jalankan('UPDATE anggota SET aktif = ?, diubah_pada = ? WHERE id = ?', [$aktif ? 1 : 0, waktu_sekarang(), $id]);
    riwayat_data('wakil', (string) $id, $oleh, $aktif ? 'Wakil diaktifkan' : 'Wakil dinonaktifkan');
    return null;
}

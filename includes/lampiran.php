<?php
declare(strict_types=1);

const LAMPIRAN_MAKS_JUMLAH = 3;
const LAMPIRAN_MAKS_BYTE = 10 * 1048576;
const FOTO_MAKS_BYTE = 10 * 1048576;
const GAMBAR_MAKS_PIKSEL = 60000000;
const GAMBAR_SISI_LAMPIRAN = 2000;
const GAMBAR_SISI_FOTO = 900;
const GAMBAR_SASARAN_LAMPIRAN = 1572864;
const GAMBAR_SASARAN_FOTO = 400000;
const MIME_GAMBAR = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

class GalatUnggah extends RuntimeException
{
}

function lampiran_nama_aman(string $nama): string
{
    $nama = basename(str_replace('\\', '/', $nama));
    $nama = preg_replace('/[^\p{L}\p{N} ._\-()]+/u', '', $nama) ?? '';
    $nama = trim(preg_replace('/\.{2,}/', '.', $nama) ?? '', " .");
    if (mb_strlen($nama) > 100) {
        $nama = mb_substr($nama, 0, 100);
    }
    return $nama === '' ? 'gambar' : $nama;
}

function lampiran_nama_acak(): string
{
    return bin2hex(random_bytes(20));
}

function lampiran_jalur(string $nama_simpan, string $mime, string $sub = ''): string
{
    if (!preg_match('/^[0-9a-f]{40}$/', $nama_simpan) || !isset(MIME_GAMBAR[$mime])) {
        throw new InvalidArgumentException('Nama berkas tidak sah.');
    }
    return ROOT . '/storage/uploads/' . ($sub !== '' ? $sub . '/' : '') . $nama_simpan . '.' . MIME_GAMBAR[$mime];
}

function gambar_memori_cukup(int $w, int $h): bool
{
    $batas = ukuran_ini('memory_limit');
    if ($batas <= 0) {
        return true;
    }
    return ($w * $h * 4 * 2 + 8 * 1048576) < ($batas - memory_get_usage());
}

function gambar_proses(string $jalur, string $nama_asli, int $maks_byte, bool $paksa_jpeg = false, int $sisi_maks = GAMBAR_SISI_LAMPIRAN, int $sasaran = GAMBAR_SASARAN_LAMPIRAN): array
{
    @ini_set('memory_limit', '256M');
    $label = lampiran_nama_aman($nama_asli);
    $ukuran = @filesize($jalur);
    if ($ukuran === false || $ukuran < 1) {
        throw new GalatUnggah("Berkas \"$label\" kosong atau tidak terbaca.");
    }
    if ($ukuran > $maks_byte) {
        throw new GalatUnggah("Berkas \"$label\" melebihi " . intdiv($maks_byte, 1048576) . ' MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($jalur);
    if (!isset(MIME_GAMBAR[$mime])) {
        throw new GalatUnggah("Berkas \"$label\" bukan JPG, PNG, atau WebP.");
    }
    $info = @getimagesize($jalur);
    if ($info === false || $info[0] < 1 || $info[1] < 1 || ($info['mime'] ?? '') !== $mime) {
        throw new GalatUnggah("Berkas \"$label\" bukan gambar yang valid.");
    }
    [$lebar, $tinggi] = $info;
    if ($lebar * $tinggi > GAMBAR_MAKS_PIKSEL) {
        throw new GalatUnggah("Resolusi \"$label\" terlalu besar (lebih dari 60 megapiksel).");
    }
    if (!gambar_memori_cukup($lebar, $tinggi)) {
        throw new GalatUnggah("Resolusi \"$label\" terlalu besar untuk diproses server. Kecilkan gambarnya.");
    }
    $mentah = @file_get_contents($jalur);
    $im = $mentah === false ? false : @imagecreatefromstring($mentah);
    unset($mentah);
    if (!$im) {
        throw new GalatUnggah("Berkas \"$label\" tidak dapat dibaca sebagai gambar.");
    }
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($jalur);
        $arah = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$arah] ?? 0;
        if ($sudut !== 0) {
            $putar = @imagerotate($im, $sudut, 0);
            if ($putar) {
                $im = $putar;
            }
        }
    }
    $perkecil = static function ($gambar, int $maks) {
        $w = imagesx($gambar);
        $h = imagesy($gambar);
        if (max($w, $h) <= $maks) {
            return $gambar;
        }
        $skala = $maks / max($w, $h);
        $baru = @imagescale($gambar, max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala)), IMG_BICUBIC);
        return $baru ?: $gambar;
    };
    $im = $perkecil($im, $sisi_maks);
    $ratakan = static function ($gambar) {
        $w = imagesx($gambar);
        $h = imagesy($gambar);
        $rata = imagecreatetruecolor($w, $h);
        imagefill($rata, 0, 0, (int) imagecolorallocate($rata, 255, 255, 255));
        imagecopy($rata, $gambar, 0, 0, 0, 0, $w, $h);
        return $rata;
    };
    $keluar_mime = $paksa_jpeg ? 'image/jpeg' : $mime;
    if ($keluar_mime === 'image/jpeg' && $mime !== 'image/jpeg') {
        $im = $ratakan($im);
    }
    if ($keluar_mime === 'image/webp' && !function_exists('imagewebp')) {
        throw new GalatUnggah('Server ini belum mendukung WebP. Unggah JPG atau PNG.');
    }
    $kodekan = static function ($gambar, string $jenis, int $mutu): string {
        ob_start();
        if ($jenis === 'image/png') {
            imagesavealpha($gambar, true);
            imagepng($gambar, null, 6);
        } elseif ($jenis === 'image/webp') {
            imagesavealpha($gambar, true);
            imagewebp($gambar, null, $mutu);
        } else {
            imageinterlace($gambar, true);
            imagejpeg($gambar, null, $mutu);
        }
        return (string) ob_get_clean();
    };
    $mutu = 85;
    $data = '';
    for ($putaran = 0; $putaran < 8; $putaran++) {
        $data = $kodekan($im, $keluar_mime, $mutu);
        if ($data === '' || strlen($data) <= $sasaran) {
            break;
        }
        if ($keluar_mime === 'image/png') {
            $im = $ratakan($im);
            $keluar_mime = 'image/jpeg';
            $mutu = 82;
        } elseif ($mutu > 50) {
            $mutu -= 12;
        } else {
            $im = $perkecil($im, (int) (max(imagesx($im), imagesy($im)) * 0.8));
        }
    }
    $lebar = imagesx($im);
    $tinggi = imagesy($im);
    unset($im);
    if ($data === '') {
        throw new GalatUnggah("Gambar \"$label\" gagal diproses.");
    }
    return ['data' => $data, 'mime' => $keluar_mime, 'ukuran' => strlen($data), 'sha256' => hash('sha256', $data),
        'nama_asli' => $label, 'lebar' => $lebar, 'tinggi' => $tinggi];
}

function unggah_pesan_galat(int $kode, string $label): string
{
    return match ($kode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Berkas \"$label\" melebihi batas ukuran.",
        UPLOAD_ERR_PARTIAL => "Berkas \"$label\" terunggah sebagian. Coba lagi.",
        default => "Berkas \"$label\" gagal diunggah.",
    };
}

function gambar_dari_unggahan(string $kunci, int $maks_jumlah, int $maks_byte): array
{
    $hasil = [];
    $galat = [];
    $f = $_FILES[$kunci] ?? null;
    if (!is_array($f) || !isset($f['name'])) {
        return [[], []];
    }
    $nama = is_array($f['name']) ? $f['name'] : [$f['name']];
    $tmp = is_array($f['tmp_name']) ? $f['tmp_name'] : [$f['tmp_name']];
    $err = is_array($f['error']) ? $f['error'] : [$f['error']];
    $terisi = 0;
    foreach ($nama as $i => $n) {
        if (($err[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $terisi++;
        if ($terisi > $maks_jumlah) {
            $galat[] = "Maksimal $maks_jumlah gambar.";
            break;
        }
        $label = lampiran_nama_aman((string) $n);
        if ((int) $err[$i] !== UPLOAD_ERR_OK) {
            $galat[] = unggah_pesan_galat((int) $err[$i], $label);
            continue;
        }
        if (!is_uploaded_file((string) $tmp[$i])) {
            $galat[] = "Berkas \"$label\" tidak sah.";
            continue;
        }
        try {
            $hasil[] = gambar_proses((string) $tmp[$i], (string) $n, $maks_byte);
        } catch (GalatUnggah $g) {
            $galat[] = $g->getMessage();
        }
    }
    return [$hasil, $galat];
}

function lampiran_simpan(PDO $db, int $tiket_id, ?int $pesan_id, array $gambar, array &$ditulis): int
{
    $nama = lampiran_nama_acak();
    $jalur = lampiran_jalur($nama, $gambar['mime']);
    if (file_put_contents($jalur, $gambar['data'], LOCK_EX) === false) {
        throw new RuntimeException('Gagal menulis berkas lampiran.');
    }
    @chmod($jalur, 0640);
    $ditulis[] = $jalur;
    $db->prepare('INSERT INTO lampiran (tiket_id, pesan_id, nama_asli, nama_simpan, mime, ukuran, sha256, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$tiket_id, $pesan_id, $gambar['nama_asli'], $nama, $gambar['mime'], $gambar['ukuran'], $gambar['sha256'], waktu_sekarang()]);
    return (int) $db->lastInsertId();
}

function lampiran_hapus_berkas(array $daftar): void
{
    foreach ($daftar as $j) {
        @unlink($j);
    }
}

function lampiran_daftar(int $tiket_id, ?int $pesan_id = null): array
{
    if ($pesan_id === null) {
        return db_semua('SELECT id, nama_asli, mime, ukuran, sha256, dibuang_pada, alasan_buang FROM lampiran WHERE tiket_id = ? AND pesan_id IS NULL ORDER BY id', [$tiket_id]);
    }
    return db_semua('SELECT id, nama_asli, mime, ukuran, sha256, dibuang_pada, alasan_buang FROM lampiran WHERE tiket_id = ? AND pesan_id = ? ORDER BY id', [$tiket_id, $pesan_id]);
}

function lampiran_url(int $id): string
{
    return url('lampiran.php?id=' . $id);
}

function lampiran_buang(int $id, string $alasan, array $pelaku): ?string
{
    $alasan = mb_substr(str_replace("\n", ' ', bersihkan_teks($alasan)), 0, 255);
    if ($alasan === '') {
        return 'Alasan wajib diisi.';
    }
    $db = db_wajib();
    $db->beginTransaction();
    try {
        $l = db_satu('SELECT id, tiket_id, nama_simpan, mime, dibuang_pada FROM lampiran WHERE id = ?', [$id]);
        $galat = null;
        if (!$l) {
            $galat = 'Lampiran tidak ditemukan.';
        } elseif ($l['dibuang_pada'] !== null) {
            $galat = 'Lampiran ini sudah dibuang.';
        } else {
            db_jalankan('UPDATE lampiran SET dibuang_pada = ?, alasan_buang = ? WHERE id = ?', [waktu_sekarang(), $alasan, $id]);
            rantai_tambah($db, (int) $l['tiket_id'], 'Lampiran dibuang', 'Operator', 'Satu lampiran dibuang oleh Sekretariat.');
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    if ($galat === null) {
        @unlink(lampiran_jalur((string) $l['nama_simpan'], (string) $l['mime']));
    }
    return $galat;
}

function foto_jalur(string $nama): string
{
    if (!preg_match('/^[0-9a-f]{40}$/', $nama)) {
        throw new InvalidArgumentException('Nama foto tidak sah.');
    }
    return ROOT . '/storage/uploads/wakil/' . $nama . '.jpg';
}

function foto_simpan_dari_unggahan(): array
{
    $f = $_FILES['foto'] ?? null;
    if (!is_array($f) || !isset($f['error']) || is_array($f['error']) || (int) $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $label = lampiran_nama_aman((string) $f['name']);
    if ((int) $f['error'] !== UPLOAD_ERR_OK) {
        return [null, unggah_pesan_galat((int) $f['error'], $label)];
    }
    if (!is_uploaded_file((string) $f['tmp_name'])) {
        return [null, 'Berkas tidak sah.'];
    }
    try {
        $g = gambar_proses((string) $f['tmp_name'], (string) $f['name'], FOTO_MAKS_BYTE, true, GAMBAR_SISI_FOTO, GAMBAR_SASARAN_FOTO);
    } catch (GalatUnggah $e) {
        return [null, $e->getMessage()];
    }
    return [foto_tulis($g['data']), null];
}

function foto_tulis(string $data): string
{
    $dir = ROOT . '/storage/uploads/wakil';
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        throw new RuntimeException('Folder foto wakil tidak dapat dibuat.');
    }
    $nama = lampiran_nama_acak();
    if (file_put_contents(foto_jalur($nama), $data, LOCK_EX) === false) {
        throw new RuntimeException('Gagal menulis foto wakil.');
    }
    @chmod(foto_jalur($nama), 0640);
    return $nama;
}

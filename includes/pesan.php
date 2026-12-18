<?php
declare(strict_types=1);

const PESAN_MAKS_KARAKTER = 1000;
const PESAN_MAKS_PER_JAM = 20;

function pesan_daftar(int $tiket_id): array
{
    $pesan = db_semua('SELECT id, pengirim, isi, dibaca, dibuat_pada FROM pesan WHERE tiket_id = ? ORDER BY id', [$tiket_id]);
    foreach ($pesan as &$p) {
        $p['lampiran'] = lampiran_daftar($tiket_id, (int) $p['id']);
    }
    return $pesan;
}

function pesan_validasi(string $isi, int $jumlah_gambar): ?string
{
    if ($isi === '' && $jumlah_gambar === 0) {
        return 'Tulis pesan atau lampirkan gambar dulu.';
    }
    if (mb_strlen($isi) > PESAN_MAKS_KARAKTER) {
        return 'Pesan terlalu panjang (maks. ' . PESAN_MAKS_KARAKTER . ' karakter).';
    }
    return null;
}

function pesan_tambah(int $tiket_id, string $pengirim, string $isi, array $gambar): void
{
    $db = db_wajib();
    $ditulis = [];
    $db->beginTransaction();
    try {
        $db->prepare('INSERT INTO pesan (tiket_id, pengirim, isi, dibaca, dibuat_pada) VALUES (?, ?, ?, ?, ?)')
            ->execute([$tiket_id, $pengirim, $isi, $pengirim === 'sekretariat' ? 1 : 0, waktu_sekarang()]);
        $pesan_id = (int) $db->lastInsertId();
        foreach ($gambar as $g) {
            lampiran_simpan($db, $tiket_id, $pesan_id, $g, $ditulis);
        }
        $lampir = $gambar ? ' Lampiran: ' . count($gambar) . ' gambar.' : '';
        if ($pengirim === 'pelapor') {
            rantai_tambah($db, $tiket_id, 'Pesan pelapor', 'Pelapor', 'Pesan baru dari pelapor.' . $lampir);
            db_jalankan('UPDATE tiket SET menunggu_warga = 0, batas_sla = ? WHERE id = ? AND menunggu_warga = 1', [sla_batas_baru(), $tiket_id]);
        } else {
            rantai_tambah($db, $tiket_id, 'Balasan dikirim', 'Operator', 'Balasan Sekretariat kepada pelapor.' . $lampir);
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        lampiran_hapus_berkas($ditulis);
        throw $t;
    }
    if ($pengirim === 'sekretariat') {
        push_beri_tahu($tiket_id);
    }
}

function pesan_tandai_dibaca(int $tiket_id): void
{
    db_jalankan("UPDATE pesan SET dibaca = 1 WHERE tiket_id = ? AND pengirim = 'pelapor' AND dibaca = 0", [$tiket_id]);
}

function lampiran_html(array $daftar): string
{
    $h = '';
    foreach ($daftar as $l) {
        if ($l['dibuang_pada'] !== null) {
            $h .= '<div class="lamp-buang">Dibuang oleh Sekretariat. Alasan: ' . e((string) $l['alasan_buang']) . '</div>';
        } else {
            $h .= '<img src="' . e(lampiran_url((int) $l['id'])) . '" alt="Lampiran: ' . e($l['nama_asli']) . '" data-zoom>';
        }
    }
    return $h === '' ? '' : '<div class="bub-img">' . $h . '</div>';
}

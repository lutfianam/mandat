<?php

function demo_gambar(string $tulisan, int $warna_dasar, int $lebar = 800, int $tinggi = 600): string
{
    $im = imagecreatetruecolor($lebar, $tinggi);
    $r = ($warna_dasar >> 16) & 255;
    $g = ($warna_dasar >> 8) & 255;
    $b = $warna_dasar & 255;
    for ($y = 0; $y < $tinggi; $y++) {
        $k = $y / $tinggi;
        imageline($im, 0, $y, $lebar, $y, imagecolorallocate($im, (int) ($r * (1 - 0.4 * $k)), (int) ($g * (1 - 0.4 * $k)), (int) ($b * (1 - 0.4 * $k))));
    }
    $putih = imagecolorallocate($im, 255, 255, 255);
    imagestring($im, 5, 20, 20, $tulisan, $putih);
    imagestring($im, 3, 20, $tinggi - 30, '[Simulasi] gambar buatan, bukan foto asli', $putih);
    $jalur = tempnam(sys_get_temp_dir(), 'mdm');
    imagejpeg($im, $jalur, 85);
    imagedestroy($im);
    return $jalur;
}

function demo_lampiran(string $nama, string $tulisan, int $warna): array
{
    $jalur = demo_gambar($tulisan, $warna);
    try {
        return gambar_proses($jalur, $nama, LAMPIRAN_MAKS_BYTE);
    } finally {
        @unlink($jalur);
    }
}

function demo_wakil(string $oleh): void
{
    $warna = [0x475569, 0x3F5A6B, 0x4B5F73, 0x52606D, 0x44596B, 0x4A5568, 0x3D5266, 0x506070, 0x465A70];
    foreach (data_contoh()['anggota'] as $i => $a) {
        $jalur = demo_gambar((string) $a['nama'], $warna[$i % count($warna)], 600, 800);
        try {
            $foto = foto_tulis(gambar_proses($jalur, 'wakil.jpg', FOTO_MAKS_BYTE, true)['data']);
        } finally {
            @unlink($jalur);
        }
        $reses = $i % 2 === 0 ? ['reses_mulai' => [gmdate('Y-m-d', time() + 5 * 86400)], 'reses_selesai' => [gmdate('Y-m-d', time() + 10 * 86400)], 'reses_lokasi' => ['Balai desa setempat · [Simulasi]']] : [];
        $galat = wakil_simpan(null, [
            'nama' => $a['nama'], 'dapil' => (string) $a['dapil'], 'komisi' => $a['komisi'], 'fraksi' => $a['fraksi'], 'jabatan' => $a['jabatan'] ?? 'Anggota',
            'periode_mulai' => '2024', 'periode_akhir' => '2029', 'kontak_kantor' => 'Melalui Sekretariat (lihat halaman Tentang)', 'simulasi' => '1',
        ] + $reses, $foto, $oleh);
        if ($galat !== null) {
            throw new RuntimeException('Data wakil demo gagal: ' . $galat);
        }
        if ((int) $a['aktif'] === 0) {
            $id = (int) db_nilai('SELECT MAX(id) FROM anggota');
            wakil_ubah_aktif($id, false, $oleh);
        }
    }
}

function demo_tiket(): array
{
    $sekarang = waktu_ke_detik(waktu_sekarang(null, true));
    $urutan = ['Diterima', 'Diverifikasi Komisi', 'Dibahas rapat', 'Dialihkan ke OPD', 'Selesai'];
    $catatan = [
        'Diverifikasi Komisi' => 'Aspirasi diverifikasi dan diteruskan ke komisi terkait. [Simulasi]',
        'Dibahas rapat' => 'Dibahas dalam rapat komisi; hasil pembahasan dicatat. [Simulasi]',
        'Dialihkan ke OPD' => 'Diteruskan ke perangkat daerah yang berwenang untuk tindak lanjut. [Simulasi]',
        'Selesai' => 'Tindak lanjut telah dilaksanakan dan dilaporkan kepada pelapor. [Simulasi]',
    ];
    $contoh = null;
    $daftar = data_contoh()['aspirasi_publik'];
    $n = count($daftar);
    foreach ($daftar as $i => $a) {
        $umur = 0.5 + $i * (26 / max(1, $n - 1));
        $dibuat = $sekarang - (int) ($umur * 86400);
        waktu_sekarang(gmdate('Y-m-d H:i:s', $dibuat));
        if (in_array($i, [1, 3, 4, 6], true)) {
            $a['kecamatan'] = 'Parakan';
            $a['kategori'] = 'Pertanian, irigasi, UMKM';
            $a['judul'] = 'Saluran irigasi bermasalah di Parakan ' . $i . ' [Simulasi]';
        }
        [$bersih, $galat] = tiket_validasi([
            'kecamatan' => $a['kecamatan'], 'jalur' => 'aspirasi', 'kategori' => $a['kategori'], 'judul' => $a['judul'],
            'isi' => 'Ini data simulasi untuk peragaan MANDAT. ' . $a['judul'] . ' di kecamatan ' . $a['kecamatan'] . '. Mohon ditindaklanjuti oleh pihak berwenang.',
            'setuju' => '1', 'tampil_publik' => $i % 6 === 5 ? '0' : '1', 'anonim' => $i % 4 === 0 ? '1' : '0', 'nama' => 'Warga Simulasi ' . $i, 'kontak' => '',
        ]);
        if ($galat) {
            throw new RuntimeException('Tiket demo tidak sah: ' . implode(' ', $galat));
        }
        $gambar = $i % 3 === 0 ? [demo_lampiran('foto-' . ($i + 1) . '.jpg', 'Bukti ' . $a['judul'], 0x334155 + $i * 4000)] : [];
        $t = tiket_buat($bersih, $gambar);

        $target = array_search($a['status'], $urutan, true);
        $target = $target === false ? 0 : $target;
        for ($k = 1; $k <= $target; $k++) {
            $waktu = $dibuat + $k * 2 * 86400 + 3600;
            if ($waktu > $sekarang - 1800) {
                break;
            }
            waktu_sekarang(gmdate('Y-m-d H:i:s', $waktu));
            tiket_ubah_status($t['id'], $urutan[$k], $catatan[$urutan[$k]]);
        }

        if ($i % 5 === 1 && $dibuat + 3 * 3600 < $sekarang) {
            waktu_sekarang(gmdate('Y-m-d H:i:s', $dibuat + 3 * 3600));
            pesan_tambah($t['id'], 'sekretariat', 'Terima kasih, aspirasi Anda sudah kami terima dan sedang diperiksa. [Simulasi]', []);
            if ($dibuat + 6 * 3600 < $sekarang) {
                waktu_sekarang(gmdate('Y-m-d H:i:s', $dibuat + 6 * 3600));
                pesan_tambah($t['id'], 'pelapor', 'Baik, terima kasih. Saya bisa menambahkan foto kondisi terbaru bila perlu. [Simulasi]', $i % 10 === 1 ? [demo_lampiran('tambahan.jpg', 'Foto tambahan', 0x0F766E)] : []);
            }
        }

        if ((int) $bersih['tampil_publik'] === 1) {
            waktu_sekarang(gmdate('Y-m-d H:i:s', min($sekarang - 600, $dibuat + 4 * 3600)));
            if ($i % 7 === 3) {
                tiket_moderasi($t['id'], 'tahan', 'Memuat data pribadi pihak ketiga yang perlu disamarkan.');
            } elseif ($i % 3 !== 2) {
                tiket_moderasi($t['id'], 'tayang', '');
            }
        }
        if ($contoh === null && $target < 2 && $i > 3) {
            $contoh = ['resi' => $t['resi'], 'pin' => $t['pin']];
        }
    }
    waktu_sekarang(null, true);
    return $contoh ?? ['resi' => '', 'pin' => ''];
}

function demo_akun_juri(array $warga): array
{
    $akun = ['operator' => ['juri-operator', '@mandatrakyat'], 'pimpinan' => ['juri-pimpinan', '@rakyatkecil']];
    foreach ($akun as $peran => [$user, $kata]) {
        db_jalankan('INSERT INTO pengguna (username, sandi_hash, peran, aktif, wajib_ganti, dibuat_pada) VALUES (?, ?, ?, 1, 0, ?)', [$user, sandi_hash($kata), $peran, waktu_sekarang()]);
        foreach (['user' => $user, 'sandi' => $kata] as $k => $v) {
            db_jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', ['uji_' . $peran . '_' . $k, $v]);
        }
    }
    db_jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', ['uji_warga_resi', $warga['resi']]);
    db_jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', ['uji_warga_pin', $warga['pin']]);
    db_jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', ['tampil_juri', '1']);
    situs_segarkan();
    return $akun;
}

function demo_isi(string $oleh = 'installer'): array
{
    demo_wakil($oleh);
    $warga = demo_tiket();
    return demo_akun_juri($warga);
}

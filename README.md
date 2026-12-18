<div align="center">

<img src="public/assets/img/logo-horizontal.png" alt="MANDAT" height="72">

### Manajemen Aspirasi, Radar Dapil, dan Transparansi

**Kanal aspirasi warga untuk DPRD, dengan riwayat tiket yang bisa diperiksa siapa saja.**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-00758F?logo=mysql&logoColor=white)
![Tanpa framework](https://img.shields.io/badge/framework-tanpa%20framework-0F2942)
![Pengujian](https://img.shields.io/badge/pengujian-541%20lulus-2E7D32)
![PWA](https://img.shields.io/badge/PWA-siap%20dipasang-5A0FC8)

Techcomfest 2027 · Web Application Competition · Smart Governance & Public Service (SDG 16)

</div>

---

## Masalah yang dijawab

Warga sering tidak tahu **kepada siapa** aspirasinya harus disampaikan, dan setelah dikirim tidak tahu **sudah sampai di mana**. Instansi pun sulit membuktikan bahwa catatan penanganan tidak diubah sesudahnya.

MANDAT menyelesaikan tiga hal itu sekaligus:

| Untuk warga | Untuk petugas | Untuk publik dan juri |
|---|---|---|
| Kirim tanpa akun, boleh anonim. Dapat **resi + PIN**, lalu melacak sampai selesai dan berbalas pesan dengan Sekretariat. | Meja kerja Operator (moderasi, status, gabung duplikat, balasan siap pakai) dan dasbor Pimpinan yang hanya-baca. | **Log berantai hash** dan **segel harian**: riwayat tiap tiket bisa dihitung ulang di peramban, dan perubahan diam-diam terdeteksi. |

## Tampilan

<table>
  <tr>
    <td width="50%"><img src="docs/gambar/beranda.png" alt="Beranda dengan Radar Dapil"><br><sub><b>Beranda</b>: tombol kirim, Radar Dapil, angka 30 hari terakhir</sub></td>
    <td width="50%"><img src="docs/gambar/transparansi.png" alt="Dinding Transparansi"><br><sub><b>Dinding Transparansi</b>: agregat dan aspirasi publik tanpa identitas</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/gambar/verifikasi.png" alt="Verifikasi Mandiri"><br><sub><b>Verifikasi Mandiri</b>: hash dihitung ulang di peramban warga</sub></td>
    <td width="50%"><img src="docs/gambar/dasbor-pimpinan.png" alt="Dasbor Pimpinan"><br><sub><b>Dasbor Pimpinan</b>: audit rantai, radar, SLA</sub></td>
  </tr>
</table>

<div align="center">
<img src="docs/gambar/beranda-hp.png" alt="Tampilan di ponsel" width="240"><br>
<sub>Tampilan ponsel dengan tab bawah (aplikasi dapat dipasang sebagai PWA)</sub>
</div>

## Untuk juri

| | |
|---|---|
| Situs demo | <https://mandat.webkarsa.id/> |
| Akun Operator | `juri-operator` · `@mandatrakyat` |
| Akun Pimpinan (hanya baca) | `juri-pimpinan` · `@rakyatkecil` |
| Resi dan PIN warga contoh | tampil di halaman **Lacak** |
| Panduan penilaian 7 menit | [docs/PANDUAN-JURI.md](docs/PANDUAN-JURI.md) |
| Fitur unggulan beserta tangkapan layar | [docs/FITUR-UNGGULAN.md](docs/FITUR-UNGGULAN.md) |

Semua data adalah **simulasi** (wakil, aspirasi, dan pembagian wilayah hanya contoh). Tidak ada data warga nyata.

Ingin mencoba di komputer sendiri tanpa memasang MySQL? Lihat [Menjalankan secara lokal](#menjalankan-secara-lokal).

## Fitur

**Warga**
- Kirim aspirasi tanpa akun, dengan foto bukti (maksimal 3, dikompres dan dibersihkan dari EXIF), pilihan anonim, dan peringatan bila isi memuat data pribadi.
- Saran kategori otomatis dan pemandu **Cek Dulu** agar aspirasi sampai ke Komisi yang tepat.
- **Lacak** dengan resi + PIN: linimasa, percakapan dengan Sekretariat, penilaian kepuasan, Kartu Resi dengan QR, laporan bukti PDF.
- **Dinding Transparansi**, daftar aspirasi publik, tombol "saya juga mengalami", dan **Kenali Wakilmu** (wakil per Dapil, glosarium istilah).
- **Verifikasi Mandiri**: siapa pun dapat menghitung ulang rantai hash sebuah tiket, bahkan mencoba mengubah satu catatan untuk melihat rantainya putus.
- **Data Terbuka** berstandar: CSV, JSON, JSON Schema, CSVW, Data Package, katalog DCAT, lisensi CC BY 4.0.
- PWA (dapat dipasang, halaman offline) dan notifikasi Web Push tanpa isi pesan.
- Tema terang, gelap, kontras tinggi, dan teks besar.

**Petugas**
- **Operator**: moderasi, ubah status, gabung duplikat, catatan internal, minta informasi tambahan (SLA dijeda), balasan siap pakai, kelola wakil, Dapil, Komisi, akun, dan pengaturan.
- **Pimpinan/BK** (hanya baca): radar Dapil, tiket yang melewati SLA, isu paling didukung, kepuasan, audit rantai, laporan bulanan.

## Log berantai hash

Setiap langkah tiket dicatat sebagai satu mata rantai. Hash langkah berikutnya memuat hash sebelumnya, sehingga mengubah satu catatan merusak semua hash sesudahnya.

```mermaid
flowchart LR
    A["Tiket dibuat<br/>hash 1"] --> B["Status diubah<br/>hash 2 = SHA-256(hash 1 + ...)"] --> C["Selesai<br/>hash 3 = SHA-256(hash 2 + ...)"]
    C --> D[("Segel harian<br/>HMAC atas semua rantai")]
```

```
hash = SHA-256( hash_sebelumnya | aksi | pelaku | waktu | ringkasan | status | SHA-256(catatan) | konten_digest )
```

- Rumus yang sama dipakai server (`includes/rantai.php`) dan peramban (`public/assets/js/verifikasi.js`).
- Judul dan isi aspirasi ikut dijaga lewat `konten_digest`, sebuah HMAC berkunci.
- **Segel harian** (HMAC dengan `CHAIN_KEY`) menutup rantai tiap hari dan diterbitkan di `anchors.php`.
- Linimasa di Lacak disusun dari log; catatan resmi baru tampil bila semua pemeriksaan lolos.

> **Batas yang diakui:** ini mekanisme *deteksi*, bukan pencegahan. Pemegang `CHAIN_KEY` tetap dapat membuat segel yang sah, dan hari berjalan belum tersegel. Rincian lengkap di [docs/KEAMANAN.md](docs/KEAMANAN.md).

## Teknologi

| Lapisan | Pilihan |
|---|---|
| Bahasa | PHP 8.1+ murni, tanpa framework dan tanpa Composer |
| Basis data | MySQL 5.7+ / MariaDB 10.3+ lewat PDO (prepared statement) |
| Tampilan | HTML, CSS, dan JavaScript tanpa pustaka luar; font dihosting sendiri |
| Dibuat sendiri | Pembuat QR (`includes/qr.php`) dan penulis PDF (`includes/pdf.php`), tanpa dependensi |
| Keamanan | CSRF, CSP, sesi terpisah per peran, pembatas laju, `password_hash`, unggahan di luar webroot |

Satu halaman adalah satu berkas PHP di `public/`; logika bersama ada di `includes/`.

## Struktur repositori

```
mandat/
├── public/            webroot (hanya folder ini yang boleh terbuka dari web)
│   ├── *.php          halaman warga dan penyaji berkas/data
│   ├── operator/      meja Operator
│   ├── pimpinan/      dasbor Pimpinan (hanya baca)
│   ├── install/       pemasang (hapus setelah dipakai)
│   └── assets/        css, js, gambar, font
├── includes/          logika bersama (tiket, rantai, keamanan, laporan, qr, pdf, ...)
│   └── layout/        kepala, kaki, menu
├── database/          schema.sql dan data-contoh.json
├── config/            config.sample.php (config.php dibuat pemasang)
├── storage/           unggahan, log, sesi (di luar webroot)
├── tools/             pengujian otomatis dan server demo lokal
└── docs/              fitur unggulan, panduan juri, keamanan, peta halaman, hosting, penjelasan kode
```

## Menjalankan secara lokal

Kebutuhan: PHP 8.1+ dengan ekstensi `pdo_sqlite`, `gd`, `mbstring`, `fileinfo`.

**Cara cepat (data demo, tanpa MySQL)**

```bash
php tools/dev-server.php 8099
```

Buka `http://127.0.0.1:8099/`. Akun juri dan contoh resi/PIN dicetak di terminal dan ditampilkan di halaman Masuk. Data disimpan di berkas SQLite sementara; ini hanya untuk melihat tampilan.

**Pemasangan sungguhan (MySQL/MariaDB)**

```bash
php -S localhost:8080 -t public public/router.php
```

Buka `http://localhost:8080/install/`, isi data basis data dan akun, lalu centang "isi data demo" bila ingin 26 aspirasi contoh. Ekstensi tambahan: `pdo_mysql`.

Untuk hosting, lihat [docs/TUTORIAL-HOSTING.md](docs/TUTORIAL-HOSTING.md). Ringkasnya: arahkan *document root* ke `public/`, pastikan `storage/` dapat ditulis, jalankan `/install/`, lalu **hapus folder `install/`**.

## Pengujian

```bash
sh tools/uji-semua.sh
```

| Suite | Cakupan | Pemeriksaan |
|---|---|---|
| `uji-rantai` | rumus hash, pemalsuan riwayat, segel harian, `verifikasi.js` di Node | 114 |
| `uji-susunan` | susunan folder hosting bersama (`public_html` di samping `includes`) | 8 |
| `uji-demo` | pengisi data demo memakai fungsi aplikasi yang asli | 18 |
| `uji-http` | server PHP sungguhan: alur warga, Operator, Pimpinan, unggahan, keamanan | 395 |
| `uji-qr` | QR dibaca ulang dengan OpenCV (dilewati bila OpenCV tidak ada) | 6 |

Pengujian memakai SQLite sebagai pengganti MySQL. Penjelasan tiap berkas ada di [tools/README.md](tools/README.md); uji unggahan manual di [tools/uji-unggahan.md](tools/uji-unggahan.md).

## Batasan yang kami akui

- Jalur MySQL/MariaDB, Apache, dan hosting sungguhan belum diuji otomatis; semua pengujian memakai SQLite.
- Belum ada audit keamanan pihak ketiga, jadi tidak ada klaim "aman sepenuhnya".
- Teks Kebijakan Privasi dan Ketentuan Penggunaan perlu ditinjau pihak berwenang sebelum dipakai sungguhan.
- Pembagian kecamatan per Dapil di data demo hanya contoh, bukan keputusan KPU.
- Kata sandi akun juri tertulis di repositori ini. Matikan tampilannya (Operator → Pengaturan → "Tampilkan akun uji juri") dan ganti sandinya setelah penjurian.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [docs/FITUR-UNGGULAN.md](docs/FITUR-UNGGULAN.md) | Segel, hash, Lacak, simpan tiket, dan tampilan saat data tidak cocok |
| [docs/PANDUAN-JURI.md](docs/PANDUAN-JURI.md) | Urutan demo untuk penilaian |
| [docs/KEAMANAN.md](docs/KEAMANAN.md) | Perlindungan, batas log berantai, risiko tersisa |
| [docs/PENJELASAN-KODE.md](docs/PENJELASAN-KODE.md) | Pola kode dan alur utama |
| [docs/PETA-HALAMAN.md](docs/PETA-HALAMAN.md) | Daftar halaman dan berkasnya |
| [docs/TUTORIAL-HOSTING.md](docs/TUTORIAL-HOSTING.md) | Pemasangan di cPanel, VPS, Nginx, dan lokal |

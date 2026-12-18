# Folder `tools/`

Alat bantu untuk pengembang dan juri. **Aplikasi tidak memerlukan folder ini untuk berjalan** di hosting; semua berkas di sini hanya untuk menguji dan mencoba MANDAT.

Semua perintah dijalankan dari akar proyek (folder yang berisi `public/`, `includes/`, dan `tools/`).

## Kebutuhan

| Kebutuhan | Dipakai untuk |
|---|---|
| PHP 8.1+ dengan ekstensi `pdo_sqlite`, `gd`, `mbstring`, `fileinfo`, `curl` | semua berkas `.php` |
| Node.js | `uji-verifikasi-js.js` dan pemeriksaan sintaks JavaScript |
| Python 3 + OpenCV (`opencv-python`, `numpy`) | `uji-qr.py` (dilewati bila OpenCV tidak ada) |
| Shell Unix (Linux, macOS, WSL, atau Git Bash) | `uji-semua.sh`, `uji-susunan.php` |

Pengujian memakai SQLite sebagai pengganti MySQL, jadi tidak perlu memasang basis data.

## Mencoba aplikasi

| Berkas | Fungsi | Perintah |
|---|---|---|
| `dev-server.php` | Menjalankan aplikasi lengkap dengan data demo di komputer sendiri, tanpa MySQL. Data disimpan di berkas SQLite sementara dan dibuat ulang setiap kali dijalankan. Akun juri serta contoh resi dan PIN dicetak di terminal | `php tools/dev-server.php 8099` lalu buka `http://127.0.0.1:8099/` |
| `uji-router.php` | Router untuk server bawaan PHP milik `dev-server.php` dan `uji-http.php`. Tidak dijalankan langsung | (otomatis) |

Hentikan server dengan `Ctrl+C`. Server ini hanya untuk melihat tampilan dan **bukan** untuk dipakai di internet.

## Menjalankan pengujian

| Berkas | Fungsi | Perintah |
|---|---|---|
| `uji-semua.sh` | Menjalankan semuanya berurutan: sintaks PHP dan JavaScript, lima suite di bawah, dan pemeriksaan pengalihan ke installer. Berakhir dengan `SEMUA LULUS` atau `ADA YANG GAGAL` | `sh tools/uji-semua.sh` |
| `uji-rantai.php` | Log berantai hash: rumus, pemalsuan riwayat, segel harian, kunci, dan batas yang diakui (114 pemeriksaan). Memanggil `uji-verifikasi-js.js` agar `verifikasi.js` di peramban menghasilkan hash yang sama dengan server | `php tools/uji-rantai.php` |
| `uji-verifikasi-js.js` | Menjalankan `public/assets/js/verifikasi.js` di Node dengan DOM tiruan. Dipanggil oleh `uji-rantai.php`, bukan dijalankan sendiri | (otomatis) |
| `uji-susunan.php` | Memastikan aplikasi berfungsi pada susunan folder hosting bersama (`public_html` sejajar dengan `includes`) dan menolak jalur berbahaya (8 pemeriksaan) | `php tools/uji-susunan.php` |
| `uji-demo.php` | Memastikan pengisi data demo memakai fungsi aplikasi yang asli, sehingga rantai dan segelnya sah (18 pemeriksaan) | `php tools/uji-demo.php` |
| `uji-http.php` | Menjalankan server PHP sungguhan lalu mensimulasikan alur warga, Operator, dan Pimpinan: kirim, lacak, unggahan, CSRF, sesi, batas laju, hak akses, data terbuka, push (395 pemeriksaan) | `php tools/uji-http.php` |
| `uji-qr.py` | Membaca ulang QR buatan `includes/qr.php` dengan pembaca QR OpenCV (6 pemeriksaan) | `python3 tools/uji-qr.py` |
| `uji-bantu.php` | Pustaka bersama: mengubah `database/schema.sql` menjadi SQLite dan membuat basis data uji. Tidak dijalankan langsung | (otomatis) |

Setiap suite mencetak `Lulus: N  Gagal: M`. Bila ada yang gagal, baris `GAGAL` menyebut pemeriksaan yang bermasalah.

## Operasional

| Berkas | Fungsi | Perintah |
|---|---|---|
| `segel-harian.php` | Menerbitkan segel harian yang tertunda lalu mencetak pemeriksaan segel dan rantai seluruh tiket. Hanya berjalan lewat baris perintah (dari web menghasilkan 404). Opsional: aplikasi juga menerbitkan segel otomatis | `php tools/segel-harian.php` |

Contoh cron tiap hari pukul 00.05 di hosting: `5 0 * * * php /home/akun/mandat/tools/segel-harian.php`. Bila `tools/` tidak ikut diunggah ke hosting, aplikasi tetap menerbitkan segel secara otomatis.

## Dokumen

| Berkas | Isi |
|---|---|
| `uji-unggahan.md` | Daftar kasus uji unggahan gambar, hasil yang diharapkan, dan cara mengulangnya secara manual |

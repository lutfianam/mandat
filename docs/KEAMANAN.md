# Keamanan

Target rancangan: OWASP ASVS Level 1 ditambah beberapa butir Level 2. Ini target, **bukan** sertifikasi, dan belum ada audit independen.

## Perlindungan yang diterapkan

| Risiko | Penanganan | Berkas |
|---|---|---|
| SQL injection | PDO, prepared statement, `ATTR_EMULATE_PREPARES=false`, mode exception | `db.php` |
| XSS | Semua keluaran lewat `e()`; tanpa skrip inline; CSP; `nosniff` | `bootstrap.php`, `keamanan.php` |
| CSRF | Token `_token` per sesi, `hash_equals`; semua perubahan lewat POST | `keamanan.php` |
| Sesi | Dua sesi terpisah (`mandat_w`, `mandat_p`); HttpOnly, SameSite=Lax, Secure di HTTPS, mode ketat; ID diganti saat masuk dan keluar; diam 30 menit, maksimum 8 jam | `keamanan.php` |
| Kata sandi | `password_hash` (argon2id bila ada, bila tidak bcrypt); PIN juga di-hash | `pengguna.php`, `tiket.php` |
| Brute force | Pembatas laju per akun, IP, resi, kiriman, pesan, verifikasi; IP disimpan hanya sebagai HMAC (`APP_KEY`) | `keamanan.php` |
| Unggahan | Whitelist `finfo`, `getimagesize`, batas 60 megapiksel, dikecilkan otomatis (maks 2000 px) dan di-encode ulang dengan GD (EXIF hilang), nama acak, disimpan di luar webroot, disajikan lewat `lampiran.php` dengan pemeriksaan hak | `lampiran.php` |
| Akses tak sah | `wajib_masuk()` memeriksa ulang peran di basis data; Pimpinan hanya baca; lampiran tiket tidak pernah publik | `pengguna.php` |
| Pengalihan terbuka | `alihkan()` hanya ke jalur dalam daftar putih (HTTP 303) | `bootstrap.php` |
| Perubahan riwayat diam-diam | **Deteksi, bukan pencegahan.** Rantai hash per tiket, pencocokan `riwayat_status` dan `tiket.status` dengan log, segel harian HMAC, urutan unik per tiket, `FOR UPDATE`. Lihat bagian berikut | `rantai.php` |
| Kebocoran data | PIN, sandi, IP mentah, dan isi aspirasi tidak masuk log; galat tidak ditampilkan di production | `bootstrap.php` |
| Berkas sensitif | `.htaccess` menolak dotfile, sql, md, log, dan sejenisnya; folder non-publik `Require all denied` | `.htaccess` |

## Keutuhan riwayat

**Hash adalah deteksi kejanggalan, bukan pencegahan.** Siapa pun yang dapat menulis ke basis data tetap dapat mengubah baris. Yang berubah adalah kemungkinan perubahan itu *diketahui*, dengan batas di bawah. MANDAT tidak menyatakan riwayat "tidak bisa diubah" atau sistem "sepenuhnya aman".

### Yang tercakup

- `log_rantai`: hash berantai per tiket dengan rumus `SHA-256(hash_sebelumnya|aksi|pelaku|waktu|ringkasan|status|SHA-256(catatan)|konten_digest)`. `status` adalah status tiket sesudah langkah itu, dan catatan masuk sebagai digest.
- **Judul dan isi aspirasi** (`tiket.judul`, `tiket.isi`) beserta resi: langkah "Tiket dibuat" memuat `konten_digest = HMAC-SHA256(CHAIN_KEY, resi + judul + isi)`. Aplikasi tidak pernah mengubah judul dan isi setelah tiket dibuat, jadi perubahan apa pun adalah kejanggalan. Karena berkunci, penyerang yang hanya memegang basis data tidak dapat menghitung digest yang sah, termasuk untuk tiket hari ini yang belum tersegel. Karena berkunci pula, hanya server yang dapat memeriksanya.
- `riwayat_status`: setiap baris harus menunjuk langkah log milik tiket yang sama dan cocok pada status, aksi, pelaku, waktu, dan digest catatan. Jumlah dan urutannya harus wajar, tanpa baris ganda atau hilang.
- `tiket.status` harus sama dengan status langkah log terakhir, dan transisi status pada log harus sah.
- **Segel harian**: untuk hari yang sudah tersegel dan memuat langkah tiket, server menghitung ulang segel dari `log_rantai` dan memeriksa tanda HMAC. Hasilnya tampil di Lacak, Detail, Detail Operator, dan Verifikasi. Kunci tidak pernah dikirim ke peramban.
- Tiket yang seluruh langkah lognya hilang dihitung bermasalah oleh `rantai_periksa_semua()`.

### Yang belum tercakup

- Identitas pelapor, kategori, Dapil, Komisi, `batas_sla`, moderasi, pesan, lampiran, dan catatan internal. Mengubahnya tidak terdeteksi.
- Isi yang tampil di daftar (Daftar aspirasi, Dinding Transparansi, Data Terbuka) dan di Lacak tidak diverifikasi per baris. Pemeriksaan isi dijalankan di Detail aspirasi (isi ditahan bila tidak cocok), Detail Operator, Lacak (hanya peringatan), Verifikasi, Pimpinan, dan pemeriksaan harian.
- Statistik yang membaca `riwayat_status` (median waktu selesai, respons per Komisi) tidak diperiksa terhadap log.
- Laporan bukti (PDF dan cetak) memuat hash tetapi tidak menjalankan pemeriksaan sendiri; pemeriksaan ada di Lacak dan Verifikasi.

### Keterbatasan

Semuanya diuji sebagai "batas diakui" di `tools/uji-rantai.php`.

1. **Rumus tanpa kunci.** Agar warga dan juri dapat memeriksa di peramban, hash tidak memakai kunci. Penyerang yang dapat menulis ke basis data bisa mengubah baris lalu menghitung ulang seluruh rantai. Hanya segel harian ber-HMAC yang tahan terhadap pemalsuan konsisten ini.
2. **Hari berjalan belum tersegel.** Segel terbit pada permintaan pertama (atau cron) setelah hari UTC berganti. Pemalsuan konsisten pada langkah hari ini belum tertangkap segel dan tampil sebagai "belum tersegel", bukan sebagai salah.
3. **Segel dapat dihapus lalu dibuat ulang.** Penyerang yang memalsukan data dan menghapus baris `segel_harian` dari hari itu sampai hari terakhir akan mendapatkan versi palsunya disegel ulang dengan HMAC yang sah. Penangkalnya di luar aplikasi: simpan salinan `anchors.php` secara berkala di pihak independen dan bandingkan.
4. **Pemeriksaan per tiket hanya melihat hari yang memuat langkah tiket itu.** Langkah yang dipindah ke hari lain, atau baris segel yang dihapus, ditangkap oleh pemeriksaan Pimpinan (`segel_periksa()`), bukan oleh Lacak.
5. **Pemotongan langkah terakhir** satu tiket tidak terdeteksi oleh rantainya sendiri. Bila harinya sudah tersegel, segel menangkapnya.
6. **Digest catatan tidak berkunci**, supaya peramban dapat menghitungnya. Catatan resmi yang pendek dan mudah ditebak dapat dikonfirmasi oleh penebaknya. Isi catatan tidak dikirim di respons publik.
7. **`CHAIN_KEY` yang hilang atau diganti** membuat segel lama tidak dapat diverifikasi dan membuat semua tiket tampil "isi tidak cocok". Jangan mengubahnya setelah ada tiket, dan simpan cadangannya. Pemegang `config/config.php` memegang kunci itu dan dapat membuat segel serta digest isi yang sah.
8. **Biaya.** Pemeriksaan segel per tiket menghitung ulang seluruh langkah pada hari-hari terkait. Untuk volume besar, pertimbangkan menyimpan hasilnya.

### Data yang dikirim ke publik

`verifikasi-data.php` mengirim aksi, peran, waktu, ringkasan tetap, status, digest catatan, digest isi (berkunci), hash, dan status segel per langkah. Tidak ada PIN, hash PIN, judul, isi aspirasi, identitas pelapor, isi catatan, tanda HMAC, atau `CHAIN_KEY` (diuji).

## Risiko tersisa

1. **MySQL/MariaDB belum diuji.** Semua pengujian memakai SQLite. Perbedaan dialek, `FOR UPDATE`, perbandingan string waktu, dan konkurensi nyata belum terbukti.
2. **Hosting bersama dan Apache nyata belum diuji:** `.htaccess`, `.user.ini`, HSTS, flag cookie `Secure`, ketersediaan argon2id.
3. **CSP memakai `style-src 'unsafe-inline'`** karena ada atribut gaya di markup. Skrip tetap tanpa inline.
4. **Akun juri demo** memakai kata sandi tetap (operator `@mandatrakyat`, pimpinan `@rakyatkecil`) yang tertulis di `includes/demo.php`, sehingga siapa pun yang membaca repositori mengetahuinya. Akun hanya dibuat pada pemasangan dengan data simulasi dan ditampilkan di halaman Masuk dan Lacak selama pengaturan `tampil_juri` aktif. Matikan `tampil_juri` dan ganti kedua kata sandi (Operator → Pengguna) setelah penjurian; jangan aktifkan data demo di situs sungguhan.
5. **QR dan PDF dibuat sendiri** (`includes/qr.php`, `includes/pdf.php`) tanpa pustaka. QR diuji dengan satu pembaca (OpenCV) dan PDF divalidasi `qpdf --check`; keduanya belum diuji di banyak pemindai dan pembaca PDF. QR hanya berisi alamat Lacak + resi, tanpa PIN.
6. **Unggahan:** memori untuk gambar besar pada hosting terbatas belum diuji. Pemeriksaan ukuran dilakukan sebelum dekode.
7. **Batas laju** pada beberapa aksi Operator belum ada, dan beberapa pemeriksaan unggahan masih manual ([tools/uji-unggahan.md](../tools/uji-unggahan.md)).
8. **Teks hukum** `privasi.php` dan `syarat.php` belum ditinjau pihak berwenang.
9. **Dukungan "saya juga mengalami"** berbasis jaringan (HMAC IP). Pengguna yang berganti jaringan dapat mendukung berulang, dan banyak orang di satu jaringan dihitung satu. Ini sinyal kasar, bukan suara sah, dan sudah diberi label demikian.
10. **Deteksi data pribadi** memakai pola (NIK 16 angka, telepon, surel); tidak menangkap nama, alamat rumah, atau data tersamar. Operator tetap harus memoderasi.
11. **Identitas pelapor** (`nama_pelapor`, `kontak_pelapor`) disimpan polos dan hanya tampil di layar Operator; tidak masuk log rantai, Data Terbuka, atau halaman publik (diuji). Batasi akun Operator dan lindungi cadangan basis data. **Catatan internal** juga disimpan polos; jangan menulis data sensitif warga di sana.
12. **Gabung tiket** mengunci dua baris dalam satu transaksi. Pada MySQL dengan konkurensi tinggi, urutan kunci belum diuji (risiko kebuntuan, bukan salah data).
13. **Data Terbuka** hanya agregat dan sel berjumlah kecil tidak disamarkan. Untuk Dapil atau Komisi yang sangat kecil, pertimbangkan penyamaran sebelum dipakai sungguhan. CORS dibuka (`*`) karena set data hanya agregat anonim; lisensi CC BY 4.0 perlu dikonfirmasi ke pihak berwenang.
14. **Tema gelap:** sebagian warna status tetap terang. Periksa halaman yang jarang dibuka sebelum dipakai sungguhan. Cetak dan PDF tetap terang.
15. **Pemasang** memakai `mkdir` dan `chmod` (0755/0775) pada folder `storage/*`. Hosting yang melarangnya memerlukan langkah manual.
16. **Operator tidak dapat mengatur ulang sandinya sendiri** lewat menu akun; harus lewat "Ganti sandi" dengan sandi lama. Akun yang diatur ulang Operator lain wajib ganti sandi saat masuk.

## Service worker dan Web Push

- Service worker hanya menyimpan berkas `/assets/` dan halaman offline; halaman Lacak, Operator, dan Pimpinan tidak pernah di-cache (diuji). Strateginya jaringan-dahulu, sehingga berkas lama tidak menimpa yang baru. Perubahan berkas statis perlu menaikkan `VERSI` di `sw.js`.
- Notifikasi hanya berbunyi "ada pembaruan"; tidak ada nama, status, atau isi aspirasi di layar kunci, dan tidak ada enkripsi muatan yang ditulis sendiri.
- **Perlindungan SSRF:** alamat langganan dari peramban hanya diterima bila HTTPS, port 443, tanpa kredensial, dan milik `googleapis.com`, `push.services.mozilla.com`, `push.apple.com`, atau `notify.windows.com`. Pengirim tidak mengikuti pengalihan (diuji dengan 8 alamat tiruan).
- Kunci VAPID disimpan di `storage/vapid.json` (izin 0600, di luar webroot, tidak ikut repositori). Bila hilang, kunci baru dibuat dan semua perangkat harus mengaktifkan ulang.
- Pendaftaran memerlukan sesi Lacak (resi + PIN) dan token CSRF, dibatasi 20 per jam per tiket dan 3 perangkat per tiket. Langganan yang dijawab 404 atau 410 dihapus otomatis.
- Pengiriman terjadi saat Operator menyimpan (batas 4 detik per perangkat). Kegagalan push tidak membatalkan perubahan status.
- Belum teruji: pengiriman nyata ke FCM, Mozilla, dan Apple (pengiriman diuji dengan penyadap), perangkat iOS, dan hosting HTTPS sungguhan.

## Praktik pengoperasian

- Hapus `public/install/` setelah pemasangan. Jangan commit `config/config.php`.
- Gunakan HTTPS. Putar kata sandi akun petugas secara berkala dan nonaktifkan akun yang tidak dipakai.
- Cadangkan basis data, `storage/uploads/`, dan `config/config.php`.
- Perbarui PHP secara berkala.

## Melaporkan kerentanan

Kirim rincian (langkah, dampak, versi) secara pribadi kepada pengelola situs melalui kontak tim yang tercantum di halaman Tentang (diisi di Pengaturan). Jangan mengungkapkannya ke publik sebelum diperbaiki, dan jangan mengakses data warga.

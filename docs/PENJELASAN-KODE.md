# Penjelasan kode

Untuk pembaca yang baru mengenal PHP. Kode memakai PHP murni tanpa framework: satu halaman adalah satu berkas di `public/`, dan logika bersama ada di `includes/`.

## Pola dasar halaman

Halaman yang menerima formulir memakai pola **PRG** (Post → Redirect → Get): `periksa_csrf()` → proses → `flash('pesan')` → `alihkan('halaman')`. Menekan "muat ulang" tidak mengirim ulang formulir.

Halaman petugas diawali `$petugas = wajib_masuk('operator'); batasi_metode();`.

## Berkas `includes/`

| Berkas | Isi |
|---|---|
| `bootstrap.php` | Memuat konfigurasi dan berkas lain; helper `e()` (escape HTML), `url()`, `asset()`, `alihkan()`, `terpasang()`, `form_aksi()`. Mengalihkan ke pemasang bila belum terpasang |
| `keamanan.php` | Sesi, token CSRF, header keamanan, `ip_klien()`, pembatas laju (`laju_*`) |
| `db.php` | Koneksi PDO tunggal `db()` |
| `pengaturan.php` | `situs('kunci')` membaca tabel `pengaturan`; `simpan_pengaturan()` dengan validasi; `riwayat_blok()` menampilkan beberapa riwayat terbaru dan melipat sisanya |
| `wilayah.php` | Dapil, kecamatan, Komisi, kategori. Dapil dan Komisi **dicari di server**, tidak dipercaya dari klien |
| `pengguna.php` | Login petugas, `wajib_masuk()`, ganti sandi, kelola akun |
| `tiket.php` | `tiket_buat()` (resi, PIN, simpan, log), `tiket_dari_resi()`, `tiket_linimasa()`, `tiket_ubah_status()`, `tiket_moderasi()` |
| `pesan.php` | Pesan warga dan Sekretariat |
| `lampiran.php` | Validasi dan penyimpanan gambar, penyajian aman |
| `wakil.php` | Data wakil, reses, foto |
| `rantai.php` | Log berantai hash, `rantai_tambah()`, `rantai_tambah_status()`, `rantai_periksa_tiket()`, `rantai_cocokkan_tampilan()`, `rantai_periksa_semua()`, segel harian |
| `laporan.php` | Statistik, radar Dapil (`peringatan_dini`), median, diagram batang SVG |
| `fitur.php` | `pii_deteksi`, `dukungan_tambah`, `penilaian_simpan`, `catatan_tambah`, `balasan_simpan`, `tiket_gabung`, `tiket_menunggak`, `peta_panas_kecamatan` |
| `dataterbuka.php` | Set data terbuka dan metadatanya |
| `perangkat.php` | Ingat tiket di perangkat (token acak, hanya hash yang disimpan) |
| `push.php` | Notifikasi Web Push dengan daftar penyedia yang diizinkan |
| `qr.php` | `qr_svg($teks)`: pembuat QR (mode byte, koreksi M, versi 1 sampai 6) tanpa pustaka |
| `pdf.php` | Penulis PDF sederhana (teks, garis, tabel, QR vektor) untuk laporan bukti |
| `demo.php` | Mengisi data demo lewat fungsi aplikasi yang asli (jam diatur dengan `waktu_sekarang()`) |
| `icons.php`, `layout/` | Ikon SVG dan kerangka tampilan |

## Alur utama

**Kirim aspirasi** (`kirim.php`): cek laju → CSRF → validasi isian → `tiket_buat()` membuka transaksi, membuat resi dan PIN, menyimpan lampiran, dan menambah langkah pertama rantai → resi dan PIN dititipkan ke sesi sekali pakai → `kirim-berhasil.php` menampilkannya lalu menghapusnya.

**Lacak** (`lacak.php`): resi + PIN diperiksa dengan `password_verify` dan pembatas laju. Jawaban galat sama untuk resi salah dan PIN salah.

**Rantai:** tiap perubahan penting memanggil `rantai_tambah()` di dalam transaksi dengan `FOR UPDATE` agar urutan tidak berebut. Hash dihitung `SHA-256(sebelumnya|aksi|pelaku|waktu|ringkasan|status|SHA-256(catatan)|konten_digest)` dan `verifikasi.js` memakai rumus yang sama. `konten_digest` (HMAC isi, hanya di langkah pertama) dibuat oleh `rantai_digest_konten()` dan dicocokkan di `rantai_cocokkan_data()`. Langkah yang mengubah status ditulis lewat `rantai_tambah_status()` (log dan `riwayat_status` sekaligus, dengan waktu yang sama). `rantai_periksa_tiket()` menggabungkan hash berantai, `rantai_cocokkan_tampilan()`, dan `segel_periksa_tiket()`. Linimasa di Lacak dan Detail disusun dari log; catatan baru tampil bila semuanya lolos.

**Operator** memakai tombol `data-aksi`; `aksi.js` menampilkan konfirmasi lalu mengirim POST lewat satu formulir tersembunyi `#form-aksi`. **Server tetap memvalidasi semuanya.**

## JavaScript (`public/assets/js/`)

Tanpa pustaka luar. Setiap berkas dimuat hanya oleh halaman yang membutuhkannya lewat `$page['js']`.

| Berkas | Fungsi |
|---|---|
| `awal.js` | Menandai `<html class="js">` dan memasang tema tersimpan sebelum halaman digambar agar tidak berkedip |
| `app.js` | Tema, kontras tinggi, teks besar, tombol salin dan cetak, menu turun dan lembar "Lainnya" |
| `verifikasi.js` | Menghitung ulang rantai di peramban dan fitur "Uji sendiri" |
| `tabel.js`, `cari.js` | Pencarian pintar (singkatan, salah ketik, tanpa aksen), filter, urut, paginasi, aksi massal, unduh CSV, dan cetak di tabel |
| `aksi.js` | Konfirmasi dan pengiriman aksi petugas |
| `kirim.js`, `kirim-bantu.js`, `lampiran.js` | Formulir Kirim: pilihan terisi dari alamat, draf tersimpan, peringatan data pribadi dan saran kategori, pratinjau dan hapus gambar |
| `lacak.js`, `push.js`, `pwa.js` | Gulir percakapan ke pesan terbaru, tombol notifikasi, pemasangan PWA dan banner offline |
| `index.js`, `wilayah.js`, `wakil.js`, `cek-dulu.js`, `glosarium.js`, `balasan.js`, `petugas-menu.js` | Beranda, pemilih wilayah, kartu wakil, pemandu Cek Dulu, glosarium, balasan siap pakai, menu petugas |

## Menambah halaman

1. Buat berkas di `public/`, mulai dengan `require __DIR__ . '/../includes/bootstrap.php';`.
2. Bila perlu masuk, panggil `wajib_masuk()`; bila menerima POST, panggil `periksa_csrf()`.
3. Keluarkan data dengan `e()`.
4. Catat di [PETA-HALAMAN.md](PETA-HALAMAN.md) dan jalankan `sh tools/uji-semua.sh`.

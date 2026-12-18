# Uji unggahan gambar

Pengujian otomatis ada di `tools/uji-http.php` (bagian "Kirim tiket dan unggahan"). Berkas ini mencatat apa yang diuji, hasil yang diharapkan, dan cara mengulangnya secara manual di server sungguhan.

Berkas uji dibuat oleh skrip dan tidak disimpan di repositori, supaya pemindai antivirus tidak memberi peringatan. Buat sendiri dengan perintah di kolom "Cara membuat".

| # | Kasus | Cara membuat | Diharapkan | Hasil uji otomatis (SQLite) |
|---|-------|--------------|------------|-----------------------------|
| 1 | JPEG biasa 64x64 | GD `imagejpeg` | Diterima; disimpan ulang | lulus |
| 2 | JPEG dengan EXIF berlokasi | sisipkan segmen APP1 `Exif` berisi `GPSLatitude` | Diterima; berkas tersimpan **tanpa** `Exif`, `GPS`, `Make` | lulus |
| 3 | Poliglot: JPEG valid + `<?php echo "PWNED"; ?>` di ekor | tambahkan teks PHP setelah byte EOI | Diterima sebagai gambar murni; `<?php` **tidak ada** di berkas tersimpan | lulus |
| 4 | `x.php.jpg` berisi kode PHP | tulis `<?php system('id'); ?>` | Ditolak (isi bukan gambar) | lulus |
| 5 | SVG berisi `<script>` | berkas `.svg` | Ditolak | lulus |
| 6 | GIF | GIF 1x1 | Ditolak (hanya JPEG, PNG, WebP) | lulus |
| 7 | Teks bernama `.png` | "bukan gambar" | Ditolak | lulus |
| 8 | Lebar 4100 px | `imagecreatetruecolor(4100, 10)` | **Diterima dan diperkecil otomatis** (sisi terpanjang maks. 2000 px; foto wakil 900 px) | lulus |
| 9 | Lebih dari 10 MB | JPEG + 11 MB byte nol | Ditolak (batas masukan 10 MB; di bawahnya dikompres otomatis ke sekitar 1,5 MB) | lulus |
| 10 | 4 gambar sekaligus | 4 kolom `lampiran[]` | Ditolak (maks. 3) | lulus |
| 11 | Nama asli berbahaya `"><script>.jpg` | ubah nama berkas | Nama disanitasi (`lampiran_nama_aman` menghasilkan `script.jpg`; `../../etc/passwd` menjadi `passwd`); nama simpan 40 heksadesimal acak | lulus (fungsi dipanggil langsung, bukan lewat HTTP) |
| 12 | Foto wakil besar atau bukan gambar | halaman Operator → Wakil | Foto besar diperkecil ke 900 px dan dikompres (sekitar 400 KB); bukan gambar ditolak | uji manual (jalur kode sama dengan tiket) |
| 13 | Decompression bomb (PNG kecil berdimensi sangat besar) | PNG 30000x30000 sangat terkompresi | Ditolak sebelum didekode (batas dimensi dan estimasi memori) | lulus untuk 30000x30000 (ditolak dari header). Estimasi memori untuk gambar mendekati 4000x4000 **belum diuji** pada memori terbatas |

Setelah unggahan sah, periksa manual di server:

```sh
ls -l storage/uploads/                    # nama 40 heksadesimal, tanpa nama asli
exiftool storage/uploads/<nama>           # tidak ada GPS, Make, Model
curl -I https://situs/lampiran.php?id=1   # tanpa sesi: 404
```

Nama berkas hasil selalu diacak (40 heksadesimal). Gambar di atas batas ukuran diperkecil dan dikompres otomatis di peramban (canvas) lalu diperiksa ulang di server; gambar di atas 60 megapiksel ditolak.

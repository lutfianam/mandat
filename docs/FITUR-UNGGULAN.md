# Fitur unggulan

Halaman ini menjelaskan hal yang membedakan MANDAT dari formulir aspirasi biasa: **warga dapat memeriksa sendiri bahwa riwayat aspirasinya tidak diubah diam-diam.** Semua fitur dapat dicoba di <https://mandat.webkarsa.id/> dengan data simulasi.

| # | Fitur | Coba di |
|---|---|---|
| 1 | [Kirim tanpa akun, resi + PIN](#1-kirim-tanpa-akun-resi--pin) | `/kirim.php` |
| 2 | [Lacak dan Kartu Resi](#2-lacak-dan-kartu-resi) | `/lacak.php` |
| 3 | [Simpan tiket di perangkat](#3-simpan-tiket-di-perangkat) | `/kirim.php`, `/lacak.php` |
| 4 | [Log berantai hash](#4-log-berantai-hash) | `/verifikasi.php` |
| 5 | [Segel harian](#5-segel-harian) | `/anchors.php`, `/verifikasi.php` |
| 6 | [Verifikasi Mandiri dan "Uji sendiri"](#6-verifikasi-mandiri-dan-uji-sendiri) | `/verifikasi.php` |
| 7 | [Bila ada yang tidak cocok](#7-bila-ada-yang-tidak-cocok) | `/verifikasi.php`, `/lacak.php`, `/aspirasi-detail.php` |
| 8 | [Transparansi, Radar Dapil, Data Terbuka](#8-transparansi-radar-dapil-dan-data-terbuka) | `/transparansi.php`, `/` |

---

## 1. Kirim tanpa akun, resi + PIN

Warga tidak perlu mendaftar. Aspirasi boleh anonim (nama dan kontak tidak disimpan). Setelah terkirim, warga mendapat **nomor resi** dan **PIN** yang hanya tampil sekali. PIN disimpan sebagai hash, sehingga petugas pun tidak bisa membacanya.

<img src="gambar/kirim-berhasil.png" alt="Halaman aspirasi terkirim dengan resi dan PIN" width="720">

## 2. Lacak dan Kartu Resi

Resi + PIN membuka halaman Lacak: linimasa tahap, percakapan dengan Sekretariat, status SLA, dan **Kartu Resi** berisi QR, kode segel, serta laporan bukti PDF. QR hanya memuat alamat Lacak dan resi, tanpa PIN.

<img src="gambar/lacak-utuh.png" alt="Halaman Lacak dengan linimasa dan Kartu Resi" width="720">

## 3. Simpan tiket di perangkat

Warga dapat mencentang **"Ingat tiket ini di perangkat ini"** saat mengirim. Tiket lalu terbuka di Lacak tanpa mengetik PIN selama 90 hari. Yang disimpan di peramban hanya kode acak (bukan PIN), dan dapat dicabut kapan saja lewat tombol "Lupakan tiket ini di perangkat ini" di Lacak. Pilihannya mati secara bawaan dan diberi peringatan untuk komputer bersama.

<img src="gambar/kirim-ingat.png" alt="Pilihan ingat tiket di perangkat pada formulir Kirim" width="480">

<img src="gambar/lacak-diingat.png" alt="Lacak membuka tiket yang diingat tanpa PIN" width="720">

## 4. Log berantai hash

Setiap langkah tiket (dibuat, status diubah, lampiran, moderasi) ditulis sebagai satu mata rantai. Hash langkah berikutnya memuat hash sebelumnya, sehingga mengubah satu catatan lama merusak semua hash sesudahnya.

```
hash = SHA-256( hash_sebelumnya | aksi | pelaku | waktu | ringkasan | status | SHA-256(catatan) | konten_digest )
```

`konten_digest` adalah HMAC berkunci atas resi, judul, dan isi aspirasi, sehingga isi aspirasi ikut terjaga tanpa perlu dikirim ke halaman publik.

<img src="gambar/rantai-utuh.png" alt="Verifikasi: rantai utuh, semua langkah cocok dan tersegel" width="720">

## 5. Segel harian

Sekali sehari, server menutup semua rantai hari itu dengan tanda HMAC (`CHAIN_KEY`) dan menerbitkannya di `anchors.php`. Karena berkunci, segel tidak dapat dipalsukan oleh pihak yang hanya memegang salinan basis data. Hari berjalan memang belum tersegel, dan ditampilkan jujur sebagai "belum tersegel".

## 6. Verifikasi Mandiri dan "Uji sendiri"

Halaman `/verifikasi.php` dapat dipakai siapa saja tanpa login. Hash **dihitung ulang di peramban pengunjung** (`verifikasi.js`), bukan dipercaya dari server. Server menambah dua pemeriksaan yang tidak bisa dilakukan peramban: apakah riwayat yang tampil sama dengan log, dan apakah hari yang sudah tersegel masih cocok.

Tombol **"Uji sendiri"** membiarkan juri mengubah satu catatan secara simulasi (tidak menyentuh data), lalu melihat rantai terputus tepat di langkah itu dan semua langkah sesudahnya.

<img src="gambar/rantai-uji-sendiri.png" alt="Uji sendiri: rantai terputus di langkah 4" width="720">

## 7. Bila ada yang tidak cocok

MANDAT tidak berpura-pura semuanya selalu utuh. Bila data diubah langsung di basis data, sistem menandainya dan menahan isi yang dipertanyakan. Tiga skenario berikut diperagakan pada salinan lokal dengan data diubah langsung di basis data (bukan lewat aplikasi), karena situs demo sengaja dijaga utuh.

### 7a. Judul atau isi aspirasi diubah

Isi aspirasi ditambah kalimat palsu langsung di tabel `tiket`. Digest berkunci di langkah pertama tidak lagi cocok. Verifikasi menandai "Riwayat tidak cocok dengan segel", dan di halaman publik isi aspirasi **ditahan** sampai Sekretariat memeriksanya.

<table>
<tr>
<td width="50%"><img src="gambar/segel-isi-tidak-cocok.png" alt="Verifikasi: judul atau isi tidak cocok dengan segelnya"><br><sub>Verifikasi: "Judul atau isi aspirasi yang tersimpan tidak cocok dengan segelnya"</sub></td>
<td width="50%"><img src="gambar/aspirasi-isi-ditahan.png" alt="Detail aspirasi publik dengan isi ditahan sementara"><br><sub>Halaman publik: isi ditahan, tanggapan resmi ikut ditahan</sub></td>
</tr>
</table>

Pelapor yang membuka Lacak melihat peringatan merah yang sama, lengkap dengan arahan untuk menghubungi Sekretariat dengan menyebut nomor resi. Aspirasinya tetap tercatat dan diproses.

<img src="gambar/lacak-tidak-cocok.png" alt="Lacak menampilkan peringatan riwayat tidak cocok" width="720">

### 7b. Status tiket diubah tanpa jejak di log

Status tiket di tabel `tiket` diubah langsung menjadi berbeda dari langkah terakhir di log. Rantai hash sendiri masih utuh (tidak ada catatan log yang disentuh), tetapi pemeriksaan server menangkap bahwa **yang tampil di aplikasi tidak sama dengan log**.

<img src="gambar/segel-riwayat-tidak-cocok.png" alt="Verifikasi: riwayat yang tampil tidak sama dengan log yang tersegel" width="720">

### 7c. Log dipotong atau diubah pada hari yang sudah tersegel

Langkah terakhir sebuah tiket dihapus dari `log_rantai`. Rantai di peramban tetap cocok untuk langkah yang tersisa, tetapi **segel harian** mengetahui jumlah langkah yang dulu tersegel dan menandai hari itu "tidak cocok dengan segel harian".

<img src="gambar/segel-tidak-cocok.png" alt="Verifikasi: langkah tidak cocok dengan segel harian" width="720">

### Pembuktian otomatis

Ketiga skenario ini, ditambah pemalsuan konsisten dan batas-batasnya, diuji otomatis di `tools/uji-rantai.php` (114 pemeriksaan) dan `tools/uji-http.php`. Jalankan `sh tools/uji-semua.sh`.

### Batas yang diakui

Ini **deteksi, bukan pencegahan**. Pemegang `CHAIN_KEY` tetap dapat membuat segel yang sah, dan hari berjalan belum tersegel. Pemeriksaan juga tidak membuktikan bahwa isi aspirasi benar. Rinciannya ada di [KEAMANAN.md](KEAMANAN.md).

## 8. Transparansi, Radar Dapil, dan Data Terbuka

<table>
<tr>
<td width="50%"><img src="gambar/beranda.png" alt="Beranda dengan Radar Dapil"><br><sub><b>Radar Dapil</b>: peringatan dini bila aspirasi sejenis menumpuk di satu Dapil</sub></td>
<td width="50%"><img src="gambar/transparansi.png" alt="Dinding Transparansi"><br><sub><b>Dinding Transparansi</b>: agregat dan aspirasi publik tanpa identitas pelapor</sub></td>
</tr>
<tr>
<td width="50%"><img src="gambar/dasbor-pimpinan.png" alt="Dasbor Pimpinan"><br><sub><b>Dasbor Pimpinan</b> (hanya baca): audit rantai, SLA, isu paling didukung</sub></td>
<td width="50%"><img src="gambar/beranda-hp.png" alt="Tampilan ponsel" width="240"><br><sub><b>Ponsel dan PWA</b>: tab bawah, dapat dipasang</sub></td>
</tr>
</table>

Data Terbuka menyediakan agregat anonim dalam CSV, JSON, JSON Schema, CSVW, Data Package, dan katalog DCAT dengan lisensi CC BY 4.0.

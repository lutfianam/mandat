# Peta halaman

Daftar halaman dan berkas penyaji. Semua berada di `public/`.

## Halaman warga

| Berkas | Halaman | Keterangan |
|---|---|---|
| `index.php` | Beranda | Tombol kirim dan lacak, angka 30 hari terakhir (tersembunyi bila belum ada tiket), tiga langkah, Radar Dapil, Kartu Wakil. Skema radar bukan peta resmi |
| `kirim.php` | Kirim Aspirasi | Formulir tiga langkah (cerita, lokasi dan topik, foto dan identitas). Anonim tercentang bawaan; nama dan kontak muncul bila dicabut. Izin tampil, persetujuan privasi, dan opsi "ingat tiket di perangkat ini" |
| `kirim-berhasil.php` | Aspirasi Terkirim | Resi dan PIN tampil sekali, lampiran, langkah berikutnya |
| `lacak.php` | Lacak + Kartu Resi | Resi + PIN diperiksa server. Linimasa disusun dari `log_rantai`; catatan tampil bila riwayat, `tiket.status`, dan segel harian lolos. Pesan dengan Sekretariat, QR, unduh PDF |
| `laporan.php` | Laporan Bukti Aspirasi | Lembar A4 dengan QR; `?format=pdf` mengunduh PDF (`includes/pdf.php`) |
| `transparansi.php` | Dinding Transparansi | Agregat per Dapil dan Komisi, tiket tertunda, segel harian, aspirasi publik terbaru |
| `aspirasi.php` | Daftar aspirasi publik | Dengan pencarian dan filter |
| `aspirasi-detail.php` | Detail aspirasi publik | Tanpa identitas dan foto; judul dan isi ditahan bila tidak cocok dengan segel |
| `verifikasi.php` | Verifikasi Mandiri | Tanpa login. Rantai dihitung ulang di peramban; kolom Status dan Segel harian diperiksa di server |
| `kenali-wakilmu.php` | Kenali Wakilmu | Penjelasan peran DPRD dan glosarium istilah dengan pencarian (`#glosarium`) |
| `daftar-wakil.php` | Wakil per Dapil | Pintu ke profil wakil |
| `profil-wakil.php` | Profil Wakil | Baca saja; tanpa `?id` menampilkan direktori semua wakil per Dapil |
| `cek-dulu.php` | Cek Dulu | Pohon keputusan tiga pertanyaan; berjalan di peramban |
| `cara-kerja.php` | Cara Kerja | Masalah, dampak, lima langkah, dan batasan |
| `tentang.php` | Tentang & Batasan | Klaim yang jujur dan batas sistem |
| `bantuan.php` | Bantuan | Pertanyaan umum (PIN hilang, jenis gambar yang boleh) |
| `privasi.php`, `syarat.php` | Kebijakan Privasi, Ketentuan | Perlu ditinjau pihak berwenang |
| `data-terbuka.php` | Data Terbuka | Median per Komisi, kepuasan, peta panas kecamatan, agregat |
| `lainnya.php` | Daftar tautan "Lainnya" | Cadangan tanpa JS untuk tab "Lainnya" di ponsel |
| `403.php`, `404.php`, `500.php` | Halaman galat | `500.php` statis, tanpa bootstrap |

## Masuk petugas

| Berkas | Fungsi |
|---|---|
| `login.php` | Masuk petugas, dibatasi laju. Pada mode demo menampilkan akun juri |
| `keluar.php` | Menghapus sesi lalu ke `login.php` (tanpa tampilan) |
| `dasbor.php` | Mengalihkan ke meja sesuai peran, atau ke login |
| `ganti-sandi.php` | Ganti sandi; satu-satunya POST yang diizinkan untuk Pimpinan |

## Operator (`operator/`)

| Berkas | Fungsi |
|---|---|
| `index.php` | Meja Operator: filter, ubah status (membuat baris log), moderasi etalase |
| `tiket.php` | Detail tiket: isi, lampiran, balas pelapor, ubah status, minta informasi tambahan (SLA dijeda), status keutuhan riwayat dan segel |
| `wakil.php` | Kelola data wakil dengan riwayat perubahan |
| `dapil.php` | Dapil dan kecamatan; data dipakai Radar, Kirim, dan Cek Dulu |
| `komisi.php` | Komisi dan kategori; kategori menentukan Komisi penerima |
| `pengaturan.php` | Identitas dan kontak situs, SLA, notifikasi, tampilan akun juri |
| `akun.php` | Akun petugas: tambah, ganti sandi, nonaktifkan |
| `balasan.php` | Balasan siap pakai |

## Pimpinan (`pimpinan/`, hanya baca)

| Berkas | Fungsi |
|---|---|
| `index.php` | Dasbor: audit rantai, kecocokan riwayat dengan log, radar Dapil, tiket menunggak, isu didukung, kepuasan |
| `log.php` | Log rantai |
| `laporan-bulanan.php` | Laporan bulanan, cetak A4 |

## Penyaji data dan berkas (bukan halaman)

| Berkas | Fungsi |
|---|---|
| `lampiran.php` | Menyajikan lampiran; hanya petugas atau pemilik tiket, tidak pernah publik |
| `foto.php` | Menyajikan foto wakil lewat satu pintu |
| `anchors.php` | Daftar segel harian publik |
| `verifikasi-data.php` | JSON rantai per resi untuk Verifikasi, dibatasi laju. Tanpa PIN, isi aspirasi, isi catatan, atau kunci |
| `data-terbuka-unduh.php` | `?set=agregat\|respon-komisi\|kecamatan&format=csv\|json\|schema\|csvw`, CORS terbuka |
| `data-terbuka-katalog.php` | Katalog DCAT JSON-LD; `?jenis=paket` menghasilkan Data Package |
| `push-langgan.php` | Daftar dan batal notifikasi (POST, JSON); butuh sesi Lacak dan CSRF |
| `manifest.php`, `sw.js`, `offline.html` | PWA |
| `router.php` | Router server bawaan PHP, hanya untuk pengembangan lokal |
| `install/index.php` | Pemasang. Hapus setelah dipakai |

## Variabel `$page`

Setiap halaman mengisi `$page` sebelum memuat `includes/layout/head.php`.

| Kunci | Isi |
|---|---|
| `title` | Judul tab: "{title} · MANDAT" |
| `nav` | Kunci menu aktif: `beranda`, `kirim`, `lacak`, `transparansi`, `kenali`, `bantuan`, `op-tiket`, `op-wakil`, `op-dapil`, `op-komisi`, `op-atur`, `op-akun`, `pm-laporan`, `pm-dasbor`, `pm-log`, atau `''` |
| `css` | CSS tambahan relatif ke `assets/css`, tanpa `.css` (mis. `components/tabel`, `pages/lacak`) |
| `js` | JS tambahan relatif ke `assets/js`, tanpa `.js` (mis. `lampiran`, `lacak`) |
| `body` | Kelas tambahan pada `<body>` |
| `bare` | `true` = tanpa header, footer, dan tab bawah (laporan cetak, pemasang) |

## Komponen tampilan (`includes/layout/`)

| Berkas | Fungsi |
|---|---|
| `head.php`, `foot.php` | Pembuka dan penutup halaman |
| `header.php` | Logo, lima menu utama, menu turun "Lainnya" dan "Tampilan" |
| `lainnya.php` | Tautan berkelompok, dipakai header, lembar ponsel, dan `lainnya.php` |
| `tabbar.php` | Tab bawah di ponsel |
| `petugas-operator.php`, `petugas-pimpinan.php` | Menu petugas |
| `footer.php` | Kaki situs |

Tautan keluar ke JDIH DPRD memakai pengaturan `jdih_url` (harus https). Bila kosong, semua tautan JDIH disembunyikan.

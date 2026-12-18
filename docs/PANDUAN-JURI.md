# Panduan juri

Panduan singkat agar penilaian cukup dengan 5 sampai 10 menit. Situs demo: <https://mandat.webkarsa.id/>. Penjelasan fitur dan tampilan saat data tidak cocok ada di [FITUR-UNGGULAN.md](FITUR-UNGGULAN.md).

## Akses

| | |
|---|---|
| Operator | pengguna `juri-operator` · kata sandi `@mandatrakyat` |
| Pimpinan/BK (hanya baca) | pengguna `juri-pimpinan` · kata sandi `@rakyatkecil` |
| Resi + PIN warga contoh | tampil di halaman **Lacak** |

Akun dan contoh resi/PIN juga tampil di halaman **Masuk** selama mode demo aktif. Semua data adalah simulasi; tidak ada data warga nyata.

## Urutan demo yang disarankan

1. **Beranda**: pilih kecamatan pada "Siapa wakil saya?"; Dapil dan wakil berganti. Radar menampilkan peringatan dini bila aspirasi sejenis menumpuk di satu Dapil.
2. **Cek Dulu**: jawab 3 pertanyaan; hasilnya mengisi formulir Kirim.
3. **Kirim aspirasi**: isi, lampirkan 1 sampai 2 gambar, kirim. Catat **resi dan PIN**. Ketik nomor telepon di isi aspirasi untuk melihat peringatan data pribadi, atau kata "irigasi" untuk melihat saran kategori.
4. **Lacak**: masukkan resi dan PIN; lihat linimasa, Kartu Resi (QR), dan kirim pesan dengan gambar. Tiket yang selesai menampilkan penilaian 1 sampai 5.
5. **Masuk sebagai Operator**: buka tiket, balas pelapor, ubah status (tercatat ke log), tayangkan atau tahan di Dinding Transparansi, minta informasi tambahan (SLA dijeda), gabung duplikat.
6. **Dinding Transparansi dan Daftar Aspirasi**: cari dan filter; buka satu aspirasi (tanpa identitas pelapor); coba tombol "Saya juga mengalami ini".
7. **Verifikasi Mandiri**: masukkan resi contoh. Rantai utuh. Lalu "Uji sendiri": ubah catatan satu langkah dan lihat rantai terputus di langkah itu.
8. **Masuk sebagai Pimpinan/BK**: Dasbor, Log rantai (jalankan audit), dan Laporan bulanan (cetak atau simpan PDF).
9. **Data Terbuka**: dari Dinding Transparansi, termasuk unduhan CSV dan JSON.

## Data simulasi

- 6 Dapil (kursi 9, 9, 6, 7, 6, 8) dengan 20 kecamatan; pembagian hanya contoh, bukan keputusan KPU.
- 4 Komisi: A Pemerintahan dan hukum, B Perekonomian dan pembangunan, C Keuangan dan anggaran, D Kesejahteraan rakyat.
- 46 wakil fiktif (45 aktif dan 1 nonaktif yang "digantikan"); foto memakai gambar pengganti.
- 26 tiket contoh yang tersebar sekitar 26 hari, lengkap dengan pesan, moderasi, dan perubahan status. Log dibuat lewat fungsi aplikasi yang asli, jadi rantainya sah.

## Yang layak dicoba

- Tampilan ponsel: tab bawah, tabel menjadi kartu, pilihan "Urutkan".
- Menu **Tampilan** di kanan atas: tema gelap, kontras tinggi, teks besar.
- Pencarian pintar di tabel: ketik singkatan ("jln") atau salah ketik ("berlubng").
- **Ingat tiket di perangkat ini** (kotak centang di Kirim, bawaan mati): peramban menyimpan kode acak, bukan PIN.
- Laporan bukti PDF dengan QR yang dapat dipindai ke halaman verifikasi.

## Batasan yang kami akui

- Purwarupa; belum ada kerja sama resmi dengan lembaga mana pun.
- Pemeriksaan rantai mendeteksi perubahan riwayat setelah dicatat, bukan mencegahnya, dan tidak membuktikan bahwa isi aspirasi benar.
- Pengujian otomatis memakai SQLite; jalur MySQL/MariaDB belum teruji (lihat [KEAMANAN.md](KEAMANAN.md)).
- PIN tidak dapat dipulihkan karena hanya hash-nya yang disimpan. Aspirasi tetap diproses meski PIN hilang.
- Kata sandi juri tampil di halaman Masuk hanya karena mode demo. Jangan dipakai di situs sungguhan; mematikannya: Operator → Pengaturan → "Tampilkan akun uji juri".

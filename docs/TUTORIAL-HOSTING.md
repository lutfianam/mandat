# Memasang MANDAT di hosting

Untuk pemula. Baca bagian 1 dulu: itu yang paling sering membuat orang tersesat.

> **Catatan jujur:** MANDAT diuji otomatis dengan SQLite. Pemasangan di MySQL/MariaDB, Apache, dan hosting sungguhan belum diuji otomatis. Jalankan [daftar periksa (bagian 9)](#9-daftar-periksa-setelah-memasang) setelah memasang, dan jangan menunggu hari terakhir.

## 1. Memahami folder `public/`

Proyek dibagi menjadi dua kelompok:

```
mandat/
├── public/        <- HANYA folder ini yang boleh bisa dibuka lewat alamat web
│   ├── index.php, kirim.php, lacak.php, ...
│   ├── assets/    (CSS, JS, gambar)
│   └── install/   (pemasang, dihapus setelah selesai)
├── includes/      <- kode PHP bersama (JANGAN bisa dibuka dari web)
├── config/        <- config.php dibuat pemasang (berisi kunci rahasia)
├── storage/       <- sesi, unggahan, log (JANGAN bisa dibuka dari web)
├── database/      <- skema SQL
└── tools/         <- skrip pengujian
```

**Aturannya:** *document root* (folder yang dilayani server web) harus menunjuk ke `public/`, **bukan** ke `mandat/`. Dengan begitu pengunjung tidak dapat membuka `config/config.php` atau `storage/` lewat peramban.

Bila seluruh proyek tidak sengaja ditaruh di folder web, `.htaccess` di folder induk menolak semua akses (`Require all denied`) sebagai pengaman kedua, sehingga Anda melihat galat 403. Itu tidak berbahaya; hanya salah letak.

## 2. Yang dibutuhkan

| Kebutuhan | Keterangan |
|---|---|
| PHP 8.1 atau lebih baru | Cek di panel hosting (menu "Select PHP Version" atau sejenis) |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd` (aktifkan di panel bila belum) |
| MySQL atau MariaDB | Satu basis data kosong dan satu pengguna dengan semua hak atas basis data itu |
| HTTPS | Sangat disarankan (cookie `Secure`, HSTS). Hosting biasanya menyediakan Let's Encrypt gratis |
| Akses | File Manager atau FTP, dan panel basis data (phpMyAdmin) |

Pemasang memeriksa semua ini dan memberi tanda centang atau silang.

## 3. Hosting bersama (cPanel / DirectAdmin)

Contoh: domain `aspirasi.contoh.id`.

### 3.1 Buat basis data

1. Di cPanel buka **MySQL Databases**.
2. Buat basis data, misalnya `akunanda_mandat`.
3. Buat pengguna, misalnya `akunanda_mandat`, dengan kata sandi kuat, lalu **catat**.
4. Tambahkan pengguna ke basis data dengan **ALL PRIVILEGES**.
5. Catat juga *host* (biasanya `localhost`).

### 3.2 Unggah berkas

1. Kompres proyek menjadi `.zip` di komputer.
2. Di **File Manager**, buka folder **di atas** `public_html` (biasanya folder utama akun, misalnya `/home/akunanda/`). **Jangan** unggah ke dalam `public_html`.
3. Unggah zip, lalu **Extract**. Hasilnya `/home/akunanda/mandat/`.

### 3.3 Arahkan domain ke `public/`

Pilih **salah satu** cara. Cara A paling aman dan paling disarankan.

**Cara A, ubah document root domain** (bila panel mengizinkan): cPanel → **Domains** → klik domain → ubah *Document Root* menjadi `mandat/public`. Alternatif: buat subdomain lewat **Create A New Domain** dan isi *Document Root* dengan `mandat/public`.

**Cara B, domain utama yang document root-nya terkunci.** cPanel tidak menyediakan tombol edit untuk *Main Domain*; document root-nya tetap `public_html`. Solusinya: jadikan isi `public/` sebagai isi `public_html`, dan taruh folder kode **sejajar** dengan `public_html`. Kode memakai `__DIR__ . '/../includes'`, jadi susunan ini berfungsi (diuji oleh `tools/uji-susunan.php`).

1. Di File Manager, aktifkan **Settings → Show Hidden Files** agar `.htaccess` dan `.user.ini` ikut terlihat dan ikut dipindah.
2. Di dalam `public_html` **jangan hapus** `.well-known` dan `cgi-bin` (dipakai AutoSSL). Hapus atau ubah nama berkas bawaan seperti `index.html`, `default.html`, atau `coming-soon`.
3. Buka folder hasil ekstrak (`/home/akunanda/mandat/`). Pilih folder `includes`, `config`, `storage`, `database`, `tools`, `docs`, lalu **Move** ke `/home/akunanda/` (sejajar dengan `public_html`).
4. Buka `mandat/public/`, **Select All** (termasuk berkas tersembunyi), lalu **Move** ke `/home/akunanda/public_html/`.
5. Struktur akhir:
   ```
   /home/akunanda/
   ├── includes/  config/  storage/  database/  tools/  docs/
   └── public_html/
       ├── index.php  kirim.php  lacak.php ...  assets/  install/
       ├── .htaccess  .user.ini
       └── .well-known/  cgi-bin/   (bawaan cPanel, jangan dihapus)
   ```
6. `.htaccess` di akar proyek (di luar `public/`) tidak dipakai pada susunan ini dan tidak perlu dipindah.
7. Pada susunan ini, folder yang dihapus di langkah 3.6 adalah `public_html/install/`.

### 3.4 Izin folder

Folder berikut harus dapat ditulis oleh PHP (izin `755`, bila gagal `775`): `storage/`, `storage/uploads/`, `storage/uploads/wakil/`, `storage/logs/`, `storage/sesi/`.

Di File Manager: klik kanan folder → **Change Permissions**. Pemasang juga mencoba membuatnya sendiri.

### 3.5 Jalankan pemasang

1. Buka `https://aspirasi.contoh.id/install/`.
2. Bagian **Persyaratan**: semua harus hijau. Bila ada yang merah, perbaiki dulu (lihat bagian 8).
3. Isi data basis data (nama, pengguna, kata sandi, host). Kolom bertanda `*` wajib.
4. Isi akun **Operator** dan **Pimpinan** dengan kata sandi kuat. Simpan di pengelola kata sandi.
5. Centang **isi data demo** hanya untuk uji coba atau penjurian. Untuk penggunaan sungguhan, kosongkan.
6. Klik pasang. Pemasang membuat `config/config.php` (berisi `CHAIN_KEY` dan `APP_KEY` acak) dan `storage/installed.lock`.

### 3.6 Langkah wajib setelah terpasang

1. **Hapus folder `public/install/`** (atau `public_html/install/`).
2. **Cadangkan `config/config.php`** ke tempat aman, bukan ke repositori publik. Kehilangan `CHAIN_KEY` membuat segel harian lama tidak dapat diverifikasi.
3. Masuk ke `https://domain/login.php` sebagai Operator, lalu buka **Pengaturan**: isi nama instansi dan alamat situs resmi, dan matikan **Tampilkan akun uji juri** bila penjurian sudah selesai.
4. Jalankan [daftar periksa bagian 9](#9-daftar-periksa-setelah-memasang).

### 3.7 Memasang ulang dari nol

Gunakan bila ingin mengganti data demo atau pemasangan gagal di tengah jalan.

1. Cadangkan dulu bila ada data yang perlu disimpan.
2. Di phpMyAdmin pilih basis data, centang semua tabel, lalu **Drop**. Mengosongkan isi saja tidak cukup.
3. Hapus `config/config.php` dan `storage/installed.lock`. Hapus juga `storage/segel.txt` dan `storage/segel.txt.kunci` bila ada, serta isi `storage/uploads/`.
4. Pastikan folder `install/` ada (unggah ulang bila sudah dihapus), lalu buka `https://domain-anda/install/`.
5. Setelah terpasang, hapus `install/` dan cadangkan `config/config.php` yang baru. **Jangan mengganti `CHAIN_KEY` setelah ada tiket**: digest isi tiap tiket memakai kunci itu, sehingga kunci yang berubah membuat semua tiket tampil "tidak cocok".
6. Buka halaman mana saja sekali agar segel harian data demo terbit, atau jalankan `php tools/segel-harian.php`.
7. Periksa: Lacak dengan resi dan PIN contoh menampilkan "Riwayat utuh", dan hari-hari lampau "sudah tersegel harian". Tiket hari ini menampilkan "belum tersegel" (wajar).

## 4. VPS Ubuntu dengan Apache

```bash
sudo apt update
sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring php-gd php-xml unzip
sudo mysql_secure_installation

sudo mysql -e "CREATE DATABASE mandat CHARACTER SET utf8mb4;
CREATE USER 'mandat'@'localhost' IDENTIFIED BY 'GANTI_SANDI_KUAT';
GRANT ALL ON mandat.* TO 'mandat'@'localhost'; FLUSH PRIVILEGES;"

sudo mkdir -p /var/www/mandat && sudo unzip mandat.zip -d /var/www/
sudo chown -R www-data:www-data /var/www/mandat/storage /var/www/mandat/config
```

Buat `/etc/apache2/sites-available/mandat.conf`:

```apache
<VirtualHost *:80>
    ServerName aspirasi.contoh.id
    DocumentRoot /var/www/mandat/public
    <Directory /var/www/mandat/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

```bash
sudo a2enmod headers rewrite
sudo a2ensite mandat && sudo systemctl reload apache2
sudo apt install certbot python3-certbot-apache && sudo certbot --apache -d aspirasi.contoh.id
```

`AllowOverride All` penting agar `.htaccess` dan halaman galat bekerja. Lanjutkan ke langkah 3.5 dan 3.6.

## 5. Nginx

Nginx tidak membaca `.htaccess`. Padanan minimalnya:

```nginx
server {
    server_name aspirasi.contoh.id;
    root /var/www/mandat/public;
    index index.php;
    client_max_body_size 40M;

    error_page 403 /403.php; error_page 404 /404.php; error_page 500 /500.php;

    location ~ /\.            { deny all; }
    location ~* \.(sql|md|log|bak|old|orig|ini|json)$ { deny all; }

    location / { try_files $uri $uri/ =404; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    }
}
```

Sesuaikan versi PHP-FPM pada `fastcgi_pass`. Batas unggahan di PHP-FPM diatur lewat `.user.ini` (sudah ada di `public/`) atau `php.ini`.

## 6. Mencoba di komputer sendiri

**Demo cepat tanpa MySQL** (SQLite sementara, data demo, hanya untuk melihat tampilan):

```bash
php tools/dev-server.php 8099
```

**Tanpa XAMPP, dengan MySQL** (PHP sudah terpasang):

```bash
cd mandat
php -S localhost:8080 -t public public/router.php
```

Buka `http://localhost:8080/install/`.

**Dengan XAMPP atau Laragon:** arahkan *virtual host* ke folder `public/`. Cara cepat untuk uji: `http://localhost/mandat/public/` dapat dibuka, tetapi pada pemasang isi kolom alamat dasar (*base*) dengan `/mandat/public`.

## 7. Pengaturan penting

| Hal | Di mana | Keterangan |
|---|---|---|
| Batas unggahan | `public/.user.ini` | `upload_max_filesize=12M`, `post_max_size=40M`. Hanya berlaku di PHP-FPM/CGI. Di mod_php, atur lewat panel (MultiPHP INI Editor) |
| Proksi atau CDN (Cloudflare dan sejenisnya) | `config/config.php` | Ubah `PROXY_TEPERCAYA` menjadi `true` **hanya** bila di belakang proksi tepercaya |
| Cron segel harian | cPanel → Cron Jobs | `5 0 * * * php /home/akunanda/mandat/tools/segel-harian.php` (opsional; aplikasi juga membuatnya otomatis) |
| Cadangan | Panel hosting | Basis data **dan** `storage/uploads/` secara berkala |

### Notifikasi (Web Push)

- Notifikasi hanya bekerja di situs **HTTPS**. Pengaturan Operator → Notifikasi: *Otomatis* (aktif bila HTTPS), *Aktif*, atau *Nonaktif*.
- Kunci pengirim dibuat otomatis di `storage/vapid.json` saat pertama dipakai, jadi `storage/` harus dapat ditulis. Jangan unggah atau bagikan berkas ini.
- Butuh ekstensi PHP `openssl` dan `curl` (umumnya tersedia). Halaman Pengaturan menampilkan "server siap" bila lengkap.
- Setelah mengunggah versi baru, muat ulang keras (Ctrl+Shift+R) sekali. Service worker memakai jaringan-dahulu sehingga CSS lama tidak bertahan, tetapi peramban yang sempat menyimpan versi lama mungkin perlu dimuat ulang.

## 8. Masalah yang sering terjadi

| Gejala | Kemungkinan penyebab | Perbaikan |
|---|---|---|
| **403 Forbidden** di semua halaman | Document root menunjuk ke folder proyek, bukan `public/` | Ulangi langkah 3.3 |
| **404** di semua halaman | Document root salah, atau `index.php` tidak ada di sana | Pastikan isi `public/` yang dilayani |
| **500 Internal Server Error** | PHP di bawah 8.1, ekstensi hilang, atau `.htaccess` ditolak | Naikkan PHP ke 8.1+, aktifkan ekstensi; lihat log galat hosting |
| Halaman otomatis ke `/install/` | Aplikasi belum terpasang (normal) | Jalankan pemasang |
| Pemasang: "tidak dapat terhubung ke basis data" | Nama, pengguna, atau kata sandi salah, atau host bukan `localhost` | Periksa lagi di panel; coba host yang disebut hosting |
| Pemasang: `storage/uploads` tidak dapat ditulis | Izin folder | Atur izin `755` atau `775` lewat File Manager |
| Tampilan tanpa gaya | Folder `assets/` tidak ikut terunggah, atau alamat dasar salah | Pastikan `public/assets/` ada |
| Foto besar gagal diunggah | Batas PHP lebih kecil dari 10 MB | Naikkan `upload_max_filesize` dan `post_max_size` (bagian 7) |
| Login selalu kembali ke halaman masuk | `storage/sesi/` tidak dapat ditulis, atau situs HTTP tetapi HTTPS dipaksa | Periksa izin; pasang HTTPS dengan benar |
| Setelah dipasang tetap ke `/install/` | `storage/installed.lock` atau `config/config.php` tidak terbuat | Periksa izin `storage/` dan `config/`, lalu ulangi |
| Ingin memasang ulang | | Lihat bagian 3.7 |

**Tips:** lihat log galat di panel hosting (cPanel → **Errors** atau **Metrics → Errors**). Pesan di sana biasanya menyebut berkas dan baris yang bermasalah.

## 9. Daftar periksa setelah memasang

Lakukan sebagai warga, lalu sebagai petugas:

- [ ] Beranda terbuka dengan logo dan tema benar, HTTPS aktif (gembok).
- [ ] `https://domain/config/config.php` dan `/storage/` **tidak** dapat dibuka (harus 403 atau 404).
- [ ] Kirim aspirasi dengan foto dari ponsel (sekitar 4 MB), catat resi dan PIN.
- [ ] Lacak dengan resi dan PIN; linimasa dan segel tampil ("Riwayat utuh"; langkah hari ini "belum tersegel" itu wajar).
- [ ] Unduh laporan bukti (PDF), buka, dan pindai QR-nya.
- [ ] Masuk sebagai Operator: ubah status tiket, tambah kecamatan, unggah foto wakil.
- [ ] Masuk sebagai Pimpinan: dasbor terbuka dan tombol ubah tidak ada.
- [ ] Ganti sandi akun (butuh sandi lama), lalu keluar dan masuk lagi.
- [ ] Folder `install/` sudah dihapus.
- [ ] `config/config.php` sudah dicadangkan di tempat aman.

## 10. Keamanan singkat

- Jangan bagikan `config/config.php` dan jangan masukkan ke GitHub (sudah ada di `.gitignore`).
- Kata sandi akun demo tidak boleh dipakai di situs sungguhan.
- Perbarui PHP dan hosting secara berkala; aplikasi tidak menjamin "kebal serangan".
- Risiko lengkap: [KEAMANAN.md](KEAMANAN.md).

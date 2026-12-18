
CREATE TABLE pengaturan (
  kunci VARCHAR(40) NOT NULL PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengguna (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(32)  NOT NULL UNIQUE,
  sandi_hash  VARCHAR(255) NOT NULL,
  peran       ENUM('operator','pimpinan') NOT NULL,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  wajib_ganti TINYINT(1) NOT NULL DEFAULT 0,
  terakhir_masuk DATETIME NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE dapil (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nomor  SMALLINT UNSIGNED NOT NULL UNIQUE,
  nama   VARCHAR(80) NOT NULL,
  kursi  SMALLINT UNSIGNED NULL,
  aktif  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kecamatan (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama     VARCHAR(80) NOT NULL UNIQUE,
  dapil_id INT UNSIGNED NOT NULL,
  FOREIGN KEY (dapil_id) REFERENCES dapil(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE komisi (
  kode   VARCHAR(2) NOT NULL PRIMARY KEY,
  nama   VARCHAR(80) NOT NULL,
  bidang VARCHAR(255) NOT NULL DEFAULT '',
  aktif  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(120) NOT NULL,
  komisi_kode VARCHAR(2) NOT NULL,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (komisi_kode) REFERENCES komisi(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE anggota (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama           VARCHAR(120) NOT NULL,
  dapil_id       INT UNSIGNED NOT NULL,
  komisi_kode    VARCHAR(2) NOT NULL,
  fraksi         VARCHAR(80)  NOT NULL DEFAULT '',
  jabatan        VARCHAR(120) NOT NULL DEFAULT '',
  periode_mulai  SMALLINT UNSIGNED NULL,
  periode_akhir  SMALLINT UNSIGNED NULL,
  kontak_kantor  VARCHAR(255) NOT NULL DEFAULT '',
  foto           CHAR(40) NULL,
  aktif          TINYINT(1) NOT NULL DEFAULT 1,
  simulasi       TINYINT(1) NOT NULL DEFAULT 1,
  diubah_pada    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (dapil_id) REFERENCES dapil(id),
  FOREIGN KEY (komisi_kode) REFERENCES komisi(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reses (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  anggota_id INT UNSIGNED NOT NULL,
  mulai      DATE NOT NULL,
  selesai    DATE NULL,
  lokasi     VARCHAR(255) NOT NULL,
  FOREIGN KEY (anggota_id) REFERENCES anggota(id),
  INDEX (anggota_id, mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE riwayat_data (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  objek       VARCHAR(20)  NOT NULL,
  objek_id    VARCHAR(20)  NOT NULL,
  oleh        VARCHAR(32)  NOT NULL,
  ringkasan   VARCHAR(255) NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (objek, objek_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tiket (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resi          VARCHAR(16) NOT NULL UNIQUE,
  pin_hash      VARCHAR(255) NOT NULL,
  jalur         ENUM('aspirasi','aduan','informasi') NOT NULL,
  kategori_id   INT UNSIGNED NULL,
  kecamatan_id  INT UNSIGNED NULL,
  dapil_id      INT UNSIGNED NULL,
  komisi_kode   VARCHAR(2) NULL,
  judul         VARCHAR(120) NOT NULL,
  isi           TEXT NOT NULL,
  anonim        TINYINT(1) NOT NULL DEFAULT 0,
  tampil_publik TINYINT(1) NOT NULL DEFAULT 0,
  status        VARCHAR(40) NOT NULL DEFAULT 'Diterima',
  moderasi      ENUM('menunggu','tayang','ditahan') NOT NULL DEFAULT 'menunggu',
  alasan_tahan  VARCHAR(255) NULL,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  batas_sla     DATETIME NOT NULL,
  nama_pelapor  VARCHAR(100) NULL,
  kontak_pelapor VARCHAR(100) NULL,
  digabung_ke   INT UNSIGNED NULL,
  menunggu_warga TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (kategori_id)  REFERENCES kategori(id),
  FOREIGN KEY (kecamatan_id) REFERENCES kecamatan(id),
  FOREIGN KEY (dapil_id)     REFERENCES dapil(id),
  FOREIGN KEY (komisi_kode)  REFERENCES komisi(kode),
  INDEX (dapil_id), INDEX (komisi_kode), INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE perangkat_tiket (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,
  dibuat_pada DATETIME NOT NULL,
  kedaluwarsa DATETIME NOT NULL,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id),
  INDEX (tiket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  pengirim    ENUM('pelapor','sekretariat') NOT NULL,
  isi         TEXT NOT NULL,
  dibaca      TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id),
  INDEX (tiket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lampiran (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  pesan_id    INT UNSIGNED NULL,
  nama_asli   VARCHAR(255) NOT NULL,
  nama_simpan CHAR(40) NOT NULL UNIQUE,
  mime        VARCHAR(40) NOT NULL,
  ukuran      INT UNSIGNED NOT NULL,
  sha256      CHAR(64) NOT NULL,
  dibuang_pada DATETIME NULL,
  alasan_buang VARCHAR(255) NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id),
  FOREIGN KEY (pesan_id) REFERENCES pesan(id),
  INDEX (tiket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_rantai (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id        INT UNSIGNED NOT NULL,
  urutan          INT UNSIGNED NOT NULL,
  aksi            VARCHAR(40)  NOT NULL,
  pelaku          VARCHAR(32)  NOT NULL,
  ringkasan       VARCHAR(255) NOT NULL DEFAULT '',
  status          VARCHAR(40)  NOT NULL,
  catatan_digest  CHAR(64)     NOT NULL,
  konten_digest   CHAR(64)     NOT NULL,
  hash_sebelumnya CHAR(64) NOT NULL,
  hash            CHAR(64) NOT NULL,
  dibuat_pada     DATETIME NOT NULL,
  UNIQUE (tiket_id, urutan),
  INDEX (hash),
  INDEX (dibuat_pada),
  FOREIGN KEY (tiket_id) REFERENCES tiket(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE riwayat_status (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  status      VARCHAR(40)  NOT NULL,
  catatan     VARCHAR(500) NOT NULL DEFAULT '',
  pelaku      VARCHAR(32)  NOT NULL,
  log_id      BIGINT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id),
  INDEX (tiket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE segel_harian (
  tanggal       DATE NOT NULL PRIMARY KEY,
  jumlah_langkah INT UNSIGNED NOT NULL,
  hash_akhir    CHAR(64) NOT NULL,
  tanda_hmac    CHAR(64) NOT NULL,
  dibuat_pada   DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE percobaan (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kunci_hash  CHAR(64) NOT NULL,
  jenis       VARCHAR(20) NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  INDEX (kunci_hash, dibuat_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE dukungan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  kunci_hash  CHAR(64) NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  UNIQUE (tiket_id, kunci_hash),
  FOREIGN KEY (tiket_id) REFERENCES tiket(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penilaian (
  tiket_id    INT UNSIGNED NOT NULL PRIMARY KEY,
  nilai       INT NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE catatan_internal (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id    INT UNSIGNED NOT NULL,
  penulis     VARCHAR(60) NOT NULL,
  isi         VARCHAR(1000) NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  FOREIGN KEY (tiket_id) REFERENCES tiket(id),
  INDEX (tiket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE balasan_siap (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul  VARCHAR(80) NOT NULL,
  isi    VARCHAR(1000) NOT NULL,
  aktif  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE push_langganan (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket_id      INT UNSIGNED NOT NULL,
  endpoint_hash CHAR(64) NOT NULL,
  endpoint      VARCHAR(600) NOT NULL,
  dibuat_pada   DATETIME NOT NULL,
  UNIQUE (tiket_id, endpoint_hash),
  FOREIGN KEY (tiket_id) REFERENCES tiket(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

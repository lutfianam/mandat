<?php
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require INC . '/demo.php';

session_start();
if (empty($_SESSION['ins_token'])) {
    $_SESSION['ins_token'] = bin2hex(random_bytes(16));
}
$token = (string) $_SESSION['ins_token'];

foreach (['storage', 'storage/uploads', 'storage/uploads/wakil', 'storage/logs', 'storage/sesi'] as $_sub) {
    $_dir = ROOT . '/' . $_sub;
    if (!is_dir($_dir)) {
        @mkdir($_dir, 0755, true);
    }
    if (is_dir($_dir) && !is_writable($_dir)) {
        @chmod($_dir, 0775);
    }
}

$syarat = [
    ['PHP 8.1 atau lebih baru', version_compare(PHP_VERSION, '8.1.0', '>='), 'terpasang ' . PHP_VERSION, true],
    ['Ekstensi pdo_mysql', extension_loaded('pdo_mysql'), 'koneksi MySQL/MariaDB', true],
    ['Ekstensi mbstring', extension_loaded('mbstring'), 'teks UTF-8', true],
    ['Ekstensi fileinfo', extension_loaded('fileinfo'), 'memeriksa jenis gambar lampiran', true],
    ['Ekstensi gd', extension_loaded('gd'), 'membuang data lokasi (EXIF) pada gambar', true],
    ['Folder config/ dapat ditulis', is_writable(ROOT . '/config'), ROOT . '/config', true],
    ['Folder storage/ dapat ditulis', is_writable(ROOT . '/storage'), 'kunci instalasi', true],
    ['Folder storage/uploads dapat ditulis', is_writable(ROOT . '/storage/uploads'), 'lampiran gambar. Dibuat otomatis; bila gagal, buat folder ini lewat File Manager hosting lalu atur izin 755 atau 775', true],
    ['Folder storage/logs dapat ditulis', is_writable(ROOT . '/storage/logs'), 'log aplikasi', true],
    ['Folder storage/uploads/wakil dapat dibuat', is_dir(ROOT . '/storage/uploads/wakil') ? is_writable(ROOT . '/storage/uploads/wakil') : is_writable(ROOT . '/storage/uploads'), 'foto wakil', true],
    ['post_max_size minimal 16 MB', ukuran_ini('post_max_size') >= 16 * 1048576, 'sekarang ' . ini_get('post_max_size') . '; 3 gambar butuh lebih; ukuran besar dikecilkan otomatis di peramban dan server (public/.user.ini sudah mengaturnya di PHP-FPM/CGI)', false],
    ['upload_max_filesize minimal 5 MB', ukuran_ini('upload_max_filesize') >= 5 * 1048576, 'sekarang ' . ini_get('upload_max_filesize'), false],
    ['HTTPS aktif', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'wajib di produksi', false],
];
$siap = true;
foreach ($syarat as $s) {
    if ($s[3] && !$s[1]) {
        $siap = false;
    }
}

$nilai = [
    'host' => 'localhost', 'nama' => 'mandat', 'user' => 'root', 'pass' => '',
    'base' => '', 'env' => 'local', 'op_user' => 'operator', 'pm_user' => 'pimpinan', 'contoh' => '0',
    'jml_dapil' => '6', 'jml_komisi' => '4',
];
$situs = [
    'jenis_wilayah' => 'Kabupaten', 'kabupaten' => '', 'lembaga' => '', 'sekretariat' => '',
    'alamat' => '', 'telepon' => '', 'surel' => '', 'situs_resmi' => '', 'jdih_url' => '', 'jam_layanan' => '',
    'zona_waktu' => 'WIB', 'awalan_resi' => 'MND', 'sla_hari' => '7', 'retensi' => '',
    'dasar_hukum' => '', 'nama_tim' => '', 'kontak_tim' => '',
    'kicker_beranda' => '', 'footer_catatan' => '',
];
$zonaIana = ['WIB' => 'Asia/Jakarta', 'WITA' => 'Asia/Makassar', 'WIT' => 'Asia/Jayapura'];
$galat = [];
$selesai = false;
$sudah = terpasang();

function jalankan_sql(PDO $pdo, string $berkas): void
{
    $teks = (string) file_get_contents($berkas);
    $teks = preg_replace('/^\s*--.*$/m', '', $teks) ?? '';
    foreach (explode(';', $teks) as $pernyataan) {
        if (trim($pernyataan) !== '') {
            $pdo->exec($pernyataan);
        }
    }
}

function bersihkan_pemasangan(PDO $pdo): void
{
    preg_match_all('/CREATE TABLE (\w+)/', (string) file_get_contents(ROOT . '/database/schema.sql'), $m);
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($m[1] as $tabel) {
        $pdo->exec('DROP TABLE IF EXISTS `' . $tabel . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    foreach (glob(ROOT . '/storage/uploads/*') ?: [] as $berkas) {
        if (is_file($berkas)) {
            @unlink($berkas);
        }
    }
    foreach (glob(ROOT . '/storage/uploads/wakil/*') ?: [] as $berkas) {
        if (is_file($berkas)) {
            @unlink($berkas);
        }
    }
}

if (!$sudah && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['t'] ?? ''))) {
        $galat[] = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    }
    foreach (['host', 'nama', 'user', 'base', 'env', 'op_user', 'pm_user'] as $k) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $nilai['pass'] = (string) ($_POST['pass'] ?? '');
    $nilai['contoh'] = isset($_POST['contoh']) ? '1' : '0';
    foreach (['jml_dapil', 'jml_komisi'] as $k) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    foreach ($situs as $k => $_) {
        $situs[$k] = trim((string) ($_POST['s_' . $k] ?? $situs[$k]));
    }
    $sandiOp = (string) ($_POST['op_pass'] ?? '');
    $sandiPm = (string) ($_POST['pm_pass'] ?? '');

    if (!$siap) {
        $galat[] = 'Persyaratan wajib belum terpenuhi.';
    }
    if ($nilai['host'] === '' || $nilai['user'] === '') {
        $galat[] = 'Host dan pengguna basis data wajib diisi.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $nilai['nama'])) {
        $galat[] = 'Nama basis data hanya boleh huruf, angka, dan garis bawah.';
    }
    if ($nilai['base'] !== '' && !preg_match('#^/[A-Za-z0-9._/\-]*[A-Za-z0-9._\-]$#', $nilai['base'])) {
        $galat[] = 'BASE_URL harus diawali "/" dan tanpa garis miring di akhir (contoh: /mandat), atau kosong.';
    }
    if (!in_array($nilai['env'], ['local', 'production'], true)) {
        $galat[] = 'Lingkungan tidak dikenal.';
    }
    foreach (['op_user' => 'Operator', 'pm_user' => 'Pimpinan'] as $k => $peran) {
        if (!preg_match('/^[a-z0-9_.\-]{3,32}$/', $nilai[$k])) {
            $galat[] = "Nama pengguna $peran: 3-32 karakter huruf kecil, angka, titik, garis, atau garis bawah.";
        }
    }
    if ($nilai['op_user'] === $nilai['pm_user']) {
        $galat[] = 'Nama pengguna Operator dan Pimpinan harus berbeda.';
    }
    foreach (['Operator' => $sandiOp, 'Pimpinan' => $sandiPm] as $peran => $sandi) {
        if (mb_strlen($sandi) < 10) {
            $galat[] = "Kata sandi $peran minimal 10 karakter.";
        }
    }
    if ($sandiOp !== '' && $sandiOp === $sandiPm) {
        $galat[] = 'Kata sandi Operator dan Pimpinan harus berbeda.';
    }

    foreach (['kabupaten' => 'Nama daerah', 'lembaga' => 'Nama lembaga DPRD', 'sekretariat' => 'Nama sekretariat'] as $k => $label) {
        if ($situs[$k] === '' || mb_strlen($situs[$k]) > 120) {
            $galat[] = "$label wajib diisi (maks. 120 karakter).";
        }
    }
    if (!in_array($situs['jenis_wilayah'], ['Kabupaten', 'Kota'], true)) {
        $galat[] = 'Jenis wilayah tidak dikenal.';
    }
    if (!isset($zonaIana[$situs['zona_waktu']])) {
        $galat[] = 'Zona waktu harus WIB, WITA, atau WIT.';
    }
    if (!preg_match('/^[A-Z]{2,5}$/', $situs['awalan_resi'])) {
        $galat[] = 'Awalan resi: 2-5 huruf kapital (contoh: MND).';
    }
    if (!preg_match('/^[1-9][0-9]?$/', $situs['sla_hari'])) {
        $galat[] = 'Batas SLA: angka 1-99 hari.';
    }
    if ($situs['jdih_url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#i', $situs['jdih_url'])) {
        $galat[] = 'Alamat JDIH harus diawali https://.';
    }
    if ($situs['surel'] !== '' && !filter_var($situs['surel'], FILTER_VALIDATE_EMAIL)) {
        $galat[] = 'Surel resmi tidak valid.';
    }
    foreach (['jml_dapil' => [1, 40, 'Jumlah Dapil'], 'jml_komisi' => [1, 12, 'Jumlah Komisi']] as $k => [$min, $maks, $label]) {
        if (!ctype_digit($nilai[$k]) || (int) $nilai[$k] < $min || (int) $nilai[$k] > $maks) {
            $galat[] = "$label harus angka $min-$maks.";
        }
    }

    if (!$galat) {
        try {
            $pdo = new PDO(
                'mysql:host=' . $nilai['host'] . ';charset=utf8mb4',
                $nilai['user'],
                $nilai['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            try {
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $nilai['nama'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            } catch (PDOException $e) {
            }
            $pdo->exec('USE `' . $nilai['nama'] . '`');

            if ($pdo->query("SHOW TABLES LIKE 'tiket'")->fetch()) {
                throw new RuntimeException('Basis data "' . $nilai['nama'] . '" sudah berisi tabel MANDAT. Pakai basis data kosong, atau kosongkan dulu bila memang ingin memasang ulang.');
            }

            $dibuat_tabel = true;
            jalankan_sql($pdo, ROOT . '/database/schema.sql');

            $contoh = data_contoh();
            foreach (['retensi' => 'retensi', 'dasar_hukum' => 'dasar_hukum', 'footer_catatan' => 'footer_catatan', 'kicker_beranda' => 'kicker_beranda'] as $k => $kd) {
                if ($situs[$k] === '') {
                    $situs[$k] = (string) ($contoh['situs'][$kd] ?? '');
                }
            }
            $situs['tz_iana'] = $zonaIana[$situs['zona_waktu']];
            $situs['simulasi'] = $nilai['contoh'] === '1' ? '1' : '0';
            $insSitus = $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)');
            foreach ($situs as $k => $v) {
                $insSitus->execute([$k, $v]);
            }

            $insDapil = $pdo->prepare('INSERT INTO dapil (nomor, nama, kursi) VALUES (?, ?, ?)');
            $insKec = $pdo->prepare('INSERT INTO kecamatan (nama, dapil_id) VALUES (?, ?)');
            $insKom = $pdo->prepare('INSERT INTO komisi (kode, nama, bidang) VALUES (?, ?, ?)');
            if ($nilai['contoh'] === '1') {
                $idDapil = [];
                foreach ($contoh['dapil'] as $d) {
                    $insDapil->execute([$d['nomor'], $d['nama'], $d['kursi'] ?? null]);
                    $idDapil[$d['nomor']] = (int) $pdo->lastInsertId();
                    foreach ($d['kecamatan'] as $kec) {
                        $insKec->execute([$kec, $idDapil[$d['nomor']]]);
                    }
                }
                foreach ($contoh['komisi'] as $k) {
                    $insKom->execute([$k['kode'], $k['nama'], $k['bidang']]);
                }
                $insKat = $pdo->prepare('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)');
                foreach ($contoh['kategori'] as $k) {
                    $insKat->execute([$k['nama'], $k['komisi']]);
                }
            } else {
                for ($i = 1; $i <= (int) $nilai['jml_dapil']; $i++) {
                    $insDapil->execute([$i, 'Dapil ' . $i, null]);
                }
                for ($i = 0; $i < (int) $nilai['jml_komisi']; $i++) {
                    $kode = chr(65 + $i);
                    $insKom->execute([$kode, 'Komisi ' . $kode, '']);
                }
                $insKat = $pdo->prepare('INSERT INTO kategori (nama, komisi_kode) VALUES (?, ?)');
                foreach (kategori_bawaan() as $i => $nama) {
                    $insKat->execute([$nama, chr(65 + ($i % max(1, (int) $nilai['jml_komisi'])))]);
                }
            }

            $ins = $pdo->prepare('INSERT INTO pengguna (username, sandi_hash, peran, aktif, wajib_ganti, dibuat_pada) VALUES (?, ?, ?, 1, 0, ?)');
            $ins->execute([$nilai['op_user'], sandi_hash($sandiOp), 'operator', gmdate('Y-m-d H:i:s')]);
            $ins->execute([$nilai['pm_user'], sandi_hash($sandiPm), 'pimpinan', gmdate('Y-m-d H:i:s')]);

            $kunci = bin2hex(random_bytes(32));
            $kunci_app = bin2hex(random_bytes(32));
            if (!defined('CHAIN_KEY')) {
                define('CHAIN_KEY', $kunci);
            }

            db($pdo);
            situs_segarkan();
            balasan_isi_awal();

            if ($nilai['contoh'] === '1') {
                db($pdo);
                situs_segarkan();
                wilayah(true);
                $akun_juri = demo_isi($nilai['op_user']);
            }

            $cfg = "<?php\n// Dibuat oleh installer pada " . gmdate('c') . ". Jangan di-commit.\n"
                . "define('APP_ENV', " . var_export($nilai['env'], true) . ");\n"
                . "define('BASE_URL', " . var_export($nilai['base'], true) . ");\n"
                . "define('DB_HOST', " . var_export($nilai['host'], true) . ");\n"
                . "define('DB_NAME', " . var_export($nilai['nama'], true) . ");\n"
                . "define('DB_USER', " . var_export($nilai['user'], true) . ");\n"
                . "define('DB_PASS', " . var_export($nilai['pass'], true) . ");\n"
                . "define('CHAIN_KEY', " . var_export($kunci, true) . ");\n"
                . "define('APP_KEY', " . var_export($kunci_app, true) . ");\n"
                . "define('PROXY_TEPERCAYA', false);\n";
            if (file_put_contents(ROOT . '/config/config.php', $cfg, LOCK_EX) === false) {
                throw new RuntimeException('Gagal menulis config/config.php. Periksa izin folder config/.');
            }
            @chmod(ROOT . '/config/config.php', 0640);
            @unlink(ROOT . '/storage/segel.txt');
            @unlink(ROOT . '/storage/segel.txt.kunci');
            file_put_contents(ROOT . '/storage/installed.lock', gmdate('c') . "\n", LOCK_EX);

            unset($_SESSION['ins_token']);
            $selesai = true;
        } catch (Throwable $e) {
            if (isset($pdo) && isset($dibuat_tabel)) {
                try {
                    bersihkan_pemasangan($pdo);
                } catch (Throwable $e2) {
                }
            }
            catat_log('Installer gagal: ' . get_class($e) . ': ' . $e->getMessage());
            $galat[] = $e instanceof PDOException
                ? 'Basis data menolak: ' . $e->getMessage()
                : $e->getMessage();
        }
    }
}

$page = [
    'title' => 'Installer',
    'nav'   => '',
    'bare'  => true,
    'css'   => ['pages/install'],
];
require INC . '/layout/head.php';

$langkah = $sudah || $selesai ? 3 : ($siap ? 2 : 1);
?>
<main class="w" style="padding-top:24px;padding-bottom:48px;max-width:760px">
  <a href="<?= url() ?>" class="logo" aria-label="MANDAT" style="margin-bottom:16px"><img src="<?= asset('img/logo-horizontal.png') ?>" alt="MANDAT" width="118" height="48"><span class="tag" style="margin-left:12px;font-weight:700;color:#334155">Installer</span></a>
  <ol class="ins-langkah" aria-label="Langkah">
    <li class="<?= $langkah > 1 ? 'ok' : 'on' ?>"><?= $langkah > 1 ? icon('cek-ok', 18) : '1' ?> Persyaratan</li>
    <li class="<?= $langkah > 2 ? 'ok' : ($langkah === 2 ? 'on' : '') ?>"><?= $langkah > 2 ? icon('cek-ok', 18) : '2' ?> Pengaturan</li>
    <li class="<?= $langkah === 3 ? 'on' : '' ?>">3 Selesai</li>
  </ol>

<?php if ($sudah || $selesai): ?>
  <div class="card">
    <h1><?= $selesai ? 'Pemasangan berhasil' : 'MANDAT sudah terpasang' ?></h1>
    <?php if ($selesai): ?>
    <p>Basis data, akun, dan <span class="mo">config/config.php</span> sudah dibuat. Installer terkunci oleh <span class="mo">storage/installed.lock</span>.</p>
    <?php if (!empty($akun_juri)): ?><p>Akun uji juri dibuat dan tampil di halaman Masuk (kotak "Akun uji untuk juri"). Hapus akun itu setelah penjurian.</p><?php endif; ?>
    <p class="b wn" style="display:block;padding:12px 14px;font-size:15px"><?= icon('peringatan', 18) ?> Hapus folder <span class="mo">public/install/</span> dari server sebelum situs dibuka untuk umum.</p>
    <?php else: ?>
    <p>Installer tidak berjalan lagi. Untuk memasang ulang: kosongkan basis data, hapus <span class="mo">storage/installed.lock</span> dan <span class="mo">config/config.php</span>.</p>
    <?php endif; ?>
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px">
      <a class="btn p" href="<?= url('login.php') ?>"><?= icon('masuk') ?>Masuk petugas</a>
      <a class="btn" href="<?= url() ?>"><?= icon('beranda') ?>Ke beranda</a>
    </div>
  </div>

<?php else: ?>
  <?php if ($galat): ?>
  <div class="ins-galat" role="alert"><b>Belum bisa dipasang:</b><ul><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <div class="card">
    <h1 style="font-size:26px">1. Persyaratan</h1>
    <ul class="ins-syarat">
      <?php foreach ($syarat as $s): ?>
      <li>
        <span><b><?= e($s[0]) ?></b><br><span class="mo"><?= e($s[2]) ?></span></span>
        <?php if ($s[1]): ?><span class="b ok">Lulus</span>
        <?php elseif ($s[3]): ?><span class="b er">Wajib diperbaiki</span>
        <?php else: ?><span class="b wn">Disarankan</span><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$siap): ?><p class="tag" style="margin:12px 0 0">Perbaiki butir bertanda merah, lalu muat ulang halaman ini.</p><?php endif; ?>
  </div>

  <?php if ($siap): ?>
  <form class="card" method="post" action="" style="margin-top:20px" autocomplete="off">
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <h1 style="font-size:26px">2. Pengaturan</h1>

    <fieldset>
      <legend>Basis data (MySQL / MariaDB)</legend>
      <label for="host">Host</label><input id="host" name="host" class="in mo" value="<?= e($nilai['host']) ?>" required>
      <label for="nama">Nama basis data</label><input id="nama" name="nama" class="in mo" value="<?= e($nilai['nama']) ?>" required pattern="[A-Za-z0-9_]{1,64}">
      <p class="tag" style="margin:6px 0 0">Dibuat otomatis bila belum ada dan akun ini berhak. Harus kosong.</p>
      <label for="user">Pengguna</label><input id="user" name="user" class="in mo" value="<?= e($nilai['user']) ?>" required>
      <label for="pass">Kata sandi basis data</label><input id="pass" name="pass" type="password" class="in mo" autocomplete="new-password">
    </fieldset>

    <fieldset>
      <legend>Situs</legend>
      <label for="base">BASE_URL (kosong bila di akar domain)</label><input id="base" name="base" class="in mo" value="<?= e($nilai['base']) ?>" placeholder="/mandat">
      <label for="env">Lingkungan</label>
      <select id="env" name="env" class="in"><option value="local"<?= $nilai['env'] === 'local' ? ' selected' : '' ?>>local (pengembangan)</option><option value="production"<?= $nilai['env'] === 'production' ? ' selected' : '' ?>>production</option></select>
      <label class="ck"><input type="checkbox" name="contoh" value="1"<?= $nilai['contoh'] === '1' ? ' checked' : '' ?>>Isi data demo berlabel Simulasi (6 Dapil, 4 Komisi, wakil fiktif berfoto, tiket, pesan, status, dan akun uji juri); mengabaikan jumlah Dapil/Komisi di atas</label>
    </fieldset>

    <fieldset>
      <legend>Identitas DPRD dan daerah</legend>
      <p class="tag" style="margin:6px 0 0">Dipakai di seluruh halaman dan dapat diubah nanti lewat Pengaturan. Isian yang dikosongkan tidak ditampilkan di halaman publik.</p>
      <div class="g2" style="gap:0 12px">
        <div><label for="s_jenis_wilayah">Jenis wilayah</label><select id="s_jenis_wilayah" name="s_jenis_wilayah" class="in"><?php foreach (['Kabupaten', 'Kota'] as $j): ?><option<?= $situs['jenis_wilayah'] === $j ? ' selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?></select></div>
        <div><label for="s_kabupaten">Nama daerah</label><input id="s_kabupaten" name="s_kabupaten" class="in" value="<?= e($situs['kabupaten']) ?>" placeholder="Temanggung" required></div>
      </div>
      <label for="s_lembaga">Nama lembaga</label><input id="s_lembaga" name="s_lembaga" class="in" value="<?= e($situs['lembaga']) ?>" placeholder="DPRD Kabupaten Temanggung" required>
      <label for="s_sekretariat">Nama sekretariat</label><input id="s_sekretariat" name="s_sekretariat" class="in" value="<?= e($situs['sekretariat']) ?>" placeholder="Sekretariat DPRD Kabupaten Temanggung" required>
      <label for="s_alamat">Alamat kantor</label><input id="s_alamat" name="s_alamat" class="in" value="<?= e($situs['alamat']) ?>">
      <div class="g2" style="gap:0 12px">
        <div><label for="s_telepon">Telepon</label><input id="s_telepon" name="s_telepon" class="in" value="<?= e($situs['telepon']) ?>"></div>
        <div><label for="s_surel">Surel resmi</label><input id="s_surel" name="s_surel" class="in" value="<?= e($situs['surel']) ?>"></div>
        <div><label for="s_jdih_url">Alamat JDIH DPRD (opsional)</label><input id="s_jdih_url" name="s_jdih_url" class="in" value="<?= e($situs['jdih_url']) ?>" placeholder="https://jdih..."></div>
        <div><label for="s_situs_resmi">Situs resmi DPRD</label><input id="s_situs_resmi" name="s_situs_resmi" class="in" value="<?= e($situs['situs_resmi']) ?>"></div>
        <div><label for="s_jam_layanan">Jam layanan</label><input id="s_jam_layanan" name="s_jam_layanan" class="in" value="<?= e($situs['jam_layanan']) ?>" placeholder="Senin-Jumat 08.00-15.00"></div>
        <div><label for="s_zona_waktu">Zona waktu</label><select id="s_zona_waktu" name="s_zona_waktu" class="in"><?php foreach (array_keys($zonaIana) as $z): ?><option<?= $situs['zona_waktu'] === $z ? ' selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select></div>
        <div><label for="s_awalan_resi">Awalan nomor resi</label><input id="s_awalan_resi" name="s_awalan_resi" class="in mo" value="<?= e($situs['awalan_resi']) ?>" maxlength="5"></div>
        <div><label for="s_sla_hari">Batas SLA per tahap (hari)</label><input id="s_sla_hari" name="s_sla_hari" class="in" value="<?= e($situs['sla_hari']) ?>" inputmode="numeric"></div>
        <div><label for="s_retensi">Lama penyimpanan data</label><input id="s_retensi" name="s_retensi" class="in" value="<?= e($situs['retensi']) ?>" placeholder="mis. 2 tahun"></div>
      </div>
      <label for="s_dasar_hukum">Dasar hukum (untuk halaman Tentang)</label><input id="s_dasar_hukum" name="s_dasar_hukum" class="in" value="<?= e($situs['dasar_hukum']) ?>">
      <div class="g2" style="gap:0 12px">
        <div><label for="s_nama_tim">Nama tim pengelola</label><input id="s_nama_tim" name="s_nama_tim" class="in" value="<?= e($situs['nama_tim']) ?>"></div>
        <div><label for="s_kontak_tim">Kontak tim pengelola</label><input id="s_kontak_tim" name="s_kontak_tim" class="in" value="<?= e($situs['kontak_tim']) ?>"></div>
      </div>
    </fieldset>

    <fieldset>
      <legend>Dapil dan Komisi</legend>
      <div class="g2" style="gap:0 12px">
        <div><label for="jml_dapil">Jumlah Dapil</label><input id="jml_dapil" name="jml_dapil" class="in" value="<?= e($nilai['jml_dapil']) ?>" inputmode="numeric"></div>
        <div><label for="jml_komisi">Jumlah Komisi</label><input id="jml_komisi" name="jml_komisi" class="in" value="<?= e($nilai['jml_komisi']) ?>" inputmode="numeric"></div>
      </div>
      <p class="tag" style="margin:6px 0 0">Dibuat sebagai Dapil 1..N dan Komisi A..; nama, kecamatan, dan kategori dilengkapi nanti di Meja Operator.</p>
    </fieldset>

    <fieldset>
      <legend>Akun petugas</legend>
      <div class="g2" style="gap:12px">
        <div><label for="op_user">Operator · nama pengguna</label><input id="op_user" name="op_user" class="in mo" value="<?= e($nilai['op_user']) ?>" required></div>
        <div><label for="op_pass">Operator · kata sandi</label><input id="op_pass" name="op_pass" type="password" class="in" minlength="10" required autocomplete="new-password"></div>
        <div><label for="pm_user">Pimpinan/BK · nama pengguna</label><input id="pm_user" name="pm_user" class="in mo" value="<?= e($nilai['pm_user']) ?>" required></div>
        <div><label for="pm_pass">Pimpinan/BK · kata sandi</label><input id="pm_pass" name="pm_pass" type="password" class="in" minlength="10" required autocomplete="new-password"></div>
      </div>
      <p class="tag" style="margin:8px 0 0">Minimal 10 karakter. Disimpan sebagai hash, tidak pernah sebagai teks biasa.</p>
    </fieldset>

    <button class="btn p" type="submit" style="width:100%;margin-top:24px;min-height:52px"><?= icon('perisai') ?>Pasang MANDAT</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php require INC . '/layout/foot.php'; ?>

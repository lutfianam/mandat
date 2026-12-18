<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Verifikasi Mandiri',
    'nav'   => '',
    'css'   => ['components/table', 'components/lampiran', 'pages/verifikasi'],
    'js'    => ['verifikasi'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:980px">
  <p class="tag">VERIFIKASI MANDIRI · TANPA LOGIN</p>
  <h1>Periksa sendiri: riwayat tiket tidak diubah diam-diam</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Setiap langkah tiket dicatat sebagai satu mata rantai. Hash (sidik jari digital) tiap langkah memuat hash langkah sebelumnya, jadi mengubah satu catatan lama membuat semua catatan sesudahnya tidak cocok. Anda tidak perlu mempercayai kami: periksa di peramban Anda.</p>

  <form class="card" id="form-vf" novalidate>
    <div class="g2" style="gap:16px;align-items:stretch">
      <div style="display:flex;flex-direction:column">
        <label for="vr" style="margin-top:0">Nomor resi</label>
        <input id="vr" name="resi" class="in mo" style="margin-top:auto" placeholder="MND-XXXXXXXX" autocomplete="off" required>
      </div>
      <div style="display:flex;flex-direction:column">
        <label for="vh" style="margin-top:0">Kode segel dari Kartu Resi (opsional)</label>
        <input id="vh" name="hash" class="in mo" style="margin-top:auto" placeholder="64 karakter, salin dari halaman Lacak" autocomplete="off" spellcheck="false">
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px">
      <button class="btn p" type="submit"><?= icon('perisai') ?>Periksa rantai</button>
      <?php $resi_contoh = db() ? (string) db_nilai("SELECT resi FROM tiket WHERE judul LIKE '%[Simulasi]%' ORDER BY id LIMIT 1") : ''; ?>
      <?php if ($resi_contoh !== ''): ?><button class="btn" type="button" id="vf-contoh" data-resi="<?= e($resi_contoh) ?>"><?= icon('berkas') ?>Pakai data contoh</button><?php endif; ?>
    </div>
    <p id="vf-galat" class="lamp-galat" role="alert" hidden></p>
    <p class="tag" style="margin:12px 0 0">Hash Kartu Resi mencatat posisi rantai saat kartu dicetak; bila masih ada di rantai, berarti tidak ada catatan sebelumnya yang berubah.</p>
  </form>

  <section id="vf-hasil" aria-live="polite" hidden>
    <div class="card" style="margin-top:20px">
      <div class="vf-status" id="vf-status"></div>
      <p id="vf-ket" style="margin:8px 0 0;color:var(--teks-2)"></p>
      <p id="vf-kartu" style="margin:8px 0 0" hidden></p>
    </div>

    <div class="card" style="margin-top:20px">
      <h2>Riwayat langkah</h2>
      <p class="tag">YANG TAMPIL: TAHAP, STATUS, WAKTU, PERAN, HASH. TIDAK TAMPIL: IDENTITAS PELAPOR, ISI ASPIRASI, ISI CATATAN, PIN.</p>
      <table class="rt" id="vf-tabel">
        <thead><tr><th>#</th><th>Waktu</th><th>Tahap</th><th>Peran</th><th>Status</th><th>Catatan</th><th>Hash sebelumnya</th><th>Hash</th><th>Cek</th><th>Segel harian</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>

    <div class="card" style="margin-top:20px">
      <h2>Uji sendiri: ubah satu catatan lama</h2>
      <p style="margin:0 0 12px;color:var(--teks-2)">Simulasi di halaman ini saja (tidak mengubah data). Ubah catatan sebuah langkah, lalu lihat rantai terputus tepat di sana.</p>
      <div class="g2" style="gap:12px;align-items:end">
        <div><label for="vu-langkah" style="margin-top:0">Langkah</label><select id="vu-langkah" class="in"></select></div>
        <div><label for="vu-teks" style="margin-top:0">Catatan baru</label><input id="vu-teks" class="in" maxlength="120"></div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
        <button class="btn bahaya" type="button" id="vu-terapkan">Terapkan perubahan (simulasi)</button>
        <button class="btn" type="button" id="vu-kembali">Kembalikan ke asli</button>
      </div>
    </div>
  </section>

  <div class="g2" style="margin-top:20px;align-items:start">
    <div class="card">
      <h2>Cara kerjanya</h2>
      <ol style="margin:0;padding-left:20px;line-height:1.7;color:var(--teks-2)">
        <li>Tiap langkah menghitung hash dari: hash sebelumnya, tahap, peran, waktu, ringkasan, status tiket sesudah langkah itu, digest (SHA-256) catatan resmi, dan digest berkunci judul serta isi aspirasi. Isi catatan dan isi aspirasi tidak dikirim ke halaman ini, hanya digest-nya.</li>
        <li>Langkah pertama memakai hash awal berisi nol semua.</li>
        <li>Peramban Anda menghitung ulang semua hash dari awal dan membandingkannya dengan yang tercatat.</li>
        <li>Satu huruf yang berubah di catatan lama menghasilkan hash yang sama sekali berbeda.</li>
        <li>Server memeriksa dua hal yang tidak bisa dilakukan peramban: apakah riwayat yang tampil di aplikasi sama dengan log ini, apakah judul dan isi aspirasi masih cocok dengan digest berkunci (HMAC), dan apakah hari yang sudah tersegel masih cocok dengan segel harian ber-kunci.</li>
      </ol>
    </div>
    <div class="card">
      <h2>Batas pemeriksaan ini</h2>
      <p style="margin:0 0 8px;color:var(--teks-2)">Pemeriksaan mendeteksi perubahan riwayat setelah dicatat. Ia tidak membuktikan bahwa isi aspirasi benar, atau bahwa tindak lanjutnya memadai.</p>
      <p style="margin:0 0 8px;color:var(--teks-2)">Ini mendeteksi perubahan, bukan mencegahnya. Segel harian baru terbit setelah hari (UTC) berganti, jadi langkah hari ini tampil "belum tersegel". Digest isi aspirasi memakai kunci server, jadi hanya server yang dapat memeriksanya, bukan peramban Anda. Pemilik kunci itu (akses ke config.php) dapat membuat digest yang sah.</p>
      <p style="margin:0;color:var(--teks-2)">Hash dihitung di peramban Anda dengan SHA-256, tanpa kunci rahasia. Hasil segel harian dihitung di server karena memakai kunci rahasia, lalu hanya ditampilkan di sini. <a href="<?= url('cara-kerja.php') ?>">Pelajari cara kerja lengkap →</a></p>
    </div>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

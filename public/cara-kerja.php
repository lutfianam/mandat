<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Cara Kerja',
    'nav'   => '',
    'css'   => ['pages/cara-kerja'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:980px">
  <p class="tag">CARA KERJA</p>
  <h1>Dari keluhan warga sampai tindak lanjut yang bisa diperiksa</h1>
  <p style="margin:0 0 24px;color:var(--teks-2);font-size:17px">MANDAT menyalurkan aspirasi ke <?= e(situs('lembaga')) ?> tanpa akun dan tanpa perantara, lalu membuat setiap langkah tindak lanjut terlihat dan sulit diubah diam-diam.</p>

  <div class="dampak" style="margin-bottom:28px">
    <div class="card">
      <h2>Masalah yang diselesaikan</h2>
      <p style="margin:0;color:var(--teks-2)">Aspirasi sering disampaikan lewat jalur yang tidak meninggalkan jejak: tidak ada nomor tiket, tidak ada kabar, dan tidak jelas siapa yang bertanggung jawab. Warga tidak tahu nasib laporannya, dan lembaga sulit membuktikan bahwa laporan itu ditindaklanjuti.</p>
    </div>
    <div class="card">
      <h2>Dampak yang dituju</h2>
      <p style="margin:0;color:var(--teks-2)">Warga mendapat resi dan dapat memantau tiap tahap. Sekretariat bekerja dengan batas waktu yang terlihat. Pimpinan dan publik dapat memeriksa bahwa riwayat tidak diubah: transparansi, akuntabilitas, dan layanan publik yang lebih efisien (SDG 16).</p>
    </div>
  </div>

  <h2>Lima langkah</h2>
  <ol class="langkah" style="margin:12px 0 28px">
    <li><div><h3><?= icon('kirim', 22) ?>Warga mengirim aspirasi</h3><p>Tanpa akun. Pilih kecamatan, jalur, dan kategori; lampirkan foto bila perlu. Boleh anonim. <a href="<?= url('kirim.php') ?>">Kirim aspirasi →</a></p></div></li>
    <li><div><h3><?= icon('berkas', 22) ?>Resi dan PIN diterbitkan</h3><p>Warga menerima nomor resi dan PIN satu kali. Keduanya satu-satunya kunci untuk melacak dan membalas pesan; PIN tidak disimpan dalam bentuk yang bisa dibaca.</p></div></li>
    <li><div><h3><?= icon('peta', 22) ?>Dipilah dan ditinjau komisi</h3><p>Kecamatan menentukan Dapil, kategori menentukan komisi. Operator Sekretariat memverifikasi, menyaring data pribadi, dan meneruskan ke komisi yang tepat dalam batas waktu (SLA).</p></div></li>
    <li><div><h3><?= icon('pesan', 22) ?>Dibahas dan ditindaklanjuti</h3><p>Komisi membahas dalam rapat, merekomendasikan, atau mengalihkan ke dinas pelaksana. Sekretariat dapat meminta data tambahan lewat pesan, termasuk foto, dan warga membalas dengan resi dan PIN.</p></div></li>
    <li><div><h3><?= icon('cek-ok', 22) ?>Selesai dan terbuka</h3><p>Hasil dicatat. Bila warga mengizinkan, aspirasi tampil di <a href="<?= url('aspirasi.php') ?>">daftar publik</a> tanpa identitas, dan riwayatnya dapat diperiksa lewat <a href="<?= url('verifikasi.php') ?>">Verifikasi Mandiri</a>.</p></div></li>
  </ol>

  <h2>Mengapa riwayat sulit diubah diam-diam</h2>
  <div class="card" style="margin:12px 0 28px">
    <p style="margin:0 0 12px;color:var(--teks-2)">Setiap perubahan tiket menambah satu catatan pada log. Hash (sidik jari digital) tiap catatan memuat hash catatan sebelumnya, seperti mata rantai. Mengubah catatan lama mengubah hash-nya dan membuat semua hash sesudahnya tidak cocok.</p>
    <svg class="rantai-gbr" viewBox="0 0 750 126" role="img" aria-label="Empat mata rantai berurutan; hash tiap langkah memuat hash langkah sebelumnya"><defs><marker id="pk" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#0369A1"/></marker></defs><rect x="10" y="20" width="160" height="86" rx="12" fill="#fff" stroke="#0F2942" stroke-width="2"/><text x="22" y="46" font-size="14" font-weight="800" fill="#0F2942">Langkah 1</text><text x="22" y="68" font-size="11" fill="#475569">hash = f(sebelumnya, catatan)</text><text x="22" y="90" font-size="12" font-family="monospace" fill="#0369A1">3a9c41…</text><path d="M170 63H200" stroke="#0369A1" stroke-width="3" marker-end="url(#pk)"/><rect x="200" y="20" width="160" height="86" rx="12" fill="#fff" stroke="#0F2942" stroke-width="2"/><text x="212" y="46" font-size="14" font-weight="800" fill="#0F2942">Langkah 2</text><text x="212" y="68" font-size="11" fill="#475569">hash = f(sebelumnya, catatan)</text><text x="212" y="90" font-size="12" font-family="monospace" fill="#0369A1">b71d5f…</text><path d="M360 63H390" stroke="#0369A1" stroke-width="3" marker-end="url(#pk)"/><rect x="390" y="20" width="160" height="86" rx="12" fill="#fff" stroke="#0F2942" stroke-width="2"/><text x="402" y="46" font-size="14" font-weight="800" fill="#0F2942">Langkah 3</text><text x="402" y="68" font-size="11" fill="#475569">hash = f(sebelumnya, catatan)</text><text x="402" y="90" font-size="12" font-family="monospace" fill="#0369A1">d4e807…</text><path d="M550 63H580" stroke="#0369A1" stroke-width="3" marker-end="url(#pk)"/><rect x="580" y="20" width="160" height="86" rx="12" fill="#fff" stroke="#0F2942" stroke-width="2"/><text x="592" y="46" font-size="14" font-weight="800" fill="#0F2942">Langkah 4</text><text x="592" y="68" font-size="11" fill="#475569">hash = f(sebelumnya, catatan)</text><text x="592" y="90" font-size="12" font-family="monospace" fill="#0369A1">91c2ab…</text></svg>
    <p style="margin:12px 0 0"><a class="btn p" href="<?= url('verifikasi.php') ?>"><?= icon('perisai') ?>Coba periksa dan rusak rantainya sendiri</a></p>
  </div>

  <h2>Yang dilindungi</h2>
  <div class="lindung" style="margin:12px 0 28px">
    <div class="card"><h3>Identitas pelapor</h3><p>Boleh anonim. Nama dan kontak tidak disimpan pada mode anonim. Daftar publik tidak memuat identitas.</p></div>
    <div class="card"><h3>Foto lampiran</h3><p>Jenis berkas diperiksa dan data lokasi (EXIF) dibuang sebelum disimpan. Foto tidak ditampilkan di daftar publik.</p></div>
    <div class="card"><h3>PIN dan akun petugas</h3><p>PIN dan kata sandi disimpan sebagai hash. Percobaan masuk gagal dibatasi.</p></div>
    <div class="card"><h3>Isi aspirasi</h3><p>Data pribadi disaring sebelum tampil publik, dan moderasi yang menahan isi wajib beralasan serta tercatat di log.</p></div>
  </div>

  <h2>Batasan</h2>
  <div class="card" style="margin:12px 0 24px">
    <ul style="margin:0;padding-left:20px;line-height:1.7;color:var(--teks-2)">
      <li>MANDAT adalah purwarupa. Belum ada kerja sama resmi dengan lembaga mana pun.<?= situs('simulasi') === '0' ? '' : ' Seluruh data pada situs ini simulasi.' ?></li>
      <li>DPRD mengawasi dan merekomendasikan; perbaikan teknis dilakukan dinas terkait. MANDAT tidak menjanjikan hasil perbaikan.</li>
      <li>Pemeriksaan rantai mendeteksi bila riwayat berubah setelah dicatat. Ia tidak membuktikan bahwa isi aspirasi benar atau tindak lanjutnya memadai.</li>
    </ul>
    <p style="margin:12px 0 0"><a href="<?= url('tentang.php') ?>">Tentang &amp; Batasan lengkap →</a> · <a href="<?= url('bantuan.php') ?>">Bantuan</a></p>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

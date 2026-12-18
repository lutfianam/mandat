<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Bantuan',
    'nav'   => 'bantuan',
    'css'   => ['pages/kenali'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:820px">
  <p class="tag">BANTUAN</p>
  <h1>Pertanyaan yang sering diajukan</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Jawaban singkat seputar mengirim, melacak, dan menjaga privasi Anda.</p>
  <details open>
    <summary>Apakah saya perlu membuat akun?</summary>
    <p style="margin:0 0 10px">Tidak. Anda cukup mengisi formulir. Sebagai gantinya Anda menerima nomor resi dan PIN untuk melacak aspirasi.</p>
  </details>
  <details>
    <summary>PIN saya hilang, bagaimana?</summary>
    <p style="margin:0 0 10px">PIN tidak disimpan dalam bentuk yang bisa dibaca, jadi tidak dapat dipulihkan. Simpan resi dan PIN saat ditampilkan; Kartu Resi dan laporan bukti membantu menyimpannya.</p>
  </details>
  <details>
    <summary>Gambar apa yang boleh dilampirkan?</summary>
    <p style="margin:0 0 10px">Foto JPG, PNG, atau WebP, maksimal 3 gambar; gambar besar dikecilkan otomatis (tidak perlu dikompres sendiri), baik saat mengirim aspirasi maupun saat membalas pesan Sekretariat. Pratinjau tampil sebelum dikirim sehingga Anda dapat menghapus yang salah.</p>
    <p class="sg"><b>Singkatnya:</b> foto lokasi atau bukti; hindari wajah orang lain, KTP, dan dokumen pribadi.</p>
  </details>
  <details>
    <summary>Apakah data lokasi pada foto ikut terkirim?</summary>
    <p style="margin:0 0 10px">Tidak. Server menghapus data lokasi (EXIF) dari setiap gambar sebelum disimpan.</p>
  </details>
  <details>
    <summary>Bagaimana saya tahu riwayat tiket tidak diubah diam-diam?</summary>
    <p style="margin:0 0 10px">Setiap langkah dicatat dalam log berantai. Di <a href="<?= url('verifikasi.php') ?>">Verifikasi Mandiri</a>, siapa pun dapat memasukkan resi (tanpa PIN) dan melihat peramban menghitung ulang rantainya. Penjelasan lengkap ada di <a href="<?= url('cara-kerja.php') ?>">Cara Kerja</a>.</p>
  </details>
  <details>
    <summary>Apa bedanya anonim dan tidak anonim?</summary>
    <p style="margin:0 0 10px">Pada mode anonim, nama dan kontak tidak disimpan. Anda tetap dapat melacak dan membalas pesan lewat resi dan PIN.</p>
  </details>
  <details>
    <summary>Berapa lama aspirasi ditindaklanjuti?</summary>
    <p style="margin:0 0 10px">Tiap tahap punya batas waktu tanggapan (SLA) yang terlihat di halaman Lacak dan Dinding Transparansi. Batas tiap tahap saat ini <?= e(situs('sla_hari')) ?> hari.</p>
  </details>
  <details>
    <summary>Aspirasi saya bukan urusan DPRD. Apa yang harus dilakukan?</summary>
    <p style="margin:0 0 10px">DPRD mengawasi dan merekomendasikan; perbaikan teknis dilakukan dinas. <a href="<?= url('cek-dulu.php') ?>">Cek Dulu</a> membantu menentukan jalur yang tepat.</p>
  </details>
  <div class="card" style="margin-top:20px">
    <h2>Belum terjawab?</h2>
    <p style="margin:0 0 14px;color:var(--teks-2)">Baca batasan sistem atau hubungi tim.</p>
    <a class="btn" href="<?= url('tentang.php') ?>">Tentang &amp; Batasan</a>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

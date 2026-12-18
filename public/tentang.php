<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Tentang & Batasan',
    'nav'   => '',
    'css'   => [],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">TENTANG &amp; BATASAN</p>
  <h1>Apa yang MANDAT bisa dan tidak bisa lakukan</h1>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Kami menyebut batasnya secara terbuka.</p>
  <div class="g2" style="align-items:start">
    <div class="card">
      <h2>Mengapa MANDAT berbeda</h2>
      <ul>
        <li><b>Perubahan diam-diam pada riwayat terdeteksi.</b> Setiap langkah tiket dirangkai dengan hash dan disegel harian. Bila riwayat, status, atau isi aspirasi diubah di basis data, hasilnya tidak cocok dan tampil di Lacak serta halaman Verifikasi. Ini mendeteksi perubahan, bukan mencegahnya.</li>
        <li><b>Tanpa akun, boleh anonim.</b> Cukup resi dan PIN. Nama dan kontak hanya diisi bila warga mau, dan hanya dilihat Sekretariat.</li>
        <li><b>Terbuka dengan batas.</b> Ringkasan tindak lanjut tampil di Transparansi dan Data Terbuka tanpa data pribadi.</li>
        <li><b>Bukti bisa dibawa.</b> Laporan bukti berbentuk PDF dengan QR untuk pemeriksaan keaslian.</li>
        <li><b>Jujur soal batas.</b> Segel membantu mendeteksi perubahan riwayat, bukan menjamin aspirasi pasti ditindaklanjuti. Lihat bagian di bawah.</li>
      </ul>
    </div>
    <div class="card">
      <h2>Apa itu MANDAT</h2>
      <p style="margin:0;color:var(--teks-2)">Purwarupa untuk <?= e(situs('lembaga')) ?>. <?= situs('simulasi') === '0' ? '' : 'Semua tiket, nama wakil, dan angka pada demo adalah simulasi.' ?></p>
    </div>
    <div class="card">
      <h2>Siapa yang mengelola</h2>
      <p style="margin:0;color:var(--teks-2)">Rancangannya: <?= e(situs('sekretariat')) ?> sebagai operator dan pihak independen sebagai penjaga integritas. Saat ini belum ada kerja sama resmi.</p>
    </div>
    <div class="card">
      <h2>Yang dapat dan tidak dapat dijamin</h2>
      <ul style="margin:0;padding-left:20px;line-height:1.7;color:var(--teks-2)">
        <li>Rantai log membuat perubahan dapat terdeteksi, bukan mustahil dilakukan.</li>
        <li>Cap waktu adalah waktu server, bukan cap waktu hukum.</li>
        <li>Anonim: IP mentah tidak disimpan di basis data; penyedia hosting dapat mencatat log akses.</li>
      </ul>
    </div>
    <div class="card">
      <h2>Privasi singkat</h2>
      <ul style="margin:0;padding-left:20px;line-height:1.7;color:var(--teks-2)">
        <li>Data lokasi pada foto dihapus otomatis.</li>
        <li>Nomor telepon dan NIK pada isi tiket dimasker.</li>
        <li>Isi tampil publik hanya dengan izin pelapor dan penyaringan.</li>
        <li>Lama penyimpanan: <?= e(situs('retensi')) ?></li>
      </ul>
    </div>
<?php if (jdih_url() !== ''): ?>
    <div class="card">
      <h2>MANDAT dan JDIH DPRD</h2>
      <p style="margin:0 0 10px;color:var(--teks-2)"><?= e(situs('lembaga')) ?> sudah punya <a href="<?= e(jdih_url()) ?>" target="_blank" rel="noopener noreferrer">JDIH DPRD</a>, perpustakaan hukum daerah (Perda, keputusan, risalah rapat, naskah akademik) yang juga memuat menu pengajuan aspirasi.</p>
      <p style="margin:0;color:var(--teks-2)">MANDAT tidak menggantikannya. JDIH menjawab "aturan apa yang sudah ada"; MANDAT menambah pelacakan status, riwayat yang keutuhannya bisa diperiksa siapa saja, dan transparansi tindak lanjut. Kedua situs dikelola terpisah dan MANDAT hanya menautkan.</p>
    </div>
<?php endif; ?>
    <div class="card">
      <h2>Aset dan sumber</h2>
      <p style="margin:0;color:var(--teks-2)">Font Plus Jakarta Sans dan JetBrains Mono (lisensi OFL); ikon dan logo buatan sendiri. Sumber hukum: <?= e(situs('dasar_hukum')) ?>.</p>
    </div>
<?php if (situs('nama_tim') !== '' || situs('kontak_tim') !== ''): ?>
    <div class="card">
      <h2>Kontak</h2>
      <p style="margin:0;color:var(--teks-2)"><?= e(trim(situs('nama_tim') . ' ' . situs('kontak_tim'))) ?></p>
    </div>
<?php endif; ?>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

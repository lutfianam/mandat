<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Ketentuan Penggunaan',
    'nav'   => '',
    'css'   => ['pages/stub'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:820px">
<p class="tag">KETENTUAN PENGGUNAAN</p>
<h1>Ketentuan Penggunaan</h1>
<div class="card" style="margin-top:16px">
<h2>Yang boleh disampaikan</h2>
<p>Aspirasi, aduan layanan, dan permintaan informasi terkait pemerintahan daerah. Tulis fakta; sertakan bukti bila ada.</p>
<h2>Yang tidak boleh</h2>
<p>Tuduhan tanpa bukti, ujaran kebencian, data pribadi orang lain (nama lengkap, nomor telepon, NIK), serta gambar yang melanggar hukum, mengandung kekerasan, atau memuat wajah dan dokumen pribadi pihak lain.</p>
<h2>Gambar lampiran</h2>
<p>Anda menyatakan berhak mengirim gambar tersebut. Gambar disaring, data lokasinya dihapus, dan hanya tampil publik bila Anda mengizinkan dan moderasi menyetujui.</p>
<h2>Moderasi</h2>
<p>Isi dapat ditahan dari Dinding Transparansi dengan alasan yang tercatat di log. Penahanan tidak menghapus tiket maupun pelacakannya.</p>
<h2>Batas layanan</h2>
<p>MANDAT adalah purwarupa; belum ada kerja sama resmi dengan lembaga mana pun. Lihat <a href="<?= url('tentang.php') ?>">Tentang &amp; Batasan</a>.<?php if (situs('kontak_tim') !== ''): ?> Kontak: <?= e(situs('kontak_tim')) ?>.<?php endif; ?></p>
</div>
</main>
<?php require INC . '/layout/foot.php'; ?>

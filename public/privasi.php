<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Kebijakan Privasi',
    'nav'   => '',
    'css'   => ['pages/stub'],
];

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:820px">
<p class="tag">KEBIJAKAN PRIVASI</p>
<h1>Kebijakan Privasi</h1>
<div class="card" style="margin-top:16px">
<h2>Data apa yang disimpan</h2>
<p>Isi aspirasi, kategori, kecamatan, dan berkas bukti. Pada mode anonim, nama dan kontak pelapor tidak disimpan.</p>
<h2>Berapa lama disimpan</h2>
<p><?= e(situs('retensi')) ?>.</p>
<h2>Cookie dan "Ingat tiket di perangkat ini"</h2>
<p>MANDAT memakai cookie sesi untuk keamanan formulir dan pelacakan. Bila Anda memilih <b>Ingat tiket ini di perangkat ini</b>, peramban menyimpan sebuah kode acak (cookie <span class="mo">mandat_i</span>, 90 hari, hanya dikirim lewat HTTPS dan tidak terbaca skrip) dan server menyimpan hash-nya. Kode itu hanya membuka tiket tersebut di perangkat itu, tanpa PIN, dan tidak memuat PIN. Itu berarti perangkat tersebut terhubung dengan tiket Anda: jangan pilih di perangkat bersama. Anda bisa mencabutnya kapan saja lewat tombol <b>Lupakan</b> di halaman Lacak, atau dengan menghapus cookie. Pilihan ini bawaannya mati.</p>
<h2>Data yang tidak disimpan</h2>
<p>Alamat IP mentah tidak disimpan di basis data; hanya hash untuk pembatasan laju. Data lokasi pada foto dihapus sebelum diunggah.</p>
<h2>Tampil di Dinding Transparansi</h2>
<p>Isi aspirasi tampil hanya setelah moderasi dan dengan izin pelapor.</p>
</div>
</main>
<?php require INC . '/layout/foot.php'; ?>

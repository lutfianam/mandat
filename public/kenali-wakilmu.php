<?php
require __DIR__ . '/../includes/bootstrap.php';

$page = [
    'title' => 'Kenali Wakilmu',
    'nav'   => 'kenali',
    'css'   => ['pages/kenali'],
    'js'    => ['cari', 'glosarium'],
];

$wil = wilayah();
$gl = [
    'Lembaga dan orangnya' => [
        ['dprd', 'DPRD', 'Dewan Perwakilan Rakyat Daerah', 'Lembaga perwakilan rakyat di tingkat kabupaten/kota. Anggotanya dipilih warga lewat pemilu legislatif. DPRD adalah mitra sejajar bupati dan perangkat daerah dalam menjalankan pemerintahan daerah, bukan bawahan bupati.'],
        ['anggota', 'Anggota DPRD (wakil rakyat)', 'Orang yang Anda pilih', 'Mewakili warga di Dapilnya, tetapi keputusan DPRD diambil bersama-sama, bukan oleh satu orang. Seorang anggota tidak bisa memerintahkan dinas secara langsung. Ia bekerja lewat rapat, pengawasan, dan usulan.'],
        ['fraksi', 'Fraksi', 'Kelompok anggota dari satu partai', 'Anggota dari partai yang sama (atau gabungan partai kecil) berkumpul dalam satu fraksi. Fraksi menyampaikan sikap partai dalam rapat, misalnya saat membahas anggaran.'],
        ['pimpinan', 'Pimpinan DPRD', 'Ketua dan wakil ketua', 'Memimpin rapat dan mengatur jalannya kerja lembaga. Ketua dan wakil ketua berasal dari partai pemenang kursi terbanyak sesuai aturan yang berlaku.'],
        ['setwan', 'Sekretariat DPRD (Setwan)', 'Kantor pendukung DPRD', 'Aparatur sipil yang mengurus administrasi, rapat, dan keuangan DPRD. Pegawai Sekretariat bukan anggota DPRD dan tidak ikut mengambil keputusan.'],
        ['opd', 'OPD (dinas dan badan)', 'Pelaksana di bawah bupati', 'Organisasi Perangkat Daerah: dinas, badan, dan kantor yang melaksanakan pekerjaan teknis seperti memperbaiki jalan atau melayani izin. DPRD mengawasi OPD, tetapi pelaksanaannya tetap di OPD.'],
    ],
    'Pemilihan dan Dapil' => [
        ['dapil', 'Dapil (Daerah Pemilihan)', 'Wilayah tempat Anda memilih wakil', 'Daerah dibagi menjadi beberapa Dapil. Menurut UU Pemilu, Dapil DPRD kabupaten/kota berupa satu kecamatan atau gabungan beberapa kecamatan, dan tiap Dapil memiliki 3 sampai 12 kursi. Pembagiannya ditetapkan KPU kabupaten, dan kecamatan tempat Anda tinggal menentukan Dapil serta wakil Anda. Karena itu aspirasi Anda diarahkan ke wakil dari Dapil Anda.', 'dapil'],
        ['kursi', 'Kursi', 'Jatah wakil rakyat', 'Satu kursi berarti satu anggota DPRD. Dapil dengan penduduk lebih banyak mendapat lebih banyak kursi, sehingga satu Dapil biasanya punya beberapa wakil dari partai berbeda.'],
        ['paw', 'PAW (Pergantian Antarwaktu)', 'Penggantian anggota di tengah masa jabatan', 'Bila anggota berhenti, misalnya meninggal, mengundurkan diri, atau diberhentikan, ia digantikan calon dari partai dan Dapil yang sama dengan perolehan suara berikutnya. Karena itu wakil Anda bisa berganti sebelum pemilu berikutnya.'],
    ],
    'Alat kelengkapan (bagian-bagian DPRD)' => [
        ['komisi', 'Komisi', 'Kelompok kerja menurut bidang', 'DPRD membagi anggotanya ke dalam komisi, masing-masing mengurus bidang tertentu dan bermitra dengan dinas di bidang itu. Komisi membahas rancangan perda, memeriksa anggaran dinas mitranya, mengawasi pelaksanaan program, dan menerima aspirasi warga di bidangnya. Jumlah dan pembagian bidang komisi ditetapkan DPRD dan bisa berbeda antar daerah.', 'komisi'],
        ['bamus', 'Badan Musyawarah (Bamus)', 'Pengatur jadwal rapat', 'Menyusun jadwal dan agenda kerja DPRD, termasuk rapat-rapat penting.'],
        ['bapemperda', 'Bapemperda', 'Badan Pembentukan Perda', 'Menyusun daftar rancangan perda yang akan dibahas dalam setahun dan membantu memeriksa rancangan yang diajukan.'],
        ['banggar', 'Banggar (Badan Anggaran)', 'Membahas APBD secara rinci', 'Bersama pemerintah daerah membahas rancangan APBD dan perubahannya sebelum disahkan.'],
        ['bk', 'Badan Kehormatan', 'Penjaga etika anggota', 'Memeriksa dugaan pelanggaran sumpah, kode etik, dan tata tertib oleh anggota DPRD.'],
        ['pansus', 'Panitia Khusus (Pansus)', 'Tim sementara untuk satu urusan', 'Dibentuk untuk urusan tertentu, misalnya membahas satu rancangan perda yang besar. Bubar setelah tugasnya selesai.'],
    ],
    'Tugas dan cara kerja' => [
        ['legislasi', 'Fungsi legislasi', 'Membuat peraturan daerah', 'DPRD dan bupati membahas serta menyetujui peraturan daerah bersama-sama.'],
        ['anggaran', 'Fungsi anggaran', 'Menyetujui anggaran daerah', 'DPRD bersama bupati membahas dan menetapkan APBD: berapa uang daerah, dari mana, dan untuk apa saja.'],
        ['pengawasan', 'Fungsi pengawasan', 'Memeriksa pelaksanaan', 'DPRD mengawasi pelaksanaan perda, APBD, dan kebijakan bupati. Bila ada yang tidak berjalan, DPRD dapat memanggil dinas dan meminta penjelasan atau perbaikan.'],
        ['perda', 'Perda dan Raperda', 'Aturan daerah dan rancangannya', 'Perda (peraturan daerah) berlaku untuk seluruh warga daerah. Raperda adalah rancangannya sebelum disetujui DPRD dan bupati.'],
        ['apbd', 'APBD', 'Anggaran Pendapatan dan Belanja Daerah', 'Rencana uang masuk dan keluar daerah selama satu tahun. Tanpa persetujuan DPRD, anggaran tidak dapat berjalan.'],
        ['lkpj', 'LKPJ', 'Laporan pertanggungjawaban bupati', 'Laporan tahunan bupati tentang hasil kerjanya. DPRD menilainya dan memberi catatan atau rekomendasi.'],
        ['reses', 'Reses', 'Masa anggota turun ke Dapil', 'Waktu anggota DPRD pulang ke Dapilnya untuk bertemu warga dan menyerap aspirasi, beberapa kali dalam setahun. Hasilnya dilaporkan tertulis.'],
        ['pokir', 'Pokok pikiran (pokir)', 'Usulan hasil reses', 'Kumpulan usulan yang dihimpun anggota DPRD dari warga lewat reses dan kunjungan kerja, lalu dimasukkan sebagai bahan perencanaan pembangunan daerah. Masuknya usulan ke dalam pokir tidak menjamin usulan itu dibiayai.'],
        ['musrenbang', 'Musrenbang', 'Musyawarah perencanaan pembangunan', 'Forum bertingkat (desa/kelurahan, kecamatan, kabupaten/kota) tempat warga dan pemerintah menyusun usulan pembangunan tahunan.'],
        ['rdp', 'RDP dan RDPU', 'Rapat dengar pendapat', 'RDP: komisi mendengar penjelasan dinas mitra. RDPU (umum): komisi mendengar langsung warga, kelompok masyarakat, atau pakar.'],
        ['paripurna', 'Rapat paripurna', 'Rapat seluruh anggota', 'Rapat yang dihadiri seluruh anggota untuk mengambil keputusan penting, misalnya mengesahkan perda atau APBD.'],
        ['kunker', 'Kunjungan kerja', 'Peninjauan lapangan', 'Anggota atau komisi meninjau langsung pelaksanaan program, misalnya jalan, sekolah, atau puskesmas.'],
    ],
    'Hak DPRD' => [
        ['interpelasi', 'Hak interpelasi', 'Meminta keterangan bupati', 'Hak DPRD meminta keterangan bupati tentang kebijakan penting yang berdampak luas.'],
        ['angket', 'Hak angket', 'Menyelidiki', 'Hak DPRD melakukan penyelidikan atas kebijakan bupati yang penting, strategis, dan diduga melanggar aturan.'],
        ['pendapat', 'Hak menyatakan pendapat', 'Menyampaikan sikap resmi', 'Hak DPRD menyatakan pendapat atas kebijakan bupati atau kejadian luar biasa di daerah.'],
    ],
    'Istilah di MANDAT' => [
        ['aspirasi', 'Aspirasi dan pengaduan', 'Usulan atau keluhan Anda', 'Aspirasi adalah usulan atau keluhan tentang kepentingan umum. Pelayanan pribadi yang menjadi urusan dinas (misalnya KTP Anda) lebih cepat bila langsung diurus ke dinasnya. Lewat MANDAT, aspirasi diteruskan ke komisi sesuai bidang.'],
        ['resi', 'Resi dan PIN', 'Nomor tiket dan kunci rahasia Anda', 'Resi adalah nomor tiket aspirasi. PIN adalah kata sandi 8 angka yang hanya diberikan sekali; keduanya diperlukan untuk melacak.'],
        ['segel', 'Segel (hash)', 'Cap digital pada riwayat tiket', 'Kode yang berubah bila riwayat tiket diubah. Dengan membandingkannya, siapa pun dapat memeriksa bahwa riwayat tidak diubah diam-diam.'],
        ['sla', 'SLA (batas waktu tanggapan)', 'Target hari penyelesaian', 'Batas waktu yang ditetapkan untuk menanggapi aspirasi. Tiket yang lewat batas ditandai menunggak.'],
    ],
];
$jumlah_istilah = 0;
foreach ($gl as $g) { $jumlah_istilah += count($g); }

require INC . '/layout/head.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:820px">
  <p class="tag">KENALI WAKILMU</p>
  <h1>Sumpah mereka, bukti kita</h1>
  <p style="margin:0 0 16px;color:var(--teks-2);font-size:17px">Pahami tugas wakil rakyat, lalu lihat bagaimana MANDAT membantu Anda memeriksanya.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px"><a class="btn p" href="<?= url('profil-wakil.php') ?>"><?= icon('kenali') ?>Lihat profil semua wakil</a><a class="btn" href="<?= url('daftar-wakil.php') ?>"><?= icon('peta') ?>Cari wakil per kecamatan</a><a class="btn" href="#glosarium">Glosarium istilah</a></div>
  <details open="">
    <summary>1. DPRD dan Dapil</summary>
    <p style="margin:0 0 10px">DPRD adalah lembaga perwakilan rakyat di tingkat kabupaten/kota. Anggotanya dipilih dari daerah pemilihan (Dapil); kecamatan Anda masuk ke salah satunya.</p>
    <p class="sg"><b>Singkatnya:</b> kecamatan Anda menentukan Dapil dan wakil Anda. <a href="<?= url('index.php#radar') ?>">Cek Dapil saya</a></p>
  </details>
  <details open="">
    <summary>2. Tiga fungsi DPRD</summary>
    <ul style="margin:0 0 10px;padding-left:20px;line-height:1.7">
      <li>Membentuk peraturan daerah bersama kepala daerah</li>
      <li>Menetapkan anggaran daerah (APBD)</li>
      <li>Mengawasi pelaksanaan peraturan, anggaran, dan kebijakan</li>
    </ul>
    <p class="sg"><b>Singkatnya:</b> membuat aturan, menyetujui anggaran, dan mengawasi.</p>
  </details>
  <details>
    <summary>3. Kewajiban terhadap warga</summary>
    <ul style="margin:0 0 10px;padding-left:20px;line-height:1.7">
      <li>Menyerap dan menghimpun aspirasi lewat kunjungan berkala dan reses</li>
      <li>Menampung dan menindaklanjuti aspirasi serta pengaduan</li>
      <li>Membuat laporan tertulis hasil reses</li>
    </ul>
    <p class="sg"><b>Singkatnya:</b> aspirasi Anda wajib ditampung dan ditindaklanjuti.</p>
  </details>
  <details>
    <summary>4. Sumpah/janji anggota</summary>
    <div class="g3" style="margin-bottom:10px">
      <div class="card">
        <p class="tag">IKRAR 1</p>
        <p style="margin:0 0 8px;font-weight:700">Bekerja sesuai aturan, adil untuk semua</p>
        <p style="margin:0;font-size:14px;color:var(--teks-2)">Bukti: alur status dan SLA terbuka</p>
      </div>
      <div class="card">
        <p class="tag">IKRAR 2</p>
        <p style="margin:0 0 8px;font-weight:700">Kepentingan umum di atas kepentingan pribadi</p>
        <p style="margin:0;font-size:14px;color:var(--teks-2)">Bukti: Dinding Transparansi dan rantai log</p>
      </div>
      <div class="card">
        <p class="tag">IKRAR 3</p>
        <p style="margin:0 0 8px;font-weight:700">Suaramu diperjuangkan</p>
        <p style="margin:0;font-size:14px;color:var(--teks-2)">Bukti: Radar Dapil, tiket, pelacakan</p>
      </div>
    </div>
    <p class="sg"><b>Singkatnya:</b> tiga janji, dan tiga fitur untuk memeriksanya.</p>
  </details>
  <details>
    <summary>5. Yang bukan tugas DPRD</summary>
    <p style="margin:0 0 10px">Perbaikan dan pelaksanaan teknis dikerjakan dinas. DPRD mengawasi dan merekomendasikan.</p>
    <p class="sg"><b>Singkatnya:</b> ragu jalurnya? <a href="<?= url('cek-dulu.php') ?>">Buka Cek Dulu</a></p>
  </details>
  <section id="glosarium" aria-labelledby="gl-judul" style="margin-top:32px">
    <p class="tag">GLOSARIUM</p>
    <h2 id="gl-judul" style="margin:0 0 6px">Istilah yang sering membingungkan</h2>
    <p style="margin:0 0 12px;color:var(--teks-2)"><?= (int) $jumlah_istilah ?> istilah dijelaskan dengan bahasa sehari-hari. Ketik untuk mencari, misalnya "dapil", "komisi", atau "reses".</p>
    <label for="gl-cari" style="margin-top:0">Cari istilah</label>
    <input id="gl-cari" class="in" type="search" autocomplete="off" placeholder="Contoh: dapil, komisi, reses">
    <p id="gl-kosong" role="status" class="tag" hidden style="margin:12px 0 0">Istilah tidak ditemukan. Coba kata lain, atau tanyakan lewat Sekretariat.</p>
<?php foreach ($gl as $kelompok => $butir): ?>
    <div class="gl-grup">
      <h3 style="margin:22px 0 8px;font-size:18px"><?= e($kelompok) ?></h3>
<?php foreach ($butir as $b): ?>
      <div class="card gl-item" id="<?= e($b[0]) ?>" data-t="<?= e($b[1] . ' ' . $b[2] . ' ' . $b[3]) ?>" style="margin-bottom:10px">
        <p style="margin:0;font-weight:800;font-size:17px"><?= e($b[1]) ?></p>
        <p class="tag" style="margin:2px 0 8px"><?= e(mb_strtoupper($b[2])) ?></p>
        <p style="margin:0"><?= e($b[3]) ?></p>
<?php if (($b[4] ?? '') === 'dapil'): ?>
        <p style="margin:12px 0 4px;font-weight:700">Pembagian Dapil di <?= e(situs('kabupaten')) ?><?= situs('simulasi') === '0' ? '' : ' (contoh data)' ?></p>
        <ul style="margin:0 0 4px;padding-left:20px;line-height:1.7">
<?php foreach ($wil['dapil'] as $d): ?>
          <li><b><?= e($d['nama']) ?></b>: <?= e(implode(', ', $d['kecamatan']) ?: 'belum ada kecamatan') ?></li>
<?php endforeach; ?>
        </ul>
        <p class="tag" style="margin:6px 0 0">Rujukan resmi: keputusan KPU kabupaten/kota. <a href="<?= url('daftar-wakil.php') ?>">Cari wakil per kecamatan</a></p>
<?php elseif (($b[4] ?? '') === 'komisi'): ?>
        <p style="margin:12px 0 4px;font-weight:700">Komisi di <?= e(situs('lembaga')) ?><?= situs('simulasi') === '0' ? '' : ' (contoh data)' ?></p>
        <ul style="margin:0 0 4px;padding-left:20px;line-height:1.7">
<?php foreach ($wil['komisi'] as $k): ?>
          <li><b><?= e($k['nama']) ?></b>: <?= e($k['bidang']) ?></li>
<?php endforeach; ?>
        </ul>
        <p class="tag" style="margin:6px 0 0">Tulis aspirasi Anda dan MANDAT menyarankan komisi yang sesuai bidangnya. Pembagian resmi mengikuti tata tertib DPRD.</p>
<?php endif; ?>
      </div>
<?php endforeach; ?>
    </div>
<?php endforeach; ?>
  </section>
  <p class="tag" style="margin-top:16px">Sumber: <?= e(situs('dasar_hukum')) ?></p>
</main>
<?php require INC . '/layout/foot.php'; ?>

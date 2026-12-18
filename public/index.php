<?php
require __DIR__ . '/../includes/bootstrap.php';

$ping = peringatan_dini();
$angka = ringkasan_beranda();
$page = [
    'title' => 'Beranda',
    'nav'   => 'beranda',
    'body'  => 'page-beranda',
    'css'   => ['components/radar', 'components/wakil', 'components/lampiran', 'pages/beranda'],
    'js'    => ['lampiran', 'cari', 'wilayah', 'index'],
    'data'  => true,
];

require INC . '/layout/head.php';
?>
<section class="w g2" style="display:grid;grid-template-columns:1.1fr .9fr;gap:56px;align-items:center;padding-top:32px;padding-bottom:64px">
  <div>
    <p class="tag" style="margin:0 0 16px"><?= e(situs('kicker_beranda')) ?></p>
    <h1 style="margin:0;font-size:48px;line-height:1.1;font-weight:800;color:var(--tinta)">Mandat bukan cek kosong lima tahunan.</h1>
    <p style="margin:20px 0 32px;font-size:20px;line-height:1.55;color:var(--teks-2);max-width:520px">Kirim aspirasi ke <?= e(situs('lembaga')) ?>, dapatkan nomor resi, dan pantau tindak lanjutnya secara terbuka.</p>
    <div class="cta" style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn p" href="<?= url('kirim.php') ?>">Kirim aspirasi</a><a class="tautan-aksi" style="align-self:center" href="<?= url('lacak.php') ?>">Sudah punya resi? Lacak</a></div>
    <div style="display:flex;gap:8px;margin-top:28px;flex-wrap:wrap"><span class="chip">Tanpa akun</span><span class="chip">Boleh anonim</span><span class="chip">Resi + PIN</span></div>
  </div>
  <figure style="margin:0;background:#0B1F33;border-radius:24px;padding:24px;color:#E2F2FF">
    <svg viewBox="0 0 400 400" role="img" aria-label="Skema radar Dapil; simpul berdenyut menandai peringatan dini" style="width:100%;display:block">
    <?= radar_dapil($ping ? $ping['dapil'] : null) ?>
    </svg>
    <figcaption style="margin-top:12px;display:flex;gap:12px;align-items:center;flex-wrap:wrap"><?php if ($ping): ?><span style="background:#FBBF24;color:#0B1F33;font-weight:800;font-size:13px;padding:4px 10px;border-radius:6px">PERINGATAN</span><span style="font-size:15px">Dapil <?= (int) $ping['dapil'] ?> · <?= (int) $ping['jumlah'] ?> aspirasi <?= e(strtolower($ping['kategori'])) ?> dalam 7 hari</span><?php else: ?><span style="font-size:15px">Belum ada lonjakan aspirasi dalam 7 hari terakhir.</span><?php endif; ?><span style="font-size:13px;color:#94A3B8;width:100%">Skema ilustrasi, bukan peta resmi.</span></figcaption>
  </figure>
</section>
<?php if ($angka['diterima'] > 0): ?>
<section class="w" style="padding-bottom:32px" aria-label="Angka 30 hari terakhir">
  <div class="strip">
    <div><b><?= (int) $angka['diterima'] ?></b><span>aspirasi diterima, 30 hari terakhir</span></div>
    <div><b><?= (int) $angka['selesai'] ?></b><span>sudah selesai</span></div>
    <div><b><?= $angka['median'] === null ? '–' : e(str_replace('.', ',', (string) $angka['median'])) . ' hari' ?></b><span>median sampai selesai</span></div>
  </div>
</section>
<?php endif; ?>
<section class="w" style="padding-bottom:56px" aria-label="Cara kerja singkat">
  <ol class="langkah3">
    <li><span class="no" aria-hidden="true">1</span><h3>Tulis aspirasi</h3><p>Beberapa menit, boleh dengan foto. Tanpa mendaftar.</p></li>
    <li><span class="no" aria-hidden="true">2</span><h3>Simpan resi dan PIN</h3><p>Nomor tiket Anda, lengkap dengan kartu yang bisa dicetak.</p></li>
    <li><span class="no" aria-hidden="true">3</span><h3>Pantau di Lacak</h3><p>Riwayat bersegel; siapa pun bisa memeriksa keasliannya. <a href="<?= url('cara-kerja.php') ?>">Cara kerja selengkapnya</a></p></li>
  </ol>
</section>
<script type="application/json" id="data-wilayah" data-foto="<?= asset('img/foto-contoh.svg') ?>"><?= wilayah_json() ?></script>
<section id="radar" class="w" style="padding-bottom:64px">
  <div class="card g2" style="display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start">
    <div>
      <h2 style="margin:0 0 8px;font-size:32px;color:var(--tinta)">Siapa wakil saya?</h2>
      <p style="margin:0 0 24px;color:var(--teks-2);font-size:17px;line-height:1.55">Pilih kecamatan Anda. MANDAT menunjukkan daerah pemilihan (Dapil) dan wakilnya. Komisi ditentukan oleh jenis aspirasi, bukan wilayah.</p>
      <label for="kec" style="font-weight:700">Kecamatan Anda</label>
      <select id="kec" name="kecamatan" style="display:block;margin-top:8px;width:100%;min-height:52px;font:inherit;font-size:17px;border:2px solid #0F2942;border-radius:10px;padding:0 12px;background:var(--kartu)">
        <?= opsi_kecamatan() ?>
      </select>
    </div>
    <div style="background:var(--lembut);border:1px solid #CBD5E1;border-radius:12px;padding:20px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><span class="tag">KARTU WAKIL</span><span id="stamp" style="border:2px dashed #9F1239;color:#9F1239;font-weight:800;padding:4px 12px;border-radius:6px;transform:rotate(-3deg)">DAPIL</span></div>
      <div id="wakil-isi" aria-live="polite"><p class="tag">Pilih kecamatan untuk melihat wakilnya.</p></div>
      <p style="margin:12px 0 0;font-size:13px;color:var(--teks-2)">Jadwal reses dan kontak kantor ada di profil tiap wakil.</p>
      <p style="margin:16px 0 0;font-weight:700"><a id="kirim-dapil" href="<?= url('kirim.php') ?>">Kirim aspirasi untuk Dapil 2 →</a><br><a href="<?= url('profil-wakil.php') ?>">Lihat profil wakil →</a><br><a href="<?= url('daftar-wakil.php') ?>">Lihat semua Dapil →</a></p>
    </div>
  </div>
</section>
<section id="kenali" class="w" style="padding-bottom:72px">
  <h2 style="margin:0 0 8px;font-size:32px;color:var(--tinta)">Sumpah mereka, bukti kita</h2>
  <p style="margin:0 0 24px;color:var(--teks-2);font-size:17px">Tiga ikrar anggota DPRD, dan fitur yang membuktikannya.</p>
  <div class="g3" style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px">
    <div class="card">
      <p class="tag" style="margin:0 0 8px">IKRAR 1</p>
      <p style="margin:0 0 16px;font-weight:700;font-size:19px;color:var(--tinta)">Bekerja sesuai aturan, adil untuk semua</p>
      <p style="margin:0;color:var(--teks-2)">Buktinya: alur status dan batas waktu tanggapan yang terbuka</p>
    </div>
    <div class="card">
      <p class="tag" style="margin:0 0 8px">IKRAR 2</p>
      <p style="margin:0 0 16px;font-weight:700;font-size:19px;color:var(--tinta)">Kepentingan umum di atas kepentingan pribadi</p>
      <p style="margin:0;color:var(--teks-2)">Buktinya: Dinding Transparansi dan riwayat yang keutuhannya bisa diperiksa siapa saja</p>
    </div>
    <div class="card">
      <p class="tag" style="margin:0 0 8px">IKRAR 3</p>
      <p style="margin:0 0 16px;font-weight:700;font-size:19px;color:var(--tinta)">Suaramu diperjuangkan</p>
      <p style="margin:0;color:var(--teks-2)">Buktinya: Radar Dapil, tiket, dan pelacakan</p>
    </div>
  </div>
</section>
<?php require INC . '/layout/foot.php'; ?>

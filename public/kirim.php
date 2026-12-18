<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
sesi_mulai('warga');

if (adalah_post()) {
    periksa_csrf();
    $galat = [];
    if (laju_terlampaui('kirim', ip_klien(), KIRIM_MAKS_PER_JAM, 3600)) {
        $galat[] = 'Terlalu banyak aspirasi dari jaringan ini dalam satu jam. Coba lagi nanti.';
    } else {
        [$bersih, $galat] = tiket_validasi($_POST);
        [$gambar, $galat_gambar] = gambar_dari_unggahan('lampiran', LAMPIRAN_MAKS_JUMLAH, LAMPIRAN_MAKS_BYTE);
        $galat = array_merge($galat, $galat_gambar);
        if (!$galat) {
            $tiket = tiket_buat($bersih, $gambar);
            laju_catat('kirim', ip_klien());
            laju_bersihkan();
            if (post_centang('ingat')) {
                $tiket['diingat'] = perangkat_ingat((int) $tiket['id']);
            }
            $_SESSION['kirim_berhasil'] = $tiket;
            $_SESSION['lacak'] = ['tiket_id' => $tiket['id'], 'resi' => $tiket['resi'], 'terakhir' => time()];
            alihkan('kirim-berhasil.php');
        }
    }
    $_SESSION['kirim_galat'] = $galat;
    $_SESSION['kirim_lama'] = ['kecamatan' => post_teks('kecamatan'), 'jalur' => post_teks('jalur'), 'kategori' => post_teks('kategori'),
        'judul' => post_teks('judul'), 'isi' => post_teks('isi'), 'anonim' => post_centang('anonim'), 'nama' => post_teks('nama'), 'kontak' => post_teks('kontak'), 'tampil_publik' => post_centang('tampil_publik')];
    alihkan('kirim.php');
}
$galat_kirim = $_SESSION['kirim_galat'] ?? [];
$lama = $_SESSION['kirim_lama'] ?? [];
unset($_SESSION['kirim_galat'], $_SESSION['kirim_lama']);
$nilai = fn (string $k): string => e((string) ($lama[$k] ?? ''));
$pilih = fn (string $k, string $v): string => (($lama[$k] ?? null) === $v) ? ' selected' : '';

$page = [
    'title' => 'Kirim Aspirasi',
    'nav'   => 'kirim',
    'css'   => ['components/lampiran', 'components/wakil', 'components/fitur'],
    'js'    => ['lampiran', 'cari', 'wilayah', 'kirim', 'kirim-bantu'],
];

require INC . '/layout/head.php';
?>
<script type="application/json" id="data-wilayah" data-foto="<?= asset('img/foto-contoh.svg') ?>"><?= wilayah_json() ?></script>
<script type="application/json" id="data-kategori"><?= json_aman(kategori_kata_kunci()) ?></script>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">KIRIM ASPIRASI</p>
  <h1>Sampaikan aspirasi Anda</h1>
  <p style="margin:0 0 24px;color:var(--teks-2);font-size:17px">Tanpa akun. Anda akan menerima nomor resi untuk melacak tindak lanjutnya.</p>
  <div class="g2" style="grid-template-columns:1.5fr 1fr;align-items:start">
    <div>
    <p id="draf-info" class="b wn" hidden style="display:block;padding:10px 14px;margin:0 0 12px;font-size:14px"><?= icon('berkas', 18) ?> Draf dipulihkan (<span class="draf-waktu"></span>). Tersimpan di peramban ini saja. <button class="btn" type="button" id="draf-hapus" style="min-height:36px;padding:0 10px;margin-left:6px">Hapus draf</button></p>
    <?php if ($galat_kirim): ?>
    <div class="b er" role="alert" style="display:block;padding:12px 14px;margin:0 0 12px;font-size:15px"><b>Aspirasi belum terkirim:</b><ul style="margin:6px 0 0;padding-left:20px"><?php foreach ($galat_kirim as $g): ?><li><?= e((string) $g) ?></li><?php endforeach; ?></ul><span style="font-size:13px">Foto perlu dipilih lagi.</span></div>
    <?php endif; ?>
    <form class="card" id="form-kirim" method="post" action="<?= url('kirim.php') ?>" enctype="multipart/form-data" data-kirim>
      <?= kolom_csrf() ?>
<h2 class="lgk"><span aria-hidden="true">1</span> Ceritakan masalahnya</h2>
      <p class="tag" style="margin:0 0 4px">Tulis seperti bercerita: apa yang terjadi, di mana, sejak kapan.</p>
      <label for="d" style="margin-top:6px">Isi aspirasi</label>
      <textarea id="d" name="isi" class="in" rows="5" required minlength="20" maxlength="5000"><?= $nilai('isi') ?></textarea>
      <p style="margin:6px 0 0;font-size:14px;color:var(--teks-2)">Jangan menulis nama orang, nomor telepon, atau tuduhan tanpa bukti.</p>
      <p id="pii-info" class="pii-info" role="alert" hidden></p>
      <p id="saran-kat" class="saran-kat" role="status" hidden></p>
      <label for="t">Judul singkat</label>
      <input id="t" name="judul" class="in" required maxlength="120" placeholder="Contoh: Saluran irigasi tersumbat" value="<?= $nilai('judul') ?>">
      <h2 class="lgk"><span aria-hidden="true">2</span> Lokasi dan topik</h2>
      <label for="k" style="margin-top:0">Kecamatan</label>
      <select id="k" name="kecamatan" class="in">
          <?= opsi_kecamatan($lama['kecamatan'] ?? null) ?>
        </select>
      <p class="tag" id="info-wilayah" style="margin:8px 0 0">Dapil 2 · Komisi ditentukan oleh kategori</p>
      <p class="tag" style="margin:2px 0 0">Anda tidak perlu hafal istilahnya; kami yang mengarahkan. Dapil = daerah pemilihan wakil Anda. Komisi = bidang kerja DPRD yang menangani topik ini. <a href="<?= url('kenali-wakilmu.php#dapil') ?>">Apa itu Dapil?</a> <a href="<?= url('kenali-wakilmu.php#komisi') ?>">Apa itu Komisi?</a></p>
      <label for="c">Kategori</label>
      <select id="c" name="kategori" class="in" required>
          <?= opsi_kategori($lama['kategori'] ?? null) ?>
        </select>
      <p class="tag" style="margin:6px 0 0"><?= wilayah()['kategori'] ? 'Pilih yang paling dekat dengan topik Anda. Ragu? Pilih "Lainnya"; Sekretariat akan mengarahkannya. Daftar kategori disusun Sekretariat DPRD setempat.' : 'Daftar kategori belum disiapkan Sekretariat. Silakan coba lagi nanti.' ?></p>
      <label for="j">Jalur</label>
      <select id="j" name="jalur" class="in">
        <option value="aspirasi"<?= $pilih('jalur', 'aspirasi') ?>>Aspirasi</option>
        <option value="aduan"<?= $pilih('jalur', 'aduan') ?>>Aduan layanan</option>
        <option value="informasi"<?= $pilih('jalur', 'informasi') ?>>Permintaan informasi</option>
      </select>
      <h2 class="lgk"><span aria-hidden="true">3</span> Foto dan identitas</h2>
      <label for="f" style="margin-top:6px">Foto bukti (opsional)</label>
      <div class="lamp" data-lampiran data-maks="3" data-mb="10" data-sisi="2000">
        <input id="f" class="lamp-in" type="file" name="lampiran[]" accept="image/jpeg,image/png,image/webp" multiple>
        <label for="f" class="lamp-zona"><?= icon('gambar', 28) ?><span>Pilih atau seret gambar ke sini<small>JPG, PNG, atau WebP · maksimal 3 gambar · ukuran besar dikecilkan otomatis</small></span></label>
        <p class="lamp-galat" role="alert" hidden></p>
        <ul class="lamp-daftar" aria-live="polite"></ul>
        <p class="lamp-hit">0 dari 3 gambar dipilih</p>
      </div>
      <p style="margin:6px 0 0;font-size:14px;color:var(--teks-2)">Pratinjau tampil di sini sebelum dikirim; hapus yang tidak perlu. Data lokasi pada foto dihapus otomatis.</p>
      <?php $anonim_aktif = !$lama || !empty($lama['anonim']); ?>
      <label class="ck"><input type="checkbox" name="anonim" value="1" id="anonim"<?= $anonim_aktif ? ' checked' : '' ?>>Kirim sebagai anonim (nama dan kontak tidak disimpan)</label>
      <div id="identitas"<?= $anonim_aktif ? ' hidden' : '' ?>>
        <label for="nama">Nama Anda</label>
        <input id="nama" name="nama" class="in" maxlength="100" autocomplete="name" value="<?= $nilai('nama') ?>">
        <label for="kontak">Kontak (telepon atau surel, boleh dikosongkan)</label>
        <input id="kontak" name="kontak" class="in" maxlength="100" autocomplete="off" value="<?= $nilai('kontak') ?>">
        <p style="margin:6px 0 0;font-size:14px;color:var(--teks-2)">Hanya dilihat Sekretariat untuk menindaklanjuti. Tidak tampil di halaman publik dan tidak masuk log.</p>
      </div>
      <label class="ck"><input type="checkbox" name="ingat" value="1">Ingat tiket ini di perangkat ini selama 90 hari, agar nanti bisa dibuka di Lacak tanpa PIN</label>
      <p class="tag" style="margin:2px 0 10px 28px">Jangan dicentang di komputer atau HP bersama. Yang disimpan hanya kode acak, bukan PIN. Bisa dicabut kapan saja di halaman Lacak.</p>
      <label class="ck"><input type="checkbox" name="tampil_publik" value="1"<?= (!$lama || !empty($lama['tampil_publik'])) ? ' checked' : '' ?>>Tampilkan isi aspirasi saya di Dinding Transparansi bila tidak ditindaklanjuti</label>
      <div class="setuju-kotak" id="setuju-kotak">
        <p class="tag" style="margin:0 0 6px">LANGKAH TERAKHIR</p>
        <label class="ck" style="margin:0"><input type="checkbox" name="setuju" value="1" id="setuju" required aria-describedby="info-kirim"><span>Saya setuju dengan <a href="<?= url('privasi.php') ?>">Kebijakan Privasi</a> (wajib agar aspirasi dapat dikirim)</span></label>
      </div>
      <p class="tag" style="margin:16px 0 0">Setelah terkirim Anda mendapat nomor resi dan PIN. PIN hanya tampil sekali dan tidak bisa dipulihkan.</p>
      <div id="bungkus-kirim" style="margin-top:20px">
        <button class="btn p" type="submit" id="tombol-kirim" style="width:100%;min-height:52px"><?= icon('kirim') ?>Kirim aspirasi</button>
        <p id="info-kirim" class="info-kirim" role="status" hidden>Tombol Kirim aktif setelah Anda mencentang persetujuan Kebijakan Privasi di atas.</p>
      </div>
    </form>
    </div>
    <aside style="display:grid;gap:20px">
      <div class="card">
        <p class="tag" id="kartu-dapil">KARTU WAKIL</p>
        <div id="wakil-isi" aria-live="polite"><p class="tag">Pilih kecamatan untuk melihat wakilnya.</p></div>
        <p style="margin:10px 0 0;font-weight:700"><a href="<?= url('profil-wakil.php') ?>">Lihat profil semua wakil →</a></p>
      </div>
      <div class="card" id="serupa" hidden>
        <h2>Sudah ada aspirasi serupa</h2>
        <p class="tag">YANG SUDAH TAMPIL PUBLIK · DATA SIMULASI</p>
        <ul id="serupa-daftar" style="margin:0 0 10px;padding-left:20px;color:var(--teks-2)"></ul>
        <p style="margin:0;font-size:14px;color:var(--teks-2)">Cek dulu agar tidak dobel. Aspirasi Anda tetap bisa dikirim; Sekretariat menggabungkan yang sama.</p>
        <a href="<?= url('transparansi.php') ?>">Lihat di Dinding Transparansi →</a>
      </div>
      <div class="card">
        <h2>Ragu jalurnya?</h2>
        <p style="margin:0 0 14px;color:var(--teks-2)">DPRD mengawasi dan merekomendasikan; perbaikan teknis dilakukan dinas. Pemandu 3 pertanyaan akan mengarahkan Anda.</p>
        <a class="btn" href="<?= url('cek-dulu.php') ?>">Buka Cek Dulu</a>
      </div>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

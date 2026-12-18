<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

if (adalah_post()) {
    periksa_csrf();
    [$bersih, $galat] = periksa_pengaturan($_POST);
    if ($galat) {
        flash('galat', implode(' ', $galat));
    } else {
        $n = simpan_pengaturan($bersih, $petugas['username']);
        flash('ok', $n > 0 ? $n . ' isian diubah dan dicatat di riwayat.' : 'Tidak ada yang berubah.');
    }
    alihkan('operator/pengaturan.php');
}
$pesan_flash = tampil_flash();

$page = [
    'title' => 'Pengaturan Situs',
    'nav'   => 'op-atur',
    'css'   => ['components/aksi'],
    'js'    => ['aksi'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px;max-width:900px">
  <p class="tag">MEJA OPERATOR · IDENTITAS DAN KONTAK</p>
  <h1>Pengaturan situs</h1>
  <?= $pesan_flash ?>
  <p style="margin:0 0 20px;color:var(--teks-2);font-size:17px">Nama daerah, kontak, dan aturan layanan ditulis sekali di sini dan dipakai seluruh halaman. Untuk memakai MANDAT di daerah lain, cukup ubah isian ini lalu atur Dapil dan Komisi.</p>
  <form class="card" method="post" action="<?= url('operator/pengaturan.php') ?>">
    <?= kolom_csrf() ?>
    <div class="g2" style="gap:0 16px">
        <div><label for="s_jenis_wilayah">Jenis wilayah</label><select id="s_jenis_wilayah" name="jenis_wilayah" class="in"><option value="Kabupaten"<?= situs('jenis_wilayah') === 'Kabupaten' ? ' selected' : '' ?>>Kabupaten</option><option value="Kota"<?= situs('jenis_wilayah') === 'Kota' ? ' selected' : '' ?>>Kota</option></select></div>
        <div><label for="s_kabupaten">Nama kabupaten / kota / provinsi</label><input id="s_kabupaten" name="kabupaten" class="in" value="<?= e(situs('kabupaten')) ?>"></div>
        <div><label for="s_lembaga">Nama lembaga</label><input id="s_lembaga" name="lembaga" class="in" value="<?= e(situs('lembaga')) ?>"></div>
        <div><label for="s_sekretariat">Nama sekretariat</label><input id="s_sekretariat" name="sekretariat" class="in" value="<?= e(situs('sekretariat')) ?>"></div>
        <div><label for="s_alamat">Alamat kantor</label><input id="s_alamat" name="alamat" class="in" value="<?= e(situs('alamat')) ?>"></div>
        <div><label for="s_telepon">Telepon</label><input id="s_telepon" name="telepon" class="in" value="<?= e(situs('telepon')) ?>"></div>
        <div><label for="s_surel">Surel resmi</label><input id="s_surel" name="surel" class="in" value="<?= e(situs('surel')) ?>"></div>
        <div><label for="s_jdih">Alamat JDIH DPRD (opsional)</label><input id="s_jdih" name="jdih_url" class="in" value="<?= e(situs('jdih_url')) ?>" placeholder="https://jdih..."><p class="tag" style="margin:6px 0 0">Bila diisi, tautan ke JDIH muncul di Tentang, Lainnya, dan detail aspirasi.</p></div>
        <div><label for="s_situs_resmi">Situs resmi</label><input id="s_situs_resmi" name="situs_resmi" class="in" value="<?= e(situs('situs_resmi')) ?>"></div>
        <div><label for="s_jam_layanan">Jam layanan</label><input id="s_jam_layanan" name="jam_layanan" class="in" value="<?= e(situs('jam_layanan')) ?>"></div>
        <div><label for="s_zona_waktu">Zona waktu</label><select id="s_zona_waktu" name="zona_waktu" class="in"><option value="WIB"<?= situs('zona_waktu') === 'WIB' ? ' selected' : '' ?>>WIB</option><option value="WITA"<?= situs('zona_waktu') === 'WITA' ? ' selected' : '' ?>>WITA</option><option value="WIT"<?= situs('zona_waktu') === 'WIT' ? ' selected' : '' ?>>WIT</option></select></div>
        <div><label for="s_awalan_resi">Awalan nomor resi (3 huruf)</label><input id="s_awalan_resi" name="awalan_resi" class="in" value="<?= e(situs('awalan_resi')) ?>"></div>
        <div><label for="s_sla_hari">Batas SLA per tahap (hari)</label><input id="s_sla_hari" name="sla_hari" class="in" value="<?= e(situs('sla_hari')) ?>"></div>
        <div><label class="ck"><input type="checkbox" name="tampil_juri" value="1"<?= situs('tampil_juri') === '1' ? ' checked' : '' ?>>Tampilkan akun uji juri di halaman Masuk dan Lacak (matikan pada situs sungguhan)</label></div>
        <div><label for="s_push">Notifikasi ke warga (Web Push)</label><select id="s_push" name="push_aktif" class="in"><option value="auto"<?= push_mode() === 'auto' ? ' selected' : '' ?>>Otomatis (aktif bila situs HTTPS)</option><option value="1"<?= push_mode() === '1' ? ' selected' : '' ?>>Aktif</option><option value="0"<?= push_mode() === '0' ? ' selected' : '' ?>>Nonaktif</option></select>
          <p class="tag" style="margin:6px 0 0">Saat ini: <b><?= push_aktif() ? 'AKTIF' : 'NONAKTIF' ?></b> · <?= adalah_https() ? 'situs HTTPS' : 'situs HTTP (peramban hanya mengizinkan push di HTTPS)' ?> · <?= push_mampu() ? 'server siap' : 'server belum siap (butuh openssl dan curl)' ?> · <?= (int) push_jumlah() ?> perangkat terdaftar. Isi notifikasi hanya "ada pembaruan"; tidak memuat data pribadi.</p></div>
        <div><label for="s_retensi">Lama penyimpanan data</label><input id="s_retensi" name="retensi" class="in" value="<?= e(situs('retensi')) ?>"></div>
        <div><label for="s_dasar_hukum">Dasar hukum</label><input id="s_dasar_hukum" name="dasar_hukum" class="in" value="<?= e(situs('dasar_hukum')) ?>"></div>
        <div><label for="s_nama_tim">Nama tim pengelola</label><input id="s_nama_tim" name="nama_tim" class="in" value="<?= e(situs('nama_tim')) ?>"></div>
        <div><label for="s_kontak_tim">Kontak tim pengelola</label><input id="s_kontak_tim" name="kontak_tim" class="in" value="<?= e(situs('kontak_tim')) ?>"></div>
        <div><label for="s_kicker_beranda">Teks kecil di atas judul Beranda</label><input id="s_kicker_beranda" name="kicker_beranda" class="in" value="<?= e(situs('kicker_beranda')) ?>"></div>
        <div><label for="s_footer_catatan">Catatan footer</label><input id="s_footer_catatan" name="footer_catatan" class="in" value="<?= e(situs('footer_catatan')) ?>"></div>
    </div>
    <button class="btn p" type="submit" style="margin-top:20px"><?= icon('cek-ok') ?>Simpan dan catat riwayat</button>
    <p style="margin:8px 0 0;font-size:14px;color:var(--teks-2)">Isian yang dikosongkan tidak ditampilkan kepada warga.</p>
  </form>
</main>
<?php require INC . '/layout/foot.php'; ?>

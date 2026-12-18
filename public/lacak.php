<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
sesi_mulai('warga');

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    if ($aksi === 'masuk') {
        $galat = lacak_masuk(post_teks('resi'), post_teks('pin'));
        if ($galat !== null) {
            flash('galat', $galat);
        }
    } elseif ($aksi === 'buka_ingat') {
        if (laju_terlampaui('lacak-ip', ip_klien(), 30, 900)) {
            flash('galat', 'Terlalu banyak percobaan. Tunggu 15 menit, lalu coba lagi.');
        } elseif (!perangkat_buka((int) post_teks('id'))) {
            laju_catat('lacak-ip', ip_klien());
            flash('galat', 'Tiket ini tidak lagi diingat di perangkat ini. Masukkan resi dan PIN.');
        }
    } elseif ($aksi === 'lupa_ingat') {
        perangkat_lupa((int) post_teks('id'));
        flash('ok', 'Tiket dilupakan di perangkat ini. Untuk membukanya lagi, masukkan resi dan PIN.');
    } elseif ($aksi === 'lupa_semua') {
        perangkat_lupa_semua();
        flash('ok', 'Semua tiket dilupakan di perangkat ini.');
    } elseif ($aksi === 'ingat_sekarang') {
        $t = lacak_tiket();
        if (!$t) {
            flash('galat', 'Sesi pelacakan berakhir. Masukkan resi dan PIN lagi.');
        } else {
            perangkat_ingat((int) $t['id']);
            flash('ok', 'Tiket ini diingat di perangkat ini selama 90 hari.');
        }
    } elseif ($aksi === 'keluar') {
        lacak_keluar();
        flash('ok', 'Sesi pelacakan ditutup.');
    } elseif ($aksi === 'nilai') {
        $t = lacak_tiket();
        if (!$t) {
            flash('galat', 'Sesi pelacakan berakhir. Masukkan resi dan PIN lagi.');
        } else {
            $galat = penilaian_simpan((int) $t['id'], (int) post_teks('nilai'));
            flash($galat ? 'galat' : 'ok', $galat ?? 'Terima kasih atas penilaian Anda.');
        }
    } elseif ($aksi === 'pesan') {
        $t = lacak_tiket();
        if (!$t) {
            flash('galat', 'Sesi pelacakan berakhir. Masukkan resi dan PIN lagi.');
        } elseif (laju_terlampaui('pesan', (string) $t['resi'], PESAN_MAKS_PER_JAM, 3600)) {
            flash('galat', 'Terlalu banyak pesan dalam satu jam. Coba lagi nanti.');
        } else {
            $isi = post_teks('pesan');
            [$gambar, $galat_gambar] = gambar_dari_unggahan('lampiran', LAMPIRAN_MAKS_JUMLAH, LAMPIRAN_MAKS_BYTE);
            $galat = $galat_gambar ? implode(' ', $galat_gambar) : pesan_validasi($isi, count($gambar));
            if ($galat) {
                flash('galat', $galat);
            } else {
                pesan_tambah((int) $t['id'], 'pelapor', $isi, $gambar);
                laju_catat('pesan', (string) $t['resi']);
                flash('ok', 'Pesan terkirim.');
            }
        }
    }
    alihkan('lacak.php');
}

$tiket = lacak_tiket();
$diingat = perangkat_daftar();
$tiket_diingat = $tiket && in_array((int) $tiket['id'], array_map('intval', array_column($diingat, 'id')), true);
header('Cache-Control: no-store');

$page = [
    'title' => 'Lacak Aspirasi',
    'nav'   => 'lacak',
    'css'   => ['pages/lacak', 'components/lampiran', 'components/fitur'],
    'js'    => ['lampiran', 'lacak', 'push'],
];

require INC . '/layout/head.php';
$pesan_flash = tampil_flash();
if ($tiket) {
    $keutuhan = rantai_periksa_tiket((int) $tiket['id']);
    $linimasa = tiket_linimasa((int) $tiket['id'], $keutuhan);
    $langkah = $keutuhan['langkah'];
    $hash_akhir = $langkah ? (string) $langkah[count($langkah) - 1]['hash'] : '';
    $daftar_pesan = pesan_daftar((int) $tiket['id']);
    $lampiran_awal = lampiran_daftar((int) $tiket['id']);
    $sla = sla_info((string) $tiket['status'], (string) $tiket['batas_sla'], null, (int) $tiket['menunggu_warga'] === 1);
}
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag">LACAK</p>
  <h1>Lacak aspirasi</h1>
  <?= $pesan_flash ?>
<?php
$daftar_perangkat = function (array $daftar, string $judul, string $ket, bool $semua): void { ?>
  <div class="card" style="margin:16px 0 0">
    <h2 style="margin-top:0"><?= e($judul) ?></h2>
    <p class="tag" style="margin:0 0 10px"><?= e($ket) ?></p>
    <ul style="list-style:none;margin:0;padding:0;display:grid;gap:10px">
<?php foreach ($daftar as $d): ?>
      <li style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:space-between;border:1px solid var(--garis);border-radius:12px;padding:10px 12px">
        <span><b class="mo"><?= e($d['resi']) ?></b> <span class="b"><?= e($d['status']) ?></span><br><span class="tag"><?= e(mb_strimwidth((string) $d['judul'], 0, 60, '…')) ?> · <?= e(waktu_tampil((string) $d['dibuat_pada'])) ?></span></span>
        <span style="display:flex;gap:8px;flex-wrap:wrap">
          <form method="post" action="<?= url('lacak.php') ?>"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="buka_ingat"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn p" type="submit">Buka</button></form>
          <form method="post" action="<?= url('lacak.php') ?>"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="lupa_ingat"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn" type="submit">Lupakan</button></form>
        </span>
      </li>
<?php endforeach; ?>
    </ul>
    <form method="post" action="<?= url('lacak.php') ?>" style="margin-top:12px"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="lupa_semua"><button class="btn" type="submit">Lupakan semua di perangkat ini</button></form>
    <p class="tag" style="margin:10px 0 0">Bukan perangkat pribadi? Pilih "Lupakan semua" sebelum pergi.</p>
  </div>
<?php };
if (!$tiket && $diingat) {
    $daftar_perangkat($diingat, 'Tiket di perangkat ini', 'Dibuka tanpa PIN karena Anda memilih mengingatnya di perangkat ini.', true);
}
$lain = array_values(array_filter($diingat, fn($d) => !$tiket || (int) $d['id'] !== (int) $tiket['id']));
if ($tiket && $lain) {
    echo '<details style="margin:16px 0 0"><summary class="btn">Tiket lain di perangkat ini (' . count($lain) . ')</summary>';
    $daftar_perangkat($lain, 'Tiket lain di perangkat ini', 'Membuka tiket lain tidak perlu PIN. Sesi tiket ini akan diganti.', true);
    echo '</details>';
}
?>
<?php if (!$tiket): ?>
  <div class="g2" style="grid-template-columns:1.1fr .9fr;align-items:start;margin:16px 0 20px">
<?php endif; ?>
  <form class="card" method="post" action="<?= url('lacak.php') ?>" style="margin:<?= $tiket ? '16px 0 20px' : '0' ?>">
    <?= kolom_csrf() ?>
    <input type="hidden" name="aksi" value="masuk">
    <div class="g2" style="grid-template-columns:<?= $tiket ? '1fr 1fr auto' : '1fr' ?>;align-items:end">
      <div>
        <label for="r" style="margin-top:0">Nomor resi</label>
        <input id="r" name="resi" class="in mo" autocomplete="off" required maxlength="20" placeholder="<?= e(situs('awalan_resi') ?: 'MND') ?>-XXXXXXXX" value="<?= e(preg_match('/^[A-Za-z]{2,5}-[A-Za-z0-9]{8}$/', (string) ($_GET['resi'] ?? '')) ? strtoupper((string) $_GET['resi']) : '') ?>">
      </div>
      <div>
        <label for="n" style="margin-top:0">PIN</label>
        <input id="n" name="pin" class="in" type="password" autocomplete="off" required inputmode="numeric" maxlength="8">
      </div>
      <button class="btn p" type="submit"><?= icon('lacak') ?>Lacak</button>
    </div>
    <p class="tag" style="margin:12px 0 0">Punya Kartu Resi? Arahkan kamera HP ke QR di kartu. Halaman ini terbuka dengan nomor resi terisi, tinggal ketik PIN.</p>
    <p class="tag" style="margin:12px 0 0">Lupa PIN? PIN tidak dapat dipulihkan atau diatur ulang, demi keamanan dan agar pelapor anonim tetap anonim. Aspirasi Anda tetap diproses oleh Sekretariat. Bila perlu, kirim aspirasi baru dan sebutkan nomor resi lama di isinya.</p>
    <p style="margin:12px 0 0"><a href="<?= url('verifikasi.php') ?>"><?= icon('perisai', 18) ?> Periksa keutuhan riwayat tiket tanpa PIN →</a></p>
  </form>
<?php if (!$tiket): ?>
  <aside class="contoh-kosong" aria-label="Contoh tampilan hasil pelacakan">
    <p class="tag" style="margin:0">CONTOH YANG AKAN ANDA LIHAT</p>
    <ol>
      <li><b>Diterima</b><small>Tercatat dan tersegel</small></li>
      <li><b>Diverifikasi Komisi</b><small>Diarahkan ke Komisi yang menangani</small></li>
      <li><b>Dalam proses</b><small>Ditindaklanjuti, lengkap dengan catatan petugas</small></li>
      <li class="nanti"><b>Selesai</b><small>Menunggu</small></li>
    </ol>
    <p class="tag" style="margin:0">Setiap langkah punya kode segel yang dapat diperiksa siapa pun. Contoh ini hanya ilustrasi, bukan tiket asli.</p>
  </aside>
  </div>
<?php endif; ?>
<?php if (situs('tampil_juri') === '1' && situs('uji_warga_resi') !== ''): ?>
  <p class="tag" style="margin:12px 0 0">Untuk juri (data simulasi): resi <span class="mo"><?= e(situs('uji_warga_resi')) ?></span> · PIN <span class="mo"><?= e(situs('uji_warga_pin')) ?></span></p>
<?php endif; ?>
<?php if ($tiket): ?>
<?php if (menunggu_aktif($tiket)): ?>
  <p class="b wn" role="status" style="display:flex;gap:8px;align-items:center;padding:12px 14px;font-size:16px;margin:16px 0 0"><?= icon('peringatan', 20) ?> Sekretariat menunggu informasi tambahan dari Anda. Baca pertanyaannya di "Pesan dengan Sekretariat" di bawah, lalu balas. Batas waktu tanggapan dijeda sampai Anda menjawab.</p>
<?php endif; ?>
  <div class="card" id="aspirasi-anda" style="margin:16px 0 20px">
    <p class="tag" style="margin:0 0 6px">ASPIRASI ANDA · <?= e((string) $tiket['resi']) ?></p>
    <h2 style="margin:0 0 8px;overflow-wrap:anywhere"><?= e((string) $tiket['judul']) ?></h2>
    <p style="margin:0 0 10px;overflow-wrap:anywhere"><?= nl2br(e((string) $tiket['isi'])) ?></p>
    <p class="tag" style="margin:0"><?= e((string) $tiket['kecamatan']) ?> · <?= e((string) $tiket['kategori']) ?> · <?= e(ucfirst((string) $tiket['jalur'])) ?> · dikirim <?= e(waktu_tampil((string) $tiket['dibuat_pada'])) ?></p>
<?php if ($lampiran_awal): ?>
    <p class="tag" style="margin:14px 0 6px">LAMPIRAN ANDA</p><?= lampiran_html($lampiran_awal) ?>
<?php endif; ?>
  </div>
  <div class="g2" style="grid-template-columns:1.4fr 1fr;align-items:start">
    <div class="card">
      <span class="b <?= $tiket['status'] === 'Selesai' ? 'ok' : 'wn' ?>"><?= e($tiket['status']) ?></span>
      <span class="tag">Dapil <?= (int) $tiket['dapil'] ?> · Komisi <?= e((string) $tiket['komisi_kode']) ?> · <?= e($sla['teks']) ?></span>
      <ol class="tl">
<?php $sebelumnya = (string) $tiket['dibuat_pada']; foreach ($linimasa as $i => $l): ?>
        <li class="d"><b><?= e($l['status']) ?></b><br><span class="tag"><?= e(waktu_tampil((string) $l['dibuat_pada'])) ?> · <?= e($l['pelaku']) ?><?= $i > 0 ? (langkah_tepat_waktu($sebelumnya, (string) $l['dibuat_pada']) ? ' · tepat waktu' : ' · melewati SLA') : '' ?></span><br><span style="font-size:14px;color:var(--teks-2)"><?php if ($l['catatan_tampil']): ?>Catatan: <?= e($l['catatan']) ?><?php else: ?>Catatan ditahan sampai riwayat ini diperiksa Sekretariat.<?php endif; ?></span><?php if ($l['hash']): ?><br><span class="tag mo">segel <?= hash_tampil((string) $l['hash']) ?></span><?php endif; ?><br><span class="tag">Segel harian: <?= e(segel_label((string) $l['segel'])) ?></span></li>
<?php $sebelumnya = (string) $l['dibuat_pada']; endforeach; ?>
<?php if ($tiket['status'] !== 'Selesai'): ?>
        <li><b>Selesai</b><br><span class="tag">menunggu</span></li>
<?php endif; ?>
      </ol>
<?php if ($keutuhan['utuh']): ?>
      <p style="margin:12px 0 0"><span class="b ok">Riwayat utuh, tidak ada perubahan yang terdeteksi</span><br><span class="tag"><?= e(segel_ringkasan_teks($keutuhan['segel'])) ?></span></p>
<?php else: ?>
      <p class="b er" role="alert" style="display:block;margin:12px 0 0;padding:12px 14px;font-size:16px">Riwayat tidak cocok dengan segel. Hubungi sekretariat dengan menyebut nomor resi <b class="mo"><?= e((string) $tiket['resi']) ?></b>. Aspirasi Anda tetap tercatat, dan petugas akan memeriksa riwayat ini.</p>
<?php foreach ($keutuhan['masalah'] as $m): ?>
      <p class="tag" style="margin:6px 0 0"><?= e($m) ?></p>
<?php endforeach; ?>
<?php endif; ?>
      <p style="margin:12px 0 0"><span class="tag">Segel terakhir: <?= hash_tampil($hash_akhir) ?></span><br><a href="<?= e(url('verifikasi.php?resi=' . rawurlencode((string) $tiket['resi']))) ?>">Verifikasi Mandiri</a></p>
    </div>
    <div class="card">
      <span class="st"><?= e(strtoupper((string) $tiket['status'])) ?></span>
      <p class="tag" style="margin:16px 0 4px">KARTU RESI</p>
      <p class="mo" style="margin:0;font-size:22px;font-weight:700;color:var(--tinta)"><?= e($tiket['resi']) ?></p>
      <p style="margin:4px 0 14px;color:var(--teks-2);font-size:14px">PIN disimpan oleh Anda. Simpan juga kode segel ini (sidik jari digital riwayat tiket) untuk pemeriksaan mandiri:</p>
      <p class="mo" style="word-break:break-all;font-size:13px;margin:0 0 14px"><?= e($hash_akhir) ?></p>
      <div class="qr-svg"><?= qr_svg(alamat_mutlak('lacak.php?resi=' . rawurlencode((string) $tiket['resi'])), 'Kode QR berisi alamat Lacak dan nomor resi. PIN tidak ada di dalamnya.') ?></div>
      <p style="margin:6px 0 0;font-size:13px;color:var(--teks-2)">QR berisi alamat Lacak dan resi saja. PIN tidak pernah ada di QR.</p>
      <div style="display:flex;gap:8px;margin-top:14px;flex-wrap:wrap"><button class="btn" type="button" data-salin="<?= e($tiket['resi']) ?>"><?= icon('salin', 18) ?><span>Salin resi</span></button><button class="btn" type="button" data-salin="<?= e($hash_akhir) ?>"><?= icon('salin', 18) ?><span>Salin kode segel</span></button></div>
      <a class="btn p" href="<?= url('laporan.php?format=pdf') ?>" style="width:100%;margin-top:14px"><?= icon('berkas', 18) ?>Unduh laporan bukti (PDF)</a>
      <a class="btn" href="<?= url('laporan.php') ?>" target="_blank" rel="noopener" style="width:100%;margin-top:8px">Lihat atau cetak di layar</a>
      <p style="margin:8px 0 0;font-size:14px;color:var(--teks-2)">Simpan sebagai bukti bila aspirasi hilang. Memuat isi, riwayat lengkap, dan kode segel.</p>
      <form method="post" action="<?= url('lacak.php') ?>" style="margin-top:12px"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="keluar"><button class="btn" type="submit">Akhiri sesi pelacakan</button></form>
<?php if ($tiket_diingat): ?>
      <form method="post" action="<?= url('lacak.php') ?>" style="margin-top:8px"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="lupa_ingat"><input type="hidden" name="id" value="<?= (int) $tiket['id'] ?>"><button class="btn" type="submit">Lupakan tiket ini di perangkat ini</button></form>
<?php else: ?>
      <form method="post" action="<?= url('lacak.php') ?>" style="margin-top:8px"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="ingat_sekarang"><button class="btn" type="submit">Ingat tiket ini di perangkat ini (90 hari)</button></form>
      <p style="margin:6px 0 0;font-size:13px;color:var(--teks-2)">Jangan dipakai di perangkat bersama. Yang disimpan hanya kode acak, bukan PIN.</p>
<?php endif; ?>
    </div>
  </div>
<?php if ($tiket['status'] === 'Selesai' && $tiket['digabung_ke'] === null): $nilai_saya = penilaian_tiket((int) $tiket['id']); ?>
  <div class="card" style="margin-top:20px">
    <h2>Seberapa puas Anda?</h2>
<?php if ($nilai_saya !== null): ?>
    <p style="margin:0">Terima kasih. Penilaian Anda: <b><?= (int) $nilai_saya ?> dari 5</b>.</p>
<?php else: ?>
    <p class="tag">SATU KALI SAJA · TIDAK MEMBUKA IDENTITAS</p>
    <form method="post" action="<?= url('lacak.php') ?>"><?= kolom_csrf() ?><input type="hidden" name="aksi" value="nilai">
      <fieldset class="nilai"><legend class="tag">1 = sangat kurang, 5 = sangat puas</legend>
<?php for ($n = 1; $n <= 5; $n++): ?><label><input type="radio" name="nilai" value="<?= $n ?>" required><span><?= $n ?></span></label>
<?php endfor; ?>
      </fieldset>
      <button class="btn p" type="submit" style="margin-top:12px">Kirim penilaian</button>
    </form>
<?php endif; ?>
  </div>
<?php endif; ?>
<?= push_kartu_html() ?>
  <div class="card" style="margin-top:20px">
    <h2>Pesan dengan Sekretariat</h2>
    <p class="tag">Tanpa membuka identitas. Muat ulang untuk melihat balasan baru.</p>
    <div class="chat" id="chat" aria-live="polite">
<?php if (!$daftar_pesan): ?>
      <p class="tag">Belum ada pesan.</p>
<?php endif; ?>
<?php foreach ($daftar_pesan as $p): $anda = $p['pengirim'] === 'pelapor'; ?>
      <div class="bub<?= $anda ? ' anda' : '' ?>">
        <p class="tag" style="margin:0 0 4px"><?= $anda ? 'ANDA' : 'SEKRETARIAT' ?> · <?= e(waktu_tampil((string) $p['dibuat_pada'])) ?></p>
        <?php if ($p['isi'] !== ''): ?><p><?= nl2br(e($p['isi'])) ?></p><?php endif; ?>
        <?= lampiran_html($p['lampiran']) ?>
      </div>
<?php endforeach; ?>
    </div>
    <form id="form-pesan" method="post" action="<?= url('lacak.php') ?>" enctype="multipart/form-data">
      <?= kolom_csrf() ?>
      <input type="hidden" name="aksi" value="pesan">
      <label for="ps" style="margin-top:0">Tulis pesan</label>
      <textarea id="ps" name="pesan" class="in" rows="3" maxlength="1000"></textarea>
      <label for="pf">Lampirkan gambar (opsional)</label>
      <div class="lamp" data-lampiran data-maks="3" data-mb="10" data-sisi="2000">
        <input id="pf" class="lamp-in" type="file" name="lampiran[]" accept="image/jpeg,image/png,image/webp" multiple>
        <label for="pf" class="lamp-zona"><?= icon('klip', 28) ?><span>Lampirkan gambar<small>JPG, PNG, atau WebP · maksimal 3 gambar · ukuran besar dikecilkan otomatis</small></span></label>
        <p class="lamp-galat" role="alert" hidden></p>
        <ul class="lamp-daftar" aria-live="polite"></ul>
        <p class="lamp-hit">0 dari 3 gambar dipilih</p>
      </div>
      <p id="ps-galat" class="lamp-galat" role="alert" hidden></p>
      <button class="btn p" type="submit" style="margin-top:12px"><?= icon('pesan') ?>Kirim pesan</button>
    </form>
  </div>
<?php endif; ?>
</main>
<?php require INC . '/layout/foot.php'; ?>

<?php
require __DIR__ . '/../../includes/bootstrap.php';
$petugas = wajib_masuk('operator');
batasi_metode();

$id = (int) ($_GET['id'] ?? 0);
$tiket = $id > 0 ? tiket_dari_id($id) : null;
if (!$tiket) {
    tampilkan_galat(404, true);
}
$alamat = 'operator/tiket.php?id=' . $id;

if (adalah_post()) {
    periksa_csrf();
    $aksi = post_teks('aksi');
    if ($aksi === 'balas') {
        [$gambar, $galat_gambar] = gambar_dari_unggahan('lampiran', LAMPIRAN_MAKS_JUMLAH, LAMPIRAN_MAKS_BYTE);
        $isi = post_teks('pesan');
        $galat = $galat_gambar ? implode(' ', $galat_gambar) : pesan_validasi($isi, count($gambar));
        if ($galat) {
            flash('galat', $galat);
        } else {
            pesan_tambah($id, 'sekretariat', $isi, $gambar);
            flash('ok', 'Balasan terkirim.');
        }
    } elseif ($aksi === 'status') {
        $galat = tiket_ubah_status($id, post_teks('status'), post_teks('catatan'));
        flash($galat ? 'galat' : 'ok', $galat ?? 'Status diubah dan dicatat di log.');
    } elseif ($aksi === 'minta_info') {
        $galat = tiket_minta_info($id, post_teks('pesan_info'));
        flash($galat ? 'galat' : 'ok', $galat ?? 'Permintaan terkirim. SLA dijeda sampai pelapor menjawab atau Anda melanjutkan.');
    } elseif ($aksi === 'lanjut') {
        $galat = tiket_lanjutkan($id);
        flash($galat ? 'galat' : 'ok', $galat ?? 'Tiket dilanjutkan. SLA dimulai lagi.');
    } elseif ($aksi === 'tayang' || $aksi === 'tahan') {
        $galat = tiket_moderasi($id, $aksi, post_teks('alasan'));
        flash($galat ? 'galat' : 'ok', $galat ?? ($aksi === 'tayang' ? 'Isi ditayangkan.' : 'Isi ditahan.'));
    } elseif ($aksi === 'gabung') {
        $galat = tiket_gabung($id, post_teks('resi_tujuan'));
        flash($galat ? 'galat' : 'ok', $galat ?? 'Tiket digabung dan dicatat di log kedua tiket.');
    } elseif ($aksi === 'catatan') {
        $galat = catatan_tambah($id, 'Operator', post_teks('isi'));
        flash($galat ? 'galat' : 'ok', $galat ?? 'Catatan internal disimpan.');
    } elseif ($aksi === 'buang') {
        $lamp_id = (int) post_teks('id');
        $milik = db_nilai('SELECT COUNT(*) FROM lampiran WHERE id = ? AND tiket_id = ?', [$lamp_id, $id]);
        $galat = $milik ? lampiran_buang($lamp_id, post_teks('alasan'), $petugas) : 'Lampiran tidak ditemukan.';
        flash($galat ? 'galat' : 'ok', $galat ?? 'Lampiran dibuang dan dicatat.');
    } else {
        flash('galat', 'Aksi tidak dikenal.');
    }
    alihkan($alamat);
}

pesan_tandai_dibaca($id);
$daftar_pesan = pesan_daftar($id);
$lampiran_awal = lampiran_daftar($id);
$keutuhan = rantai_periksa_tiket($id);
$linimasa = tiket_linimasa($id, $keutuhan);
$catatan = catatan_daftar($id);
$templat = balasan_daftar();
$pii = pii_deteksi((string) $tiket['judul'] . "\n" . (string) $tiket['isi']);
$jml_dukungan = dukungan_jumlah($id);
$jml_gabungan = tiket_jumlah_gabungan($id);
$induk = $tiket['digabung_ke'] !== null ? tiket_dari_id((int) $tiket['digabung_ke']) : null;
$sla = sla_info((string) $tiket['status'], (string) $tiket['batas_sla'], null, (int) $tiket['menunggu_warga'] === 1);
$opsi_status = status_berikut((string) $tiket['status']);
$pesan_flash = tampil_flash();
if ((int) $tiket['tampil_publik'] !== 1) {
    $pub = ['', 'Tidak tampil', 'Pelapor tidak mengizinkan isi tampil publik.'];
} elseif ($tiket['moderasi'] === 'tayang') {
    $pub = ['ok', 'Tayang', 'Isi tampil di Dinding Transparansi.'];
} elseif ($tiket['moderasi'] === 'ditahan') {
    $pub = ['er', 'Ditahan', 'Alasan: ' . (string) $tiket['alasan_tahan']];
} else {
    $pub = ['wn', 'Menunggu moderasi', 'Pelapor mengizinkan isi tampil. Periksa data pribadi yang lolos penyaringan sebelum menayangkan.'];
}

$page = [
    'title' => 'Detail Tiket',
    'nav'   => 'op-tiket',
    'css'   => ['pages/lacak', 'components/lampiran', 'components/table', 'components/aksi'],
    'js'    => ['lampiran', 'lacak', 'aksi', 'balasan'],
];

require INC . '/layout/head.php';
require INC . '/layout/petugas-operator.php';
?>
<main class="w" style="padding-top:12px;padding-bottom:40px">
  <p class="tag"><a href="<?= url('operator/index.php') ?>">MEJA OPERATOR</a> › TIKET</p>
  <?= $pesan_flash ?>
  <?= form_aksi() ?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <h1 style="margin:0" class="mo"><?= e($tiket['resi']) ?></h1>
    <span><span class="b <?= e($sla['kelas']) ?>"><?= e($sla['teks']) ?></span> <span class="b"><?= e($tiket['status']) ?></span></span>
  </div>
  <div class="g2" style="grid-template-columns:1.4fr 1fr;align-items:start">
    <div style="display:grid;gap:20px">
      <div class="card">
        <p class="tag">DAPIL <?= (int) $tiket['dapil'] ?> · KOMISI <?= e((string) $tiket['komisi_kode']) ?> · <?= e(strtoupper((string) $tiket['jalur'])) ?> · <?= e(waktu_tampil((string) $tiket['dibuat_pada'])) ?> · <?= e(strtoupper((string) $tiket['kecamatan'])) ?></p>
        <h2><?= e($tiket['judul']) ?></h2>
<?php if ($pii): ?>
        <p class="b er" role="alert" style="display:block;padding:10px 12px;font-size:14px"><?= icon('perisai', 18) ?> Terdeteksi pola data pribadi (<?= e(implode(', ', $pii)) ?>). Periksa sebelum menayangkan di Dinding Transparansi.</p>
<?php endif; ?>
<?php if ($induk): ?>
        <p class="b wn" style="display:block;padding:10px 12px;font-size:14px">Tiket ini digabung ke <a class="mo" href="<?= e(url('operator/tiket.php?id=' . (int) $induk['id'])) ?>"><?= e($induk['resi']) ?></a>.</p>
<?php endif; ?>
        <p class="tag">PELAPOR: <?= (int) $tiket['anonim'] === 1 ? 'ANONIM' : e((string) $tiket['nama_pelapor']) . ((string) $tiket['kontak_pelapor'] !== '' ? ' · ' . e((string) $tiket['kontak_pelapor']) : '') ?></p>
<?php if ($jml_dukungan > 0 || $jml_gabungan > 0): ?>
        <p class="tag"><?= $jml_dukungan ?> DUKUNGAN "SAYA JUGA MENGALAMI" · <?= $jml_gabungan ?> LAPORAN DIGABUNG KE TIKET INI</p>
<?php endif; ?>
        <p style="margin:0 0 12px"><?= nl2br(e($tiket['isi'])) ?></p>
        <?php if ($lampiran_awal): ?>
        <p class="tag">LAMPIRAN PELAPOR · <?= count($lampiran_awal) ?> GAMBAR</p>
        <div class="bub-img">
<?php foreach ($lampiran_awal as $l): ?>
          <figure class="lamp-fig">
<?php if ($l['dibuang_pada'] !== null): ?><div class="lamp-buang">Dibuang oleh Sekretariat. Alasan: <?= e((string) $l['alasan_buang']) ?></div>
<?php else: ?><img src="<?= e(lampiran_url((int) $l['id'])) ?>" alt="Lampiran: <?= e($l['nama_asli']) ?>" data-zoom><button class="btn" type="button" data-aksi="buang" data-id="<?= (int) $l['id'] ?>" data-konfirm="Buang lampiran ini? Berkas dihapus dari server; jejaknya tetap ada di log." data-alasan>Buang</button>
<?php endif; ?>
          </figure>
<?php endforeach; ?>
        </div>
<?php endif; ?>
      </div>
      <div class="card">
        <h2>Percakapan dengan pelapor</h2>
        <p class="tag">Identitas pelapor tidak ditampilkan.</p>
        <div class="chat" id="chat" aria-live="polite">
<?php if (!$daftar_pesan): ?><p class="tag">Belum ada pesan.</p><?php endif; ?>
<?php foreach ($daftar_pesan as $p): $anda = $p['pengirim'] === 'sekretariat'; ?>
          <div class="bub<?= $anda ? ' anda' : '' ?>"<?= $anda ? '' : ' style="justify-self:start;background:var(--lembut)"' ?>>
            <p class="tag" style="margin:0 0 4px"><?= $anda ? 'SEKRETARIAT' : 'PELAPOR' ?> · <?= e(waktu_tampil((string) $p['dibuat_pada'])) ?></p>
            <?php if ($p['isi'] !== ''): ?><p><?= nl2br(e($p['isi'])) ?></p><?php endif; ?>
            <?= lampiran_html($p['lampiran']) ?>
          </div>
<?php endforeach; ?>
        </div>
        <form id="form-pesan" method="post" action="<?= e(url($alamat)) ?>" enctype="multipart/form-data">
          <?= kolom_csrf() ?><input type="hidden" name="aksi" value="balas">
<?php if ($templat): ?>
          <label for="tpl" style="margin-top:0">Balasan siap pakai</label>
          <select id="tpl" class="in" data-templat-ke="ps"><option value="">Pilih templat…</option><?php foreach ($templat as $tp): ?><option value="<?= (int) $tp['id'] ?>" data-isi="<?= e($tp['isi']) ?>"><?= e($tp['judul']) ?></option><?php endforeach; ?></select>
<?php endif; ?>
          <label for="ps"<?= $templat ? '' : ' style="margin-top:0"' ?>>Balas pelapor</label>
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
          <button class="btn p" type="submit" style="margin-top:12px"><?= icon('pesan') ?>Kirim balasan</button>
        </form>
      </div>
    </div>
    <aside style="display:grid;gap:20px">
      <form class="card" method="post" action="<?= e(url($alamat)) ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="status">
        <h2>Ubah status</h2>
        <label for="ns" style="margin-top:0">Status baru</label>
        <?php if ($opsi_status): ?><select id="ns" name="status" class="in"><?php foreach ($opsi_status as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select>
        <label for="cn">Catatan resmi</label>
        <textarea id="cn" name="catatan" class="in" rows="3" required maxlength="500"></textarea>
        <button class="btn p" type="submit" style="width:100%;margin-top:16px">Simpan dan segel ke log</button>
        <?php else: ?><p style="margin:0">Tiket sudah selesai; status tidak dapat diubah lagi.</p><?php endif; ?>
        <p style="margin:8px 0 0;font-size:14px;color:var(--teks-2)">Setiap perubahan menambah satu mata rantai pada log.</p>
      </form>
<?php if ($tiket['status'] !== 'Selesai'): ?>
      <div class="card">
        <h2>Informasi kurang lengkap?</h2>
<?php if (menunggu_aktif($tiket)): ?>
        <p class="b wn" style="display:block;padding:10px 12px;font-size:14px;margin:0 0 10px">Menunggu informasi dari pelapor. SLA dijeda sampai <?= e(waktu_tampil((string) $tiket['batas_sla'])) ?>, setelah itu tiket dihitung menunggak lagi.</p>
        <p style="margin:0 0 10px;font-size:15px;color:var(--teks-2)">Penanda lepas sendiri bila pelapor membalas. Bila pelapor tak kunjung menjawab, lanjutkan sesuai batas tunggu kantor Anda, lalu proses dengan data yang ada atau tutup dengan catatan resmi.</p>
        <form method="post" action="<?= e(url($alamat)) ?>">
          <?= kolom_csrf() ?><input type="hidden" name="aksi" value="lanjut">
          <button class="btn" type="submit" style="width:100%">Lanjutkan tanpa menunggu</button>
        </form>
<?php else: ?>
<?php if ((int) $tiket['menunggu_warga'] === 1): ?>
        <p class="b er" style="display:block;padding:10px 12px;font-size:14px;margin:0 0 10px">Batas tunggu habis. Tiket kembali dihitung menunggak.</p>
<?php endif; ?>
        <p style="margin:0 0 8px;font-size:15px;color:var(--teks-2)">Pesan Anda dikirim ke pelapor dan SLA dijeda paling lama <?= tunggu_warga_hari() ?> hari (maksimal 3 permintaan per tiket). Pelapor yang lupa PIN tidak dapat membacanya; bila tak ada jawaban, lanjutkan tiket setelah batas tunggu kantor.</p>
        <form method="post" action="<?= e(url($alamat)) ?>">
          <?= kolom_csrf() ?><input type="hidden" name="aksi" value="minta_info">
          <label for="pi" style="margin-top:0">Informasi yang diminta</label>
          <textarea id="pi" name="pesan_info" class="in" rows="3" required maxlength="1000" placeholder="Contoh: Mohon sebutkan nama desa dan patokan lokasi jalan yang rusak."></textarea>
          <button class="btn" type="submit" style="width:100%;margin-top:12px">Minta informasi dan jeda SLA</button>
        </form>
<?php endif; ?>
      </div>
<?php endif; ?>
      <div class="card">
        <h2>Tampil di Dinding Transparansi</h2>
        <p style="margin:0 0 8px"><span id="mod-status" class="b <?= $pub[0] ?>"><?= e($pub[1]) ?></span></p>
        <p id="mod-ket" style="margin:0;color:var(--teks-2);font-size:15px"><?= e($pub[2]) ?></p>
        <?php if ((int) $tiket['tampil_publik'] === 1): ?>
        <div class="mod">
          <button class="btn p" type="button" data-aksi="tayang" data-konfirm="Tayangkan isi tiket ini di Dinding Transparansi?"<?= $tiket['moderasi'] === 'tayang' ? ' disabled title="Isi sudah tayang"' : '' ?>><?= icon('cek-ok', 18) ?>Tayangkan</button>
          <button class="btn bahaya" type="button" data-aksi="tahan" data-konfirm="Tahan isi tiket dari Dinding Transparansi? Tiket dan pelacakannya tetap berjalan." data-alasan<?= $tiket['moderasi'] === 'ditahan' ? ' disabled title="Isi sudah ditahan"' : '' ?>>Tahan</button>
        </div>
<?php endif; ?>
      </div>
      <form class="card" method="post" action="<?= e(url($alamat)) ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="catatan">
        <h2>Catatan internal</h2>
        <p class="tag">HANYA PETUGAS. TIDAK TAMPIL KE PELAPOR ATAU PUBLIK.</p>
<?php foreach ($catatan as $c): ?>
        <p style="margin:0 0 8px;font-size:14px"><span class="tag"><?= e(waktu_tampil((string) $c['dibuat_pada'])) ?> · <?= e($c['penulis']) ?></span><br><?= nl2br(e($c['isi'])) ?></p>
<?php endforeach; ?>
        <label for="ci">Tambah catatan</label>
        <textarea id="ci" name="isi" class="in" rows="2" required maxlength="1000"></textarea>
        <button class="btn" type="submit" style="margin-top:10px">Simpan catatan</button>
      </form>
<?php if ($tiket['status'] !== 'Selesai' && $tiket['digabung_ke'] === null): ?>
      <form class="card" method="post" action="<?= e(url($alamat)) ?>">
        <?= kolom_csrf() ?><input type="hidden" name="aksi" value="gabung">
        <h2>Gabungkan duplikat</h2>
        <p style="margin:0;color:var(--teks-2);font-size:14px">Bila laporan ini sama dengan laporan lain, gabungkan ke tiket utamanya. Tiket ini ditutup dan ditahan dari etalase publik.</p>
        <label for="rt">Resi tiket utama</label>
        <input id="rt" name="resi_tujuan" class="in mo" required maxlength="20" autocomplete="off" placeholder="<?= e(situs('awalan_resi') ?: 'MND') ?>-XXXXXXXX">
        <button class="btn" type="submit" style="margin-top:10px">Gabungkan</button>
      </form>
<?php endif; ?>
      <div class="card">
        <h2>Riwayat tiket</h2>
<?php if ($keutuhan['utuh']): ?>
        <p style="margin:0 0 10px"><span class="b ok">Riwayat utuh</span><br><span class="tag"><?= e(segel_ringkasan_teks($keutuhan['segel'])) ?></span></p>
<?php else: ?>
        <p class="b er" role="alert" style="display:block;padding:10px 12px;font-size:14px"><?= icon('peringatan', 18) ?> Riwayat tidak cocok dengan segel. Jangan ubah data tiket ini. Laporkan ke Pimpinan dengan menyebut resi <b class="mo"><?= e((string) $tiket['resi']) ?></b>.</p>
<?php if (!$keutuhan['rantai']['utuh']): ?>
        <p class="tag" style="margin:4px 0 0">Rantai hash terputus di langkah <?= (int) $keutuhan['rantai']['putus_di'] ?>.</p>
<?php endif; ?>
<?php foreach ($keutuhan['tampilan']['masalah'] as $m): ?>
        <p class="tag" style="margin:4px 0 0"><?= e($m['teks']) ?></p>
<?php endforeach; ?>
<?php foreach ($keutuhan['segel']['masalah'] as $m): ?>
        <p class="tag" style="margin:4px 0 0"><?= e($m) ?></p>
<?php endforeach; ?>
<?php endif; ?>
<?php
$lm_rinci = static function (array $l): void { ?>
          <li class="d"><b><?= e($l['status']) ?></b><br><span class="tag"><?= e(waktu_tampil((string) $l['dibuat_pada'])) ?> · <?= e($l['pelaku']) ?></span><?php if ($l['catatan_tampil']): ?><?php if ($l['catatan'] !== ''): ?><br><span style="font-size:14px;color:var(--teks-2)">Catatan: <?= e($l['catatan']) ?></span><?php endif; ?><?php else: ?><br><span style="font-size:14px;color:var(--teks-2)">Catatan ditahan: riwayat belum lolos pemeriksaan.</span><?php endif; ?><?php if ($l['hash']): ?><br><span class="tag mo">segel <?= hash_tampil((string) $l['hash']) ?></span><?php endif; ?><br><span class="tag">Segel harian: <?= e(segel_label((string) $l['segel'])) ?></span></li>
<?php };
$lm_lama = array_slice($linimasa, 0, max(0, count($linimasa) - 3));
$lm_baru = array_slice($linimasa, -3);
if ($lm_lama): ?>
        <details class="riwayat-lama"><summary>Lihat <?= count($lm_lama) ?> langkah sebelumnya</summary>
          <ol class="tl">
<?php foreach ($lm_lama as $l) { $lm_rinci($l); } ?>
          </ol>
        </details>
<?php endif; ?>
        <ol class="tl">
<?php foreach ($lm_baru as $l) { $lm_rinci($l); } ?>
        </ol>
      </div>
    </aside>
  </div>
</main>
<?php require INC . '/layout/foot.php'; ?>

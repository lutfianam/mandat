<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';
$baru = segel_buat_tertunda();
$cek = segel_periksa();
$rantai = rantai_periksa_semua();
echo "Segel baru: $baru | diperiksa: {$cek['diperiksa']} | " . ($cek['utuh'] ? 'SAH' : 'BERMASALAH') . "\n";
foreach ($cek['masalah'] as $m) {
    echo " - $m\n";
}
echo "Rantai: {$rantai['tiket']} tiket | " . ($rantai['utuh'] ? 'UTUH' : 'BERMASALAH') . "\n";
foreach ($rantai['putus'] as $p) {
    echo " - {$p['resi']}: rantai hash terputus di langkah {$p['nomor']}\n";
}
foreach ($rantai['tidak_cocok'] as $p) {
    foreach ($p['masalah'] as $m) {
        echo " - {$p['resi']}: {$m['teks']}\n";
    }
}
exit($cek['utuh'] && $rantai['utuh'] ? 0 : 1);

<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo json_encode([
    'id' => url('index.php'),
    'name' => 'MANDAT · ' . situs('lembaga'),
    'short_name' => 'MANDAT',
    'description' => 'Kirim, lacak, dan verifikasi aspirasi warga ke DPRD.',
    'start_url' => url('index.php'),
    'scope' => url(''),
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'categories' => ['government', 'utilities'],
    'lang' => 'id',
    'background_color' => '#F8FAFC',
    'theme_color' => '#0F2942',
    'icons' => [
        ['src' => asset('img/ikon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => asset('img/ikon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => asset('img/ikon-maskable-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
        ['src' => asset('img/ikon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Kirim aspirasi', 'short_name' => 'Kirim', 'url' => url('kirim.php'), 'icons' => [['src' => asset('img/ikon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
        ['name' => 'Lacak aspirasi', 'short_name' => 'Lacak', 'url' => url('lacak.php'), 'icons' => [['src' => asset('img/ikon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
        ['name' => 'Cek keaslian laporan', 'short_name' => 'Verifikasi', 'url' => url('verifikasi.php'), 'icons' => [['src' => asset('img/ikon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

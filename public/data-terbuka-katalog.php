<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
$paket = ($_GET['jenis'] ?? 'dcat') === 'paket';
dt_header($paket ? 'application/json; charset=utf-8' : 'application/ld+json; charset=utf-8');
echo json_encode($paket ? dt_datapackage() : dt_dcat(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

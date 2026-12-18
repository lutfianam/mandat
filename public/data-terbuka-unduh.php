<?php
require __DIR__ . '/../includes/bootstrap.php';
batasi_metode();
$set = (string) ($_GET['set'] ?? 'agregat');
$format = (string) ($_GET['format'] ?? 'csv');
if (!isset(dt_set()[$set]) || !in_array($format, ['csv', 'json', 'schema', 'csvw'], true)) {
    tampilkan_galat(404, true);
}
$dasar = 'mandat-' . $set;
if ($format === 'json') {
    dt_header('application/json; charset=utf-8', $dasar . '.json');
    header('Link: <' . dt_url($set, 'schema') . '>; rel="describedby"');
    echo json_encode(['sumber' => situs('lembaga'), 'dibuat' => gmdate('c'), 'lisensi' => DT_LISENSI, 'set' => $set, 'data' => dt_baris($set)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} elseif ($format === 'csv') {
    dt_header('text/csv; charset=utf-8', $dasar . '.csv');
    header('Link: <' . dt_url($set, 'csvw') . '>; rel="describedby"; type="application/csvm+json"');
    echo dt_csv($set);
} elseif ($format === 'schema') {
    dt_header('application/schema+json; charset=utf-8');
    echo json_encode(dt_json_schema($set), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} else {
    dt_header('application/csvm+json; charset=utf-8');
    echo json_encode(dt_csvw($set), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}

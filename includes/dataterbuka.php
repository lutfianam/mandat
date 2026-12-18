<?php
declare(strict_types=1);

const DT_LISENSI = 'CC-BY-4.0';
const DT_LISENSI_URL = 'https://creativecommons.org/licenses/by/4.0/';

function dt_set(): array
{
    return [
        'agregat' => [
            'judul' => 'Aspirasi per bulan, Dapil, dan Komisi',
            'deskripsi' => 'Jumlah aspirasi diterima dan diselesaikan per bulan, Dapil, dan Komisi. Tiket yang digabung tidak dihitung sebagai selesai.',
            'kolom' => [['bulan', 'string', 'Bulan (YYYY-MM)'], ['dapil', 'integer', 'Nomor Dapil'], ['komisi', 'string', 'Kode Komisi'], ['diterima', 'integer', 'Jumlah aspirasi diterima'], ['selesai', 'integer', 'Jumlah aspirasi berstatus Selesai']],
        ],
        'respon-komisi' => [
            'judul' => 'Median waktu selesai per Komisi',
            'deskripsi' => 'Median hari dari aspirasi diterima sampai selesai, per Komisi. Kosong bila belum ada yang selesai.',
            'kolom' => [['komisi', 'string', 'Kode Komisi'], ['bidang', 'string', 'Bidang Komisi'], ['selesai', 'integer', 'Jumlah aspirasi selesai'], ['median_hari', 'number', 'Median hari penyelesaian']],
        ],
        'kecamatan' => [
            'judul' => 'Aspirasi per kecamatan (90 hari terakhir)',
            'deskripsi' => 'Jumlah aspirasi per kecamatan dalam 90 hari terakhir. Bukan data geografis.',
            'kolom' => [['kecamatan', 'string', 'Nama kecamatan'], ['dapil', 'integer', 'Nomor Dapil'], ['jumlah', 'integer', 'Jumlah aspirasi']],
        ],
    ];
}

function dt_baris(string $kode): array
{
    $h = [];
    if ($kode === 'agregat') {
        foreach (data_terbuka_agregat() as $b) {
            $h[] = ['bulan' => (string) $b['bulan'], 'dapil' => (int) $b['dapil'], 'komisi' => preg_replace('/[^A-Z]/', '', (string) $b['komisi']),
                'diterima' => (int) $b['diterima'], 'selesai' => (int) $b['selesai']];
        }
    } elseif ($kode === 'respon-komisi') {
        foreach (respon_per_komisi() as $r) {
            $h[] = ['komisi' => (string) $r['kode'], 'bidang' => (string) $r['bidang'], 'selesai' => (int) $r['selesai'], 'median_hari' => $r['median'] === null ? null : (float) $r['median']];
        }
    } elseif ($kode === 'kecamatan') {
        foreach (peta_panas_kecamatan(90) as $r) {
            $h[] = ['kecamatan' => (string) $r['kecamatan'], 'dapil' => (int) $r['dapil'], 'jumlah' => (int) $r['jumlah']];
        }
    }
    return $h;
}

function dt_sel($v): string
{
    if ($v === null) {
        return '';
    }
    $s = (string) $v;
    if ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false && !is_numeric($s)) {
        $s = "'" . $s;
    }
    return preg_match('/[",\r\n]/', $s) ? '"' . str_replace('"', '""', $s) . '"' : $s;
}

function dt_csv(string $kode): string
{
    $kolom = array_column(dt_set()[$kode]['kolom'], 0);
    $out = implode(',', $kolom) . "\r\n";
    foreach (dt_baris($kode) as $b) {
        $out .= implode(',', array_map(fn ($k) => dt_sel($b[$k]), $kolom)) . "\r\n";
    }
    return $out;
}

function dt_url(string $kode, string $format): string
{
    return alamat_mutlak('data-terbuka-unduh.php?set=' . rawurlencode($kode) . '&format=' . rawurlencode($format));
}

function dt_table_schema(string $kode): array
{
    $f = [];
    foreach (dt_set()[$kode]['kolom'] as [$n, $t, $d]) {
        $f[] = ['name' => $n, 'type' => $t, 'description' => $d];
    }
    return ['fields' => $f];
}

function dt_json_schema(string $kode): array
{
    $p = [];
    foreach (dt_set()[$kode]['kolom'] as [$n, $t, $d]) {
        $p[$n] = ['type' => $t === 'number' ? ['number', 'null'] : $t, 'description' => $d];
    }
    return [
        '$schema' => 'https://json-schema.org/draft/2020-12/schema',
        'title' => dt_set()[$kode]['judul'],
        'type' => 'object',
        'required' => ['sumber', 'dibuat', 'lisensi', 'data'],
        'properties' => [
            'sumber' => ['type' => 'string'], 'dibuat' => ['type' => 'string', 'format' => 'date-time'], 'lisensi' => ['type' => 'string'], 'set' => ['type' => 'string'],
            'data' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => array_keys($p), 'properties' => $p, 'additionalProperties' => false]],
        ],
    ];
}

function dt_csvw(string $kode): array
{
    $kol = [];
    foreach (dt_set()[$kode]['kolom'] as [$n, $t, $d]) {
        $kol[] = ['name' => $n, 'titles' => $n, 'dc:description' => $d, 'datatype' => $t === 'number' ? 'decimal' : $t];
    }
    return [
        '@context' => ['http://www.w3.org/ns/csvw', ['@language' => 'id']],
        'url' => dt_url($kode, 'csv'),
        'dc:title' => dt_set()[$kode]['judul'],
        'dc:license' => ['@id' => DT_LISENSI_URL],
        'dc:publisher' => situs('lembaga'),
        'tableSchema' => ['columns' => $kol],
    ];
}

function dt_datapackage(): array
{
    $r = [];
    foreach (dt_set() as $kode => $s) {
        $r[] = ['name' => $kode, 'title' => $s['judul'], 'description' => $s['deskripsi'], 'path' => dt_url($kode, 'csv'), 'format' => 'csv', 'mediatype' => 'text/csv',
            'encoding' => 'utf-8', 'schema' => dt_table_schema($kode)];
    }
    return ['profile' => 'tabular-data-package', 'name' => 'mandat-data-terbuka', 'title' => 'MANDAT · Data terbuka ' . situs('lembaga'),
        'description' => 'Agregat anonim aspirasi warga: tanpa isi aspirasi, resi, atau identitas.', 'licenses' => [['name' => DT_LISENSI, 'path' => DT_LISENSI_URL, 'title' => 'Creative Commons Attribution 4.0']],
        'created' => gmdate('c'), 'resources' => $r];
}

function dt_dcat(): array
{
    $ds = [];
    foreach (dt_set() as $kode => $s) {
        $dist = [];
        foreach (['csv' => 'text/csv', 'json' => 'application/json'] as $f => $mt) {
            $dist[] = ['@type' => 'dcat:Distribution', 'dct:title' => $s['judul'] . ' (' . strtoupper($f) . ')', 'dcat:downloadURL' => ['@id' => dt_url($kode, $f)], 'dcat:mediaType' => $mt, 'dct:format' => strtoupper($f), 'dct:license' => ['@id' => DT_LISENSI_URL]];
        }
        $ds[] = ['@type' => 'dcat:Dataset', '@id' => alamat_mutlak('data-terbuka.php') . '#' . $kode, 'dct:title' => $s['judul'], 'dct:description' => $s['deskripsi'], 'dct:language' => 'id',
            'dct:publisher' => ['@type' => 'foaf:Organization', 'foaf:name' => situs('lembaga')], 'dct:license' => ['@id' => DT_LISENSI_URL], 'dct:accrualPeriodicity' => ['@id' => 'http://purl.org/cld/freq/continuous'],
            'dct:modified' => gmdate('c'), 'dcat:distribution' => $dist];
    }
    return ['@context' => ['dcat' => 'http://www.w3.org/ns/dcat#', 'dct' => 'http://purl.org/dc/terms/', 'foaf' => 'http://xmlns.com/foaf/0.1/'],
        '@type' => 'dcat:Catalog', 'dct:title' => 'Katalog data terbuka MANDAT · ' . situs('lembaga'), 'dct:language' => 'id', 'dct:license' => ['@id' => DT_LISENSI_URL],
        'dct:publisher' => ['@type' => 'foaf:Organization', 'foaf:name' => situs('lembaga')], 'dcat:dataset' => $ds];
}

function dt_header(string $tipe, ?string $nama_berkas = null): void
{
    header('Content-Type: ' . $tipe);
    header('Cache-Control: public, max-age=300');
    header('Access-Control-Allow-Origin: *');
    header('X-Content-Type-Options: nosniff');
    if ($nama_berkas !== null) {
        header('Content-Disposition: attachment; filename="' . $nama_berkas . '"');
    }
}

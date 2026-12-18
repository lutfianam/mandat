<?php
declare(strict_types=1);

function qr_tabel(): array
{
    return [1 => [16, 10, 1], 2 => [28, 16, 1], 3 => [44, 26, 1], 4 => [64, 18, 2], 5 => [86, 24, 2], 6 => [108, 16, 4]];
}

function qr_penyelaras(int $v): array
{
    return [1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34]][$v];
}

function qr_gf(): array
{
    static $t = null;
    if ($t === null) {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }
        $t = [$exp, $log];
    }
    return $t;
}

function qr_koreksi(array $data, int $n): array
{
    [$exp, $log] = qr_gf();
    $g = [1];
    for ($i = 0; $i < $n; $i++) {
        $baru = array_fill(0, count($g) + 1, 0);
        foreach ($g as $j => $c) {
            $baru[$j] ^= $c;
            $baru[$j + 1] ^= $c === 0 ? 0 : $exp[$log[$c] + $i];
        }
        $g = $baru;
    }
    $sisa = array_merge($data, array_fill(0, $n, 0));
    $m = count($data);
    for ($i = 0; $i < $m; $i++) {
        $k = $sisa[$i];
        if ($k !== 0) {
            for ($j = 1; $j <= $n; $j++) {
                $sisa[$i + $j] ^= $g[$j] === 0 ? 0 : $exp[$log[$g[$j]] + $log[$k]];
            }
        }
    }
    return array_slice($sisa, $m);
}

function qr_format(int $m): int
{
    $d = $m;
    $r = $d << 10;
    for ($i = 14; $i >= 10; $i--) {
        if (($r >> $i) & 1) {
            $r ^= 0x537 << ($i - 10);
        }
    }
    return (($d << 10) | $r) ^ 0x5412;
}

function qr_topeng(int $m, int $r, int $c): bool
{
    switch ($m) {
        case 0: return (($r + $c) % 2) === 0;
        case 1: return ($r % 2) === 0;
        case 2: return ($c % 3) === 0;
        case 3: return (($r + $c) % 3) === 0;
        case 4: return ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0;
        case 5: return (($r * $c) % 2 + ($r * $c) % 3) === 0;
        case 6: return ((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0;
        default: return ((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0;
    }
}

function qr_penalti(array $mat, int $n): int
{
    $p = 0;
    for ($pass = 0; $pass < 2; $pass++) {
        for ($a = 0; $a < $n; $a++) {
            $run = 1;
            for ($b = 1; $b < $n; $b++) {
                $x = $pass ? $mat[$b][$a] : $mat[$a][$b];
                $y = $pass ? $mat[$b - 1][$a] : $mat[$a][$b - 1];
                if ($x === $y) {
                    $run++;
                    if ($run === 5) { $p += 3; } elseif ($run > 5) { $p++; }
                } else {
                    $run = 1;
                }
            }
        }
    }
    for ($r = 0; $r < $n - 1; $r++) {
        for ($c = 0; $c < $n - 1; $c++) {
            $v = $mat[$r][$c];
            if ($v === $mat[$r][$c + 1] && $v === $mat[$r + 1][$c] && $v === $mat[$r + 1][$c + 1]) { $p += 3; }
        }
    }
    $pola = [true, false, true, true, true, false, true, false, false, false, false];
    $balik = array_reverse($pola);
    for ($pass = 0; $pass < 2; $pass++) {
        for ($a = 0; $a < $n; $a++) {
            for ($b = 0; $b <= $n - 11; $b++) {
                $s1 = $s2 = true;
                for ($k = 0; $k < 11; $k++) {
                    $x = $pass ? $mat[$b + $k][$a] : $mat[$a][$b + $k];
                    if ($x !== $pola[$k]) { $s1 = false; }
                    if ($x !== $balik[$k]) { $s2 = false; }
                }
                if ($s1 || $s2) { $p += 40; }
            }
        }
    }
    $gelap = 0;
    for ($r = 0; $r < $n; $r++) { foreach ($mat[$r] as $x) { if ($x) { $gelap++; } } }
    $p += (int) (abs($gelap * 100 / ($n * $n) - 50) / 5) * 10;
    return $p;
}

function qr_matriks(string $teks): ?array
{
    $len = strlen($teks);
    $tabel = qr_tabel();
    $v = 0;
    foreach ($tabel as $ver => [$data_total]) {
        if ($len + 2 <= $data_total) { $v = $ver; break; }
    }
    if ($v === 0) {
        return null;
    }
    [$data_total, $ec, $blok] = $tabel[$v];

    $bit = '0100' . str_pad(decbin($len), 8, '0', STR_PAD_LEFT);
    for ($i = 0; $i < $len; $i++) {
        $bit .= str_pad(decbin(ord($teks[$i])), 8, '0', STR_PAD_LEFT);
    }
    $kapasitas = $data_total * 8;
    $bit .= str_repeat('0', min(4, $kapasitas - strlen($bit)));
    $bit .= str_repeat('0', (8 - strlen($bit) % 8) % 8);
    $isian = ['11101100', '00010001'];
    for ($i = 0; strlen($bit) < $kapasitas; $i++) {
        $bit .= $isian[$i % 2];
    }
    $kata = array_map('bindec', str_split($bit, 8));

    $per = intdiv($data_total, $blok);
    $bagian = [];
    $kor = [];
    for ($b = 0; $b < $blok; $b++) {
        $bagian[$b] = array_slice($kata, $b * $per, $per);
        $kor[$b] = qr_koreksi($bagian[$b], $ec);
    }
    $akhir = [];
    for ($i = 0; $i < $per; $i++) { for ($b = 0; $b < $blok; $b++) { $akhir[] = $bagian[$b][$i]; } }
    for ($i = 0; $i < $ec; $i++) { for ($b = 0; $b < $blok; $b++) { $akhir[] = $kor[$b][$i]; } }
    $aliran = '';
    foreach ($akhir as $w) { $aliran .= str_pad(decbin($w), 8, '0', STR_PAD_LEFT); }
    $aliran .= str_repeat('0', [1 => 0, 2 => 7, 3 => 7, 4 => 7, 5 => 7, 6 => 7][$v]);

    $n = 17 + 4 * $v;
    $mat = array_fill(0, $n, array_fill(0, $n, false));
    $fungsi = array_fill(0, $n, array_fill(0, $n, false));
    $set = function (int $r, int $c, bool $x) use (&$mat, &$fungsi, $n): void {
        if ($r >= 0 && $r < $n && $c >= 0 && $c < $n) { $mat[$r][$c] = $x; $fungsi[$r][$c] = true; }
    };
    foreach ([[0, 0], [0, $n - 7], [$n - 7, 0]] as [$r0, $c0]) {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $dalam = $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
                $hitam = $dalam && ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4));
                $set($r0 + $dr, $c0 + $dc, $hitam);
            }
        }
    }
    for ($i = 8; $i < $n - 8; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    $pos = qr_penyelaras($v);
    foreach ($pos as $r) {
        foreach ($pos as $c) {
            if ($fungsi[$r][$c]) { continue; }
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $set($r + $dr, $c + $dc, max(abs($dr), abs($dc)) !== 1);
                }
            }
        }
    }
    $set($n - 8, 8, true);
    for ($i = 0; $i < 9; $i++) { if (!$fungsi[8][$i]) { $set(8, $i, false); } if (!$fungsi[$i][8]) { $set($i, 8, false); } }
    for ($i = 0; $i < 8; $i++) { $set(8, $n - 1 - $i, false); $set($n - 1 - $i, 8, false); }
    $set($n - 8, 8, true);

    $idx = 0;
    $naik = true;
    $dasar = $mat;
    for ($kol = $n - 1; $kol > 0; $kol -= 2) {
        if ($kol === 6) { $kol--; }
        for ($i = 0; $i < $n; $i++) {
            $r = $naik ? $n - 1 - $i : $i;
            for ($d = 0; $d < 2; $d++) {
                $c = $kol - $d;
                if ($fungsi[$r][$c]) { continue; }
                $dasar[$r][$c] = $idx < strlen($aliran) && $aliran[$idx] === '1';
                $idx++;
            }
        }
        $naik = !$naik;
    }

    $terbaik = null;
    $skor_min = PHP_INT_MAX;
    for ($m = 0; $m < 8; $m++) {
        $cob = $dasar;
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if (!$fungsi[$r][$c] && qr_topeng($m, $r, $c)) { $cob[$r][$c] = !$cob[$r][$c]; }
            }
        }
        $f = qr_format($m);
        for ($i = 0; $i < 15; $i++) {
            $b = (($f >> $i) & 1) === 1;
            if ($i < 6) { $cob[$i][8] = $b; } elseif ($i < 8) { $cob[$i + 1][8] = $b; } elseif ($i === 8) { $cob[8][7] = $b; } else { $cob[8][14 - $i] = $b; }
            if ($i < 8) { $cob[8][$n - 1 - $i] = $b; } else { $cob[$n - 15 + $i][8] = $b; }
        }
        $cob[$n - 8][8] = true;
        $s = qr_penalti($cob, $n);
        if ($s < $skor_min) { $skor_min = $s; $terbaik = $cob; }
    }
    return $terbaik;
}

function qr_svg(string $teks, string $label = 'Kode QR'): string
{
    $mat = qr_matriks($teks);
    if ($mat === null) {
        return '';
    }
    $n = count($mat);
    $d = '';
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($mat[$r][$c]) { $d .= 'M' . ($c + 4) . ' ' . ($r + 4) . 'h1v1h-1z'; }
        }
    }
    $u = $n + 8;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $u . ' ' . $u . '" role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES) . '" shape-rendering="crispEdges">'
        . '<rect width="' . $u . '" height="' . $u . '" fill="#fff"/><path d="' . $d . '" fill="#000"/></svg>';
}

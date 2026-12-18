<?php
declare(strict_types=1);
class PdfSederhana
{
    private const LEBAR = 595.0;
    private const TINGGI = 842.0;
    private const MARGIN = 50.0;

    private const H = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,
        667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,
        556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    private array $halaman = [];
    private string $isi = '';
    private float $y;
    private string $kaki = '';

    public function __construct()
    {
        $this->halamanBaru();
    }

    private function halamanBaru(): void
    {
        if ($this->isi !== '') {
            $this->halaman[] = $this->isi;
        }
        $this->isi = '';
        $this->y = self::TINGGI - self::MARGIN;
    }

    private static function enc(string $s): string
    {
        $r = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return is_string($r) ? $r : '?';
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    public function lebar(string $teks, float $ukuran, string $font = 'F1'): float
    {
        $w = 0.0;
        foreach (str_split(self::enc($teks)) as $c) {
            $o = ord($c);
            $w += $font === 'F3' ? 600 : (($o >= 32 && $o <= 126 ? self::H[$o - 32] : 556) * ($font === 'F2' ? 1.06 : 1));
        }
        return $w * $ukuran / 1000;
    }

    private function pastikanRuang(float $tinggi): void
    {
        if ($this->y - $tinggi < self::MARGIN) {
            $this->halamanBaru();
        }
    }

    private function bungkus(string $teks, float $ukuran, string $font, float $maks): array
    {
        $hasil = [];
        foreach (preg_split('/\R/u', $teks) ?: [''] as $para) {
            $baris = '';
            foreach (preg_split('/ +/u', $para) ?: [] as $kata) {
                while ($this->lebar($kata, $ukuran, $font) > $maks) {
                    $potong = '';
                    foreach (mb_str_split($kata) as $h) {
                        if ($this->lebar($baris . $potong . $h, $ukuran, $font) > $maks) {
                            break;
                        }
                        $potong .= $h;
                    }
                    if ($potong === '') {
                        $potong = mb_substr($kata, 0, 1);
                    }
                    $hasil[] = $baris . $potong;
                    $baris = '';
                    $kata = mb_substr($kata, mb_strlen($potong));
                }
                $coba = $baris === '' ? $kata : $baris . ' ' . $kata;
                if ($this->lebar($coba, $ukuran, $font) > $maks && $baris !== '') {
                    $hasil[] = $baris;
                    $baris = $kata;
                } else {
                    $baris = $coba;
                }
            }
            $hasil[] = $baris;
        }
        return $hasil;
    }

    public function paragraf(string $teks, float $ukuran = 10.0, string $font = 'F1', float $x = 0.0, ?float $lebar = null, float $jarak = 4.0, string $warna = '0 g'): void
    {
        $x += self::MARGIN;
        $lebar ??= self::LEBAR - 2 * self::MARGIN - ($x - self::MARGIN);
        $gap = $ukuran * 1.3;
        foreach ($this->bungkus($teks, $ukuran, $font, $lebar) as $baris) {
            $this->pastikanRuang($gap);
            $this->y -= $gap;
            $this->isi .= sprintf("BT %s /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $warna, $font, $ukuran, $x, $this->y, self::esc(self::enc($baris)));
        }
        $this->y -= $jarak;
    }

    public function judul(string $teks): void
    {
        $this->paragraf($teks, 15, 'F2', 0, null, 6, '0.06 0.16 0.26 rg');
    }

    public function garis(): void
    {
        $this->pastikanRuang(8);
        $this->y -= 4;
        $this->isi .= sprintf("0.8 w 0.06 0.16 0.26 RG %.2F %.2F m %.2F %.2F l S\n", self::MARGIN, $this->y, self::LEBAR - self::MARGIN, $this->y);
        $this->y -= 6;
    }

    public function barisTabel(array $kolom, float $ukuran = 8.5, string $font = 'F1'): void
    {
        $bagian = [];
        $tinggi = 0;
        foreach ($kolom as [$teks, $lebar, $f]) {
            $b = $this->bungkus((string) $teks, $ukuran, $f ?? $font, $lebar - 6);
            $bagian[] = [$b, $lebar, $f ?? $font];
            $tinggi = max($tinggi, count($b));
        }
        $gap = $ukuran * 1.25;
        $this->pastikanRuang($tinggi * $gap + 6);
        $atas = $this->y;
        $x = self::MARGIN;
        foreach ($bagian as [$b, $lebar, $f]) {
            $yy = $atas;
            foreach ($b as $baris) {
                $yy -= $gap;
                $this->isi .= sprintf("BT 0 g /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $f, $ukuran, $x + 3, $yy, self::esc(self::enc($baris)));
            }
            $x += $lebar;
        }
        $this->y = $atas - $tinggi * $gap - 3;
        $this->isi .= sprintf("0.3 w 0.8 0.84 0.88 RG %.2F %.2F m %.2F %.2F l S\n", self::MARGIN, $this->y, self::LEBAR - self::MARGIN, $this->y);
        $this->y -= 3;
    }

    public function qr(array $mat, float $sisi = 90.0): void
    {
        $n = count($mat);
        $this->pastikanRuang($sisi + 6);
        $m = $sisi / ($n + 2);
        $atas = $this->y;
        $this->isi .= sprintf("1 g %.2F %.2F %.2F %.2F re f 0 g\n", self::MARGIN, $atas - $sisi, $sisi, $sisi);
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($mat[$r][$c]) {
                    $this->isi .= sprintf("%.2F %.2F %.2F %.2F re f\n", self::MARGIN + ($c + 1) * $m, $atas - ($r + 2) * $m, $m + 0.05, $m + 0.05);
                }
            }
        }
        $this->y -= $sisi + 6;
    }

    public function turun(float $poin): void
    {
        $this->y -= $poin;
    }

    public function kaki(string $teks): void
    {
        $this->kaki = $teks;
    }

    public function keluarkan(): string
    {
        $this->halaman[] = $this->isi;
        if ($this->kaki !== '') {
            $total = count($this->halaman);
            foreach ($this->halaman as $i => $h) {
                $baris = $this->kaki . '  ·  Hal. ' . ($i + 1) . '/' . $total;
                $this->halaman[$i] = $h . sprintf("0.8 w 0.75 0.78 0.82 RG %.2F 36 m %.2F 36 l S\nBT 0.3 0.35 0.4 rg /F1 7.5 Tf %.2F 24 Td (%s) Tj ET\n", self::MARGIN, self::LEBAR - self::MARGIN, self::MARGIN, self::esc(self::enc($baris)));
            }
        }
        $o = [];
        $o[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $n = 5;
        $objHal = [];
        foreach ($this->halaman as $isi) {
            $kids[] = $n . ' 0 R';
            $objHal[$n] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 ' . ($n + 2) . ' 0 R >> >> /Contents ' . ($n + 1) . ' 0 R >>';
            $objHal[$n + 1] = "<< /Length " . strlen($isi) . " >>\nstream\n" . $isi . "endstream";
            $objHal[$n + 2] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';
            $n += 3;
        }
        $o[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($objHal as $k => $v) {
            $o[$k] = $v;
        }
        $maks = max(array_keys($o));
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $pos = [];
        for ($i = 1; $i <= $maks; $i++) {
            if (!isset($o[$i])) {
                $o[$i] = '<< >>';
            }
            $pos[$i] = strlen($pdf);
            $pdf .= $i . " 0 obj\n" . $o[$i] . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . ($maks + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maks; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $pos[$i]);
        }
        $pdf .= "trailer\n<< /Size " . ($maks + 1) . " /Root 1 0 R >>\n";
        return $pdf . "startxref\n$xref\n%%EOF\n";
    }
}

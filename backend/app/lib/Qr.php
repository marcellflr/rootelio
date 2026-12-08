<?php
declare(strict_types=1);

/**
 * Kleiner QR-Code-Encoder (Byte-Modus, Fehlerkorrektur M, Version 1–10) – ohne externe Bibliothek.
 * Reicht für Links bis gut 200 Zeichen. Ergebnis: quadratische Matrix aus bool (true = dunkel).
 */
final class Qr
{
    /** Version => [Codewörter gesamt, Korrektur-Codewörter je Block, Blöcke] für Stufe M */
    private const M = [1 => [26, 10, 1], [44, 16, 1], [70, 26, 1], [100, 18, 2], [134, 24, 2],
        [172, 16, 4], [196, 18, 4], [242, 22, 4], [292, 22, 5], [346, 26, 5]];
    private const ALIGN = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

    private array $m = [];
    private array $fn = [];
    private int $size = 0;

    /** @return list<list<bool>> */
    public static function matrix(string $text): array
    {
        return (new self())->encode($text);
    }

    private function encode(string $text): array
    {
        $len = strlen($text);
        $version = 0;
        foreach (self::M as $v => [$total, $ecc, $blocks]) {
            $bits = 4 + ($v < 10 ? 8 : 16) + 8 * $len;
            if ((int)ceil($bits / 8) <= $total - $ecc * $blocks) { $version = $v; break; }
        }
        if (!$version) throw new InvalidArgumentException('Text ist zu lang für einen QR-Code.');
        [$total, $eccLen, $numBlocks] = self::M[$version];
        $cap = $total - $eccLen * $numBlocks;

        // Datenbits
        $bits = '0100' . str_pad(decbin($len), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        $bits .= str_repeat('0', min(4, $cap * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $data = array_map('bindec', str_split($bits, 8));
        for ($pad = 0xEC; count($data) < $cap; $pad ^= 0xEC ^ 0x11) $data[] = $pad;

        // Blöcke + Fehlerkorrektur, verschränkt
        $short = $numBlocks - $total % $numBlocks;
        $shortLen = intdiv($total, $numBlocks);
        $div = self::rsDivisor($eccLen);
        $blocks = [];
        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $n = $shortLen - $eccLen + ($i < $short ? 0 : 1);
            $dat = array_slice($data, $k, $n);
            $k += $n;
            $ecc = self::rsRemainder($dat, $div);
            if ($i < $short) $dat[] = 0;
            $blocks[] = array_merge($dat, $ecc);
        }
        $words = [];
        for ($i = 0; $i < count($blocks[0]); $i++) {
            foreach ($blocks as $j => $b) {
                if ($i !== $shortLen - $eccLen || $j >= $short) $words[] = $b[$i];
            }
        }

        // Matrix aufbauen
        $this->size = $version * 4 + 17;
        $this->m = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->fn = $this->m;
        $this->functionPatterns($version);
        $this->placeData($words);

        $best = null;
        $bestScore = PHP_INT_MAX;
        $base = $this->m;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->m = $base;
            $this->applyMask($mask);
            $this->formatBits($mask);
            $score = $this->penalty();
            if ($score < $bestScore) { $bestScore = $score; $best = $this->m; }
        }
        return $best;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->m[$y][$x] = $dark;
        $this->fn[$y][$x] = true;
    }

    private function functionPatterns(int $version): void
    {
        $s = $this->size;
        for ($i = 0; $i < $s; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$s - 4, 3], [3, $s - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx; $y = $cy + $dy;
                    if ($x < 0 || $y < 0 || $x >= $s || $y >= $s) continue;
                    $d = max(abs($dx), abs($dy));
                    $this->set($x, $y, $d !== 2 && $d !== 4);
                }
            }
        }
        $pos = self::ALIGN[$version];
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) continue;
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) $this->set($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                }
            }
        }
        $this->formatBits(0); // reserviert die Felder, echte Werte nach der Maskenwahl
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            $bits = $version << 12 | $rem;
            for ($i = 0; $i < 18; $i++) {
                $dark = (($bits >> $i) & 1) === 1;
                $a = $s - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $dark);
                $this->set($b, $a, $dark);
            }
        }
    }

    private function formatBits(int $mask): void
    {
        $data = 0 << 3 | $mask; // Stufe M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        $bits = ($data << 10 | $rem) ^ 0x5412;
        $bit = fn(int $i) => (($bits >> $i) & 1) === 1;
        $s = $this->size;
        for ($i = 0; $i <= 5; $i++) $this->set(8, $i, $bit($i));
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) $this->set(14 - $i, 8, $bit($i));
        for ($i = 0; $i < 8; $i++) $this->set($s - 1 - $i, 8, $bit($i));
        for ($i = 8; $i < 15; $i++) $this->set(8, $s - 15 + $i, $bit($i));
        $this->set(8, $s - 8, true);
    }

    private function placeData(array $words): void
    {
        $s = $this->size;
        $total = count($words) * 8;
        $i = 0;
        for ($right = $s - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5;
            for ($vert = 0; $vert < $s; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $y = (($right + 1) & 2) === 0 ? $s - 1 - $vert : $vert;
                    if ($this->fn[$y][$x]) continue;
                    if ($i < $total) $this->m[$y][$x] = (($words[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                    $i++;
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->fn[$y][$x]) continue;
                $flip = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($flip) $this->m[$y][$x] = !$this->m[$y][$x];
            }
        }
    }

    /** Strafpunkte nach ISO 18004 (Läufe, 2×2-Blöcke, Finder-ähnliche Muster, Hell/Dunkel-Verhältnis) */
    private function penalty(): int
    {
        $s = $this->size;
        $score = 0;
        $dark = 0;
        $lines = [];
        for ($y = 0; $y < $s; $y++) {
            $row = $col = '';
            for ($x = 0; $x < $s; $x++) {
                $row .= $this->m[$y][$x] ? '1' : '0';
                $col .= $this->m[$x][$y] ? '1' : '0';
                if ($this->m[$y][$x]) $dark++;
                if ($x < $s - 1 && $y < $s - 1) {
                    $c = $this->m[$y][$x];
                    if ($c === $this->m[$y][$x + 1] && $c === $this->m[$y + 1][$x] && $c === $this->m[$y + 1][$x + 1]) $score += 3;
                }
            }
            $lines[] = $row;
            $lines[] = $col;
        }
        foreach ($lines as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $r) $score += 3 + strlen($r) - 5;
            $padded = "0000{$line}0000";
            $score += 40 * (substr_count($padded, '10111010000') + substr_count($padded, '00001011101'));
        }
        $total = $s * $s;
        $score += 10 * max(0, (int)ceil(abs($dark * 20 - $total * 10) / $total) - 1);
        return $score;
    }

    private static function mul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private static function rsDivisor(int $degree): array
    {
        $r = array_fill(0, $degree, 0);
        $r[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $r[$j] = self::mul($r[$j], $root);
                if ($j + 1 < $degree) $r[$j] ^= $r[$j + 1];
            }
            $root = self::mul($root, 0x02);
        }
        return $r;
    }

    private static function rsRemainder(array $data, array $div): array
    {
        $r = array_fill(0, count($div), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($div as $i => $d) $r[$i] ^= self::mul($d, $factor);
        }
        return $r;
    }

    /** QR-Code in ein PDF zeichnen (x/y = linke obere Ecke in mm, w = Kantenlänge ohne Ruhezone) */
    public static function draw(Pdf $pdf, string $text, float $x, float $y, float $w, array $rgb = [0, 0, 0]): void
    {
        $m = self::matrix($text);
        $n = count($m);
        $cell = $w / $n;
        foreach ($m as $r => $row) {
            for ($c = 0; $c < $n; $c++) {
                if (!$row[$c]) continue;
                $start = $c;
                while ($c + 1 < $n && $row[$c + 1]) $c++;
                // minimal überlappen, damit beim Drucken keine Haarlinien entstehen
                $pdf->rect($x + $start * $cell, $y + $r * $cell, ($c - $start + 1) * $cell + 0.01, $cell + 0.01, $rgb);
            }
        }
    }
}

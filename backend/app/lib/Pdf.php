<?php
declare(strict_types=1);

/**
 * Minimaler PDF-Generator (A4, Helvetica, JPEG-Bilder) – ohne externe Bibliothek.
 * Koordinaten in Millimetern, Ursprung oben links.
 */
final class Pdf
{
    private const W = 210.0;
    private const H = 297.0;
    private const K = 72 / 25.4; // mm → pt

    private array $pages = [];
    private string $buf = '';
    private string $font = 'F1';
    private float $size = 10;
    private array $images = [];
    private static ?array $widths = null;
    public string $title = '';
    /** Platzhalter für die Gesamtseitenzahl (wie FPDF AliasNbPages) */
    public const NB = '{nb}';

    public function pageNo(): int
    {
        return count($this->pages) + 1;
    }

    public function addPage(): void
    {
        if ($this->buf !== '') $this->pages[] = $this->buf;
        $this->buf = '';
    }

    public function font(bool $bold, float $size): void
    {
        $this->font = $bold ? 'F2' : 'F1';
        $this->size = $size;
    }

    public function color(array $rgb): void
    {
        $this->buf .= sprintf("%.3F %.3F %.3F rg %.3F %.3F %.3F RG\n", $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255);
    }

    public function text(float $x, float $y, string $s): void
    {
        $this->buf .= sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $this->font, $this->size, $x * self::K, (self::H - $y) * self::K, self::esc(self::enc($s)));
    }

    public function textRight(float $xRight, float $y, string $s): void
    {
        $this->text($xRight - $this->width($s), $y, $s);
    }

    /** Textbreite in mm für den aktuellen Font */
    public function width(string $s): float
    {
        self::$widths ??= require __DIR__ . '/pdf_widths.php';
        $tbl = self::$widths[$this->font === 'F2' ? 'bold' : 'regular'];
        $w = 0;
        foreach (str_split(self::enc($s)) as $ch) {
            if ($ch === '') continue;
            $w += $tbl[ord($ch)] ?? 556;
        }
        return $w * $this->size / 1000 / self::K;
    }

    /** Bricht Text auf eine Breite um; gibt die Zeilen zurück */
    public function wrap(string $s, float $maxW): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $s) as $para) {
            $line = '';
            foreach (preg_split('/ +/', $para) as $word) {
                $try = $line === '' ? $word : "$line $word";
                if ($line !== '' && $this->width($try) > $maxW) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    /** Mehrzeiliger Text, gibt die y-Position nach dem Block zurück */
    public function paragraph(float $x, float $y, float $maxW, string $s, float $lh): float
    {
        foreach ($this->wrap($s, $maxW) as $line) {
            $this->text($x, $y, $line);
            $y += $lh;
        }
        return $y;
    }

    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->color($rgb);
        $this->buf .= sprintf("%.2F %.2F %.2F %.2F re f\n", $x * self::K, (self::H - $y - $h) * self::K, $w * self::K, $h * self::K);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb, float $width = 0.2): void
    {
        $this->color($rgb);
        $this->buf .= sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n", $width * self::K, $x1 * self::K, (self::H - $y1) * self::K, $x2 * self::K, (self::H - $y2) * self::K);
    }

    /** Freie Fläche aus Punkten (z. B. Pinselstrich) */
    public function polygon(array $points, array $rgb): void
    {
        $this->color($rgb);
        $s = '';
        foreach ($points as $i => [$x, $y]) {
            $s .= sprintf('%.2F %.2F %s ', $x * self::K, (self::H - $y) * self::K, $i === 0 ? 'm' : 'l');
        }
        $this->buf .= $s . "h f\n";
    }

    /** JPEG einbinden (Breite in mm, Höhe proportional) */
    public function jpeg(string $file, float $x, float $y, float $w): float
    {
        $info = @getimagesize($file);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) return 0;
        $name = 'I' . (count($this->images) + 1);
        $this->images[$name] = ['data' => (string)file_get_contents($file), 'w' => $info[0], 'h' => $info[1],
            'cs' => ($info['channels'] ?? 3) === 1 ? 'DeviceGray' : (($info['channels'] ?? 3) === 4 ? 'DeviceCMYK' : 'DeviceRGB')];
        $h = $w * $info[1] / $info[0];
        $this->buf .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w * self::K, $h * self::K, $x * self::K, (self::H - $y - $h) * self::K, $name);
        return $h;
    }

    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = $this->buf;
        $objs = [];
        $add = function (string $body) use (&$objs): int {
            $objs[] = $body;
            return count($objs);
        };

        $f1 = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $f2 = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $xobj = '';
        foreach ($this->images as $name => $img) {
            $id = $add(sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $img['w'], $img['h'], $img['cs'], strlen($img['data']), $img['data']));
            $xobj .= "/$name $id 0 R ";
        }
        $res = $add("<< /Font << /F1 $f1 0 R /F2 $f2 0 R >> /XObject << $xobj>> >>");
        $pagesId = count($objs) + 1 + count($pages) * 2; // wird unten als letztes angelegt
        $kids = [];
        foreach ($pages as $content) {
            $content = str_replace(self::NB, (string)count($pages), $content); // Gesamtseitenzahl einsetzen
            $c = gzcompress($content);
            $cid = $add("<< /Length " . strlen($c) . " /Filter /FlateDecode >>\nstream\n$c\nendstream");
            $kids[] = $add(sprintf('<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2F %.2F] /Resources %d 0 R /Contents %d 0 R >>', $pagesId, self::W * self::K, self::H * self::K, $res, $cid));
        }
        $add('<< /Type /Pages /Kids [' . implode(' ', array_map(fn($k) => "$k 0 R", $kids)) . '] /Count ' . count($kids) . ' >>');
        $info = $add('<< /Title (' . self::esc(self::enc($this->title)) . ') /Producer (ROOTELIO Werkbank) /CreationDate (D:' . date('YmdHis') . ') >>');
        $catalog = $add("<< /Type /Catalog /Pages $pagesId 0 R >>");

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $i => $body) {
            $offsets[$i + 1] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root $catalog 0 R /Info $info 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $out;
    }

    private static function enc(string $s): string
    {
        $s = str_replace("\t", ' ', $s); // „ “ – … € sind in WinAnsi enthalten
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        return $r === false ? preg_replace('/[^\x20-\x7e]/', '?', $s) : $r;
    }

    private static function esc(string $s): string
    {
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
}

<?php
declare(strict_types=1);

/** MIME-Parser für eingehende Mails: Header, Text/HTML-Teile, Anhänge, Zeichensätze. */
final class MailMime
{
    public array $headers = [];
    /** @var list<array{type:string,charset:string,disposition:string,filename:string,cid:string,encoding:string,body:string}> */
    public array $parts = [];

    public static function parse(string $raw): self
    {
        $m = new self();
        [$head, $body] = self::split($raw);
        $m->headers = self::parseHeaders($head);
        $m->walk($m->headers, $body, 0);
        return $m;
    }

    public function header(string $name): string
    {
        return self::decodeHeader($this->headers[strtolower($name)][0] ?? '');
    }

    public function rawHeader(string $name): string
    {
        return trim($this->headers[strtolower($name)][0] ?? '');
    }

    public function text(): string
    {
        foreach ($this->parts as $p) {
            if ($p['type'] === 'text/plain' && $p['disposition'] !== 'attachment') return $this->decoded($p);
        }
        $html = $this->html();
        return $html !== '' ? self::htmlToText($html) : '';
    }

    public function html(): string
    {
        foreach ($this->parts as $p) {
            if ($p['type'] === 'text/html' && $p['disposition'] !== 'attachment') return $this->decoded($p);
        }
        return '';
    }

    /** @return list<array{index:int,filename:string,type:string,size:int,cid:string,inline:bool}> */
    public function attachments(): array
    {
        $out = [];
        foreach ($this->parts as $i => $p) {
            $isBody = in_array($p['type'], ['text/plain', 'text/html'], true) && $p['disposition'] !== 'attachment' && $p['filename'] === '';
            if ($isBody) continue;
            $out[] = [
                'index' => $i, 'filename' => $p['filename'] ?: ('anhang-' . ($i + 1) . self::extFor($p['type'])),
                'type' => $p['type'], 'size' => strlen($this->decodedBinary($p)), 'cid' => $p['cid'],
                'inline' => $p['cid'] !== '' && $p['disposition'] !== 'attachment',
            ];
        }
        return $out;
    }

    public function partData(int $index): ?array
    {
        $p = $this->parts[$index] ?? null;
        return $p ? ['type' => $p['type'], 'filename' => $p['filename'], 'data' => $this->decodedBinary($p)] : null;
    }

    /** HTML mit eingebetteten cid:-Bildern als data:-URIs */
    public function htmlWithInlineImages(int $maxBytes = 3_000_000): string
    {
        $html = $this->html();
        if ($html === '' || !str_contains($html, 'cid:')) return $html;
        foreach ($this->parts as $p) {
            if ($p['cid'] === '' || !str_starts_with($p['type'], 'image/')) continue;
            $data = $this->decodedBinary($p);
            if (strlen($data) > $maxBytes) continue;
            $html = str_ireplace('cid:' . $p['cid'], 'data:' . $p['type'] . ';base64,' . base64_encode($data), $html);
        }
        return $html;
    }

    /* ───────────── intern ───────────── */

    private function walk(array $headers, string $body, int $depth): void
    {
        [$type, $params] = self::contentType($headers['content-type'][0] ?? 'text/plain');
        if ($depth < 10 && str_starts_with($type, 'multipart/') && !empty($params['boundary'])) {
            foreach (self::splitMultipart($body, $params['boundary']) as $chunk) {
                [$h, $b] = self::split($chunk);
                $this->walk(self::parseHeaders($h), $b, $depth + 1);
            }
            return;
        }
        if ($type === 'message/rfc822' && $depth < 10 && stripos($headers['content-disposition'][0] ?? '', 'attachment') === false) {
            [$h, $b] = self::split($body);
            $this->walk(self::parseHeaders($h), $b, $depth + 1);
            return;
        }
        [$disp, $dparams] = self::contentType($headers['content-disposition'][0] ?? '');
        $filename = $dparams['filename'] ?? $params['name'] ?? '';
        $this->parts[] = [
            'type'        => $type,
            'charset'     => strtolower($params['charset'] ?? ''),
            'disposition' => $disp,
            'filename'    => self::sanitizeFilename(self::decodeHeader($filename)),
            'cid'         => trim($headers['content-id'][0] ?? '', " <>\t"),
            'encoding'    => strtolower(trim($headers['content-transfer-encoding'][0] ?? '7bit')),
            'body'        => $body,
        ];
    }

    private function decodedBinary(array $p): string
    {
        return match ($p['encoding']) {
            'base64' => (string)base64_decode(preg_replace('/[^A-Za-z0-9+\/=]/', '', $p['body'])),
            'quoted-printable' => quoted_printable_decode($p['body']),
            default => $p['body'],
        };
    }

    private function decoded(array $p): string
    {
        return self::toUtf8($this->decodedBinary($p), $p['charset']);
    }

    public static function toUtf8(string $s, string $charset): string
    {
        $charset = strtolower(trim($charset, "\"' "));
        if ($charset === '' || $charset === 'us-ascii') {
            $charset = mb_check_encoding($s, 'UTF-8') ? 'utf-8' : 'windows-1252';
        }
        if (in_array($charset, ['utf-8', 'utf8'], true)) {
            return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'UTF-8');
        }
        if ($charset === 'iso-8859-1' || $charset === 'latin1') $charset = 'windows-1252';
        $r = @iconv($charset, 'UTF-8//IGNORE', $s);
        if ($r === false) {
            $r = @mb_convert_encoding($s, 'UTF-8', $charset) ?: mb_convert_encoding($s, 'UTF-8', 'windows-1252');
        }
        return $r;
    }

    public static function split(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        $pos = strpos($raw, "\n\n");
        if ($pos === false) return [$raw, ''];
        return [substr($raw, 0, $pos), substr($raw, $pos + 2)];
    }

    /** @return array<string, list<string>> */
    public static function parseHeaders(string $head): array
    {
        $head = str_replace("\r\n", "\n", $head);
        $head = preg_replace("/\n[ \t]+/", ' ', $head);
        $out = [];
        foreach (explode("\n", $head) as $line) {
            $p = strpos($line, ':');
            if ($p === false) continue;
            $out[strtolower(trim(substr($line, 0, $p)))][] = trim(substr($line, $p + 1));
        }
        return $out;
    }

    private static function splitMultipart(string $body, string $boundary): array
    {
        $body = str_replace("\r\n", "\n", $body);
        $parts = preg_split('/^--' . preg_quote($boundary, '/') . '(?:--)?[ \t]*$/m', $body);
        if (!$parts || count($parts) < 3) return [];
        array_shift($parts); // Präambel
        array_pop($parts);   // Epilog
        return array_map(fn($p) => ltrim(preg_replace("/\n$/", '', $p), "\n"), $parts);
    }

    /** "text/plain; charset=utf-8; name*=UTF-8''f%C3%BC.pdf" → ['text/plain', [...]] (inkl. RFC 2231) */
    public static function contentType(string $value): array
    {
        $segments = self::splitParams($value);
        $type = strtolower(trim(array_shift($segments) ?? ''));
        $params = [];
        $continued = [];
        foreach ($segments as $seg) {
            if (!str_contains($seg, '=')) continue;
            [$k, $v] = array_map('trim', explode('=', $seg, 2));
            $k = strtolower($k);
            $v = trim($v, '"');
            if (preg_match('/^(\w+)\*(\d+)?(\*)?$/', $k, $m)) {
                $continued[$m[1]][(int)($m[2] ?? 0)] = [$v, isset($m[3]) || (!isset($m[2]) && str_ends_with($k, '*'))];
                continue;
            }
            $params[$k] = $v;
        }
        foreach ($continued as $name => $chunks) {
            ksort($chunks);
            $val = '';
            $charset = 'utf-8';
            foreach ($chunks as $i => [$v, $encoded]) {
                if ($encoded) {
                    if ($i === 0 && preg_match("/^([^']*)'[^']*'(.*)$/", $v, $mm)) {
                        $charset = $mm[1] ?: 'utf-8';
                        $v = $mm[2];
                    }
                    $v = rawurldecode($v);
                }
                $val .= $v;
            }
            $params[$name] = self::toUtf8($val, $charset);
        }
        return [$type, $params];
    }

    private static function splitParams(string $v): array
    {
        $out = [];
        $cur = '';
        $q = false;
        for ($i = 0, $n = strlen($v); $i < $n; $i++) {
            $c = $v[$i];
            if ($c === '"') $q = !$q;
            if ($c === ';' && !$q) { $out[] = $cur; $cur = ''; continue; }
            $cur .= $c;
        }
        $out[] = $cur;
        return array_values(array_filter(array_map('trim', $out), fn($s) => $s !== ''));
    }

    public static function decodeHeader(string $v): string
    {
        if ($v === '') return '';
        if (str_contains($v, '=?')) {
            // Leerraum zwischen zwei kodierten Wörtern entfernen (RFC 2047)
            $v = preg_replace('/(\?=)\s+(=\?)/', '$1$2', $v);
            $out = preg_replace_callback('/=\?([^?]+)\?([bBqQ])\?([^?]*)\?=/', function ($m) {
                $data = strtoupper($m[2]) === 'B'
                    ? base64_decode($m[3])
                    : quoted_printable_decode(str_replace('_', ' ', $m[3]));
                return self::toUtf8((string)$data, preg_replace('/\*.*$/', '', $m[1]));
            }, $v);
            return trim((string)$out);
        }
        return mb_check_encoding($v, 'UTF-8') ? $v : self::toUtf8($v, 'windows-1252');
    }

    /** @return list<array{name:string,email:string}> */
    public static function parseAddresses(string $v): array
    {
        $v = self::decodeHeader($v);
        $out = [];
        $cur = '';
        $q = false;
        $angle = false;
        for ($i = 0, $n = strlen($v); $i <= $n; $i++) {
            $c = $i < $n ? $v[$i] : ',';
            if ($c === '"') $q = !$q;
            if ($c === '<') $angle = true;
            if ($c === '>') $angle = false;
            if ($c === ',' && !$q && !$angle) {
                $cur = trim($cur);
                if ($cur !== '') {
                    if (preg_match('/^(.*)<([^>]+)>\s*$/', $cur, $m)) {
                        $out[] = ['name' => trim($m[1], " \"'"), 'email' => strtolower(trim($m[2]))];
                    } elseif (str_contains($cur, '@')) {
                        $out[] = ['name' => '', 'email' => strtolower(trim($cur, ' <>'))];
                    }
                }
                $cur = '';
                continue;
            }
            $cur .= $c;
        }
        return $out;
    }

    public static function formatAddresses(array $list): string
    {
        return implode(', ', array_map(fn($a) => $a['name'] !== '' ? "{$a['name']} <{$a['email']}>" : $a['email'], $list));
    }

    public static function parseDate(string $v): ?string
    {
        $v = preg_replace('/\s*\([^)]*\)\s*$/', '', trim($v));
        $ts = $v !== '' ? strtotime($v) : false;
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    /**
     * Entfernt externe Inhalte (Tracking-Pixel, Remote-Bilder, Stylesheets) aus Mail-HTML.
     * Skripte laufen ohnehin nicht (sandbox-iframe) – das hier ist die zweite Verteidigungslinie.
     * @return array{0:string, 1:int} [bereinigtes HTML, Anzahl blockierter Elemente]
     */
    public static function blockRemote(string $html): array
    {
        $count = 0;
        $html = preg_replace('#<(script|iframe|object|embed|frame|frameset|form)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|iframe|object|embed|link|meta|base)\b[^>]*/?>#i', '', $html) ?? '';
        $html = preg_replace_callback('#\s(src|srcset|background|poster)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', function ($m) use (&$count) {
            $v = trim($m[2], '"\'');
            if (preg_match('#^(data:|cid:)#i', $v)) return $m[0];
            $count++;
            return ' data-blocked-' . strtolower($m[1]) . '=""';
        }, $html) ?? '';
        $html = preg_replace_callback('#url\(\s*([\'"]?)(?!data:)[^)]*\1\s*\)#i', function () use (&$count) {
            $count++;
            return 'none';
        }, $html) ?? '';
        $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html) ?? '';
        $html = preg_replace('#href\s*=\s*(["\'])\s*javascript:[^"\']*\1#i', 'href="#"', $html) ?? '';
        return [$html, $count];
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#</(p|div|tr|h\d|li|blockquote)>#i', "\n", $html);
        $html = preg_replace('#<li[^>]*>#i', '• ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text);
        $text = preg_replace("/ *\n */", "\n", $text);
        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /** Entfernt zitierten Verlauf ("Am … schrieb …", "> …") aus einer Antwort */
    public static function stripQuoted(string $text): string
    {
        $lines = explode("\n", str_replace("\r\n", "\n", $text));
        $out = [];
        foreach ($lines as $i => $line) {
            $t = trim($line);
            if (preg_match('/^(Am|On) .{4,120}(schrieb|wrote).{0,60}:$/iu', $t)
                || preg_match('/^-{2,}\s*(Ursprüngliche Nachricht|Original Message)/iu', $t)
                || preg_match('/^(Von|From):\s.+/u', $t) && isset($lines[$i + 1]) && preg_match('/^(Gesendet|Sent|Datum|Date):/u', trim($lines[$i + 1]))) {
                break;
            }
            if (str_starts_with($t, '>')) continue;
            $out[] = $line;
        }
        $res = trim(implode("\n", $out));
        return $res !== '' ? $res : trim($text);
    }

    public static function sanitizeFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1f"<>:|?*]/u', '', $name);
        return mb_substr(trim($name, ' .'), 0, 150);
    }

    private static function extFor(string $type): string
    {
        return ['image/jpeg' => '.jpg', 'image/png' => '.png', 'image/gif' => '.gif', 'application/pdf' => '.pdf', 'text/calendar' => '.ics', 'message/rfc822' => '.eml'][$type] ?? '';
    }
}

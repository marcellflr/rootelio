<?php
declare(strict_types=1);

/**
 * Schlanker IMAP-Client über Sockets – unabhängig von der PHP-IMAP-Erweiterung
 * (die seit PHP 8.4 nicht mehr zum Standard gehört).
 * Unterstützt SSL (993), STARTTLS (143) und unverschlüsselt (nur für lokale Tests).
 */
final class Imap
{
    /** @var resource */
    private $fp;
    private int $tag = 0;
    public array $caps = [];
    public ?string $selected = null;
    public array $selectInfo = [];

    public function __construct(array $cfg)
    {
        $enc = $cfg['encryption'] ?? 'ssl';
        $host = (string)($cfg['host'] ?? '');
        $port = (int)($cfg['port'] ?? ($enc === 'ssl' ? 993 : 143));
        if ($host === '') {
            throw new RuntimeException('IMAP ist nicht konfiguriert (app/config.php → imap).');
        }
        $verify = (bool)($cfg['verify_ssl'] ?? true);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'SNI_enabled' => true]]);
        $fp = @stream_socket_client(($enc === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("IMAP-Verbindung zu $host:$port fehlgeschlagen: $errstr");
        }
        stream_set_timeout($fp, 30);
        $this->fp = $fp;
        $greeting = $this->readLine();
        if (!str_starts_with($greeting, '* OK') && !str_starts_with($greeting, '* PREAUTH')) {
            throw new RuntimeException('Unerwartete IMAP-Begrüßung: ' . trim($greeting));
        }
        if ($enc === 'tls') {
            $this->command('STARTTLS');
            if (!stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS fehlgeschlagen');
            }
        }
        $this->login((string)$cfg['user'], (string)$cfg['password'], $greeting);
        $this->loadCaps();
    }

    /**
     * Anmeldung: bevorzugt AUTHENTICATE PLAIN (überträgt jedes Zeichen sicher, auch Umlaute, €, §, Anführungszeichen),
     * sonst LOGIN – Sonderzeichen dann als Literal statt in Anführungszeichen.
     */
    private function login(string $user, string $pass, string $greeting): void
    {
        $caps = [];
        if (preg_match('/\[CAPABILITY ([^\]]+)\]/i', $greeting, $m)) {
            $caps = array_map('strtoupper', preg_split('/\s+/', trim($m[1])) ?: []);
        } else {
            foreach ($this->command('CAPABILITY')['untagged'] as $t) {
                if (self::up($t[0] ?? null) === 'CAPABILITY') $caps = array_map(fn($c) => self::up($c), array_slice($t, 1));
            }
        }
        if (in_array('AUTH=PLAIN', $caps, true) && in_array('SASL-IR', $caps, true)) {
            $this->command('AUTHENTICATE PLAIN ' . base64_encode("\0" . $user . "\0" . $pass));
            return;
        }
        $needsLiteral = fn(string $s) => (bool)preg_match('/[^\x20-\x7e]|["\\\\]/', $s);
        $parts = ['LOGIN '];
        foreach ([$user, ' ', $pass] as $i => $v) {
            if ($i === 1) { $parts[] = ' '; continue; }
            $parts[] = $needsLiteral($v) ? ['lit' => $v] : self::quote($v);
        }
        $this->command($parts);
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            @fwrite($this->fp, 'z' . ($this->tag + 1) . " LOGOUT\r\n");
            @fclose($this->fp);
        }
    }

    /* ───────────── Ordner ───────────── */

    /** @return list<array{name:string,label:string,delim:string,flags:array,special:?string}> */
    public function folders(): array
    {
        $out = [];
        foreach ($this->command('LIST "" "*"')['untagged'] as $t) {
            if (self::up($t[0] ?? null) !== 'LIST') continue;
            $flags = array_map('strval', (array)$t[1]);
            $name = (string)$t[3];
            if (in_array('\\Noselect', $flags, true) || in_array('\\NonExistent', $flags, true)) continue;
            $special = null;
            foreach (['\\Sent' => 'sent', '\\Trash' => 'trash', '\\Drafts' => 'drafts', '\\Junk' => 'junk', '\\Archive' => 'archive'] as $f => $s) {
                if (in_array($f, $flags, true)) $special = $s;
            }
            if ($special === null) {
                $special = self::guessSpecial($name);
            }
            if (strtoupper($name) === 'INBOX') $special = 'inbox';
            $out[] = ['name' => $name, 'label' => self::folderLabel($name, (string)$t[2], $special), 'delim' => (string)$t[2], 'flags' => $flags, 'special' => $special];
        }
        $order = ['inbox' => 0, 'drafts' => 1, 'sent' => 2, 'archive' => 3, 'junk' => 4, 'trash' => 5];
        usort($out, fn($a, $b) => [($order[$a['special']] ?? 9), $a['label']] <=> [($order[$b['special']] ?? 9), $b['label']]);
        return $out;
    }

    public static function guessSpecial(string $name): ?string
    {
        $n = mb_strtolower(self::decodeName($name));
        $n = preg_replace('/^inbox[.\/]/', '', $n);
        return match (true) {
            in_array($n, ['sent', 'sent items', 'sent messages', 'gesendet', 'gesendete objekte', 'gesendete elemente'], true) => 'sent',
            in_array($n, ['trash', 'deleted', 'deleted items', 'papierkorb', 'gelöschte objekte', 'gelöschte elemente'], true) => 'trash',
            in_array($n, ['drafts', 'entwürfe'], true) => 'drafts',
            in_array($n, ['spam', 'junk', 'junk-e-mail'], true) => 'junk',
            in_array($n, ['archive', 'archiv'], true) => 'archive',
            default => null,
        };
    }

    public static function folderLabel(string $name, string $delim, ?string $special): string
    {
        $labels = ['inbox' => 'Posteingang', 'sent' => 'Gesendet', 'trash' => 'Papierkorb', 'drafts' => 'Entwürfe', 'junk' => 'Spam', 'archive' => 'Archiv'];
        if ($special && isset($labels[$special])) return $labels[$special];
        $decoded = self::decodeName($name);
        return $delim !== '' && $delim !== 'NIL' ? str_replace($delim, ' › ', preg_replace('/^INBOX' . preg_quote($delim, '/') . '/i', '', $decoded)) : $decoded;
    }

    /** IMAP modified UTF-7 → UTF-8 */
    public static function decodeName(string $name): string
    {
        return @mb_convert_encoding($name, 'UTF-8', 'UTF7-IMAP') ?: $name;
    }

    public static function encodeName(string $name): string
    {
        return @mb_convert_encoding($name, 'UTF7-IMAP', 'UTF-8') ?: $name;
    }

    public function status(string $folder): array
    {
        $r = $this->command('STATUS ' . self::quote($folder) . ' (MESSAGES UNSEEN UIDNEXT UIDVALIDITY)');
        foreach ($r['untagged'] as $t) {
            if (self::up($t[0] ?? null) === 'STATUS') {
                $pairs = (array)end($t);
                $res = [];
                for ($i = 0; $i + 1 < count($pairs); $i += 2) $res[strtolower((string)$pairs[$i])] = (int)$pairs[$i + 1];
                return $res;
            }
        }
        return [];
    }

    public function select(string $folder, bool $readOnly = false): array
    {
        $r = $this->command(($readOnly ? 'EXAMINE ' : 'SELECT ') . self::quote($folder));
        $info = ['exists' => 0, 'uidvalidity' => 0, 'uidnext' => 0];
        foreach ($r['untagged'] as $t) {
            if (isset($t[1]) && self::up($t[1] ?? null) === 'EXISTS') $info['exists'] = (int)$t[0];
            if (self::up($t[0] ?? null) === 'OK' && is_array($t[1] ?? null)) {
                $code = self::up($t[1][0] ?? null);
                if ($code === 'UIDVALIDITY') $info['uidvalidity'] = (int)$t[1][1];
                if ($code === 'UIDNEXT') $info['uidnext'] = (int)$t[1][1];
            }
        }
        $this->selected = $folder;
        $this->selectInfo = $info;
        return $info;
    }

    /* ───────────── Nachrichten ───────────── */

    /** @param list<string|array{lit:string}> $criteria */
    public function search(array $criteria): array
    {
        $parts = ['UID SEARCH '];
        $needsCharset = false;
        foreach ($criteria as $c) {
            if (is_array($c) && preg_match('/[^\x20-\x7e]/', $c['lit'])) $needsCharset = true;
        }
        if ($needsCharset) $parts[] = 'CHARSET UTF-8 ';
        foreach ($criteria as $i => $c) {
            $parts[] = ($i ? ' ' : '');
            $parts[] = $c;
        }
        $uids = [];
        foreach ($this->command($parts)['untagged'] as $t) {
            if (self::up($t[0] ?? null) === 'SEARCH') {
                foreach (array_slice($t, 1) as $u) $uids[] = (int)$u;
            }
        }
        sort($uids);
        return $uids;
    }

    /** Kopfzeilen + Flags für eine Liste von UIDs */
    public function fetchSummaries(array $uids): array
    {
        if (!$uids) return [];
        $fields = 'FROM TO CC SUBJECT DATE MESSAGE-ID IN-REPLY-TO REFERENCES CONTENT-TYPE REPLY-TO';
        $r = $this->command('UID FETCH ' . self::uidSet($uids) . " (UID FLAGS RFC822.SIZE INTERNALDATE BODY.PEEK[HEADER.FIELDS ($fields)])");
        $out = [];
        foreach ($r['untagged'] as $t) {
            if (self::up($t[1] ?? null) !== 'FETCH') continue;
            $data = self::pairs((array)$t[2]);
            $uid = (int)($data['UID'] ?? 0);
            $headerRaw = '';
            foreach ($data as $k => $v) {
                if (str_starts_with($k, 'BODY[')) $headerRaw = (string)$v;
            }
            $h = MailMime::parseHeaders($headerRaw);
            $flags = array_map('strval', (array)($data['FLAGS'] ?? []));
            $out[$uid] = [
                'uid'         => $uid,
                'flags'       => $flags,
                'seen'        => in_array('\\Seen', $flags, true),
                'flagged'     => in_array('\\Flagged', $flags, true),
                'answered'    => in_array('\\Answered', $flags, true),
                'size'        => (int)($data['RFC822.SIZE'] ?? 0),
                'date'        => MailMime::parseDate($h['date'][0] ?? (string)($data['INTERNALDATE'] ?? '')),
                'subject'     => MailMime::decodeHeader($h['subject'][0] ?? ''),
                'from'        => MailMime::parseAddresses($h['from'][0] ?? ''),
                'to'          => MailMime::parseAddresses($h['to'][0] ?? ''),
                'cc'          => MailMime::parseAddresses($h['cc'][0] ?? ''),
                'message_id'  => trim($h['message-id'][0] ?? ''),
                'in_reply_to' => trim($h['in-reply-to'][0] ?? ''),
                'references'  => trim($h['references'][0] ?? ''),
                'attachments' => (bool)preg_match('#multipart/(mixed|related)#i', $h['content-type'][0] ?? ''),
            ];
        }
        return $out;
    }

    public function fetchRaw(int $uid): ?string
    {
        $r = $this->command("UID FETCH $uid (UID BODY.PEEK[])");
        foreach ($r['untagged'] as $t) {
            if (self::up($t[1] ?? null) !== 'FETCH') continue;
            foreach (self::pairs((array)$t[2]) as $k => $v) {
                if ($k === 'BODY[]') return (string)$v;
            }
        }
        return null;
    }

    public function setFlag(array $uids, string $flag, bool $on): void
    {
        if ($uids) $this->command('UID STORE ' . self::uidSet($uids) . ($on ? ' +' : ' -') . "FLAGS.SILENT ($flag)");
    }

    public function move(array $uids, string $target): void
    {
        if (!$uids) return;
        $set = self::uidSet($uids);
        if (in_array('MOVE', $this->caps, true)) {
            $this->command("UID MOVE $set " . self::quote($target));
            return;
        }
        $this->command("UID COPY $set " . self::quote($target));
        $this->setFlag($uids, '\\Deleted', true);
        $this->command(in_array('UIDPLUS', $this->caps, true) ? "UID EXPUNGE $set" : 'EXPUNGE');
    }

    public function deletePermanently(array $uids): void
    {
        if (!$uids) return;
        $this->setFlag($uids, '\\Deleted', true);
        $this->command(in_array('UIDPLUS', $this->caps, true) ? 'UID EXPUNGE ' . self::uidSet($uids) : 'EXPUNGE');
    }

    public function append(string $folder, string $raw, array $flags = ['\\Seen']): void
    {
        $this->command(['APPEND ' . self::quote($folder) . ' (' . implode(' ', $flags) . ') ', ['lit' => $raw]]);
    }

    /* ───────────── Protokoll ───────────── */

    /**
     * @param string|list<string|array{lit:string}> $cmd
     * @return array{untagged:list<array>, text:string}
     */
    public function command($cmd): array
    {
        $tag = 'a' . (++$this->tag);
        $parts = is_array($cmd) ? $cmd : [$cmd];
        $this->write($tag . ' ');
        $literalPlus = in_array('LITERAL+', $this->caps, true);
        foreach ($parts as $p) {
            if (is_array($p)) {
                $len = strlen($p['lit']);
                if ($literalPlus) {
                    $this->write('{' . $len . "+}\r\n");
                } else {
                    $this->write('{' . $len . "}\r\n");
                    $line = $this->readLine();
                    if (!str_starts_with($line, '+')) {
                        throw new RuntimeException('IMAP: Server lehnt Daten ab: ' . trim($line));
                    }
                }
                $this->write($p['lit']);
            } else {
                $this->write($p);
            }
        }
        $this->write("\r\n");

        $untagged = [];
        while (true) {
            $line = $this->readResponse();
            if (str_starts_with($line, '* ')) {
                $untagged[] = self::parse(substr($line, 2));
                continue;
            }
            if (str_starts_with($line, '+')) {
                continue;
            }
            if (str_starts_with($line, $tag . ' ')) {
                $rest = substr($line, strlen($tag) + 1);
                if (!str_starts_with(strtoupper($rest), 'OK')) {
                    throw new RuntimeException('IMAP-Fehler: ' . trim($rest));
                }
                return ['untagged' => $untagged, 'text' => trim($rest)];
            }
        }
    }

    private function loadCaps(): void
    {
        foreach ($this->command('CAPABILITY')['untagged'] as $t) {
            if (self::up($t[0] ?? null) === 'CAPABILITY') {
                $this->caps = array_map(fn($c) => self::up($c), array_slice($t, 1));
            }
        }
    }

    private function write(string $s): void
    {
        for ($written = 0; $written < strlen($s); $written += $n) {
            $n = fwrite($this->fp, substr($s, $written));
            if ($n === false || $n === 0) {
                throw new RuntimeException('IMAP: Verbindung unterbrochen (Schreiben)');
            }
        }
    }

    private function readLine(): string
    {
        $line = fgets($this->fp);
        if ($line === false) {
            throw new RuntimeException('IMAP: Verbindung unterbrochen (Timeout?)');
        }
        return $line;
    }

    /** Liest eine komplette Antwortzeile inkl. eingebetteter Literale {n} */
    private function readResponse(): string
    {
        $buf = '';
        while (true) {
            $line = $this->readLine();
            $buf .= $line;
            if (preg_match('/\{(\d+)\+?\}\r\n$/', $line, $m)) {
                $need = (int)$m[1];
                $data = '';
                while (strlen($data) < $need) {
                    $chunk = fread($this->fp, min(65536, $need - strlen($data)));
                    if ($chunk === false || $chunk === '') {
                        throw new RuntimeException('IMAP: Verbindung unterbrochen (Literal)');
                    }
                    $data .= $chunk;
                }
                $buf .= $data;
                continue;
            }
            return rtrim($buf, "\r\n");
        }
    }

    /* ───────────── Parser ───────────── */

    /** Zerlegt eine Antwort in verschachtelte Arrays (Atome, Strings, Literale, Listen) */
    public static function parse(string $s): array
    {
        $i = 0;
        $out = [];
        $len = strlen($s);
        while ($i < $len) {
            $tok = self::token($s, $i);
            if ($tok === self::END) break;
            $out[] = $tok;
        }
        return $out;
    }

    private const END = "\0END\0";

    private static function token(string $s, int &$i)
    {
        $len = strlen($s);
        while ($i < $len && $s[$i] === ' ') $i++;
        if ($i >= $len) return self::END;
        $c = $s[$i];
        if ($c === ')' || $c === ']') { $i++; return self::END; }
        if ($c === '(') {
            $i++;
            $list = [];
            while (true) {
                $t = self::token($s, $i);
                if ($t === self::END) break;
                $list[] = $t;
            }
            return $list;
        }
        if ($c === '"') {
            $i++;
            $str = '';
            while ($i < $len && $s[$i] !== '"') {
                if ($s[$i] === '\\' && $i + 1 < $len) $i++;
                $str .= $s[$i++];
            }
            $i++;
            return $str;
        }
        if ($c === '{' && preg_match('/\G\{(\d+)\+?\}\r\n/', $s, $m, 0, $i)) {
            $i += strlen($m[0]);
            $lit = substr($s, $i, (int)$m[1]);
            $i += (int)$m[1];
            return $lit;
        }
        if ($c === '[') {
            // Antwortcode wie [UIDVALIDITY 123]
            $i++;
            $list = [];
            while (true) {
                $t = self::token($s, $i);
                if ($t === self::END) break;
                $list[] = $t;
            }
            return $list;
        }
        // Atom – darf [...] mit Leerzeichen enthalten (z. B. BODY[HEADER.FIELDS (FROM)])
        $start = $i;
        $depth = 0;
        while ($i < $len) {
            $ch = $s[$i];
            if ($ch === '[') $depth++;
            elseif ($ch === ']') { if ($depth === 0) break; $depth--; }
            elseif ($depth === 0 && ($ch === ' ' || $ch === '(' || $ch === ')')) break;
            $i++;
        }
        $atom = substr($s, $start, $i - $start);
        return strtoupper($atom) === 'NIL' ? null : $atom;
    }

    private static function pairs(array $list): array
    {
        $out = [];
        for ($i = 0; $i + 1 < count($list); $i += 2) {
            $out[self::up($list[$i])] = $list[$i + 1];
        }
        return $out;
    }

    /** Großschreibung nur für Atome – verschachtelte Listen ergeben einen leeren String */
    private static function up($v): string
    {
        return is_string($v) ? strtoupper($v) : '';
    }

    public static function uidSet(array $uids): string
    {
        $uids = array_values(array_unique(array_map('intval', $uids)));
        sort($uids);
        $ranges = [];
        foreach ($uids as $u) {
            if ($ranges && end($ranges)[1] === $u - 1) {
                $ranges[count($ranges) - 1][1] = $u;
            } else {
                $ranges[] = [$u, $u];
            }
        }
        return implode(',', array_map(fn($r) => $r[0] === $r[1] ? (string)$r[0] : "$r[0]:$r[1]", $ranges));
    }

    public static function quote(string $s): string
    {
        return '"' . addcslashes($s, "\"\\") . '"';
    }
}

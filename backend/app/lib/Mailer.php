<?php
declare(strict_types=1);

/**
 * Mailversand per SMTP (SSL/465 oder STARTTLS/587, AUTH LOGIN) – ohne Composer. Übernommen aus Pure Ice,
 * erweitert um mehrere Postfächer: Es wird immer über das Postfach `$account` gesendet, die Kopie landet
 * in dessen Gesendet-Ordner. Fällt auf PHP mail() zurück, wenn kein SMTP-Passwort gesetzt ist.
 */
final class Mailer
{
    public static string $lastError = '';
    public static string $lastMessageId = '';
    public static string $lastRaw = '';

    /**
     * @param string|list<string> $to
     * @param array{cc?:string|array, bcc?:string|array, reply_to?:string, in_reply_to?:string, references?:string,
     *              attachments?:list<array{name:string,type:string,data:string}>, save_sent?:bool} $opts
     */
    public static function send(string $account, $to, string $subject, string $textBody, array $opts = []): bool
    {
        self::$lastError = '';
        $acc = MailAccounts::get($account);
        if (!$acc) {
            self::$lastError = 'Unbekanntes Postfach: ' . $account;
            return false;
        }
        $cfg = $acc['smtp'] ?? [];
        $fromEmail = $acc['address'];
        $fromName = $opts['from_name'] ?? ($acc['name'] ?? 'ROOTELIO');
        $domain = substr(strrchr($fromEmail, '@') ?: '@rootelio.de', 1);

        $toList = self::addressList($to);
        $ccList = self::addressList($opts['cc'] ?? []);
        $bccList = self::addressList($opts['bcc'] ?? []);
        if (!$toList) {
            self::$lastError = 'Kein Empfänger angegeben.';
            return false;
        }
        foreach (array_merge($toList, $ccList, $bccList) as $a) {
            if (!filter_var(self::bareAddress($a), FILTER_VALIDATE_EMAIL)) {
                self::$lastError = 'Ungültige Adresse: ' . $a;
                return false;
            }
        }

        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
        $headers = [
            'Date'       => date('r'),
            'From'       => self::encodeName($fromName) . " <$fromEmail>",
            'To'         => implode(', ', array_map([self::class, 'encodeAddress'], $toList)),
        ];
        if ($ccList) $headers['Cc'] = implode(', ', array_map([self::class, 'encodeAddress'], $ccList));
        $headers['Subject'] = self::encodeHeader(self::clean($subject));
        $headers['Message-ID'] = $messageId;
        if (!empty($opts['reply_to'])) $headers['Reply-To'] = self::clean($opts['reply_to']);
        if (!empty($opts['in_reply_to'])) $headers['In-Reply-To'] = self::clean($opts['in_reply_to']);
        if (!empty($opts['references'])) $headers['References'] = self::clean($opts['references']);
        $headers['MIME-Version'] = '1.0';
        $headers['X-Mailer'] = 'ROOTELIO Werkbank';
        if (!empty($opts['auto'])) $headers['Auto-Submitted'] = 'auto-generated';

        $text = quoted_printable_encode(str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $textBody)));
        $attachments = $opts['attachments'] ?? [];
        if (!$attachments) {
            $headers['Content-Type'] = 'text/plain; charset=UTF-8';
            $headers['Content-Transfer-Encoding'] = 'quoted-printable';
            $body = $text;
        } else {
            $b = '=_wb_' . bin2hex(random_bytes(10));
            $headers['Content-Type'] = "multipart/mixed; boundary=\"$b\"";
            $body = "This is a multi-part message in MIME format.\r\n\r\n--$b\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n$text\r\n";
            foreach ($attachments as $a) {
                $name = MailMime::sanitizeFilename($a['name']) ?: 'anhang';
                $type = preg_match('#^[\w.+-]+/[\w.+-]+$#', $a['type'] ?? '') ? $a['type'] : 'application/octet-stream';
                $body .= "--$b\r\nContent-Type: $type; name=\"" . self::encodeHeader($name) . "\"\r\n"
                    . "Content-Transfer-Encoding: base64\r\n"
                    . "Content-Disposition: attachment; filename=\"" . self::asciiName($name) . "\"; filename*=UTF-8''" . rawurlencode($name) . "\r\n\r\n"
                    . rtrim(chunk_split(base64_encode($a['data']), 76, "\r\n")) . "\r\n";
            }
            $body .= "--$b--\r\n";
        }

        $raw = '';
        foreach ($headers as $k => $v) {
            $raw .= "$k: $v\r\n";
        }
        $raw .= "\r\n" . $body;
        self::$lastRaw = $raw;
        self::$lastMessageId = $messageId;

        $recipients = array_map([self::class, 'bareAddress'], array_merge($toList, $ccList, $bccList));
        try {
            if (empty($cfg['password'])) {
                self::sendViaMailFunction($headers, $body, $fromEmail);
            } else {
                self::smtp($cfg, $fromEmail, $recipients, $raw);
            }
        } catch (Throwable $ex) {
            self::$lastError = $ex->getMessage();
            error_log('[Mailer] ' . $ex->getMessage());
            return false;
        }

        if (($opts['save_sent'] ?? true) && MailAccounts::imapConfigured($account)) {
            try {
                MailAccounts::saveSent($account, $raw);
            } catch (Throwable $ex) {
                error_log('[Mailer] Kopie in „Gesendet“ fehlgeschlagen: ' . $ex->getMessage());
            }
        }
        return true;
    }

    private static function sendViaMailFunction(array $headers, string $body, string $from): void
    {
        $to = $headers['To'];
        $subject = $headers['Subject'];
        unset($headers['To'], $headers['Subject']);
        $h = '';
        foreach ($headers as $k => $v) {
            $h .= "$k: $v\r\n";
        }
        if (getenv('WERKBANK_MAIL_CAPTURE')) { // Tests: Mail in Datei schreiben statt versenden
            file_put_contents((string)getenv('WERKBANK_MAIL_CAPTURE'), "To: $to\r\nSubject: $subject\r\n$h\r\n$body\r\n.\r\n", FILE_APPEND);
            return;
        }
        if (!@mail($to, $subject, $body, rtrim($h), '-f' . $from)) {
            throw new RuntimeException('mail() fehlgeschlagen – bitte SMTP in app/config.php einrichten.');
        }
    }

    private static function smtp(array $cfg, string $from, array $recipients, string $raw): void
    {
        $enc = $cfg['encryption'] ?? 'ssl';
        $host = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . (int)$cfg['port'];
        $verify = (bool)($cfg['verify_ssl'] ?? true);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify]]);
        $fp = @stream_socket_client($host, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("SMTP-Verbindung fehlgeschlagen: $errstr ($errno)");
        }
        stream_set_timeout($fp, 30);
        $expect = function (array $codes) use ($fp): string {
            $resp = '';
            while (($line = fgets($fp, 515)) !== false) {
                $resp .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }
            $code = (int)substr($resp, 0, 3);
            if (!in_array($code, $codes, true)) {
                throw new RuntimeException('SMTP-Fehler: ' . trim($resp));
            }
            return $resp;
        };
        $cmd = function (string $c, array $codes) use ($fp, $expect): string {
            fwrite($fp, $c . "\r\n");
            return $expect($codes);
        };

        $ehloHost = parse_url((string)config('base_url'), PHP_URL_HOST) ?: 'localhost';
        $expect([220]);
        $cmd("EHLO $ehloHost", [250]);
        if ($enc === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS fehlgeschlagen');
            }
            $cmd("EHLO $ehloHost", [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($cfg['user']), [334]);
        $cmd(base64_encode($cfg['password']), [235]);
        $cmd("MAIL FROM:<$from>", [250]);
        foreach (array_unique($recipients) as $r) {
            $cmd("RCPT TO:<$r>", [250, 251]);
        }
        $cmd('DATA', [354]);
        $data = preg_replace('/^\./m', '..', $raw);
        $cmd(rtrim($data, "\r\n") . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
    }

    /** @return list<string> */
    public static function addressList($v): array
    {
        if (is_array($v)) {
            $v = implode(',', $v);
        }
        $v = self::clean((string)$v);
        if ($v === '') return [];
        return array_map(
            fn($a) => $a['name'] !== '' ? "{$a['name']} <{$a['email']}>" : $a['email'],
            MailMime::parseAddresses($v)
        );
    }

    public static function bareAddress(string $addr): string
    {
        return preg_match('/<([^>]+)>/', $addr, $m) ? trim($m[1]) : trim($addr);
    }

    private static function encodeAddress(string $addr): string
    {
        if (preg_match('/^(.*)<([^>]+)>$/', trim($addr), $m) && trim($m[1]) !== '') {
            return self::encodeName(trim($m[1], " \"")) . ' <' . trim($m[2]) . '>';
        }
        return self::bareAddress($addr);
    }

    /** RFC 2047: kodierte Wörter max. 75 Zeichen, sauber gefaltet (sonst Spam-Punkte / Darstellungsfehler) */
    private static function encodeHeader(string $s): string
    {
        if (!preg_match('/[^\x20-\x7e]/', $s)) {
            return $s;
        }
        return mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n", 9);
    }

    private static function encodeName(string $s): string
    {
        return preg_match('/[^\x20-\x7e]/', $s) ? self::encodeHeader($s) : '"' . addcslashes($s, '"\\') . '"';
    }

    private static function asciiName(string $s): string
    {
        $a = strtr($s, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss']);
        return preg_replace('/[^\x20-\x7e]|"/', '_', $a);
    }

    /** Entfernt Zeilenumbrüche (Header-Injection-Schutz) */
    public static function clean(string $s): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $s));
    }
}

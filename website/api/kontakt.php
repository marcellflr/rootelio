<?php
/**
 * ROOTELIO – Kontaktformular
 * Läuft auf klassischem PHP-Hosting (All-Inkl). Versand über die lokale mail()-Funktion des Hosters.
 * Die Validierung entspricht src/lib/contact.ts (Browser) – Änderungen bitte an beiden Stellen machen.
 */
declare(strict_types=1);

// ── Einstellungen ────────────────────────────────────────────
const CONTACT_TO   = 'marcel@rootelio.de';   // Empfänger
const CONTACT_FROM = 'marcel@rootelio.de';   // Absender – muss ein Postfach der eigenen Domain sein
const TOPICS = ['Website', 'Webanwendung / eigenes Werkzeug', 'Automatisierung', 'Weiß ich noch nicht'];
const LIMITS = ['name' => 120, 'company' => 160, 'email' => 200, 'phone' => 40, 'message' => 5000, 'messageMin' => 10];
const MESSAGES = [
  'name' => 'Wie darf ich dich ansprechen?',
  'email' => 'Bitte gib eine gültige E-Mail-Adresse an, damit ich dir antworten kann.',
  'message' => 'Erzähl mir kurz, worum es geht – ein, zwei Sätze reichen.',
  'messageShort' => 'Ein bisschen mehr darf es sein.',
  'phone' => 'Diese Telefonnummer sieht nicht ganz richtig aus.',
  'tooLong' => 'Das ist leider etwas zu lang.',
];

// ── Hilfsfunktionen ──────────────────────────────────────────
function wants_json(): bool {
  return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function respond(int $status, array $body, string $redirect): never {
  header('Cache-Control: no-store');
  header('X-Content-Type-Options: nosniff');
  if (wants_json()) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
  } else {
    header('Location: ' . $redirect, true, 303);
  }
  exit;
}

function clean(mixed $v): string {
  if (!is_string($v)) return '';
  $v = str_replace(["\r\n", "\r"], "\n", $v);
  $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
  return trim($v);
}

function one_line(string $v): string {
  return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
}

function len(string $v): int { return mb_strlen($v, 'UTF-8'); }

// ── Nur POST ─────────────────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  header('Allow: POST');
  http_response_code(405);
  exit('Method Not Allowed');
}

$raw = $_POST;

// ── Spamschutz: Bots bekommen eine Erfolgsmeldung, es wird nichts versendet ──
$honeypot = clean($raw['website'] ?? '');
$started = (int) clean($raw['started'] ?? '0');
$nowMs = (int) floor(microtime(true) * 1000);
$linkCount = preg_match_all('#https?://#i', clean($raw['message'] ?? ''));
if ($honeypot !== '' || ($started > 0 && $nowMs - $started < 3000) || $linkCount > 3) {
  respond(200, ['ok' => true], '/kontakt/danke');
}

// ── Normalisieren ────────────────────────────────────────────
$d = [
  'name'    => one_line(clean($raw['name'] ?? '')),
  'company' => one_line(clean($raw['company'] ?? '')),
  'email'   => mb_strtolower(clean($raw['email'] ?? ''), 'UTF-8'),
  'phone'   => one_line(clean($raw['phone'] ?? '')),
  'topic'   => clean($raw['topic'] ?? ''),
  'message' => clean($raw['message'] ?? ''),
];
$topics = is_file(__DIR__ . '/kontakt.topics.php') ? (array)(require __DIR__ . '/kontakt.topics.php') : TOPICS; // Auswahl aus dem CMS
if (!in_array($d['topic'], $topics, true)) $d['topic'] = '';

// ── Validieren ───────────────────────────────────────────────
$e = [];
if ($d['name'] === '') $e['name'] = MESSAGES['name'];
elseif (len($d['name']) > LIMITS['name']) $e['name'] = MESSAGES['tooLong'];

if (len($d['company']) > LIMITS['company']) $e['company'] = MESSAGES['tooLong'];

if ($d['email'] === '' || len($d['email']) > LIMITS['email'] || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
  $e['email'] = MESSAGES['email'];
}

if ($d['phone'] !== '' && (len($d['phone']) > LIMITS['phone'] || !preg_match('#^[+0-9][0-9 ()/.\-]{4,}$#', $d['phone']))) {
  $e['phone'] = MESSAGES['phone'];
}

if ($d['message'] === '') $e['message'] = MESSAGES['message'];
elseif (len($d['message']) < LIMITS['messageMin']) $e['message'] = MESSAGES['messageShort'];
elseif (len($d['message']) > LIMITS['message']) $e['message'] = MESSAGES['tooLong'];

if ($e) respond(422, ['ok' => false, 'errors' => $e], '/kontakt?status=fehler');

// ── Weg 1: direkt als Ticket in die Werkbank (app.rootelio.de) ──
// Zugangsdaten stehen in kontakt.config.php (nicht im Git, liegt nur auf dem Server):
//   <?php return ['intake_url' => 'https://app.rootelio.de/api/anfrage', 'intake_token' => '…'];
$cfgFile = __DIR__ . '/kontakt.config.php';
$cfg = is_file($cfgFile) ? (require $cfgFile) : [];
if (!empty($cfg['intake_url']) && !empty($cfg['intake_token']) && function_exists('curl_init')) {
  $ch = curl_init((string)$cfg['intake_url']);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($d, JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Intake-Token: ' . $cfg['intake_token']],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 4,
    CURLOPT_TIMEOUT => 8,
  ]);
  $res = curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $json = is_string($res) ? json_decode($res, true) : null;
  if ($code === 200 && !empty($json['ok'])) {
    respond(200, ['ok' => true], '/kontakt/danke'); // Werkbank benachrichtigt selbst
  }
  error_log('[kontakt] Werkbank nicht erreichbar (HTTP ' . $code . ') – Versand per Mail');
}

// ── Weg 2 (Fallback): per Mail ──────────────────────────────
$enc = fn(string $s): string => mb_encode_mimeheader($s, 'UTF-8', 'Q');
// Anzeigename immer als quoted-string, damit Sonderzeichen wie : , @ nichts auslösen
$displayName = fn(string $s): string => preg_match('/[^\x20-\x7E]/', $s) ? $enc($s) : '"' . addcslashes($s, '"\\') . '"';
$subject = 'Neue Anfrage: ' . $d['name'] . ($d['company'] !== '' ? ' (' . $d['company'] . ')' : '');
$body = implode("\n", [
  'Name: ' . $d['name'],
  'Unternehmen: ' . ($d['company'] ?: '–'),
  'E-Mail: ' . $d['email'],
  'Telefon: ' . ($d['phone'] ?: '–'),
  'Thema: ' . ($d['topic'] ?: '–'),
  '',
  $d['message'],
  '',
  '—',
  'Gesendet über das Kontaktformular auf rootelio.de am ' . date('d.m.Y \u\m H:i'),
]);
// E-Mail ist durch filter_var geprüft und enthält keine Zeilenumbrüche; Name ist einzeilig.
$headers = [
  'From' => $displayName('ROOTELIO Website') . ' <' . CONTACT_FROM . '>',
  'Reply-To' => $displayName($d['name']) . ' <' . $d['email'] . '>',
  'MIME-Version' => '1.0',
  'Content-Type' => 'text/plain; charset=UTF-8',
  'Content-Transfer-Encoding' => '8bit',
  'X-Mailer' => 'rootelio.de',
];

$sent = @mail(CONTACT_TO, $enc($subject), $body, $headers, '-f' . CONTACT_FROM);
if (!$sent) {
  error_log('[kontakt] mail() fehlgeschlagen');
  respond(502, ['ok' => false, 'error' => 'send_failed'], '/kontakt?status=fehler');
}

respond(200, ['ok' => true], '/kontakt/danke');

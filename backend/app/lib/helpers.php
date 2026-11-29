<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    return rtrim((string)config('base_url'), '/') . url($path);
}

function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return url($path) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function back(string $fallback = ''): never
{
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $host = parse_url((string)config('base_url'), PHP_URL_HOST);
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host) {
        $p = (string)parse_url($ref, PHP_URL_PATH);
        $q = parse_url($ref, PHP_URL_QUERY);
        redirect(ltrim($p, '/') . ($q ? '?' . $q : ''));
    }
    redirect($fallback);
}

function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function client_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash_hmac('sha256', $ip, (string)config('app_secret', 'x'));
}

function format_date(?string $date, string $format = 'd.m.Y'): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '';
}

/** „vor 5 Min.“, „gestern 14:10“, „12.03.“ */
function ago(?string $date): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    if (!$ts) return '';
    $d = time() - $ts;
    if ($d < 60) return 'gerade eben';
    if ($d < 3600) return 'vor ' . (int)floor($d / 60) . ' Min.';
    if (date('Y-m-d', $ts) === date('Y-m-d')) return 'heute ' . date('H:i', $ts);
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day'))) return 'gestern ' . date('H:i', $ts);
    if (date('Y', $ts) === date('Y')) return date('d.m.', $ts);
    return date('d.m.Y', $ts);
}

function render(string $view, array $data = [], ?string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    require APP_ROOT . '/views/' . $layout . '.php';
}

function partial(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_ROOT . '/views/' . $view . '.php';
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    render('error', ['code' => $code, 'message' => $message, 'title' => 'Fehler ' . $code], Auth::user() ? 'layout' : 'layout_bare');
    exit;
}

/** Text mit Zeilenumbrüchen, Links klickbar, kein HTML */
function text_html(?string $text): string
{
    $html = nl2br(e(trim((string)$text)));
    $html = preg_replace('#(https?://[^\s<]+)#', '<a href="$1" rel="noopener noreferrer" target="_blank">$1</a>', $html) ?? $html;
    return $html;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
    return $i ?: '?';
}

function int_or_null($v): ?int
{
    return ($v === '' || $v === null) ? null : (int)$v;
}

/** Feste Werte */
const TICKET_STATUSES = [
    'new'       => 'Neu',
    'open'      => 'In Klärung',
    'meeting'   => 'Erstgespräch geplant',
    'offer'     => 'Angebot raus',
    'won'       => 'Gewonnen',
    'lost'      => 'Abgesagt',
    'no_need'   => 'Kein Bedarf',
];
const TICKET_OPEN_STATUSES = ['new', 'open', 'meeting', 'offer'];

const TICKET_SOURCES = [
    'form'  => 'Formular',
    'mail'  => 'E-Mail',
    'phone' => 'Telefon',
    'other' => 'Sonstiges',
];

const PROJECT_PHASES = [
    'understand' => 'Verstehen',
    'think'      => 'Durchdenken',
    'build'      => 'Entwickeln',
    'care'       => 'Betreuung',
    'done'       => 'Abgeschlossen',
];

const NOTE_TYPES = [
    'meeting'     => 'Erstgespräch',
    'requirement' => 'Anforderung',
    'decision'    => 'Entscheidung',
    'general'     => 'Notiz',
];

const MEETING_TEMPLATE = "## Betrieb\nWas macht der Betrieb? Wie viele Leute? Wer entscheidet?\n\n"
    . "## Alltag\nWie kommen Anfragen/Aufträge rein? Wie läuft es danach weiter?\n\n"
    . "## Wo es hakt\nWas kostet Zeit? Wo entstehen Fehler oder doppelte Arbeit?\n\n"
    . "## Was gut läuft\nWas soll auf keinen Fall verloren gehen?\n\n"
    . "## Ziel\nWas soll in einem Jahr anders sein?\n\n"
    . "## Rahmen\nBudget-Vorstellung, Zeitrahmen, vorhandene Systeme/Zugänge\n\n"
    . "## Mini-Demo?\nJa/Nein – und wenn ja: was genau?\n";

function status_badge(string $s): string
{
    return '<span class="badge b-' . e($s) . '">' . e(TICKET_STATUSES[$s] ?? $s) . '</span>';
}

function phase_badge(string $p): string
{
    return '<span class="badge ph">' . e(PROJECT_PHASES[$p] ?? $p) . '</span>';
}

function account_badge(string $k): string
{
    return '<span class="badge b-acc">' . e(MailAccounts::label($k)) . '</span>';
}

/** Notiztext mit „## Überschrift“-Zeilen als HTML (ohne rohes HTML) */
function note_html(?string $text): string
{
    $out = '';
    $para = [];
    $flush = function () use (&$para, &$out) {
        $b = trim(implode("\n", $para));
        $para = [];
        if ($b !== '') $out .= '<p>' . text_html($b) . '</p>';
    };
    foreach (preg_split('/\R/', (string)$text) ?: [] as $line) {
        if (preg_match('/^\s*#{2,3}\s+(.+)$/', $line, $m)) { $flush(); $out .= '<h4>' . e(trim($m[1])) . '</h4>'; }
        elseif (trim($line) === '') $flush();
        else $para[] = $line;
    }
    $flush();
    return $out;
}

function nav_link(string $href, string $label, ?int $count = null): string
{
    $path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $active = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/'));
    return '<li><a href="' . e($href) . '"' . ($active ? ' aria-current="page"' : '') . '><span>' . e($label) . '</span>'
        . ($count ? '<span class="count">' . $count . '</span>' : '') . '</a></li>';
}

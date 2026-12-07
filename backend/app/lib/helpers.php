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

/** Einheitliche Liniensymbole (18 px, 1,6 px Strich) für die Seitenleiste */
function icon(string $name): string
{
    $p = [
        'home'     => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>',
        'tray'     => '<path d="M4 13h4l1.5 3h5L16 13h4"/><path d="M5.5 5h13L21 13v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-6z"/>',
        'folder'   => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2.5h8a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'person'   => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'envelope' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>',
        'photo'    => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m21 16-5-5-8 8"/>',
        'team'     => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3 19.5a6 6 0 0 1 12 0"/><path d="M16 5.6a3.2 3.2 0 0 1 0 6.2M17.5 14a6 6 0 0 1 3.5 5.5"/>',
        'mailbox'  => '<path d="M4 9a4 4 0 0 1 8 0v11H4z"/><path d="M8 5h8a4 4 0 0 1 4 4v11h-8"/><path d="M15 9h2"/>',
        'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>',
        'archive'  => '<rect x="3" y="4" width="18" height="5" rx="1.5"/><path d="M5 9v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9M10 13h4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'arrow'    => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4 18v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1"/>',
        'doc'      => '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'tag'      => '<path d="M3 12V5a2 2 0 0 1 2-2h7l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
        'receipt'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'timer'    => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M10 2.5h4"/>',
        'building' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4M3 21h18"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'chat'     => '<path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z"/><path d="M8 10h8M8 13h5"/>',
        'target'   => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="0.8"/>',
        'pulse'    => '<path d="M3 12h4l2.5-6 4 12 2.5-6H21"/>',
        'sidebar'  => '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><path d="M9 4.5v15"/>',
    ][$name] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function nav_item(string $href, string $label, string $icon, ?int $count = null, string $countLabel = 'ungelesen'): string
{
    $path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $active = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/'));
    if ($href === '/website' && str_starts_with($path, '/website/medien')) $active = false;
    return '<li><a href="' . e($href) . '"' . ($active ? ' aria-current="page"' : '') . '>' . icon($icon) . '<span>' . e($label) . '</span>'
        . ($count ? '<span class="count" aria-label="' . $count . ' ' . e($countLabel) . '">' . $count . '</span>' : '') . '</a></li>';
}

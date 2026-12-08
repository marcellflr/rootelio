<?php
/**
 * Demo-Schnittstelle: teilt Anfragen zwischen Kundenseite (Handy) und Büro-Ansicht.
 * Speichert Text und höchstens 3 verkleinerte Fotos pro Anfrage in data/anfragen.json,
 * höchstens 40 Einträge, eigene Einträge verschwinden nach 48 Stunden. Nur für Vorführungen.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

const FILE = __DIR__ . '/data/anfragen.json';
const TYPES = ['feier', 'firma', 'openair', 'miete', 'install', 'reparatur'];
const STATUS = ['neu', 'kontakt', 'angebot', 'gebucht', 'erledigt'];

function out(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

function inDays(int $n, bool $sat = false): string
{
    $ts = strtotime("+$n days");
    if ($sat) $ts = strtotime('saturday', $ts);
    return date('Y-m-d', $ts);
}

function seed(): array
{
    $t = time();
    $hochzeit = inDays(40, true);
    return [
        ['id' => 'A-1046', 'demo' => true, 'type' => 'feier', 'status' => 'neu', 'created' => $t - 2400, 'name' => 'Lena Becker', 'phone' => '0171 5550 318', 'email' => '',
            'ort' => '35716 Dietzhölztal', 'datum' => $hochzeit, 'besichtigung' => true, 'rueckruf' => 'abends',
            'details' => ['Anlass' => 'Hochzeit', 'Gäste' => '120', 'Location' => 'drinnen', 'Technik' => 'Beschallung, Partylicht, Mikrofon für Reden', 'Service' => 'Lieferung & Aufbau', 'Budget' => '500 – 1.500 €'],
            'fotos' => [], 'note' => 'Trauung draußen im Garten, Feier danach im Saal vom Dorfgemeinschaftshaus – geht beides?'],
        ['id' => 'A-1045', 'demo' => true, 'type' => 'firma', 'status' => 'neu', 'created' => $t - 3 * 3600, 'name' => 'Daniel Krämer', 'phone' => '0160 5550 442', 'email' => 'd.kraemer@example.com',
            'ort' => '35745 Herborn', 'datum' => inDays(9), 'besichtigung' => false, 'rueckruf' => 'vormittags',
            'details' => ['Art' => 'Präsentation / Hausmesse', 'Teilnehmer' => '60', 'Technik' => 'Funkmikrofone, Beamer & Leinwand, Beschallung', 'Betreuung' => 'mit Techniker vor Ort'],
            'fotos' => [], 'note' => 'Zwei Vorträge à 30 Minuten, danach Get-together mit Hintergrundmusik.'],
        ['id' => 'A-1044', 'demo' => true, 'type' => 'openair', 'status' => 'angebot', 'created' => $t - 2 * 86400, 'name' => 'Markus Hof (Sportverein)', 'phone' => '0151 5550 977', 'email' => '',
            'ort' => '35685 Dillenburg', 'datum' => inDays(75, true), 'besichtigung' => true, 'rueckruf' => 'egal',
            'details' => ['Art' => 'Vereinsfest', 'Besucher' => '800', 'Bühne' => 'ja, mit Dach', 'Technik' => 'große Beschallung, Bühnenlicht, Band-Technik', 'Betreuung' => 'mit Techniker vor Ort'],
            'fotos' => [], 'note' => 'Samstagabend zwei Bands, Sonntag Frühschoppen. Angebot ist raus.'],
        ['id' => 'A-1043', 'demo' => true, 'type' => 'miete', 'status' => 'gebucht', 'created' => $t - 86400, 'name' => 'Jonas Wirth (DJ)', 'phone' => '0176 5550 120', 'email' => '',
            'ort' => '', 'datum' => inDays(4), 'besichtigung' => false, 'rueckruf' => 'egal',
            'details' => ['Merkliste' => 'Aktiv-Lautsprecher (Paar), Funkmikrofon, LED-Scheinwerfer (Set)', 'Mietdauer' => 'Wochenende', 'Übergabe' => 'selbst abholen'],
            'fotos' => [], 'note' => ''],
        ['id' => 'A-1042', 'demo' => true, 'type' => 'reparatur', 'status' => 'neu', 'created' => $t - 26 * 3600, 'name' => 'Petra Sommer', 'phone' => '', 'email' => 'petra.sommer@example.com',
            'ort' => '35708 Haiger', 'datum' => '', 'besichtigung' => false, 'rueckruf' => 'egal',
            'details' => ['Gerät' => 'Endstufe / Verstärker', 'Fehler' => 'Brummt auf dem linken Kanal, sobald das Gerät warm wird.'],
            'fotos' => [], 'note' => ''],
        ['id' => 'A-1041', 'demo' => true, 'type' => 'feier', 'status' => 'gebucht', 'created' => $t - 6 * 86400, 'name' => 'Familie Roth', 'phone' => '02771 5550 144', 'email' => '',
            'ort' => '35683 Dillenburg', 'datum' => $hochzeit, 'besichtigung' => false, 'rueckruf' => 'egal',
            'details' => ['Anlass' => 'Geburtstag', 'Gäste' => '50', 'Location' => 'drinnen', 'Technik' => 'Beschallung, Partylicht', 'Service' => 'selbst abholen'],
            'fotos' => [], 'note' => '60. Geburtstag im Vereinsheim.'],
    ];
}

function load(): array
{
    $d = is_file(FILE) ? json_decode((string)file_get_contents(FILE), true) : null;
    if (!is_array($d) || !$d) return seed();
    return array_values(array_filter($d, fn($x) => !empty($x['demo']) || ($x['created'] ?? 0) > time() - 172800));
}

function save(array $d): void
{
    if (!is_dir(dirname(FILE))) @mkdir(dirname(FILE), 0755, true);
    file_put_contents(FILE, json_encode(array_slice($d, 0, 40), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function clean($v, int $max): string
{
    $v = is_scalar($v) ? (string)$v : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
}

/** Nur kleine JPEG-/WebP-Bilder als data:-URL, die wirklich Bilder sind */
function photo($v): ?string
{
    if (!is_string($v) || strlen($v) > 400000 || !preg_match('#^data:image/(jpeg|webp);base64,([A-Za-z0-9+/=]+)$#', $v, $m)) return null;
    $bin = base64_decode($m[2], true);
    if ($bin === false || !@getimagesizefromstring($bin)) return null;
    return $v;
}

/** Liste ohne Bilddaten: Fotos werden über api.php?foto=ID-n einzeln (und gecacht) geladen */
function light(array $items): array
{
    return array_map(function ($x) {
        $x['fotos'] = array_map(fn($f, $i) => str_starts_with((string)$f, 'data:') ? 'api.php?foto=' . rawurlencode($x['id'] . '-' . $i) : $f, $x['fotos'] ?? [], array_keys($x['fotos'] ?? []));
        return $x;
    }, $items);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET' && isset($_GET['foto'])) {
    if (!preg_match('/^(A-\d+)-(\d)$/', (string)$_GET['foto'], $m)) out(['ok' => false], 404);
    foreach (load() as $x) {
        if ($x['id'] === $m[1] && isset($x['fotos'][(int)$m[2]]) && preg_match('#^data:(image/(?:jpeg|webp));base64,(.+)$#', (string)$x['fotos'][(int)$m[2]], $d)) {
            header_remove('Cache-Control');
            header('Content-Type: ' . $d[1]);
            header('Cache-Control: private, max-age=86400');
            echo base64_decode($d[2]);
            exit;
        }
    }
    out(['ok' => false], 404);
}
if ($method === 'GET') out(['ok' => true, 'items' => light(load())]);
if ($method !== 'POST') out(['ok' => false], 405);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1500000) out(['ok' => false, 'error' => 'zu_gross'], 413);

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) out(['ok' => false, 'error' => 'bad_request'], 400);
$items = load();

switch ($in['action'] ?? '') {
    case 'create':
        $d = (array)($in['item'] ?? []);
        if (!in_array($d['type'] ?? '', TYPES, true) || clean($d['name'] ?? '', 120) === '') out(['ok' => false, 'error' => 'invalid'], 422);
        $datum = clean($d['datum'] ?? '', 10);
        if ($datum !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum) || !checkdate((int)substr($datum, 5, 2), (int)substr($datum, 8, 2), (int)substr($datum, 0, 4)))) $datum = '';
        if (count(array_filter($items, fn($x) => empty($x['demo']) && ($x['created'] ?? 0) > time() - 3600)) >= 15) out(['ok' => false, 'error' => 'limit'], 429);
        $max = 1046;
        foreach ($items as $x) $max = max($max, (int)substr((string)$x['id'], 2));
        $details = [];
        foreach (array_slice((array)($d['details'] ?? []), 0, 12, true) as $k => $v) $details[clean($k, 40)] = clean($v, 300);
        $fotos = array_values(array_filter(array_map('photo', array_slice((array)($d['fotos'] ?? []), 0, 3))));
        $item = ['id' => 'A-' . ($max + 1), 'demo' => false, 'type' => $d['type'], 'status' => 'neu', 'created' => time(),
            'name' => clean($d['name'], 120), 'phone' => clean($d['phone'] ?? '', 40), 'email' => clean($d['email'] ?? '', 160),
            'ort' => clean($d['ort'] ?? '', 120), 'datum' => $datum, 'besichtigung' => !empty($d['besichtigung']),
            'rueckruf' => clean($d['rueckruf'] ?? '', 40), 'details' => $details, 'fotos' => $fotos, 'note' => clean($d['note'] ?? '', 1500)];
        array_unshift($items, $item);
        save($items);
        $short = $item; $short['fotos'] = count($fotos);
        out(['ok' => true, 'item' => $short]);
    case 'status':
        foreach ($items as &$x) if ($x['id'] === ($in['id'] ?? '') && in_array($in['status'] ?? '', STATUS, true)) { $x['status'] = $in['status']; $x['reply'] = clean($in['reply'] ?? ($x['reply'] ?? ''), 800); }
        unset($x);
        save($items);
        out(['ok' => true]);
    case 'reset':
        save(seed());
        out(['ok' => true]);
}
out(['ok' => false, 'error' => 'unknown_action'], 400);

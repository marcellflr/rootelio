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
const TYPES = ['fassade', 'dach', 'verleih', 'sonstiges'];
const STATUS = ['neu', 'besichtigung', 'angebot', 'erledigt'];

function out(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

function seed(): array
{
    $t = time();
    return [
        ['id' => 'A-2031', 'demo' => true, 'type' => 'fassade', 'status' => 'neu', 'created' => $t - 1800, 'name' => 'Jana Weber', 'phone' => '0171 5550 231', 'email' => '',
            'ort' => '35578 Wetzlar', 'wann' => 'in den nächsten Wochen', 'besichtigung' => true, 'rueckruf' => 'nachmittags',
            'details' => ['Wofür' => 'Anstrich / Putz', 'Gebäude' => 'Einfamilienhaus', 'Seiten' => 'rundum', 'Länge' => '38 m', 'Höhe' => '6–9 m', 'Aufstellfläche' => 'Pflaster / Asphalt', 'Standzeit' => '2–4 Wochen'],
            'fotos' => [], 'note' => 'Der Maler fängt Mitte des Monats an.'],
        ['id' => 'A-2030', 'demo' => true, 'type' => 'dach', 'status' => 'neu', 'created' => $t - 7200, 'name' => 'Familie Roth', 'phone' => '02773 55 01 44', 'email' => 'roth@example.com',
            'ort' => '35708 Haiger', 'wann' => 'so schnell wie möglich', 'besichtigung' => true, 'rueckruf' => 'egal',
            'details' => ['Wofür' => 'Dach neu eindecken', 'Länge' => '12 m', 'Höhe' => '6–9 m', 'Seiten' => '2 Seiten', 'Aufstellfläche' => 'öffentlicher Gehweg', 'Standzeit' => '1–2 Monate'],
            'fotos' => [], 'note' => 'Dachdecker ist beauftragt, Start nach Absprache.'],
        ['id' => 'A-2029', 'demo' => true, 'type' => 'verleih', 'status' => 'neu', 'created' => $t - 86400, 'name' => 'Thomas Klein', 'phone' => '0160 5550 870', 'email' => '',
            'ort' => '35683 Dillenburg', 'wann' => 'flexibel', 'besichtigung' => false, 'rueckruf' => 'vormittags',
            'details' => ['Was' => 'Rollgerüst', 'Arbeitshöhe' => '4–6 m', 'Mietdauer' => '1 Woche', 'Übergabe' => 'Abholung in Haiger', 'Wofür' => 'Decke im Treppenhaus streichen'],
            'fotos' => [], 'note' => ''],
        ['id' => 'A-2028', 'demo' => true, 'type' => 'fassade', 'status' => 'angebot', 'created' => $t - 2 * 86400, 'name' => 'Sabine Hof (Hausverwaltung)', 'phone' => '06441 5550 12', 'email' => 'sabine.hof@example.com',
            'ort' => '35576 Wetzlar', 'wann' => 'in den nächsten Wochen', 'besichtigung' => true, 'rueckruf' => 'egal',
            'details' => ['Wofür' => 'Dämmung', 'Gebäude' => 'Mehrfamilienhaus', 'Seiten' => '3 Seiten', 'Länge' => '54 m', 'Höhe' => '9–12 m', 'Aufstellfläche' => 'Rasen / Beet', 'Standzeit' => 'länger'],
            'fotos' => [], 'note' => 'Aufmaß war am Dienstag, Angebot ist raus.'],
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
        if (count(array_filter($items, fn($x) => empty($x['demo']) && ($x['created'] ?? 0) > time() - 3600)) >= 15) out(['ok' => false, 'error' => 'limit'], 429);
        $max = 2031;
        foreach ($items as $x) $max = max($max, (int)substr((string)$x['id'], 2));
        $details = [];
        foreach (array_slice((array)($d['details'] ?? []), 0, 10, true) as $k => $v) $details[clean($k, 40)] = clean($v, 300);
        $fotos = array_values(array_filter(array_map('photo', array_slice((array)($d['fotos'] ?? []), 0, 3))));
        $item = ['id' => 'A-' . ($max + 1), 'demo' => false, 'type' => $d['type'], 'status' => 'neu', 'created' => time(),
            'name' => clean($d['name'], 120), 'phone' => clean($d['phone'] ?? '', 40), 'email' => clean($d['email'] ?? '', 160),
            'ort' => clean($d['ort'] ?? '', 120), 'wann' => clean($d['wann'] ?? '', 60), 'besichtigung' => !empty($d['besichtigung']),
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

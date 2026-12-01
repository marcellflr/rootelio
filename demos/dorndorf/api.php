<?php
/**
 * Demo-Schnittstelle: teilt Anliegen zwischen Kundenseite (Handy) und Büro-Ansicht.
 * Speichert nur Text in data/anliegen.json (keine Dateien), höchstens 60 Einträge,
 * eigene Einträge verschwinden nach 48 Stunden. Nur für Vorführungen mit Beispieldaten.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

const FILE = __DIR__ . '/data/anliegen.json';
const TYPES = ['termin', 'feuerstaette', 'nachweis', 'energie'];
const STATUS = ['neu', 'arbeit', 'erledigt'];

function out(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

function seed(): array
{
    $t = time();
    $day = fn(int $d, string $h) => date('Y-m-d', strtotime("+$d days")) . ' ' . $h;
    return [
        ['id' => 'A-1041', 'demo' => true, 'type' => 'termin', 'status' => 'neu', 'created' => $t - 1500, 'name' => 'Erika Becker', 'phone' => '02774 51 23 40', 'email' => '',
            'address' => 'Hauptstraße 41, 35713 Eschenburg-Eibelshausen', 'termin' => ['code' => '2611-0418', 'was' => 'Feuerstättenschau', 'wann' => $day(3, '08:00–12:00')],
            'wunsch' => ['art' => 'verschieben', 'tage' => [date('Y-m-d', strtotime('+8 days')), date('Y-m-d', strtotime('+9 days'))], 'zeit' => 'nachmittags'], 'note' => 'Bin vormittags arbeiten.'],
        ['id' => 'A-1040', 'demo' => true, 'type' => 'termin', 'status' => 'neu', 'created' => $t - 5400, 'name' => 'Klaus Weber', 'phone' => '0170 5550 112', 'email' => '',
            'address' => 'Schulstraße 9, 35713 Eschenburg-Wissenbach', 'termin' => ['code' => '2611-0402', 'was' => 'Kehren und Messen', 'wann' => $day(2, '12:00–16:00')],
            'wunsch' => ['art' => 'zugang', 'tage' => [], 'zeit' => ''], 'note' => 'Schlüssel liegt bei Familie Roth, Hausnummer 5. Heizraum ist offen.'],
        ['id' => 'A-1039', 'demo' => true, 'type' => 'feuerstaette', 'status' => 'arbeit', 'created' => $t - 86400, 'name' => 'Sandra Hof', 'phone' => '02774 7 01 23', 'email' => 'sandra.hof@example.com',
            'address' => 'Wiesenweg 8, 35713 Eschenburg-Hirzenhain', 'details' => ['art' => 'Kaminofen', 'datum' => date('Y-m-d', strtotime('-3 days')), 'dateien' => ['typenschild.jpg', 'aufstellung.jpg']], 'note' => 'Ofen wurde vom Fachbetrieb aufgestellt, Abnahme gewünscht.'],
        ['id' => 'A-1038', 'demo' => true, 'type' => 'energie', 'status' => 'neu', 'created' => $t - 2 * 86400, 'name' => 'Familie Schneider', 'phone' => '0151 5550 774', 'email' => 'schneider@example.com',
            'address' => 'Bergstraße 21, 35713 Eschenburg-Simmersbach', 'details' => ['themen' => ['Hydraulischer Abgleich', 'Förderung KfW/BAFA'], 'gebaeude' => 'Einfamilienhaus, Baujahr 1978'], 'note' => 'Wir wollen nächstes Jahr die Fenster und das Dach machen.'],
        ['id' => 'A-1037', 'demo' => true, 'type' => 'nachweis', 'status' => 'erledigt', 'created' => $t - 4 * 86400, 'name' => 'Thomas Lang', 'phone' => '', 'email' => 'thomas.lang@example.com',
            'address' => 'Lindenstraße 2, 35713 Eschenburg-Roth', 'details' => ['art' => 'Kehr- und Messbescheinigung', 'dateien' => ['formblatt-2026.pdf']], 'note' => ''],
    ];
}

function load(): array
{
    $d = is_file(FILE) ? json_decode((string)file_get_contents(FILE), true) : null;
    if (!is_array($d) || !$d) return seed();
    // eigene Einträge nach 48 Stunden entfernen, Beispieldaten bleiben
    return array_values(array_filter($d, fn($x) => !empty($x['demo']) || ($x['created'] ?? 0) > time() - 172800));
}

function save(array $d): void
{
    if (!is_dir(dirname(FILE))) @mkdir(dirname(FILE), 0755, true);
    file_put_contents(FILE, json_encode(array_slice($d, 0, 60), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function clean($v, int $max): string
{
    $v = is_scalar($v) ? (string)$v : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
}

function cleanTree($v, int $depth = 0)
{
    if ($depth > 3) return null;
    if (is_array($v)) {
        $out = [];
        foreach (array_slice($v, 0, 12, true) as $k => $x) $out[is_int($k) ? $k : clean($k, 30)] = cleanTree($x, $depth + 1);
        return $out;
    }
    return is_bool($v) ? $v : clean($v, 600);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') out(['ok' => true, 'items' => load()]);
if ($method !== 'POST') out(['ok' => false], 405);

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) out(['ok' => false, 'error' => 'bad_request'], 400);
$items = load();

switch ($in['action'] ?? '') {
    case 'create':
        $d = (array)($in['item'] ?? []);
        if (!in_array($d['type'] ?? '', TYPES, true) || clean($d['name'] ?? '', 120) === '') out(['ok' => false, 'error' => 'invalid'], 422);
        // einfache Bremse gegen Spam: höchstens 20 neue Einträge pro Stunde
        if (count(array_filter($items, fn($x) => empty($x['demo']) && ($x['created'] ?? 0) > time() - 3600)) >= 20) out(['ok' => false, 'error' => 'limit'], 429);
        $max = 1041;
        foreach ($items as $x) $max = max($max, (int)substr((string)$x['id'], 2));
        $item = ['id' => 'A-' . ($max + 1), 'demo' => false, 'type' => $d['type'], 'status' => 'neu', 'created' => time(),
            'name' => clean($d['name'], 120), 'phone' => clean($d['phone'] ?? '', 40), 'email' => clean($d['email'] ?? '', 160),
            'address' => clean($d['address'] ?? '', 200), 'note' => clean($d['note'] ?? '', 1500)];
        foreach (['termin', 'wunsch', 'details'] as $k) if (isset($d[$k])) $item[$k] = cleanTree($d[$k]);
        array_unshift($items, $item);
        save($items);
        out(['ok' => true, 'item' => $item]);
    case 'status':
        foreach ($items as &$x) if ($x['id'] === ($in['id'] ?? '') && in_array($in['status'] ?? '', STATUS, true)) { $x['status'] = $in['status']; $x['reply'] = clean($in['reply'] ?? ($x['reply'] ?? ''), 600); }
        unset($x);
        save($items);
        out(['ok' => true]);
    case 'reset':
        save(seed());
        out(['ok' => true]);
}
out(['ok' => false, 'error' => 'unknown_action'], 400);

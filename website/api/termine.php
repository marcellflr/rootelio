<?php
/**
 * ROOTELIO – Terminbuchung: reicht Anfragen von rootelio.de/termin an die Werkbank weiter.
 * Verbindungsdaten stehen in kontakt.config.php (schreibt die Werkbank beim Veröffentlichen).
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function fail(int $code, string $msg): never {
  http_response_code($code);
  echo json_encode(['ok' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}

$cfgFile = __DIR__ . '/kontakt.config.php';
$cfg = is_file($cfgFile) ? (array)(require $cfgFile) : [];
if (empty($cfg['intake_url']) || empty($cfg['intake_token']) || !function_exists('curl_init')) {
  fail(503, 'Die Online-Buchung ist gerade nicht erreichbar.');
}
$url = preg_replace('#/api/anfrage$#', '/api/termine', (string)$cfg['intake_url']);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) fail(405, 'Method Not Allowed');

$body = null;
if ($method === 'POST') {
  $in = json_decode((string)file_get_contents('php://input'), true);
  if (!is_array($in)) fail(400, 'Ungültige Anfrage.');
  if (!empty($in['website'])) { echo '{"ok":false,"message":"Bitte versuch es noch einmal."}'; exit; } // Spamschutz
  $allowed = ['action', 'slot', 'name', 'company', 'email', 'phone', 'form', 'address', 'message', 'token', 'reason'];
  $body = json_encode(array_intersect_key($in, array_flip($allowed)), JSON_UNESCAPED_UNICODE);
}

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 6,
  CURLOPT_HTTPHEADER => array_filter(['Content-Type: application/json', 'X-Intake-Token: ' . $cfg['intake_token'],
    'X-Client-Ip: ' . ($_SERVER['REMOTE_ADDR'] ?? '')]),
]);
if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
$res = curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($res === false || $code === 0 || $code >= 500 || $code === 403) {
  error_log("[termine] Werkbank nicht erreichbar (HTTP $code)");
  fail(503, 'Die Online-Buchung ist gerade nicht erreichbar. Schreib mir bitte über das Kontaktformular.');
}
http_response_code($code);
echo $res;

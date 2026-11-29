<?php
/**
 * Erzeugt die Website mit den Startinhalten (ohne Datenbank) – für das Installationspaket.
 *   php backend/tools/render-site.php <Zielordner> [https://rootelio.de]
 */
declare(strict_types=1);
$out = $argv[1] ?? '';
if ($out === '' || !is_dir($out)) { fwrite(STDERR, "Zielordner angeben (muss existieren, enthält die Website-Dateien).\n"); exit(1); }
$GLOBALS['config'] = ['website_url' => $argv[2] ?? 'https://rootelio.de', 'website_root' => realpath($out)];
define('APP_ROOT', dirname(__DIR__) . '/app');
define('STORAGE_ROOT', sys_get_temp_dir());
function config(string $k, $d = null) { return $GLOBALS['config'][$k] ?? $d; }
spl_autoload_register(fn($c) => is_file(APP_ROOT . "/lib/$c.php") && require APP_ROOT . "/lib/$c.php");
require APP_ROOT . '/lib/helpers.php';
// Ohne Datenbank: Startinhalte, keine Bildmaße
final class Db { public static function all(...$a) { throw new PDOException('keine DB'); } public static function one(...$a) { return null; } public static function value(...$a) { return null; } }
$content = [];
foreach (array_keys(SiteSchema::pages()) as $k) $content[$k] = SiteSchema::defaults($k);
$r = SitePublisher::publish(realpath($out), $content, $GLOBALS['config']['website_url']);
echo "✓ {$r['pages']} Seiten nach {$r['dir']}\n";

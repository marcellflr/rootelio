<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('PUBLIC_ROOT', dirname(__DIR__) . '/public');
define('STORAGE_ROOT', dirname(__DIR__) . '/storage');

$configFile = getenv('WERKBANK_CONFIG') ?: APP_ROOT . '/config.php';
// Ohne Konfiguration läuft nur der Einrichtungsassistent (/setup)
define('NEEDS_INSTALL', !is_file($configFile));
$GLOBALS['config'] = NEEDS_INSTALL ? [] : require $configFile;

if (config('env') === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

spl_autoload_register(function (string $class): void {
    $file = APP_ROOT . '/lib/' . $class . '.php';
    if (is_file($file)) require $file;
});

require APP_ROOT . '/lib/helpers.php';

if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('wb_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) return $default;
        $value = $value[$part];
    }
    return $value;
}

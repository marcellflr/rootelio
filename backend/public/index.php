<?php
declare(strict_types=1);

// Lokaler PHP-Dev-Server: vorhandene Dateien direkt ausliefern
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: " . SiteRenderer::siteUrl() . "; style-src 'self'; script-src 'self'; "
    . "frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

foreach (glob(APP_ROOT . '/controllers/*.php') as $c) require $c;
if (NEEDS_INSTALL) {
    if ($path !== '/setup') redirect('setup');
    install_wizard();
    exit;
}
if ($path !== '/setup' && !str_starts_with($path, '/api/')) Schema::upgradeIfNeeded();

$routes = [
    ['GET',  '#^/robots\.txt$#',                  'robots'],
    ['GET|POST', '#^/setup$#',                    'auth_setup'],
    ['GET|POST', '#^/login$#',                    'auth_login'],
    ['GET|POST', '#^/login/2fa$#',                'auth_2fa'],
    ['POST', '#^/logout$#',                       'auth_logout'],
    ['GET|POST', '#^/konto$#',                    'auth_account'],

    ['GET',  '#^/$#',                             'dashboard'],

    ['GET',  '#^/tickets$#',                      'tickets_index'],
    ['GET|POST', '#^/tickets/neu$#',              'tickets_new'],
    ['GET',  '#^/tickets/(\d+)$#',                'tickets_show'],
    ['POST', '#^/tickets/(\d+)$#',                'tickets_action'],
    ['GET',  '#^/dateien/(\d+)$#',                'files_download'],
    ['GET',  '#^/sonstiges$#',                    'other_index'],
    ['POST', '#^/sonstiges/(\d+)$#',              'other_promote'],

    ['GET',  '#^/projekte$#',                     'projects_index'],
    ['GET|POST', '#^/projekte/neu$#',             'projects_new'],
    ['GET',  '#^/projekte/(\d+)$#',               'projects_show'],
    ['POST', '#^/projekte/(\d+)$#',               'projects_action'],

    ['GET',  '#^/kunden$#',                       'customers_index'],
    ['GET|POST', '#^/kunden/neu$#',               'customers_new'],
    ['GET|POST', '#^/kunden/(\d+)$#',             'customers_show'],

    ['GET|POST', '#^/team$#',                     'team_index'],
    ['GET|POST', '#^/team/(neu|\d+)$#',           'team_edit'],
    ['GET|POST', '#^/einstellungen$#',            'system_settings'],
    ['GET|POST', '#^/postfaecher$#',              'system_mail'],
    ['GET|POST', '#^/backups$#',                  'system_backups'],
    ['GET',  '#^/backups/download$#',             'system_backup_download'],
    ['GET',  '#^/protokoll$#',                    'system_activity'],
    ['GET|POST', '#^/updates$#',                  'system_updates'],

    ['GET',  '#^/vertraege$#',                    'contracts_index'],
    ['POST', '#^/projekte/(\d+)/vertrag$#',      'contracts_create'],
    ['GET|POST', '#^/vertraege/(\d+)$#',         'contracts_edit'],
    ['GET',  '#^/vertraege/(\d+)/pdf$#',         'contracts_pdf'],
    ['GET|POST', '#^/vertraege/bausteine$#',      'contracts_clauses'],

    ['GET',  '#^/angebote$#',                     'offers_index'],
    ['POST', '#^/projekte/(\d+)/angebot$#',       'offers_create'],
    ['GET|POST', '#^/angebote/(\d+)$#',           'offers_edit'],
    ['GET',  '#^/angebote/(\d+)/pdf$#',           'offers_pdf'],
    ['GET|POST', '#^/angebot/([a-f0-9]{32})$#',   'offer_public'],
    ['GET|POST', '#^/inhalte/([a-f0-9]{32})$#',   'content_public'],
    ['GET',  '#^/rechnungen$#',                   'invoices_index'],
    ['GET',  '#^/rechnungen/export$#',            'invoices_export'],
    ['POST', '#^/projekte/(\d+)/rechnung$#',      'invoices_create'],
    ['POST', '#^/vertraege/(\d+)/rechnungen$#',   'invoices_from_contract'],
    ['GET|POST', '#^/rechnungen/(\d+)$#',         'invoices_edit'],
    ['GET',  '#^/rechnungen/(\d+)/pdf$#',         'invoices_pdf'],
    ['GET',  '#^/zeiten$#',                       'time_index'],
    ['POST', '#^/zeiten/uhr$#',                   'time_timer'],
    ['POST', '#^/projekte/(\d+)/zeiten$#',        'time_project'],
    ['GET|POST', '#^/finanzen/einstellungen$#',   'finance_settings'],

    ['POST', '#^/tickets/(\d+)/gespraech$#',      'meetings_from_ticket'],
    ['POST', '#^/projekte/(\d+)/gespraech$#',     'meetings_from_project'],
    ['GET|POST', '#^/gespraeche/(\d+)$#',         'meetings_edit'],
    ['GET|POST', '#^/gespraeche/leitfaden$#',     'meetings_guide'],

    ['GET',  '#^/website$#',                      'website_index'],
    ['GET|POST', '#^/website/seite/([a-z0-9-]+)$#', 'website_page'],
    ['GET',  '#^/website/vorschau$#',             'website_preview'],
    ['POST', '#^/website/veroeffentlichen$#',     'website_publish'],
    ['GET|POST', '#^/website/medien$#',           'website_media'],

    ['GET',  '#^/akquise$#',                      'leads_board'],
    ['GET|POST', '#^/akquise/neu$#',              'leads_new'],
    ['GET|POST', '#^/akquise/vorlagen$#',         'leads_templates'],
    ['GET',  '#^/akquise/(\d+)$#',                'leads_show'],
    ['POST', '#^/akquise/(\d+)$#',                'leads_action'],
    ['GET|POST', '#^/akquise/(\d+)/demo$#',       'leads_demo'],
    ['GET|POST', '#^/betreuung$#',                'care_index'],
    ['GET|POST', '#^/betreuung/bericht/(\d+)$#',  'care_report'],

    ['POST', '#^/api/anfrage$#',                  'api_intake'],
    ['GET|POST', '#^/api/termine$#',              'api_bookings'],
    ['GET',  '#^/kalender/([a-f0-9]{40})\.ics$#', 'bookings_feed'],
    ['GET|POST', '#^/termine$#',                  'bookings_index'],
    ['GET|POST', '#^/termine/einstellungen$#',    'bookings_settings'],
    ['GET',  '#^/cron/([A-Za-z0-9_-]{16,})$#',    'cron_run'],
];

$pathMatched = false;
foreach ($routes as [$m, $pattern, $handler]) {
    if (!preg_match($pattern, $path, $matches)) continue;
    $pathMatched = true;
    if (!in_array($method, explode('|', $m), true)) continue; // evtl. gleiche URL mit anderer Methode weiter unten
    array_shift($matches);
    try {
        $handler(...$matches);
    } catch (PDOException $ex) {
        error_log('[DB] ' . $ex->getMessage());
        if (config('env') === 'development') throw $ex;
        abort(500, 'Datenbankfehler. Ist das Setup unter /setup schon gelaufen?');
    }
    exit;
}
if ($pathMatched) {
    http_response_code(405);
    exit('Method Not Allowed');
}
abort(404, 'Diese Seite gibt es nicht.');

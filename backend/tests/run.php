<?php
/**
 * Tests ohne Framework: php tests/run.php
 * Nutzt eine temporäre SQLite-Datenbank und eine Test-Konfiguration.
 */
declare(strict_types=1);

$tmp = sys_get_temp_dir() . '/werkbank-test-' . getmypid();
@mkdir($tmp);
$cfgFile = "$tmp/config.php";
file_put_contents($cfgFile, '<?php return ' . var_export([
    'base_url' => 'https://app.test', 'env' => 'development',
    'db' => ['dsn' => "sqlite:$tmp/db.sqlite"],
    'mail_accounts' => [
        'info' => ['label' => 'info@', 'address' => 'info@rootelio.de', 'name' => 'ROOTELIO', 'system' => true, 'intake' => true,
            'imap' => ['host' => '', 'password' => ''], 'smtp' => []],
        'marcel' => ['label' => 'marcel@', 'address' => 'marcel@rootelio.de', 'name' => 'Marcel',
            'imap' => ['host' => '', 'password' => ''], 'smtp' => []],
    ],
    'app_secret' => 'test-secret-xyz', 'intake_token' => str_repeat('t', 40), 'cron_token' => str_repeat('c', 20),
], true) . ';');
putenv("WERKBANK_CONFIG=$cfgFile");
putenv("WERKBANK_MAIL_CAPTURE=$tmp/mail.txt");
require __DIR__ . '/../app/bootstrap.php';
$_SESSION = [];

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "  ✓ " : "  ✗ ") . $name . "\n";
}

Schema::migrate();

echo "TOTP\n";
// RFC 6238 Testvektor (SHA1, Schlüssel "12345678901234567890", T=59 → 94287082 → letzte 6: 287082)
$rfcSecret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
check('RFC-Testvektor', Totp::code($rfcSecret, intdiv(59, 30)) === '287082');
$s = Totp::newSecret();
check('Schlüssel hat 32 Zeichen', strlen($s) === 32);
$now = time();
$code = Totp::code($s, intdiv($now, 30));
check('aktueller Code gilt', Totp::verify($s, $code, 0, $now) !== null);
check('Code mit Leerzeichen gilt', Totp::verify($s, substr($code, 0, 3) . ' ' . substr($code, 3), 0, $now) !== null);
check('falscher Code gilt nicht', Totp::verify($s, $code === '000000' ? '111111' : '000000', 0, $now) === null);
check('Code nicht zweimal verwendbar', Totp::verify($s, $code, intdiv($now, 30), $now) === null);
check('Verschlüsselung hin und zurück', Totp::open(Totp::seal($s)) === $s);
check('Verschlüsselt ≠ Klartext', !str_contains(Totp::seal($s), $s));

echo "Rechte\n";
$owner = ['id' => Auth::createUser('Marcel', 'marcel@test.de', 'x', 'owner', []), 'role' => 'owner', 'mailboxes' => ''];
$staffId = Auth::createUser('Mia', 'mia@test.de', 'x', 'staff', ['info']);
$staff = Db::one('SELECT * FROM users WHERE id = ?', [$staffId]);
$supId = Auth::createUser('Kollege', 'kollege@test.de', 'x', 'support', []);
$sup = Db::one('SELECT * FROM users WHERE id = ?', [$supId]);
$tInfo = Tickets::create(['account' => 'info', 'source' => 'mail', 'subject' => 'Website', 'name' => 'Anna', 'email' => 'anna@kunde.de']);
$tMarcel = Tickets::create(['account' => 'marcel', 'source' => 'mail', 'subject' => 'Privat', 'name' => 'Bob', 'email' => 'bob@kunde.de']);
check('Inhaber sieht marcel@-Ticket', Perm::canSeeTicket($owner, $tMarcel));
check('Mitarbeiter (info@) sieht info@-Ticket', Perm::canSeeTicket($staff, $tInfo));
check('Mitarbeiter (info@) sieht marcel@-Ticket NICHT', !Perm::canSeeTicket($staff, $tMarcel));
check('Unterstützung sieht unzugewiesenes Ticket NICHT', !Perm::canSeeTicket($sup, $tInfo));
Db::update('tickets', ['assignee_id' => $supId], (int)$tInfo['id']);
$tInfo = Db::one('SELECT * FROM tickets WHERE id = ?', [$tInfo['id']]);
check('Unterstützung sieht zugewiesenes Ticket', Perm::canSeeTicket($sup, $tInfo));
check('Unterstützung darf nicht ins Team', !Perm::can($sup, 'team.manage'));
check('Mitarbeiter darf nicht ins Team', !Perm::can($staff, 'team.manage'));
check('Mitarbeiter darf Kunden sehen', Perm::can($staff, 'customers.view'));
check('Unterstützung darf keine Kunden sehen', !Perm::can($sup, 'customers.view'));
check('Unterstützung ohne Postfach kann nicht senden', Perm::sendableAccounts($sup) === []);
check('Mitarbeiter sendet nur aus info@', Perm::sendableAccounts($staff) === ['info']);
[$sql, $params] = Perm::ticketScope($sup);
$visible = Db::all("SELECT t.id FROM tickets t WHERE $sql", $params);
check('SQL-Scope Unterstützung = nur zugewiesenes', count($visible) === 1 && (int)$visible[0]['id'] === (int)$tInfo['id']);
$pid = Projects::create(['title' => 'Testprojekt'], $owner);
$p = Db::one('SELECT * FROM projects WHERE id = ?', [$pid]);
check('Unterstützung sieht fremdes Projekt NICHT', !Perm::canSeeProject($sup, $p));
Db::insert('project_members', ['project_id' => $pid, 'user_id' => $supId]);
check('Unterstützung sieht Projekt als Mitglied', Perm::canSeeProject($sup, $p));
check('Projekt hat Erstgespräch-Vorlage', (bool)Db::value("SELECT COUNT(*) FROM project_notes WHERE project_id = ? AND type = 'meeting'", [$pid]));

echo "Mail-Sortierung\n";
$mid = Tickets::addMessage((int)$tInfo['id'], ['account' => 'info', 'direction' => 'out', 'subject' => 'Re', 'body' => 'x', 'message_id' => '<abc@rootelio.de>']);
$base = ['subject' => 'Hallo', 'from_email' => 'neu@kunde.de', 'in_reply_to' => '', 'references' => '', 'headers' => []];
check('Unbekannter Absender → neues Ticket', MailSort::decide($base, 'info')['action'] === 'ticket');
$d = MailSort::decide(['subject' => 'Re: Website [' . $tInfo['ref'] . ']'] + $base, 'info');
check('Referenz im Betreff → anhängen', $d['action'] === 'attach' && (int)$d['ticket']['id'] === (int)$tInfo['id']);
$d = MailSort::decide(['in_reply_to' => '<abc@rootelio.de>'] + $base, 'marcel');
check('In-Reply-To → richtiges Ticket (auch anderes Postfach)', $d['action'] === 'attach' && (int)$d['ticket']['id'] === (int)$tInfo['id']);
$d = MailSort::decide(['from_email' => 'anna@kunde.de'] + $base, 'info');
check('Absender mit offenem Ticket → anhängen', $d['action'] === 'attach' && $d['reason'] === 'sender');
check('Absender mit offenem Ticket in ANDEREM Postfach → neues Ticket', MailSort::decide(['from_email' => 'anna@kunde.de'] + $base, 'marcel')['action'] === 'ticket');
check('Newsletter → Sonstiges', MailSort::decide(['headers' => ['List-Unsubscribe' => '<mailto:x>']] + $base, 'info')['action'] === 'other');
check('Auto-Submitted → Sonstiges', MailSort::decide(['headers' => ['Auto-Submitted' => 'auto-replied']] + $base, 'info')['action'] === 'other');
check('Auto-Submitted: no → Ticket', MailSort::decide(['headers' => ['Auto-Submitted' => 'no']] + $base, 'info')['action'] === 'ticket');
check('noreply → Sonstiges', MailSort::decide(['from_email' => 'noreply@shop.de'] + $base, 'info')['action'] === 'other');
check('Mail von eigener Adresse → Sonstiges (intern)', MailSort::decide(['from_email' => 'marcel@rootelio.de'] + $base, 'info')['reason'] === 'intern');
check('Newsletter mit Ticket-Referenz → trotzdem anhängen', MailSort::decide(['subject' => '[' . $tInfo['ref'] . ']', 'headers' => ['List-Id' => 'x']] + $base, 'info')['action'] === 'attach');

echo "Tickets\n";
$t2 = Tickets::create(['account' => 'info', 'source' => 'form', 'subject' => 'X']);
check('Nummern fortlaufend', (int)substr($t2['ref'], -4) === (int)substr($tMarcel['ref'], -4) + 1);
check('Nummernformat RT-JJ-0000', (bool)preg_match('/^RT-\d{2}-\d{4}$/', $t2['ref']));
Db::update('tickets', ['status' => 'lost'], (int)$t2['id']);
Tickets::addMessage((int)$t2['id'], ['direction' => 'in', 'body' => 'Doch noch Interesse']);
check('Antwort öffnet abgesagtes Ticket wieder', Db::value('SELECT status FROM tickets WHERE id = ?', [$t2['id']]) === 'open');
check('Textbaustein-Platzhalter', Tickets::fillSnippet('Hallo {vorname}, {ich}', ['name' => 'Anna Beispiel', 'company' => '', 'ref' => 'RT'], ['name' => 'Marcel']) === 'Hallo Anna, Marcel');
check('Textbaustein ohne Namen', str_starts_with(Tickets::fillSnippet('Hallo {vorname}', ['name' => '', 'company' => '', 'ref' => ''], ['name' => 'M']), 'Hallo zusammen'));
$th = Tickets::threadHeaders((int)$tInfo['id']);
check('Threading-Header gesetzt', ($th['in_reply_to'] ?? '') === '<abc@rootelio.de>');

echo "Ticket → Projekt\n";
Tickets::event((int)$tInfo['id'], 'note', 'Will Online-Buchung', (int)$owner['id']);
$pid2 = Projects::fromTicket(Db::one('SELECT * FROM tickets WHERE id = ?', [$tInfo['id']]), $owner);
$t = Db::one('SELECT * FROM tickets WHERE id = ?', [$tInfo['id']]);
check('Ticket mit Projekt verknüpft', (int)$t['project_id'] === $pid2);
check('Kundenakte angelegt', (int)$t['customer_id'] > 0 && Db::value('SELECT email FROM customers WHERE id = ?', [$t['customer_id']]) === 'anna@kunde.de');
check('Notizen ins Projekt übernommen', str_contains((string)Db::value("SELECT body FROM project_notes WHERE project_id = ? AND title = 'Notizen aus der Anfrage'", [$pid2]), 'Online-Buchung'));
$t3 = Tickets::create(['account' => 'info', 'source' => 'mail', 'subject' => 'Nachtrag', 'email' => 'anna@kunde.de']);
check('Neues Ticket desselben Kunden automatisch zugeordnet', (int)$t3['customer_id'] === (int)$t['customer_id']);

echo "Anonymisierung\n";
$old = Tickets::create(['account' => 'info', 'source' => 'mail', 'subject' => 'Alt', 'name' => 'Carl', 'email' => 'carl@x.de']);
Tickets::addMessage((int)$old['id'], ['direction' => 'in', 'body' => 'Geheim', 'from_email' => 'carl@x.de']);
Db::run("UPDATE tickets SET status = 'no_need', last_activity_at = ? WHERE id = ?", [date('Y-m-d H:i:s', strtotime('-13 months')), $old['id']]);
$n = Tickets::anonymizeOld();
$o = Db::one('SELECT * FROM tickets WHERE id = ?', [$old['id']]);
check('Altes abgesagtes Ticket anonymisiert', $n === 1 && $o['email'] === '' && $o['name'] === 'Anonymisiert');
check('Nachrichteninhalt entfernt', Db::value('SELECT body FROM ticket_messages WHERE ticket_id = ?', [$old['id']]) === '(anonymisiert)');
check('Aktive Tickets bleiben', Db::value('SELECT email FROM tickets WHERE id = ?', [$tInfo['id']]) === 'anna@kunde.de');

echo "Benachrichtigung\n";
@unlink("$tmp/mail.txt");
Notify::newTicket(Tickets::create(['account' => 'info', 'source' => 'form', 'subject' => 'Neu', 'name' => 'Dora', 'email' => 'dora@x.de']));
$mail = (string)@file_get_contents("$tmp/mail.txt");
check('Mail an Inhaber und Mitarbeiter mit info@', str_contains($mail, 'marcel@test.de') && str_contains($mail, 'mia@test.de'));
check('Keine Mail an Unterstützung', !str_contains($mail, 'kollege@test.de'));
check('Als automatisch markiert (keine Abwesenheits-Schleifen)', str_contains($mail, 'Auto-Submitted: auto-generated'));

echo "Website-CMS\n";
$siteDir = "$tmp/site"; mkdir($siteDir); file_put_contents("$siteDir/index.html", 'alt');
$GLOBALS['config']['website_root'] = $siteDir; $GLOBALS['config']['website_url'] = 'https://rootelio.de';
check('Startinhalte vollständig (alle Seiten)', count(SiteContent::all()) === count(SiteSchema::pages()) && SiteContent::page('home')['questions'][0] !== '');
SiteContent::save('home', ['intro' => "  Neuer <b>Satz</b>  ", 'pains' => "Eins\n\n  Zwei  \n", 'questions' => "Frage eins?\nFrage zwei?",
    'reasons' => [['title' => 'A', 'text' => 'a'], ['title' => 'B', 'text' => 'b', '_delete' => '1'], ['title' => '', 'text' => '']]], (int)$owner['id']);
$h = SiteContent::page('home');
check('Text gespeichert und getrimmt', $h['intro'] === 'Neuer <b>Satz</b>');
check('Liste: leere Zeilen entfernt', $h['pains'] === ['Eins', 'Zwei']);
check('Wiederholung: Löschen und leere Einträge', count($h['reasons']) === 1 && $h['reasons'][0]['title'] === 'A');
check('Nicht gesendete Felder fallen auf Startinhalt? (nein – bewusst leer gespeichert)', $h['approach_title'] === '');
SiteContent::save('global', SiteContent::page('global') + ['portrait' => ['src' => '/media/../../app/config.php', 'alt' => 'x']], (int)$owner['id']);
try { SiteContent::save('kontakt', [], (int)$owner['id']); $wiped = true; } catch (RuntimeException) { $wiped = false; }
check('Leeres Formular überschreibt nichts', !$wiped && SiteContent::page('kontakt')['title'] !== '');
check('Bildpfad außerhalb /media/ wird verworfen', SiteContent::page('global')['portrait']['src'] === '');
SiteContent::save('global', array_replace(SiteContent::page('global'), ['portrait' => ['src' => '/media/marcel-abc123.jpg', 'alt' => 'Marcel']]), (int)$owner['id']);
check('Gültiger Bildpfad bleibt', SiteContent::page('global')['portrait']['src'] === '/media/marcel-abc123.jpg');
SiteContent::reset('home');
check('Zurücksetzen stellt Startinhalt her', SiteContent::page('home')['approach_title'] !== '');
$r = new SiteRenderer(SiteContent::all(), false, 'https://rootelio.de');
check('Auszeichnung: Überschrift, Liste, Absatz', $r->md("## Titel\n- a\n- b\n\nText") === '<h2>Titel</h2><ul><li>a</li><li>b</li></ul><p>Text</p>');
check('Kein HTML aus Inhalten (XSS)', !str_contains($r->md('<script>alert(1)</script>'), '<script>'));
check('Links und E-Mails werden verlinkt', str_contains($r->md('Mail an a@b.de oder https://x.de'), 'href="mailto:a@b.de"') && str_contains($r->md('https://x.de'), 'href="https://x.de"'));
check('Fragezeichen der Frage in Markenfarbe', $r->question('Warum?') === 'Warum<b>?</b>');
SiteContent::save('home', array_replace(SiteContent::page('home'), ['intro' => 'Test <img src=x onerror=alert(1)>']), (int)$owner['id']);
$res = SitePublisher::publish();
$home = (string)file_get_contents("$siteDir/index.html");
check('Veröffentlichen schreibt alle Seiten', $res['pages'] === count(SiteRenderer::files()) && is_file("$siteDir/leistungen/websites.html") && is_file("$siteDir/kontakt/danke.html"));
check('Veröffentlichte Seite enthält neuen Text – maskiert', str_contains($home, 'Test &lt;img src=x onerror=alert(1)&gt;'));
check('Sitemap, robots, Themenliste', is_file("$siteDir/sitemap.xml") && str_contains((string)file_get_contents("$siteDir/robots.txt"), 'sitemap.xml') && (require "$siteDir/api/kontakt.topics.php")[3] === 'Weiß ich noch nicht');
check('Vorschau-Links bleiben in der Vorschau', str_contains((new SiteRenderer(SiteContent::all(), true, 'https://rootelio.de'))->render('home'), '/website/vorschau?seite=leistungen'));
check('Strukturierte Daten FAQ auf Arbeitsweise', str_contains((string)file_get_contents("$siteDir/arbeitsweise.html"), '"FAQPage"'));
check('Nach Veröffentlichen nichts mehr offen', Settings::get('cms_dirty') === '0');

echo "Verträge\n";
Db::run("UPDATE customers SET company = 'Schreinerei Holz GmbH', address = ? WHERE id = ?", ["Waldweg 1\n35683 Dillenburg", $t['customer_id']]);
$cid = Contracts::create(Db::one('SELECT * FROM projects WHERE id = ?', [$pid2]), 'combo', $owner);
$k = Db::one('SELECT * FROM contracts WHERE id = ?', [$cid]);
check('Vertrag angelegt, Nummer V-JJ-001', (bool)preg_match('/^V-\d{2}-001$/', $k['ref']));
$kd = Contracts::data($k);
check('Kunde aus Kundenakte übernommen', $kd['client']['company'] === 'Schreinerei Holz GmbH' && str_contains($kd['client']['address'], 'Waldweg'));
$doc = Contracts::compose($k);
$titles = array_column($doc['sections'], 'title');
check('Kombi-Vertrag enthält Projekt- und Betreuungsbausteine', in_array('Abnahme', $titles, true) && in_array('Betreuung und Wartung', $titles, true));
check('Paragrafen fortlaufend nummeriert', array_column($doc['sections'], 'no') === range(1, count($doc['sections'])));
$all = implode("\n", array_column($doc['sections'], 'body'));
check('Keine offenen Platzhalter', !preg_match('/\{[a-z_§]+\}/u', $all));
$nAend = array_search('Änderungswünsche und Korrekturschleifen', $titles, true) + 1;
check('Querverweis zeigt richtige Paragrafennummer', str_contains($all, "beauftragt werden (§ $nAend)"));
check('Kleinunternehmer-Hinweis', str_contains($all, '§ 19 UStG'));
check('Warnung: Preis fehlt / Pauschale fehlt', count(array_filter($doc['warnings'], fn($w) => str_contains($w, 'Preis') || str_contains($w, 'pauschale'))) === 2);
$kd['items'] = [['title' => 'Website', 'text' => 'Design & Umsetzung', 'price' => '2.400,00'], ['title' => 'Anfrageformular', 'text' => '', 'price' => '600']];
$kd['payments'] = [['label' => 'Bei Auftrag', 'percent' => '40'], ['label' => 'Nach Abnahme', 'percent' => '40']];
$kd['care_price'] = '49'; $kd['b2b'] = 0;
$kd['clauses']['referenz'] = 0;
Db::update('contracts', ['data' => json_encode($kd)], $cid);
$k = Db::one('SELECT * FROM contracts WHERE id = ?', [$cid]);
$doc = Contracts::compose($k);
$all = implode("\n", array_column($doc['sections'], 'body'));
check('Festpreis = Summe der Positionen', str_contains($all, 'Festpreis von 3.000,00 €'));
check('Zahlungsplan mit Beträgen', str_contains($all, 'Bei Auftrag: 40 % (1.200,00 €)'));
check('Warnung: Zahlungsplan ≠ 100 %', (bool)array_filter($doc['warnings'], fn($w) => str_contains($w, '80 %')));
check('Warnung bei Verbraucher', (bool)array_filter($doc['warnings'], fn($w) => str_contains($w, 'Verbraucher')));
check('Verbraucher: kein vereinbarter Gerichtsstand', str_contains($all, 'gesetzlichen Gerichtsstände'));
check('Abgewählter Baustein fehlt', !in_array('Referenznennung', array_column($doc['sections'], 'title'), true));
$pdf = Contracts::pdf($doc);
check('PDF erzeugt, mehrseitig mit „Seite x von y“', str_starts_with($pdf, '%PDF-1.4') && preg_match('/\/Count (\d+)/', $pdf, $mm) && (int)$mm[1] >= 2);
Contracts::finalize($k, $owner);
$k = Db::one('SELECT * FROM contracts WHERE id = ?', [$cid]);
check('Festgeschrieben + PDF in Projektdateien', $k['status'] === 'final' && (bool)Db::value("SELECT COUNT(*) FROM files WHERE owner_type = 'project' AND owner_id = ? AND name LIKE 'V-%'", [$pid2]));
Db::run("UPDATE contract_clauses SET body = 'GEÄNDERT' WHERE ckey = 'haftung'");
check('Festgeschriebener Vertrag ändert sich nicht mehr', !str_contains(implode('', array_column(Contracts::compose($k)['sections'], 'body')), 'GEÄNDERT'));

echo "\n$pass bestanden, $fail fehlgeschlagen\n";
exec('rm -r ' . escapeshellarg($tmp));
exit($fail ? 1 : 0);

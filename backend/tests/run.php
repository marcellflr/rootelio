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

echo "Belege: Summen\n";
$items = Docs::itemsFromPost([['title' => 'A', 'qty' => '3', 'price' => '0,10'], ['title' => 'B', 'qty' => '1,5', 'unit' => 'Std.', 'price' => '1.234,56'], ['title' => '', 'price' => ''], ['title' => 'X', 'price' => '5', '_delete' => 1]]);
check('Leere und entfernte Positionen fallen weg', count($items) === 2);
check('Deutsche Zahlen (1.234,56 / 1,5)', $items[1]['price'] === 1234.56 && $items[1]['qty'] === 1.5);
$tt = Docs::totals($items, 'small');
check('Summe in Cent ohne Rundungsfehler', $tt['net_total'] === 1852.14 && $tt['tax_total'] === 0.0 && $tt['gross_total'] === 1852.14);
$tt = Docs::totals($items, '19');
check('19 % USt.', $tt['tax_total'] === 351.91 && $tt['gross_total'] === 2204.05);
check('Dauer „1:30“ / „1,5“ / „90m“ / „45“', TimeEntries::parseDuration('1:30') === 90 && TimeEntries::parseDuration('1,5') === 90 && TimeEntries::parseDuration('90m') === 90 && TimeEntries::parseDuration('45') === 45 && TimeEntries::parseDuration('2') === 120);

echo "Angebote\n";
$_SESSION['uid'] = $owner['id'];
$cust = Db::one('SELECT * FROM customers WHERE id = (SELECT customer_id FROM projects WHERE id = ?)', [$pid2]);
Db::update('customers', ['address' => "Eisweg 1\n35683 Dillenburg", 'email' => 'kunde@eis.de', 'company' => 'Pure Ice GmbH'], (int)$cust['id']);
$proj2 = Db::one('SELECT * FROM projects WHERE id = ?', [$pid2]);
$oid = Offers::create($proj2, null, $owner);
$o = Offers::find($oid);
check('Angebotsnummer AN-JJ-NNN, Token', (bool)preg_match('/^AN-\d{2}-\d{3}$/', $o['ref']) && strlen($o['token']) === 32 && $o['status'] === 'draft');
check('Leeres Angebot nicht sendbar', (bool)Offers::missing($o));
Offers::save($oid, ['title' => 'Website Pure Ice', 'intro' => 'Hallo', 'terms' => 'AGB', 'valid_until' => date('Y-m-d', strtotime('+10 days')), 'tax_mode' => 'small',
    'items' => [['title' => 'Website', 'qty' => '1', 'unit' => 'pauschal', 'price' => '2400'], ['title' => 'Betreuung', 'qty' => '3', 'unit' => 'Monat', 'price' => '49']]]);
$o = Offers::find($oid);
check('Summe gespeichert', (float)$o['gross_total'] === 2547.0 && !Offers::missing($o));
@unlink(getenv('WERKBANK_MAIL_CAPTURE'));
Offers::send($oid, $owner, 'marcel', 'Hier dein Angebot: ' . Offers::publicUrl($o));
$o = Offers::find($oid);
$mailRaw = (string)@file_get_contents(getenv('WERKBANK_MAIL_CAPTURE'));
$plain = quoted_printable_decode($mailRaw);
check('Versendet mit PDF-Anhang und Link', $o['status'] === 'sent' && str_contains($mailRaw, 'application/pdf') && str_contains($plain, 'angebot/' . $o['token']));
check('Angebots-PDF in Projektdateien', (bool)Db::value("SELECT COUNT(*) FROM files WHERE owner_type = 'project' AND owner_id = ? AND name LIKE 'Angebot AN-%'", [$pid2]));
check('Öffentlicher Link findet Angebot, falscher nicht', Offers::byToken($o['token'])['id'] === $oid && Offers::byToken(str_repeat('a', 32)) === null && Offers::byToken('../x') === null);
Offers::accept($o, 'Anna Eis');
$o = Offers::find($oid);
check('Online angenommen mit Name + Zeit', $o['status'] === 'accepted' && $o['accepted_name'] === 'Anna Eis' && $o['accepted_at'] !== null);
$threw = false; try { Offers::accept($o, 'Nochmal'); } catch (RuntimeException) { $threw = true; }
check('Zweite Annahme wird abgewiesen', $threw);
Db::update('offers', ['status' => 'sent', 'valid_until' => date('Y-m-d', strtotime('-1 day'))], $oid);
check('Abgelaufen nach Gültigkeit', Offers::find($oid)['status'] === 'expired');
Db::update('offers', ['status' => 'accepted', 'valid_until' => date('Y-m-d', strtotime('+10 days'))], $oid);
$o = Offers::find($oid);
$kid = Contracts::fromOffer($o, $proj2, $owner);
$kd2 = Contracts::data(Db::one('SELECT * FROM contracts WHERE id = ?', [$kid]));
check('Vertrag aus Angebot übernimmt Positionen', count($kd2['items']) === 2 && Docs::num($kd2['items'][1]['price']) === 147.0 && str_contains($kd2['note'], $o['ref']));

echo "Rechnungen\n";
foreach (['company_owner' => 'Marcel Löffler', 'company_street' => 'Birkenstraße 3', 'company_city' => '35685 Dillenburg', 'company_tax_id' => '012/345/67890', 'company_iban' => 'DE02120300000000202051'] as $k => $v) Settings::set($k, $v);
$iid = Invoices::fromOffer($o, $owner);
$i = Invoices::find($iid);
check('Rechnungsentwurf aus Angebot', $i['status'] === 'draft' && (float)$i['gross_total'] === 2547.0 && $i['number'] === null);
check('Pflichtangabe Leistungsdatum fehlt', (bool)array_filter(Invoices::missing($i), fn($m) => str_contains($m, 'Leistungsdatum')));
$threw = false; try { Invoices::finalize($iid); } catch (RuntimeException) { $threw = true; }
check('Festschreiben ohne Pflichtangaben scheitert', $threw && Invoices::find($iid)['number'] === null);
Invoices::save($iid, ['title' => 'Website', 'service_date' => 'November 2026', 'intro' => 'Danke', 'terms' => 'Bitte zahlen', 'tax_mode' => 'small',
    'items' => array_map(fn($x) => $x + [], $i['items'])]);
$i = Invoices::finalize($iid, date('Y-m-d'));
check('Nummer RE-JJJJ-001, fällig in 14 Tagen', $i['number'] === 'RE-' . date('Y') . '-001' && $i['due_date'] === date('Y-m-d', strtotime('+14 days')));
check('PDF archiviert mit Prüfsumme', $i['file_id'] && hash('sha256', Invoices::storedPdf($i)) === $i['pdf_sha256']);
check('Empfänger eingefroren', ($i['recipient'][0] ?? '') === 'Pure Ice GmbH');
$threw = false; try { Invoices::save($iid, ['items' => []]); } catch (RuntimeException) { $threw = true; }
check('Festgeschriebene Rechnung unveränderbar', $threw);
check('Status offen', $i['state'] === 'open');
Invoices::addPayment($iid, 1000, 'transfer', date('Y-m-d'));
check('Teilzahlung', Invoices::find($iid)['state'] === 'partial' && Invoices::find($iid)['open'] === 1547.0);
$threw = false; try { Invoices::addPayment($iid, 2000, 'transfer', date('Y-m-d')); } catch (RuntimeException) { $threw = true; }
check('Überzahlung wird abgewiesen', $threw);
Invoices::addPayment($iid, 1547, 'transfer', date('Y-m-d'));
check('Bezahlt', Invoices::find($iid)['state'] === 'paid' && Invoices::find($iid)['paid_at'] === date('Y-m-d'));
$pay = Db::one('SELECT id FROM invoice_payments WHERE invoice_id = ? ORDER BY id DESC', [$iid]);
Invoices::cancelPayment((int)$pay['id']);
check('Zahlung storniert → wieder teilweise', Invoices::find($iid)['state'] === 'partial');
Db::update('invoices', ['due_date' => date('Y-m-d', strtotime('-20 days'))], $iid);
check('Überfällig nach Fälligkeit', Invoices::find($iid)['state'] === 'overdue');
check('Erinnerungstext nennt offenen Betrag', str_contains(Invoices::mailText(Invoices::find($iid), 'reminder'), '1.547,00 €'));

$i2 = Invoices::create(['customer_id' => $cust['id'], 'project_id' => $pid2, 'items' => [['title' => 'Test', 'text' => '', 'qty' => 1, 'unit' => 'pauschal', 'price' => 100]], 'service_date' => 'heute'], $owner);
Invoices::finalize($i2);
$f2 = Invoices::find($i2);
check('Lückenlos: zweite Rechnung -002', $f2['number'] === 'RE-' . date('Y') . '-002');
$sid = Invoices::cancel($i2, 'Testfehler', $owner);
$st = Invoices::find($sid);
check('Storno: eigene Nummer -003, negativer Betrag, Original storniert', $st['number'] === 'RE-' . date('Y') . '-003' && (float)$st['gross_total'] === -100.0 && Invoices::find($i2)['state'] === 'cancelled');

echo "Rechnungen aus Vertrag\n";
$kfix = Db::one('SELECT * FROM contracts WHERE id = ?', [$cid]);
$ids = Invoices::fromContract($kfix, $owner);
$dep = Invoices::find($ids[0]); $fin = Invoices::find($ids[1]);
check('Anzahlung 40 % und Schlussrechnung', count($ids) === 2 && $dep['type'] === 'deposit' && (float)$dep['gross_total'] === 1200.0 && $fin['type'] === 'final');
Invoices::finalize($ids[0]);
check('Schlussrechnung braucht Leistungsdatum', (bool)Invoices::missing(Invoices::find($ids[1])));
Invoices::save($ids[1], ['title' => 'Schluss', 'service_date' => 'Abnahme am ' . date('d.m.Y'), 'intro' => 'x', 'terms' => 'y', 'tax_mode' => 'small', 'items' => $fin['items']]);
$fin = Invoices::finalize($ids[1]);
check('Schlussrechnung zieht Anzahlung ab', (float)$fin['gross_total'] === 3000.0 && (float)$fin['amount_due'] === 1800.0 && count($fin['deductions']) === 1);

echo "Zeiten\n";
TimeEntries::add($pid2, (int)$owner['id'], date('Y-m-d'), 120, 'Konzept', false);
TimeEntries::add($pid2, (int)$owner['id'], date('Y-m-d'), 60, 'Mini-Demo', true);
TimeEntries::start($pid2, (int)$owner['id'], 'läuft', false);
check('Uhr läuft', TimeEntries::running((int)$owner['id'])['project_id'] == $pid2);
TimeEntries::start($pid2, (int)$owner['id'], 'neu', false);
check('Nur eine Uhr gleichzeitig', (int)Db::value('SELECT COUNT(*) FROM time_entries WHERE user_id = ? AND ended_at IS NULL', [$owner['id']]) === 1);
TimeEntries::stop((int)$owner['id']);
$sm = TimeEntries::summary($pid2);
check('Kennzahlen: gesamt, kostenlos, offen', $sm['free'] === 60 && $sm['open'] >= 120 && $sm['total'] >= 180);
check('Effektiver Stundensatz', $sm['effective'] !== null && $sm['effective'] > 0);
$threw = false; try { TimeEntries::add($pid2, (int)$owner['id'], date('Y-m-d', strtotime('+2 days')), 30, '', false); } catch (RuntimeException) { $threw = true; }
check('Keine Zeiten in der Zukunft', $threw);
$tid = TimeEntries::invoiceOpen($proj2, $owner);
$ti = Invoices::find($tid);
check('Stunden abrechnen: Menge in Std., kostenlose ausgenommen', $ti['items'][0]['unit'] === 'Std.' && $ti['items'][0]['qty'] >= 2.0 && $ti['items'][0]['qty'] < 3.0);
check('Abgerechnete Stunden markiert', TimeEntries::summary($pid2)['open'] === 0);

echo "Export\n";
$zipData = Invoices::exportMonth(date('Y-m'));
$zf = tempnam(sys_get_temp_dir(), 'z'); file_put_contents($zf, $zipData);
$za = new ZipArchive(); $za->open($zf);
$names = []; for ($n = 0; $n < $za->numFiles; $n++) $names[] = $za->getNameIndex($n);
$book = (string)$za->getFromName('Rechnungsausgangsbuch_' . date('Y-m') . '.csv');
check('Export: CSV + PDFs', in_array('Zahlungseingaenge_' . date('Y-m') . '.csv', $names, true) && in_array('Rechnungen/RE-' . date('Y') . '-001.pdf', $names, true));
check('Rechnungsausgangsbuch enthält alle Nummern', substr_count($book, 'RE-' . date('Y') . '-') === 5);
@unlink($zf);

echo "Erstgespräch\n";
$g = Meetings::parseGuide(Meetings::defaultGuide());
$allItems = array_merge(...array_column($g, 'items'));
check('Standard-Leitfaden: Abschnitte, Fragen, Sprechhilfen, Haken', count($g) >= 8 && count(array_filter($allItems, fn($i) => $i['type'] === 'ask')) >= 20
    && (bool)array_filter($allItems, fn($i) => $i['type'] === 'say') && (bool)array_filter($allItems, fn($i) => $i['type'] === 'check'));
check('Zeitbudget ≈ 30 Min.', array_sum(array_map(fn($s) => (int)$s['time'], $g)) === 30);
$pg = Meetings::parseGuide("## Test | 5 Min\n> Hallo\n- Frage A :: Hinweis\n[ ] Haken");
check('Format: Hinweis, Schlüssel stabil', $pg[0]['time'] === '5 Min' && $pg[0]['items'][1]['hint'] === 'Hinweis' && $pg[0]['items'][1]['key'] === Meetings::parseGuide("- Frage A")[0]['items'][0]['key']);
$tm = Tickets::create(['account' => 'info', 'source' => 'form', 'subject' => 'Excel-Chaos', 'name' => 'Bernd Bäcker', 'email' => 'bernd@baeckerei.de', 'phone' => '02771 123']);
$tmRow = Db::one('SELECT * FROM tickets WHERE id = ?', [$tm['id'] ?? $tm]);
$mid = Meetings::start($tmRow, null, $owner);
check('Gespräch angelegt, Kontakt aus Ticket', Meetings::find($mid)['contact']['phone'] === '02771 123');
check('Zweiter Klick setzt Entwurf fort', Meetings::start($tmRow, null, $owner) === $mid);
$m = Meetings::find($mid);
$qAlltag = null; $cPrep = null;
foreach ($m['sections'] as $s) foreach ($s['items'] as $it) { if ($it['type'] === 'ask' && str_starts_with($it['text'], 'Wie kommen Anfragen')) $qAlltag = $it['key']; if ($it['type'] === 'check' && !$cPrep) $cPrep = $it['key']; }
Meetings::saveDraft($mid, ['form' => 'video', 'a' => [$qAlltag => "Telefon und WhatsApp\nalles auf Zettel", $cPrep => '1', 'qfremd' => 'x'],
    'contact' => ['name' => 'Bernd Bäcker', 'company' => 'Bäckerei Bäcker', 'phone' => '02771 123', 'email' => 'Bernd@Baeckerei.de', 'address' => "Markt 1\n35683 Dillenburg"],
    'next_step' => 'demo', 'demo_what' => 'Bestellungen per Formular', 'followup_date' => date('Y-m-d', strtotime('+7 days'))]);
$m = Meetings::find($mid);
check('Autosave: Antworten, unbekannte Felder ignoriert', $m['answers'][$qAlltag] === "Telefon und WhatsApp\nalles auf Zettel" && !isset($m['answers']['qfremd']) && $m['form'] === 'video');
Db::update('meetings', ['started_at' => date('Y-m-d H:i:s', time() - 31 * 60)], $mid);
$done = Meetings::finish($mid, $owner, true);
check('Abgeschlossen mit Dauer', $done['status'] === 'done' && $done['minutes'] === 31);
$pidM = (int)$done['project_id'];
$noteM = (string)Db::value("SELECT body FROM project_notes WHERE project_id = ? AND type = 'meeting'", [$pidM]);
check('Projekt angelegt, Vorlage durch Gesprächsnotiz ersetzt', $pidM > 0 && str_contains($noteM, 'alles auf Zettel') && !str_contains($noteM, 'Was macht der Betrieb?') && (int)Db::value("SELECT COUNT(*) FROM project_notes WHERE project_id = ? AND type = 'meeting'", [$pidM]) === 1);
check('Notiz: nur beantwortete Fragen + Ergebnis', !str_contains($noteM, 'Wer entscheidet') && str_contains($noteM, 'Nächster Schritt: Mini-Demo bauen') && str_contains($noteM, '✓ '));
$custM = Db::one('SELECT * FROM customers WHERE id = ?', [$done['customer_id']]);
check('Kundenakte: Firma, Anschrift, E-Mail klein', $custM['company'] === 'Bäckerei Bäcker' && str_contains($custM['address'], 'Markt 1') && $custM['email'] === 'bernd@baeckerei.de');
check('Kostenlose Zeit 31 Min. im Projekt', (int)Db::value('SELECT minutes FROM time_entries WHERE project_id = ? AND free = 1', [$pidM]) === 31);
check('Aufgabe „Mini-Demo bauen“ mit Fälligkeit', (bool)Db::value("SELECT COUNT(*) FROM project_tasks WHERE project_id = ? AND title LIKE 'Mini-Demo bauen: Bestellungen%' AND due_date = ?", [$pidM, date('Y-m-d', strtotime('+7 days'))]));
$tmRow = Db::one('SELECT * FROM tickets WHERE id = ?', [$tmRow['id']]);
check('Ticket: Wiedervorlage + Notiz', $tmRow['snooze_until'] === date('Y-m-d', strtotime('+7 days')) && (bool)Db::value("SELECT COUNT(*) FROM ticket_events WHERE ticket_id = ? AND type = 'note' AND body LIKE '%Zettel%'", [$tmRow['id']]));
$threw = false; try { Meetings::saveDraft($mid, []); } catch (RuntimeException) { $threw = true; }
check('Abgeschlossenes Gespräch nicht mehr änderbar', $threw);
$mid2 = Meetings::start($tmRow, null, $owner);
$threw = false; try { Meetings::finish($mid2, $owner, false); } catch (RuntimeException) { $threw = true; }
check('Abschließen nur mit nächstem Schritt', $threw && $mid2 !== $mid);

echo "Terminbuchung\n";
Settings::set('booking_enabled', '1'); Settings::set('booking_lead_hours', '0'); Settings::set('booking_weeks', '4');
$day = date('Y-m-d', strtotime('+2 days'));
check('Slots anlegen, wöchentlich wiederholt', Bookings::addSlots($day, '18:00, 18:30 und 9.15', 2) === 6);
check('Doppelte Slots werden übersprungen', Bookings::addSlots($day, '18:00', 1) === 0);
$threw = false; try { Bookings::addSlots($day, 'abends', 1); } catch (RuntimeException) { $threw = true; }
check('Ohne Uhrzeit: Hinweis', $threw);
$av = Bookings::available();
check('Öffentlich buchbar: 6 Slots, sortiert', count($av) === 6 && $av[0]['time'] === '09:15' && str_contains($av[0]['label'], 'um 09:15 Uhr'));
@unlink(getenv('WERKBANK_MAIL_CAPTURE'));
$errs = null; try { Bookings::book(['slot' => $av[0]['id'], 'form' => 'phone', 'name' => 'Carla', 'email' => 'carla@cafe.de', 'phone' => '']); } catch (BookingError $ex) { $errs = $ex->errors; }
check('Telefon ohne Nummer abgelehnt', isset($errs['phone']));
$errs = null; try { Bookings::book(['slot' => $av[0]['id'], 'form' => 'onsite', 'name' => 'Carla', 'email' => 'carla@cafe.de', 'address' => 'x']); } catch (BookingError $ex) { $errs = $ex->errors; }
check('Vor Ort ohne Adresse abgelehnt', isset($errs['address']));
$bk = Bookings::book(['slot' => $av[0]['id'], 'form' => 'video', 'name' => 'Carla Café', 'company' => 'Café Carla', 'email' => 'Carla@Cafe.de', 'phone' => '0171 222', 'message' => 'Bestellungen über Instagram']);
check('Gebucht, Slot belegt', $bk['status'] === 'booked' && Db::value('SELECT status FROM booking_slots WHERE id = ?', [$av[0]['id']]) === 'booked' && count(Bookings::available()) === 5);
$tk = Db::one('SELECT * FROM tickets WHERE id = ?', [$bk['ticket_id']]);
check('Ticket „Erstgespräch geplant“ mit Nachricht', $tk['status'] === 'meeting' && $tk['email'] === 'carla@cafe.de' && (bool)Db::value("SELECT COUNT(*) FROM ticket_messages WHERE ticket_id = ? AND body LIKE '%Instagram%'", [$tk['id']]));
$errs = null; try { Bookings::book(['slot' => $av[0]['id'], 'form' => 'phone', 'name' => 'Zweiter', 'email' => 'z@z.de', 'phone' => '0123 456']); } catch (BookingError $ex) { $errs = $ex->errors; }
check('Doppelbuchung verhindert', isset($errs['slot']));
$mailB = quoted_printable_decode((string)@file_get_contents(getenv('WERKBANK_MAIL_CAPTURE')));
check('Bestätigung mit Jitsi-Link, Absage-Link und .ics', str_contains($mailB, 'carla@cafe.de') && str_contains($mailB, Bookings::jitsi($bk)) && str_contains($mailB, '/termin?absagen=' . $bk['token']) && str_contains($mailB, 'text/calendar'));
$ics = Bookings::ics($bk);
check('Kalenderdatei: UTC-Zeit, Zeilen ≤ 75 Zeichen', str_contains($ics, 'DTSTART:' . gmdate('Ymd\THis\Z', strtotime($bk['starts_at']))) && max(array_map('strlen', explode("\r\n", $ics))) <= 75);
check('Kalender-Abo enthält Termin', str_contains(Bookings::feed(), 'UID:' . $bk['token']) && str_contains(Bookings::feed(), 'Café Carla'));
$bk2 = Bookings::book(['slot' => $av[1]['id'], 'form' => 'phone', 'name' => 'Carla Café', 'email' => 'carla@cafe.de', 'phone' => '0171 222']);
check('Zweite Buchung derselben Person → gleiches Ticket', (int)$bk2['ticket_id'] === (int)$bk['ticket_id']);
$mt = Meetings::start(Db::one('SELECT * FROM tickets WHERE id = ?', [$bk['ticket_id']]), null, $owner);
check('Erstgespräch übernimmt Gesprächsform aus der Buchung', Meetings::find($mt)['form'] === 'phone' || Meetings::find($mt)['form'] === 'video');
Bookings::cancel(Bookings::find((int)$bk2['id']), 'customer', 'Krank');
check('Absage durch Kunde gibt Slot frei', Db::value('SELECT status FROM booking_slots WHERE id = ?', [$av[1]['id']]) === 'free' && Bookings::find((int)$bk2['id'])['status'] === 'cancelled');
Bookings::cancel(Bookings::find((int)$bk['id']), 'owner', 'Mir ist was dazwischengekommen.');
check('Absage durch mich sperrt Slot', Db::value('SELECT status FROM booking_slots WHERE id = ?', [$av[0]['id']]) === 'deleted');
$threw = false; try { Bookings::cancel(Bookings::find((int)$bk['id']), 'customer'); } catch (RuntimeException) { $threw = true; }
check('Doppelte Absage abgewiesen', $threw);
Settings::set('booking_enabled', '0');
check('Ausgeschaltet → nichts buchbar', Bookings::available() === []);
Settings::set('booking_enabled', '1');

echo "Anonymisierung Terminbuchung\n";
Db::update('tickets', ['status' => 'no_need', 'project_id' => null, 'last_activity_at' => date('Y-m-d H:i:s', strtotime('-13 months'))], (int)$bk['ticket_id']);
Tickets::anonymizeOld();
$ab = Bookings::find((int)$bk['id']);
check('Buchung anonymisiert (Name, Mail, Telefon, Nachricht)', $ab['name'] === 'Anonymisiert' && $ab['email'] === '' && $ab['phone'] === '' && $ab['message'] === '');
check('Gesprächsentwurf und Verlauf anonymisiert', Meetings::find($mt)['contact'] === [] && !Db::value("SELECT COUNT(*) FROM ticket_events WHERE ticket_id = ? AND body LIKE '%0171%'", [$bk['ticket_id']]));
check('Keine IP-Prüfwerte in Buchungen', !Db::value("SELECT COUNT(*) FROM bookings WHERE ip_hash <> ''"));

echo "Video-Anbieter\n";
Settings::set('booking_enabled', '1');
$vav = Bookings::available();
$vb1 = Bookings::book(['slot' => $vav[0]['id'], 'form' => 'video', 'name' => 'Vera Video', 'email' => 'vera@test.de']);
check('Standard: meet.jit.si, Link pro Buchung gespeichert', str_starts_with($vb1['video_url'], 'https://meet.jit.si/rootelio-') && Bookings::jitsi($vb1) === $vb1['video_url']);
Settings::set('video_base', 'https://meet.ffmuc.net');
check('Wechsel: alte Buchung behält ihren Link', Bookings::jitsi(Bookings::find((int)$vb1['id'])) === $vb1['video_url']);
$vb2 = Bookings::book(['slot' => $vav[1]['id'], 'form' => 'video', 'name' => 'Vera Video', 'email' => 'vera@test.de']);
check('Neue Buchung nutzt neuen Anbieter', str_starts_with($vb2['video_url'], 'https://meet.ffmuc.net/rootelio-') && $vb2['video_url'] !== $vb1['video_url']);
$vb3 = Bookings::book(['slot' => $vav[2]['id'], 'form' => 'phone', 'name' => 'Paul Phone', 'email' => 'paul@test.de', 'phone' => '0171 333']);
check('Telefon-Buchung ohne Video-Link', $vb3['video_url'] === '');
Settings::set('video_base', 'javascript:alert(1)');
check('Ungültige Adresse → sicherer Standard', Bookings::videoBase() === 'https://meet.jit.si');
Settings::set('video_base', 'https://meet.ffmuc.net');
if (Db::driver() === 'sqlite') {
    Db::pdo()->exec('ALTER TABLE bookings DROP COLUMN video_url');
    Schema::migrate();
    check('Fehlende Spalte wird beim Update ergänzt', (bool)Db::pdo()->query('SELECT video_url FROM bookings LIMIT 1'));
}

echo "Termin-Buttons ohne Neuveröffentlichen\n";
Settings::set('booking_enabled', '0');
$k = (new SiteRenderer(SiteContent::all()))->render('kontakt');
check('Kontakt: Terminauswahl eingebaut, zunächst versteckt (JS blendet sie bei freien Terminen ein)', str_contains($k, 'data-booking-wrap hidden') && str_contains($k, 'data-booking-optional'));
check('Kontaktformular bleibt auf der Seite', str_contains($k, 'id="nachricht"') && str_contains($k, 'data-contact'));
check('Nav-Button immer zur Kontaktseite', (bool)preg_match('#class="btn nav__cta" href="/kontakt"#', $k));
Settings::set('booking_enabled', '1');
$l = (new SiteRenderer(SiteContent::all()))->render('leistungen');
check('Paket-Links springen zur Terminauswahl auf der Kontaktseite', str_contains($l, 'data-cta-on="/kontakt#termin"'));
$t = (new SiteRenderer(SiteContent::all()))->render('termin');
check('/termin bleibt eigenständig (Links aus Mails)', str_contains($t, 'data-booking ') && !str_contains($t, 'data-booking-optional'));

echo "Kalender (iCloud)\n";
$sample = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nDTSTART;TZID=Europe/Berlin:20261201T180000\r\nDTEND;TZID=Europe/Berlin:20261201T190000\r\nSUMMARY:Geheim\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nDTSTART:20261202T170000Z\r\nDURATION:PT1H30M\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nDTSTART;VALUE=DATE:20261203\r\nDTEND;VALUE=DATE:20261204\r\nSUMMARY:Geburtstag\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nDTSTART:20261204T170000Z\r\nDTEND:20261204T180000Z\r\nTRANSP:TRANSPARENT\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nDTSTART:20261205T170000Z\r\nDTEND:20261205T180000Z\r\nSTATUS:CANCELLED\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$ev = CalDav::eventsFromIcs($sample);
check('Zeitzone Europe/Berlin korrekt', ($ev[0][0] ?? 0) === strtotime('2026-12-01 18:00:00') && ($ev[0][1] ?? 0) === strtotime('2026-12-01 19:00:00'));
check('UTC + DURATION', ($ev[1][1] ?? 0) - ($ev[1][0] ?? 0) === 5400);
check('Ganztägig, „frei“ und abgesagt ignoriert', count($ev) === 2);
check('Ganztägig optional blockierend', count(CalDav::eventsFromIcs($sample, true)) === 3);
check('Überschneidung erkannt', CalDav::isBusy(strtotime('2026-12-01 18:30'), strtotime('2026-12-01 19:00'), $ev) && !CalDav::isBusy(strtotime('2026-12-01 19:00'), strtotime('2026-12-01 19:30'), $ev));

echo "Referenzbilder\n";
$pi = SiteContent::page('pure-ice-24');
check('Standard: Titelbild + 5 Einblicke', $pi['image']['src'] === '/assets/referenzen/pure-ice-24.webp' && count($pi['gallery']) === 5);
foreach (array_merge([$pi['image']['src']], array_map(fn($x) => $x['image']['src'], $pi['gallery'])) as $src) {
    if (!is_file(dirname(__DIR__, 2) . '/website' . $src)) { check("Datei fehlt: $src", false); }
}
check('Alle Referenzbilder liegen im Website-Ordner', true);
SiteContent::save('pure-ice-24', $pi, (int)$owner['id']);
$pi2 = (new ReflectionClass('SiteContent'))->getProperty('cache'); $pi2->setValue(null, null);
$after = SiteContent::page('pure-ice-24');
check('Speichern im CMS behält mitgelieferte Bilder', $after['image']['src'] === '/assets/referenzen/pure-ice-24.webp' && count($after['gallery']) === 5);
$bad = $pi; $bad['image']['src'] = '/assets/../app/config.php';
SiteContent::save('pure-ice-24', $bad, (int)$owner['id']); $pi2->setValue(null, null);
check('Fremde Pfade werden verworfen', SiteContent::page('pure-ice-24')['image']['src'] === '');
SiteContent::save('pure-ice-24', $pi, (int)$owner['id']); $pi2->setValue(null, null);
$html = (new SiteRenderer(SiteContent::all()))->render('pure-ice-24');
check('Seite: Titelbild ohne Doppelrahmen, Galerie mit Bildunterschriften', str_contains($html, 'shot shot--bare') && substr_count($html, 'gallery__item') === 5 && str_contains($html, 'Preisschätzung'));
check('Bilder mit festen Maßen (kein Springen beim Laden)', (bool)preg_match('#pure-ice-24\.webp" alt="[^"]+" width="2000" height="1400"#', $html));

echo "Akquise\n";
$me = $owner + ['name' => 'Marcel Löffler'];
[$none, $errs] = Leads::save(null, ['company' => '', 'email' => 'kaputt'], (int)$owner['id']);
check('Pflichtfeld Betrieb + E-Mail geprüft', $none === null && isset($errs['company'], $errs['email']));
[$ld] = Leads::save(null, ['company' => 'Dach Muster', 'salutation' => 'Herr', 'contact_name' => 'Jonas van Muster', 'trade' => 'Dachdecker',
    'city' => 'Haiger', 'website' => 'WWW.Dach-Muster.de/', 'email' => 'Info@Dach-Muster.de', 'reason' => 'Ihr Notdienst ist online kaum sichtbar.'], (int)$owner['id']);
check('Lead angelegt mit Nummer, Website und E-Mail normalisiert', str_starts_with($ld['ref'], 'LD-') && $ld['website'] === 'https://www.dach-muster.de' && $ld['email'] === 'info@dach-muster.de' && $ld['stage'] === 'idea');
check('URL-Prüfung lehnt Unsinn ab', LeadCheck::normalizeUrl('javascript:alert(1)') === '' && LeadCheck::normalizeUrl('ftp://x.de') === '' && LeadCheck::normalizeUrl('beispiel.de') === 'https://beispiel.de/');
check('Keine internen Adressen (Schutz vor SSRF)', !LeadCheck::publicHost('127.0.0.1') && !LeadCheck::publicHost('192.168.0.10') && !LeadCheck::publicHost('169.254.169.254') && LeadCheck::publicHost('8.8.8.8'));

$sampleHtml = '<!doctype html><html><head><title>Startseite - Dach Muster</title><meta name="generator" content="WordPress 6.4">'
    . '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto"></head><body><img src="a.jpg"><img src="b.jpg"><img src="c.jpg" alt="">'
    . '<p>Rufen Sie an: 02771 1234</p><a href="/kontakt">Kontakt</a><a href="/impressum">Impressum</a><footer>© 2019 Dach Muster</footer></body></html>';
$fs = LeadCheck::analyze($sampleHtml, 'https://www.dach-muster.de/', ['https' => 'invalid', 'seconds' => 6.2, 'weight_kb' => 4700, 'imprint' => 'Angaben gemäß § 5 TMG'], 'Haiger');
$keys = array_column($fs, 'key');
foreach (['ssl_invalid', 'slow', 'heavy', 'no_viewport', 'system', 'old_year', 'title_generic', 'no_desc', 'no_h1', 'img_alt', 'form_maybe', 'no_tel', 'no_privacy', 'tmg', 'third_party'] as $k) {
    if (!in_array($k, $keys, true)) check("Befund fehlt: $k", false);
}
check('Website-Check findet die typischen Probleme', count(array_intersect(['ssl_invalid', 'slow', 'heavy', 'no_viewport', 'title_generic', 'no_h1', 'img_alt', 'form_maybe', 'no_tel', 'tmg', 'third_party'], $keys)) === 11);
check('WordPress erkannt, kein Impressum-Fehlalarm', in_array('Gebaut mit WordPress.', array_column($fs, 'text'), true) && !in_array('no_imprint', $keys, true));
$good = LeadCheck::analyze('<html lang="de"><head><title>Dachdecker in Haiger | Dach Muster</title><meta name="viewport" content="width=device-width"><meta name="description" content="x"></head><body><h1>Dach</h1>'
    . '<form><input type="email"><textarea></textarea></form><a href="tel:+49">Anrufen</a><a href="mailto:a@b.de">Mail</a><a href="/impressum">Impressum</a><a href="/datenschutz">Datenschutz</a></body></html>',
    'https://x.de/', ['https' => 'ok', 'seconds' => 0.8, 'weight_kb' => 600], 'Haiger');
check('Gute Seite: keine Probleme, nur Lob', !array_filter($good, fn($f) => in_array($f['level'], ['bad', 'warn'], true)) && in_array('form_ok', array_column($good, 'key'), true));
$sug = LeadCheck::suggested($fs);
check('Vorschlag für die Mail: max. 4, Probleme zuerst, ohne Rechtliches', count($sug) === 4 && !array_intersect($sug, ['tmg', 'third_party', 'no_privacy']) && in_array($sug[0], ['ssl_invalid', 'slow', 'heavy', 'no_viewport', 'title_generic'], true));

Db::update('leads', ['check_json' => json_encode(['ok' => true, 'url' => 'https://www.dach-muster.de/', 'error' => '', 'stats' => [], 'findings' => $fs]), 'findings_selected' => 'no_tel,slow'], (int)$ld['id']);
$ld = Leads::find((int)$ld['id']);
$tp = Leads::templates();
$mailText = Leads::fill($tp['first']['body'], $ld, 'Marcel Löffler');
check('Anrede mit Nachname', str_starts_with($mailText, 'Guten Tag Herr Muster,'));
check('Befunde und Bezug eingesetzt', str_contains($mailText, '– Die Seite braucht lange zum Laden') && str_contains($mailText, '– Die Telefonnummer ist am Handy') && str_contains($mailText, 'Notdienst ist online kaum sichtbar'));
check('Ohne Demo-Link fällt der Demo-Absatz weg', !str_contains($mailText, 'klickbare Demo') && !str_contains($mailText, '{demo_link}') && str_contains($mailText, 'kurzes Gespräch'));
check('Ohne Anrede-Daten: „Guten Tag,“', str_starts_with(Leads::fill('{anrede}', ['contact_name' => '', 'salutation' => ''] + $ld, 'x'), 'Guten Tag,'));

Leads::saveDemo($ld, 'dach.rootelio.de/konzept.html', 'online', (int)$owner['id']);
$ld = Leads::find((int)$ld['id']);
check('Demo online setzt Datum, Link und Spalte', $ld['demo_url'] === 'https://dach.rootelio.de/konzept.html' && $ld['demo_online_at'] !== null && $ld['stage'] === 'demo_online');
check('Mit Demo-Link steht der Absatz drin', str_contains(Leads::fill($tp['first']['body'], $ld, 'M'), "klickbare Demo gebaut:\nhttps://dach.rootelio.de/konzept.html"));

$caught = '';
try { Leads::send($ld, 'marcel', 'first', 'Hallo {betrieb}', 'Text', $me); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Unersetzte Platzhalter blockieren das Senden', str_contains($caught, '{betrieb}'));
@unlink(getenv('WERKBANK_MAIL_CAPTURE'));
Leads::send($ld, 'marcel', 'first', 'Ein Vorschlag für Dach Muster', $mailText, $me);
$sent = quoted_printable_decode((string)@file_get_contents(getenv('WERKBANK_MAIL_CAPTURE')));
$ld = Leads::find((int)$ld['id']);
check('Mail gesendet, mit Abmelde-Zeile', str_contains($sent, 'info@dach-muster.de') && str_contains($sent, 'keine weiteren Nachrichten'));
check('Nach dem Senden: Angeschrieben + Datum + Verlauf', $ld['stage'] === 'contacted' && $ld['contacted_at'] !== null && (int)Db::value("SELECT COUNT(*) FROM lead_events WHERE lead_id = ? AND type = 'mail'", [$ld['id']]) === 1);

check('Noch nichts fällig direkt nach dem Senden', !array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$ld['id']));
Db::update('leads', ['contacted_at' => date('Y-m-d H:i:s', time() - 8 * 86400), 'demo_online_at' => date('Y-m-d H:i:s', time() - 31 * 86400)], (int)$ld['id']);
$kinds = array_column(array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$ld['id']), 'kind');
check('Nach 7 Tagen: Nachfassen fällig, nach 30 Tagen: Demo löschen', in_array('followup', $kinds, true) && in_array('demo', $kinds, true));
$ans = Tickets::create(['account' => 'info', 'source' => 'mail', 'subject' => 'Re: Ein Vorschlag', 'email' => 'info@dach-muster.de', 'name' => 'Jonas']);
$kinds = array_column(array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$ld['id']), 'kind');
check('Antwort eingegangen: kein Nachfassen mehr, Hinweis „Antwort da“', !in_array('followup', $kinds, true) && in_array('answer', $kinds, true));
$tk = Leads::toTicket(Leads::find((int)$ld['id']), $me);
$ld = Leads::find((int)$ld['id']);
check('Wird Ticket: verknüpft die Antwort statt doppelt anzulegen', (int)$tk['id'] === (int)$ans['id'] && (int)$ld['ticket_id'] === (int)$ans['id'] && $ld['stage'] === 'talk');
check('Ticket bekommt Notiz mit Demo und Befunden', (bool)Db::value("SELECT COUNT(*) FROM ticket_events WHERE ticket_id = ? AND type = 'note' AND body LIKE '%dach.rootelio.de%' AND body LIKE '%Befunde%'", [$ans['id']]));
check('Mit Gespräch keine Lösch-Erinnerung mehr', !array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$ld['id']));

[$l2] = Leads::save(null, ['company' => 'Gerüst Nein', 'email' => 'chef@geruest-nein.de', 'website' => 'geruest-nein.de'], (int)$owner['id']);
Leads::drop($l2, true, 'hat schon jemanden', (int)$owner['id']);
check('Kein Interesse → Sperrliste, nur Prüfwerte gespeichert', Leads::find((int)$l2['id'])['blocked'] == 1 && Leads::isBlocked('', 'https://www.geruest-nein.de')
    && !Db::value("SELECT COUNT(*) FROM lead_blocklist WHERE hash LIKE '%geruest%'"));
[$l3] = Leads::save(null, ['company' => 'Gerüst Nein (neu angelegt)', 'email' => 'buero@geruest-nein.de'], (int)$owner['id']);
check('Neuer Lead derselben Firma wird als gesperrt erkannt (über die Domain)', (int)$l3['blocked'] === 1);
$caught = '';
try { Leads::send($l3, 'marcel', 'first', 'x', 'y', $me); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Gesperrte Betriebe können nicht angeschrieben werden', str_contains($caught, 'Sperrliste'));
check('Freemail-Domains sperren nicht alle', !Leads::isBlocked('jemand@gmail.com', '') && (Leads::block('a@gmail.com', '') === 1) && !Leads::isBlocked('b@gmail.com', ''));
Leads::unblock('', 'geruest-nein.de');
check('Entsperren hebt die Kennzeichnung wieder auf', (int)Leads::find((int)$l3['id'])['blocked'] === 0);

Db::update('leads', ['last_activity_at' => date('Y-m-d H:i:s', strtotime('-13 months'))], (int)$l2['id']);
$purged = Leads::purgeOld();
check('Alte Leads ohne Gespräch werden gelöscht, mit Ticket bleiben sie', $purged === 1 && !Leads::find((int)$l2['id']) && Leads::find((int)$ld['id']) !== null);
check('Sperrliste bleibt nach dem Löschen bestehen', Leads::isBlocked('chef@geruest-nein.de', ''));

/* ═════════════ Demo-Generator ═════════════ */
echo "\nDemo-Generator\n";
check('Vorlage aus Branche raten', DemoKit::guessPreset('Dachdecker') === 'dach' && DemoKit::guessPreset('Schornsteinfeger') === 'schornstein'
    && DemoKit::guessPreset('Gerüstbau') === 'geruest' && DemoKit::guessPreset('Elektriker') === 'handwerk');
check('Ordnername: sauber und ohne Rechtsform', DemoKit::slug('Müller & Söhne GmbH') === 'mueller-soehne' && DemoKit::slug('  ') === 'demo');
[$dl] = Leads::save(null, ['company' => 'Dach Beispiel GmbH', 'trade' => 'Dachdecker', 'city' => 'Herborn', 'contact_name' => 'Jonas Beispiel', 'salutation' => 'Herr',
    'website' => 'dach-beispiel.de', 'email' => 'info@dach-beispiel.de', 'phone' => '02772 1234'], (int)$owner['id']);
Db::update('leads', ['check_json' => json_encode(['ok' => true, 'url' => 'https://dach-beispiel.de/', 'error' => '', 'stats' => [], 'findings' => $fs])], (int)$dl['id']);
$dl = Leads::find((int)$dl['id']);
$demo = DemoKit::create($dl, '', $me);
$dd = DemoKit::data($demo);
check('Demo anlegen: Vorlage geraten, Daten aus dem Lead, Spalte „Demo in Arbeit“', $demo['preset'] === 'dach' && $demo['slug'] === 'dach-beispiel'
    && $dd['company'] === 'Dach Beispiel GmbH' && $dd['phone'] === '02772 1234' && Leads::find((int)$dl['id'])['stage'] === 'demo_wip');
check('Befunde aus dem Website-Check vorausgefüllt, ohne „gut“-Punkte', $dd['findings'] !== '' && !str_contains($dd['findings'], 'verschlüsselt (https).'));
check('Zweite Demo mit gleichem Namen bekommt eigenen Ordner', DemoKit::uniqueSlug('Dach Beispiel') === 'dach-beispiel-2');
$in = ['company' => 'Dach Beispiel', 'tagline' => 'Dachdeckermeister', 'city' => 'Herborn', 'phone' => '02772 1234', 'colors' => ['#112233', 'nope', '#AABBCC'],
    'headline' => 'Test <b>Überschrift</b>', 'findings' => "Kein Formular\nTitel ohne Ort", 'services' => "Dach | Neu und alt\nRinne |", 'urgent' => '1'] + $dd;
$dd2 = DemoKit::fromInput($in, $dd);
check('Farben werden geprüft', $dd2['colors'] === ['#112233', $dd['colors'][1], '#aabbcc']);
$demo = DemoKit::update($demo, $dd2, 'dach-beispiel');
$files = DemoKit::build($demo);
check('Demo enthält alle Seiten und Dateien', !array_diff(['index.html', 'buero.html', 'konzept.html', 'website.html', 'demo-config.js', 'theme.css', 'api.php', 'data/demo.json', '.htaccess', 'data/.htaccess', 'kunde.js', 'buero.js', 'store.js'], array_keys($files)));
check('Konzept: Text wird escaped, Befunde als Liste', str_contains($files['konzept.html'], 'Test &lt;b&gt;Überschrift&lt;/b&gt;') && str_contains($files['konzept.html'], '<li>Titel ohne Ort</li>'));
check('Alle Seiten mit noindex', count(array_filter(['index.html', 'buero.html', 'konzept.html', 'website.html'], fn($f) => str_contains($files[$f], 'noindex, nofollow'))) === 4);
check('Notfall-Kachel bei Dachdeckern ganz oben', strpos($files['index.html'], 'tile--urgent') < strpos($files['index.html'], 'data-type="dach"'));
$cfgJs = json_decode(substr(trim($files['demo-config.js']), strpos($files['demo-config.js'], '{'), -1), true);
check('Konfiguration fürs Frontend: Typen, Beispiele, Ort eingesetzt', isset($cfgJs['types']['notfall'], $cfgJs['types']['klempner']) && $cfgJs['urgent'] === 'notfall' && $cfgJs['seeds'][0]['ort'] === 'Herborn');
check('Platzhalter in Texten ersetzt', !str_contains($files['website.html'] . $files['konzept.html'] . $files['demo-config.js'], '{city}') && str_contains($files['website.html'], 'Herborn'));
check('Leistungen aus „Titel | Text“', str_contains($files['website.html'], '<b>Dach</b><p>Neu und alt</p>') && str_contains($files['website.html'], '<b>Rinne</b></div>'));
check('Theme-Farben', str_contains($files['theme.css'], '--t-main: #112233') && str_contains($files['theme.css'], '--t-cta: #aabbcc'));
check('Telefonnummer als tel:-Link', str_contains($files['index.html'], 'href="tel:+4927721234"'));
$hw = DemoKit::config(['preset' => 'handwerk', 'type_lines' => "Elektro | Leitungen, Steckdosen\nSmart Home\nElektro", 'urgent' => false, 'city' => '', 'company' => 'X', 'phone' => '', 'tagline' => '']);
check('Handwerk: Anfragearten aus Zeilen, doppelte Schlüssel eindeutig', array_keys($hw['types']) === ['elektro', 'smart-home', 'elektrox'] && $hw['urgent'] === null && count($hw['seeds']) === 3);
$hw2 = DemoKit::config(['preset' => 'handwerk', 'type_lines' => 'Maler', 'urgent' => true, 'city' => 'Wetzlar', 'company' => 'X', 'phone' => '', 'tagline' => '']);
check('Handwerk: Notfall optional, Beispiele im eigenen Ort', array_key_first($hw2['types']) === 'notfall' && $hw2['urgent'] === 'notfall' && $hw2['seeds'][0]['ort'] === 'Wetzlar');

$png = imagecreatetruecolor(2400, 1200); imagefill($png, 0, 0, imagecolorallocate($png, 30, 60, 90));
imagepng($png, "$tmp/hero.png");
DemoKit::storeImage((int)$demo['id'], 'hero', ['error' => UPLOAD_ERR_OK, 'size' => filesize("$tmp/hero.png"), 'tmp_name' => "$tmp/hero.png", 'name' => 'x.png'], (int)$owner['id']);
$imgs = DemoKit::images((int)$demo['id']);
$hsz = getimagesizefromstring((string)Db::value('SELECT data FROM files WHERE id = ?', [$imgs['hero']['id']]));
check('Titelbild wird verkleinert gespeichert', isset($imgs['hero']) && $hsz[0] === 1600 && $hsz[1] === 800);
$caught = '';
file_put_contents("$tmp/fake.png", '<?php echo 1;');
try { DemoKit::storeImage((int)$demo['id'], 'logo', ['error' => UPLOAD_ERR_OK, 'size' => 13, 'tmp_name' => "$tmp/fake.png", 'name' => 'fake.png'], (int)$owner['id']); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Kein Bild → abgelehnt', $caught !== '' && !isset(DemoKit::images((int)$demo['id'])['logo']));

$demo = DemoKit::find((int)$demo['id']);
$url = DemoKit::deploy($demo, (int)$owner['id']);
$ddir = "$siteDir/demo/dach-beispiel";
check('Veröffentlichen: Ordner unter /demo mit allen Dateien', $url === 'https://rootelio.de/demo/dach-beispiel/konzept.html' && is_file("$ddir/konzept.html") && is_file("$ddir/img/hero.png") && is_file("$ddir/.rootelio-demo"));
check('/demo hat eigene .htaccess (Schrägstrich, noindex, Regeln der Website aus)', str_contains((string)@file_get_contents("$siteDir/demo/.htaccess"), 'DirectorySlash On') && str_contains((string)@file_get_contents("$siteDir/demo/.htaccess"), 'RewriteEngine On') && str_contains((string)@file_get_contents("$siteDir/demo/.htaccess"), 'noindex'));
$dl = Leads::find((int)$dl['id']);
check('Lead: Demo online mit Link, Spalte „Demo online“', $dl['demo_url'] === $url && $dl['demo_online_at'] !== null && $dl['stage'] === 'demo_online');
$out = (function () use ($ddir) { $_SERVER['REQUEST_METHOD'] = 'GET'; return shell_exec('cd ' . escapeshellarg($ddir) . ' && php -r ' . escapeshellarg('$_SERVER["REQUEST_METHOD"]="GET"; include "api.php";') . ' 2>/dev/null'); })();
$api = json_decode((string)$out, true);
check('api.php der Demo liefert die Beispielanfragen', ($api['ok'] ?? false) && count($api['items']) === 4 && $api['items'][0]['type'] === 'notfall' && $api['items'][0]['ort'] === 'Herborn');
mkdir("$siteDir/demo/fremd");
$other = DemoKit::find((int)$demo['id']); $other['slug'] = 'fremd'; $other['id'] = 999;
$caught = '';
try { DemoKit::deploy($other, (int)$owner['id']); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Fremde Ordner werden nicht überschrieben', str_contains($caught, 'gehört nicht'));
$bad = DemoKit::find((int)$demo['id']); $bad['slug'] = '../x';
check('Ungültiger Ordnername wird nicht gelöscht', DemoKit::remove($bad, (int)$owner['id']) === false && is_dir($ddir));
Db::update('demos', ['status' => 'online'], (int)$demo['id']);
check('Löschen entfernt den Ordner und markiert den Lead', DemoKit::remove(DemoKit::find((int)$demo['id']), (int)$owner['id']) && !is_dir($ddir) && Leads::find((int)$dl['id'])['demo_deleted_at'] !== null);
check('robots.txt der Website sperrt /demo/', str_contains((string)@file_get_contents("$siteDir/robots.txt"), 'Disallow: /demo/') || !is_file("$siteDir/robots.txt"));
DemoKit::purge(DemoKit::find((int)$demo['id']), (int)$owner['id']);
check('Demo ganz entfernen löscht auch die Bilder', !DemoKit::forLead((int)$dl['id']) && !Db::value("SELECT COUNT(*) FROM files WHERE owner_type = 'demo'"));

/* ═════════════ Betreuungs-Monitor ═════════════ */
echo "\nBetreuung\n";
$ok = ['ok' => 1, 'ssl_days' => 80, 'form' => 1, 'error' => ''];
$down = ['ok' => 0, 'ssl_days' => null, 'form' => null, 'error' => 'Die Seite war nicht erreichbar.'];
$e1 = Care::evaluate('', $down, $ok);
check('Ein einzelner Fehler meldet noch nichts', $e1['alert'] === '' && !$e1['messages']);
$e2 = Care::evaluate('', $down, $down);
check('Zweimal nicht erreichbar → Warnung', $e2['alert'] === 'down' && str_contains($e2['messages'][0], 'nicht erreichbar'));
$e3 = Care::evaluate('down', $down, $down);
check('Weiter down → keine zweite Mail', $e3['alert'] === 'down' && !$e3['messages']);
$e4 = Care::evaluate('down', $ok, $down);
check('Wieder da → Entwarnung', $e4['alert'] === '' && str_contains($e4['messages'][0], 'wieder erreichbar'));
$e5 = Care::evaluate('', ['ssl_days' => 9] + $ok, $ok);
check('SSL läuft bald ab → Warnung mit Tagen', $e5['alert'] === 'ssl' && str_contains($e5['messages'][0], '9 Tagen'));
$e6 = Care::evaluate('', ['form' => 0] + $ok, $ok);
$e7 = Care::evaluate('form', ['form' => 0] + $ok, ['form' => 0] + $ok);
check('Formular verschwunden → Warnung, bleibt bis es wieder da ist', $e6['alert'] === 'form' && $e7['alert'] === 'form' && !$e7['messages']);
check('Formular-Erkennung', Care::hasForm('<form><input type="email"><textarea></textarea></form>') && !Care::hasForm('<form role="search"><input name="q"></form>'));

$cust = Db::insert('customers', ['ref' => 'K-T-1', 'name' => 'Frau Kundin', 'company' => 'Kundin GmbH', 'email' => 'kundin@example.com', 'created_at' => now(), 'updated_at' => now()]);
$cp = Projects::create(['title' => 'Website Kundin', 'customer_id' => $cust], $me);
Db::update('projects', ['live_url' => 'https://kundin.example', 'monitor' => 1], $cp);
$prevMonth = date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
foreach ([[1, 800, 60], [1, 1200, 59], [0, 0, null], [1, 1000, 58]] as $i => [$okv, $ms, $ssl]) {
    Db::insert('site_checks', ['project_id' => $cp, 'checked_at' => "$prevMonth-1" . $i . ' 10:00:00', 'ok' => $okv, 'status' => $okv ? 200 : 0, 'ms' => $ms, 'ssl_days' => $ssl, 'form' => $okv ? 1 : null, 'error' => $okv ? '' : 'weg']);
}
$st = Care::stats($cp, $prevMonth);
check('Monatszahlen: Erreichbarkeit, Ladezeit, Ausfälle, SSL', $st['checks'] === 4 && $st['uptime'] == 75.0 && $st['avg_ms'] === 1000 && $st['incidents'] === 1 && $st['ssl']['days'] === 58 && $st['form'] === 1);
Db::insert('time_entries', ['project_id' => $cp, 'user_id' => $owner['id'], 'started_at' => "$prevMonth-05 09:00:00", 'ended_at' => "$prevMonth-05 10:00:00", 'minutes' => 60, 'note' => 'Plugins aktualisiert', 'created_at' => now()]);
@unlink(getenv('WERKBANK_MAIL_CAPTURE'));
check('Monatsanfang: ein Entwurf pro überwachter Website', Care::ensureReports() === 1 && Care::ensureReports() === 0);
$rep = Db::one('SELECT * FROM care_reports WHERE project_id = ?', [$cp]);
check('Team bekommt Hinweis auf die Entwürfe', str_contains(quoted_printable_decode((string)@file_get_contents(getenv('WERKBANK_MAIL_CAPTURE'))), 'Monatsbericht'));
check('„Erledigt“ aus Zeiteinträgen vorbelegt', str_contains((string)$rep['done_text'], '- Plugins aktualisiert'));
[$subj, $body] = Care::compose($rep, Db::one('SELECT * FROM projects WHERE id = ?', [$cp]), 'Marcel Löffler');
check('Bericht: Betreff, Anrede, Zahlen, Erledigtes', str_contains($subj, Care::monthLabel($prevMonth)) && str_starts_with($body, 'Guten Tag Frau Kundin,')
    && str_contains($body, '75,0 %') && str_contains($body, '1,0 Sekunden') && str_contains($body, '• Plugins aktualisiert') && str_contains($body, 'Marcel Löffler'));
check('Empfänger: Kunden-Mail, außer abweichend eingetragen', Care::recipient(Db::one('SELECT * FROM projects WHERE id = ?', [$cp])) === 'kundin@example.com');
@unlink(getenv('WERKBANK_MAIL_CAPTURE'));
Care::send($rep, 'marcel', 'kundin@example.com', $me);
$rep = Db::one('SELECT * FROM care_reports WHERE id = ?', [$rep['id']]);
check('Senden: Mail raus, Status gesendet, Notiz im Projekt', $rep['status'] === 'sent' && str_contains((string)@file_get_contents(getenv('WERKBANK_MAIL_CAPTURE')), 'kundin@example.com')
    && (bool)Db::value("SELECT COUNT(*) FROM project_notes WHERE project_id = ? AND title LIKE 'Monatsbericht%'", [$cp]));
$caught = '';
try { Care::send($rep, 'marcel', 'kundin@example.com', $me); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Kein doppeltes Senden', str_contains($caught, 'schon gesendet'));

/* ═════════════ Inhalte-Sammler ═════════════ */
echo "\nInhalte-Sammler\n";
$cr = Content::create($cp, ['logo', 'about', 'gibtsnicht'], "Team-Fotos | einzeln\n", '', $me);
$ci = Content::items((int)$cr['id']);
check('Link mit Checkliste: Standardpunkte + eigene', strlen($cr['token']) === 32 && array_column($ci, 'label') === ['Logo', 'Über uns', 'Team-Fotos'] && $ci[2]['hint'] === 'einzeln');
check('Link ist über den Token auffindbar', Content::byToken($cr['token'])['id'] === $cr['id'] && Content::byToken(str_repeat('0', 32)) === null);
file_put_contents("$tmp/logo.png", file_get_contents("$tmp/hero.png"));
file_put_contents("$tmp/evil.php", '<?php');
$errs = Content::saveItem($cr, $ci[0], 'ignoriert', true, [
    ['name' => 'logo.png', 'error' => UPLOAD_ERR_OK, 'size' => filesize("$tmp/logo.png"), 'tmp_name' => "$tmp/logo.png"],
    ['name' => 'evil.php', 'error' => UPLOAD_ERR_OK, 'size' => 5, 'tmp_name' => "$tmp/evil.php"],
]);
$files = Content::files((int)$cr['id']);
check('Upload: Bild ja, PHP nein', count($files[(int)$ci[0]['id']] ?? []) === 1 && count($errs) === 1 && str_contains($errs[0], 'evil.php'));
Content::saveItem($cr, $ci[1], "Seit 1990 im Familienbesitz.\r\nDrei Leute.", false, []);
$ci = Content::items((int)$cr['id']);
check('Text gespeichert, Logo-Punkt ignoriert Text', $ci[1]['text'] === "Seit 1990 im Familienbesitz.\nDrei Leute." && $ci[0]['text'] === '' && (int)$ci[0]['done'] === 1);
$pg = Content::progress($ci, $files);
check('Fortschritt: 1 erledigt, 1 angefangen, 3 gesamt', $pg['done'] === 1 && $pg['some'] === 1 && $pg['total'] === 3 && $pg['percent'] === 30);
check('Neu vom Kunden erscheint auf der Übersicht', (bool)array_filter(Content::fresh(), fn($r) => (int)$r['id'] === (int)$cr['id']));
$fid = (int)$files[(int)$ci[0]['id']][0]['id'];
$other = Content::create($cp, ['logo'], '', '', $me);
check('Dateien nur über den eigenen Link löschbar', !Content::deleteFile($other, $fid) && Content::deleteFile($cr, $fid));
check('Mehrere Dateien aus $_FILES werden zerlegt', count(Content::uploadList(['name' => ['a', 'b'], 'type' => ['', ''], 'tmp_name' => ['', ''], 'error' => [4, 4], 'size' => [0, 0]])) === 2);
Content::delete($cr);
check('Link löschen entfernt Punkte und Dateien', !Content::byToken($cr['token']) && !Db::value('SELECT COUNT(*) FROM content_items WHERE request_id = ?', [$cr['id']]));


echo "\nBrief-Modus\n";
$qrOk = true;
foreach (['A', 'https://rootelio.de/demo/dach-beispiel/konzept.html', str_repeat('x', 150)] as $t) {
    $m = Qr::matrix($t); $n = count($m);
    $finder = fn($x, $y) => $m[$y][$x] && $m[$y][$x + 6] && $m[$y + 6][$x] && !$m[$y + 1][$x + 1] && $m[$y + 3][$x + 3];
    if (($n - 17) % 4 !== 0 || !$finder(0, 0) || !$finder($n - 7, 0) || !$finder(0, $n - 7) || !$m[$n - 8][8]) $qrOk = false;
}
check('QR-Code: Größe, Suchmuster und dunkles Modul stimmen (Version 1–8)', $qrOk && count(Qr::matrix('A')) === 21);
check('QR-Code: bekannte Matrix für rootelio.de (mit externem Decoder geprüft)', md5(json_encode(Qr::matrix('https://rootelio.de'))) === '0255c20ebfe1827cee41f0da903fb59e');
$caught = '';
try { Qr::matrix(str_repeat('y', 300)); } catch (InvalidArgumentException $ex) { $caught = $ex->getMessage(); }
check('QR-Code: zu lange Texte werden abgelehnt', $caught !== '');

[$bl] = Leads::save(null, ['company' => 'Brief Beispiel GmbH', 'trade' => 'Dachdecker', 'city' => 'Herborn', 'contact_name' => 'Eva Brief', 'salutation' => 'Frau',
    'website' => 'brief-beispiel.de'], (int)$owner['id']);
[, $err] = Leads::save($bl, ['company' => 'Brief Beispiel GmbH', 'zip' => '3574'], (int)$owner['id']);
check('PLZ wird geprüft', isset($err['zip']));
check('Ohne Anschrift: Brief fehlt was', Leads::missingAddress($bl));
$caught = '';
try { Leads::letterPdf($bl, 'Betreff', 'Text'); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('PDF ohne Anschrift wird verweigert', str_contains($caught, 'Anschrift'));
[$bl] = Leads::save($bl, ['company' => 'Brief Beispiel GmbH', 'trade' => 'Dachdecker', 'city' => 'Herborn', 'contact_name' => 'Eva Brief', 'salutation' => 'Frau',
    'website' => 'brief-beispiel.de', 'street' => 'Musterweg 1', 'zip' => '35745'], (int)$owner['id']);
check('Anschrift fürs Fenster: Firma, „Frau“, Straße, PLZ Ort', Leads::address($bl) === ['Brief Beispiel GmbH', 'Frau Eva Brief', 'Musterweg 1', '35745 Herborn']);
check('Herkunft der Daten: ohne Angabe das Impressum der Website', str_contains(Leads::sourceText($bl), 'Impressum Ihrer Website brief-beispiel.de'));
Db::update('leads', ['demo_url' => 'https://rootelio.de/demo/brief-beispiel/konzept.html'], (int)$bl['id']);
$bl = Leads::find((int)$bl['id']);
$lt = Leads::channelTemplates('letter');
check('Zwei Brief-Vorlagen und zwei Mail-Vorlagen', array_keys($lt) === ['first', 'followup'] && array_keys(Leads::channelTemplates('mail')) === ['first', 'followup']);
$lbody = Leads::fill($lt['first']['body'], $bl, 'Marcel Löffler');
check('Brief: Anrede „Guten Tag Frau Brief,“ und Demo-Link als eigene Zeile', str_starts_with($lbody, 'Guten Tag Frau Brief,') && str_contains($lbody, "\nhttps://rootelio.de/demo/brief-beispiel/konzept.html\n"));
$pdf = Leads::letterPdf($bl, 'Ein Vorschlag', $lbody);
check('Brief-PDF wird erzeugt (eine Seite)', str_starts_with($pdf, '%PDF-1.4') && substr_count($pdf, '/Type /Page ') === 1);
check('Datenschutz-Hinweis nennt Quelle, Rechtsgrundlage, Frist und Widerspruch', ($pn = Leads::privacyNote($bl, Docs::company())) && str_contains($pn, 'Impressum') && str_contains($pn, 'Art. 6 Abs. 1 lit. f') && str_contains($pn, '12 Monaten') && str_contains(Leads::OBJECTION, 'Art. 21'));
$caught = '';
try { Leads::markLetter($bl, 'first', 'Betreff', 'Hallo {betrieb}', $me); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Brief mit offenem Platzhalter wird nicht vermerkt', str_contains($caught, '{betrieb}'));
Leads::markLetter($bl, 'first', 'Ein Vorschlag', $lbody, $me);
$bl = Leads::find((int)$bl['id']);
check('Brief vermerkt: Spalte „Angeschrieben“, Kanal Brief, Verlauf', $bl['stage'] === 'contacted' && $bl['channel'] === 'letter' && $bl['contacted_at']
    && Db::value("SELECT COUNT(*) FROM lead_events WHERE lead_id = ? AND type = 'letter'", [$bl['id']]) == 1);
Db::update('leads', ['contacted_at' => date('Y-m-d H:i:s', time() - 9 * 86400)], (int)$bl['id']);
$due = array_values(array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$bl['id'] && $d['kind'] === 'followup'));
check('Nachfass-Erinnerung sagt „Brief verschickt“', $due && str_contains($due[0]['why'], 'Brief verschickt'));
Leads::block('', 'brief-beispiel.de');
$caught = '';
try { Leads::letterPdf(Leads::find((int)$bl['id']), 'x', 'y'); } catch (RuntimeException $ex) { $caught = $ex->getMessage(); }
check('Sperrliste gilt auch für Briefe', str_contains($caught, 'Sperrliste'));
check('Abschnitt für die Datenschutzerklärung mit Widerspruch', str_contains(Leads::privacySection(), 'Art. 21 Abs. 2 DSGVO') && str_contains(Leads::privacySection(), 'Art. 6 Abs. 1 lit. f'));

echo "\n$pass bestanden, $fail fehlgeschlagen\n";
exec('rm -r ' . escapeshellarg($tmp));
exit($fail ? 1 : 0);

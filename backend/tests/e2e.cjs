const { chromium } = require('playwright');
const crypto = require('crypto');
const { execSync } = require('child_process');
const fs = require('fs');
const B = 'http://127.0.0.1:8090';
const OUT = process.env.E2E_OUT || __dirname;
let ok = 0, bad = 0;
const check = (n, c) => { c ? ok++ : bad++; console.log((c ? '  ✓ ' : '  ✗ ') + n); };

function b32(s) { const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; let bits = ''; for (const c of s.replace(/\s/g, '')) bits += A.indexOf(c).toString(2).padStart(5, '0'); const out = []; for (let i = 0; i + 8 <= bits.length; i += 8) out.push(parseInt(bits.slice(i, i + 8), 2)); return Buffer.from(out); }
function totp(secret, offset = 0) { const step = Math.floor(Date.now() / 30000) + offset; const msg = Buffer.alloc(8); msg.writeUInt32BE(step, 4); const h = crypto.createHmac('sha1', b32(secret)).update(msg).digest(); const o = h[19] & 15; const n = ((h[o] & 127) << 24) | (h[o + 1] << 16) | (h[o + 2] << 8) | h[o + 3]; return String(n % 1e6).padStart(6, '0'); }
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function waitNextStep() { const ms = 30000 - (Date.now() % 30000) + 300; await sleep(ms); }

async function login(page, email, pw, secretRef) {
  await page.goto(B + '/login');
  await page.fill('#email', email); await page.fill('#password', pw);
  await page.click('button[type=submit]');
  await page.waitForURL('**/login/2fa');
  if (await page.locator('.secret').count()) secretRef.s = (await page.textContent('.secret')).replace(/\s/g, '');
  await page.fill('#code', totp(secretRef.s));
  await page.click('button[type=submit]');
  await page.waitForLoadState();
}

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1360, height: 900 } });
  const page = await ctx.newPage();
  const errors = [];
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  page.on('pageerror', (e) => errors.push(e.message));

  console.log('Einrichtung & Anmeldung');
  await page.goto(B + '/setup');
  await page.fill('#token', 'setup-token-12345'); await page.fill('#name', 'Marcel Löffler');
  await page.fill('#email', 'marcel@rootelio.de'); await page.fill('#password', 'kurz'); await page.evaluate(() => document.querySelector('#password').removeAttribute('minlength'));
  await page.click('button[type=submit]');
  check('Zu kurzes Passwort abgelehnt', (await page.textContent('.flash--error')).includes('12 Zeichen'));
  await page.fill('#token', 'setup-token-12345'); await page.fill('#password', 'ein langes sicheres passwort');
  await page.click('button[type=submit]');
  await page.waitForURL('**/login');
  const owner = { s: '' };
  await page.fill('#email', 'marcel@rootelio.de'); await page.fill('#password', 'falsch-falsch-falsch');
  await page.click('button[type=submit]');
  check('Falsches Passwort abgelehnt', (await page.textContent('.flash--error')).includes('falsch'));
  await page.goto(B + '/');
  check('Ohne Login kein Zugriff', page.url().endsWith('/login'));
  await page.goto(B + '/login');
  await page.fill('#email', 'marcel@rootelio.de'); await page.fill('#password', 'ein langes sicheres passwort');
  await page.click('button[type=submit]');
  await page.waitForURL('**/login/2fa');
  await page.goto(B + '/tickets');
  check('Nach Passwort, aber vor 2FA: kein Zugriff', page.url().endsWith('/login/2fa'));
  owner.s = (await page.textContent('.secret')).replace(/\s/g, '');
  await page.screenshot({ path: OUT + '/01-2fa.png' });
  await page.fill('#code', '000000'); await page.click('button[type=submit]');
  check('Falscher 2FA-Code abgelehnt', (await page.textContent('.flash--error')).includes('Code'));
  await page.fill('#code', totp(owner.s)); await page.click('button[type=submit]');
  await page.waitForURL(B + '/');
  check('Mit 2FA eingeloggt → Übersicht', (await page.textContent('h1')).includes('Marcel'));

  console.log('Postfächer');
  await page.goto(B + '/postfaecher');
  await page.click('text=Jetzt abgleichen');
  const flash = await page.textContent('.flash');
  console.log('    ' + flash.trim());
  check('Abgleich-Ergebnis angezeigt', flash.includes('info@') && flash.includes('marcel@'));
  await page.goto(B + '/tickets');
  check('Schreinerei-Anfrage ist Ticket', await page.locator('text=Anna Schreiner').count() > 0);
  check('Newsletter ist KEIN Ticket', await page.locator('text=10 besten Tipps').count() === 0);
  await page.screenshot({ path: OUT + '/02-tickets.png' });
  await page.goto(B + '/sonstiges');
  check('Newsletter unter Sonstiges', await page.locator('text=10 besten Tipps').count() > 0);

  console.log('Ticket bearbeiten & antworten');
  await page.goto(B + '/tickets');
  await page.click('text=Anna Schreiner');
  const ticketUrl = page.url();
  const ref = (await page.textContent('.ref')).match(/RT-\d{2}-\d{4}/)[0];
  await page.selectOption('#snippet', { label: 'Erstgespräch vorschlagen' });
  check('Textbaustein mit Vorname eingefügt', (await page.inputValue('#body')).startsWith('Hallo Anna,'));
  await page.fill('#body', 'Hallo Anna,\n\ngerne! Passt dir Dienstag 10 Uhr für ein kurzes Gespräch?\n\nViele Grüße\nMarcel');
  await page.click('#antworten button[type=submit]');
  await page.waitForLoadState();
  if (!(await page.locator('.flash').count())) { console.log('DEBUG url', page.url()); console.log((await page.textContent('main')).slice(0, 600)); }
  check('Antwort gesendet', (await page.textContent('.flash')).includes('gesendet'));
  check('Status automatisch „In Klärung“', (await page.textContent('.head .badge')).includes('In Klärung'));
  const mailOut = fs.readFileSync(process.env.E2E_MAIL || OUT + '/mail.txt', 'utf8');
  check('Mail ging an Kundin, mit Ticketnummer im Betreff', mailOut.includes('To: anna@schreinerei-test.de') && mailOut.includes(`[${ref}]`));
  check('Threading: In-Reply-To auf Ursprungsmail', mailOut.includes('In-Reply-To: <anna-1@schreinerei-test.de>'));
  const sent = execSync('doveadm search -u info@rootelio.de mailbox Sent ALL | wc -l').toString().trim();
  check('Kopie im Gesendet-Ordner von info@', sent === '1');
  const ourId = (mailOut.match(/Message-ID: (<[^>]+>)/) || [])[1];

  // Kundin antwortet (ohne Ticketnummer im Betreff – nur Threading)
  fs.writeFileSync(OUT + '/mail4.eml', `From: Anna Schreiner <anna@schreinerei-test.de>\nTo: info@rootelio.de\nSubject: Re: Termin\nDate: ${new Date().toUTCString()}\nMessage-ID: <anna-2@schreinerei-test.de>\nIn-Reply-To: ${ourId}\nReferences: <anna-1@schreinerei-test.de> ${ourId}\nContent-Type: text/plain; charset=UTF-8\n\nDienstag passt super!\n\nAm 29.11. schrieb Marcel:\n> Hallo Anna\n`);
  execSync(`doveadm save -u info@rootelio.de < ${OUT}/mail4.eml`);
  await page.goto(B + '/postfaecher'); await page.click('text=Jetzt abgleichen');
  check('Antwort zugeordnet statt neues Ticket', /info@: 0 neu, 1 zugeordnet/.test(await page.textContent('.flash')));
  await page.goto(ticketUrl);
  check('Antwort im Verlauf, Zitat entfernt', (await page.locator('.msg__body', { hasText: 'Dienstag passt super!' }).count()) === 1 && (await page.locator('.msg__body', { hasText: '> Hallo Anna' }).count()) === 0);
  await page.fill('textarea[name=note]', 'Telefonat: will Online-Anfrageformular + Angebots-PDF.');
  await page.click('form:has(textarea[name=note]) button');
  check('Interne Notiz gespeichert', await page.locator('.event--note', { hasText: 'Online-Anfrageformular' }).count() === 1);
  await page.screenshot({ path: OUT + '/03-ticket.png', fullPage: true });

  console.log('Anhang & Postfach marcel@');
  await page.goto(B + '/tickets?ansicht=alle&postfach=marcel');
  await page.click('text=Bernd Bäcker');
  check('PDF-Anhang am Ticket', await page.locator('.msg__files a', { hasText: 'preise.pdf' }).count() === 1);
  const pdfHref = await page.getAttribute('.msg__files a', 'href');
  const res = await page.request.get(B + pdfHref);
  check('Anhang herunterladbar (PDF)', res.status() === 200 && (await res.body()).toString().startsWith('%PDF'));

  console.log('Website-Formular → Ticket');
  const tok = 'i'.repeat(40);
  const bad1 = execSync(`curl -s -o /dev/null -w '%{http_code}' -X POST ${B}/api/anfrage -H 'X-Intake-Token: falsch' -d '{}'`).toString();
  check('Schnittstelle ohne gültigen Token: 403', bad1 === '403');
  const r = JSON.parse(execSync(`curl -s -X POST ${B}/api/anfrage -H 'X-Intake-Token: ${tok}' -H 'Content-Type: application/json' -d '{"name":"Clara Café","email":"clara@cafe-test.de","company":"Café Clara","topic":"Weiß ich noch nicht","message":"Wir wollen Tischreservierungen online."}'`).toString());
  check('Formular-Anfrage wird Ticket', r.ok === true && /^RT-/.test(r.ref));

  console.log('Ticket → Projekt');
  await page.goto(ticketUrl);
  page.once('dialog', (d) => d.accept());
  await page.click('text=Projekt daraus machen');
  await page.waitForURL('**/projekte/*');
  const projectUrl = page.url();
  check('Projekt angelegt mit Erstgespräch-Vorlage', await page.locator('.note h3', { hasText: 'Erstgespräch' }).count() === 1);
  check('Notizen aus Ticket übernommen', await page.locator('.note__body', { hasText: 'Online-Anfrageformular' }).count() === 1);
  await page.fill('input[name=task]', 'Angebot schreiben'); await page.click('#aufgaben button:has-text("Hinzufügen")');
  check('Aufgabe angelegt', await page.locator('.tasks .tt', { hasText: 'Angebot schreiben' }).count() === 1);
  await page.click('.phases button:has-text("Durchdenken")');
  check('Phase gewechselt', (await page.getAttribute('.phases button:has-text("Durchdenken")', 'aria-pressed')) === 'true');
  await page.screenshot({ path: OUT + '/04-projekt.png', fullPage: true });
  await page.goto(ticketUrl);
  check('Ticket steht auf „Gewonnen“', (await page.textContent('.head .badge')).includes('Gewonnen'));

  console.log('Team & Rechte');
  await page.goto(B + '/team/neu');
  await page.fill('#name', 'Kollege Test'); await page.fill('#email', 'kollege@test.de');
  await page.check('input[name=role][value=support]');
  await page.click('button:has-text("Zugang anlegen")');
  const tempPw = (await page.textContent('.temp-pw')).trim();
  check('Einmal-Passwort angezeigt', tempPw.length >= 12);
  await page.goto(B + '/tickets?ansicht=alle&postfach=marcel'); await page.click('text=Bernd Bäcker');
  const berndUrl = page.url();
  await Promise.all([page.waitForNavigation(), page.selectOption('#assignee_id', { label: 'Kollege Test (Unterstützung)' })]);
  check('Ticket zugewiesen', (await page.locator('.event', { hasText: 'Zugewiesen an Kollege Test' }).count()) === 1);

  const ctx2 = await browser.newContext({ viewport: { width: 1360, height: 900 } });
  const p2 = await ctx2.newPage();
  const sup = { s: '' };
  await login(p2, 'kollege@test.de', tempPw, sup);
  check('Unterstützer eingeloggt (mit eigener 2FA)', p2.url() === B + '/');
  await p2.goto(B + '/tickets?ansicht=alle');
  const rows = await p2.locator('tbody tr').count();
  check('Unterstützer sieht nur das zugewiesene Ticket', rows === 1 && await p2.locator('text=Bernd Bäcker').count() === 1);
  const r1 = await p2.goto(ticketUrl);
  check('Fremdes Ticket: 404', r1.status() === 404);
  const r2 = await p2.goto(B + '/team');
  check('Team-Seite: 403', r2.status() === 403);
  const r3 = await p2.goto(B + '/kunden');
  check('Kunden: 403', r3.status() === 403);
  const r4 = await p2.goto(projectUrl);
  check('Projekt ohne Mitgliedschaft: 404', r4.status() === 404);
  await p2.goto(berndUrl);
  check('Unterstützer ohne Postfach: kein Antwortformular', await p2.locator('#antworten').count() === 0);
  check('…aber interne Notiz möglich', await p2.locator('textarea[name=note]').count() === 1);
  const csrf = await p2.request.post(berndUrl, { form: { do: 'status', status: 'lost' } });
  check('POST ohne CSRF-Token abgelehnt (419)', csrf.status() === 419);
  await p2.screenshot({ path: OUT + '/05-unterstuetzung.png' });

  console.log('Sonstiges');
  check('Keine JS-/CSP-Fehler in der Konsole', errors.length === 0);
  if (errors.length) console.log(errors);
  const m = await ctx.newPage(); await m.setViewportSize({ width: 390, height: 844 });
  await m.goto(B + '/tickets'); await m.screenshot({ path: OUT + '/06-mobil.png' });
  const sw = await m.evaluate(() => document.documentElement.scrollWidth);
  check('Mobil ohne horizontales Scrollen', sw <= 390);
  const cron = execSync(`curl -s -o /dev/null -w '%{http_code}' ${B}/cron/falsch-falsch-falsch-x`).toString();
  check('Cron mit falschem Token: 403', cron === '403');
  const cron2 = execSync(`curl -s ${B}/cron/cron-token-1234567890`).toString();
  check('Cron läuft (Postfach-Abgleich)', cron2.includes('postfaecher'));

  console.log(`\n${ok} bestanden, ${bad} fehlgeschlagen`);
  await browser.close();
  process.exit(bad ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });

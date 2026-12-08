/* Büro-Ansicht der IT-Eventsolutions-Demo: Anfragen nach Veranstaltungsdatum, Doppelbuchungen erkennen, Antwort mit einem Klick */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const WDL = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
  const WDS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
  const TYPES = { feier: 'Feier', firma: 'Firmenevent', openair: 'Open Air', miete: 'Miete', install: 'Installation', reparatur: 'Reparatur' };
  const GROUP = { events: ['feier', 'firma', 'openair'], miete: ['miete'], werkstatt: ['install', 'reparatur'] };
  const ST = { neu: 'Neu', kontakt: 'In Klärung', angebot: 'Angebot raus', gebucht: 'Gebucht', erledigt: 'Erledigt' };
  const ago = (t) => { const s = Date.now() / 1000 - t; if (s < 60) return 'gerade eben'; if (s < 3600) return `vor ${Math.round(s / 60)} Min.`; if (s < 86400) return `vor ${Math.round(s / 3600)} Std.`; const d = Math.round(s / 86400); return d === 1 ? 'gestern' : `vor ${d} Tagen`; };
  const today = () => { const d = new Date(); d.setHours(12, 0, 0, 0); return d; };
  const dateOf = (iso) => new Date(iso + 'T12:00:00');
  const daysUntil = (iso) => Math.round((dateOf(iso) - today()) / 86400000);
  const fmt = (iso) => { const d = dateOf(iso); return `${WDS[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`; };
  const fmtLong = (iso) => { const d = dateOf(iso); return `${WDL[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.${d.getFullYear()}`; };
  const rel = (iso) => { const n = daysUntil(iso); return n === 0 ? 'heute' : n === 1 ? 'morgen' : n < 0 ? 'vorbei' : `in ${n} Tagen`; };
  const open = (x) => x.status !== 'erledigt';
  const soon = (x) => x.datum && open(x) && daysUntil(x.datum) >= 0 && daysUntil(x.datum) <= 14;
  const clashes = (x) => (x.datum && open(x) ? items.filter((o) => o.id !== x.id && o.datum === x.datum && open(o)) : []);
  const summary = (x) => Object.values(x.details || {}).slice(0, 3).join(' · ') + (x.ort ? ' · ' + x.ort.replace(/^\d{5}\s*/, '') : '');
  const nextDays = () => { const out = []; const d = new Date(); d.setDate(d.getDate() + 1); while (out.length < 4) { if (d.getDay() && d.getDay() !== 6) out.push(new Date(d)); d.setDate(d.getDate() + 1); } return out; };
  const dayLabel = (d) => `${WDL[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`;

  // Offene Termine nach Datum (das Nächste oben), dann Anfragen ohne Termin, Erledigtes ans Ende
  const sortItems = (a) => [...a].sort((p, q) => {
    const rank = (x) => (!open(x) ? 2 : x.datum ? 0 : 1);
    return (rank(p) - rank(q)) || (rank(p) === 0 ? p.datum.localeCompare(q.datum) : q.created - p.created);
  });
  let items = [], sel = null, filter = 'alle', known = null, mode = 'angebot', day = null;
  const list = $('[data-items]'), detail = $('[data-detail]');

  function renderList() {
    const shown = items.filter((x) => filter === 'alle' || (filter === 'neu' ? x.status === 'neu' : GROUP[filter].includes(x.type)));
    list.innerHTML = shown.map((x) => {
      const c = clashes(x).length;
      return `<li class="item${x.status === 'neu' ? ' item--new' : ''}${known && !known.has(x.id) ? ' item--flash' : ''}" data-id="${esc(x.id)}" tabindex="0" role="button"${sel === x.id ? ' aria-current="true"' : ''}>
      <div class="item__top"><span class="tag${soon(x) ? ' tag--soon' : ''}">${TYPES[x.type] || x.type}${soon(x) ? ' · kurzfristig' : ''}</span><span>${ago(x.created)}</span></div>
      <b>${esc(x.name)}</b>${x.datum ? `<span class="item__date">${esc(fmt(x.datum))} · ${rel(x.datum)}${c ? ' · ⚠ Termin doppelt' : ''}</span>` : ''}<p>${esc(summary(x))}</p>${(x.fotos || []).length ? `<img class="item__thumb" src="${esc(x.fotos[0])}" alt="">` : ''}</li>`;
    }).join('') || '<li class="item"><p>Keine Anfragen in dieser Ansicht.</p></li>';
    $('[data-k-neu]').textContent = items.filter((x) => x.status === 'neu').length;
    $('[data-k-soon]').textContent = items.filter(soon).length;
    $('[data-k-ang]').textContent = items.filter((x) => x.status === 'angebot').length;
    const n = items.filter((x) => x.status === 'neu').length;
    document.title = (n ? `(${n}) ` : '') + 'Anfragen · Büro (Demo)';
  }

  function replyText(x) {
    const name = x.name.replace(/\s*\(.*\)$/, '');
    const anrede = `Guten Tag ${name}`;
    const gruss = '\n\nViele Grüße\nBurkhard Idelberger\nIT-Eventsolutions';
    const anlass = x.details?.Anlass || x.details?.Art || TYPES[x.type];
    const am = x.datum ? ` am ${fmtLong(x.datum)}` : '';
    if (mode === 'zusage') {
      if (x.type === 'miete') return `${anrede},\n\nIhre Technik ist ab ${x.datum ? fmtLong(x.datum) : '…'} für Sie reserviert:\n${x.details?.Merkliste || ''}\n\nAbholung im Gewerbepark Adolfshütte, Schelderau 1, Dillenburg-Niederscheld. Alle Preise sind Abholpreise.${gruss}`;
      return `${anrede},\n\nwir bestätigen Ihren Termin${am}. Die Technik ist für Sie eingeplant. Ein paar Tage vorher melden wir uns wegen der Aufbauzeit.${gruss}`;
    }
    if (mode === 'besichtigung') return `${anrede},\n\nvielen Dank für Ihre Anfrage (${anlass}${am}). Gerne schauen wir uns die Location vorher gemeinsam an – Strom, Wege und Raum. Passt Ihnen ${day ? dayLabel(day) : '…'} am ${x.rueckruf === 'vormittags' ? 'Vormittag' : 'Nachmittag'}?${gruss}`;
    if (mode === 'rueckruf') return `${anrede},\n\nvielen Dank für Ihre Anfrage. Wir melden uns ${x.rueckruf && x.rueckruf !== 'egal' ? x.rueckruf + ' ' : ''}kurz telefonisch, um ein paar Details zu klären.${gruss}`;
    if (x.type === 'reparatur') return `${anrede},\n\nvielen Dank für Ihre Nachricht zu ${x.details?.Gerät ? 'Ihrem Gerät (' + x.details.Gerät + ')' : 'Ihrem Gerät'}. Bringen Sie es gerne bei uns vorbei – wir schauen es uns an und sagen Ihnen vor der Reparatur, was es kostet.${gruss}`;
    return `${anrede},\n\nvielen Dank für Ihre Anfrage (${anlass}${am}). Ihr Termin ist bei uns vorgemerkt. Ein Angebot, zugeschnitten auf Ihr Budget, schicken wir Ihnen in den nächsten Tagen.${gruss}`;
  }

  function renderDetail() {
    const x = items.find((i) => i.id === sel);
    if (!x) { detail.innerHTML = '<p class="office__empty">Wählen Sie links eine Anfrage.</p>' + liveBox(); drawQr(); return; }
    const facts = Object.entries(x.details || {}).map(([k, v]) => `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join('');
    const fotos = (x.fotos || []).map((f, i) => `<a href="${esc(f)}" target="_blank" rel="noopener" aria-label="Foto ${i + 1} groß öffnen"><img src="${esc(f)}" alt="Foto ${i + 1} von ${esc(x.name)}"></a>`).join('');
    const days = nextDays(); if (!day) day = days[0];
    const cl = clashes(x);
    const isEvent = GROUP.events.includes(x.type);
    const modes = [['angebot', x.type === 'reparatur' ? 'Vorbeibringen' : 'Angebot folgt'], ...(isEvent ? [['besichtigung', 'Location ansehen']] : []), ['rueckruf', 'Rückruf'], ...(x.datum ? [['zusage', 'Termin bestätigen']] : [])];
    if (!modes.some(([m]) => m === mode)) mode = 'angebot';
    detail.innerHTML = `
      <div class="det__head"><div><h2>${esc(x.name)}</h2><p>${TYPES[x.type]} · ${esc(x.id)} · eingegangen ${ago(x.created)}</p></div><span class="st st--${x.status}">${ST[x.status]}</span></div>
      ${x.datum ? `<div class="datebox" style="margin-bottom:14px"><b>${daysUntil(x.datum) >= 0 ? daysUntil(x.datum) : '–'}</b><span><strong>${esc(fmtLong(x.datum))}</strong> · ${rel(x.datum)}${soon(x) ? ' – kurzfristig, bitte zuerst bearbeiten.' : ''}</span></div>` : ''}
      ${cl.length ? `<div class="clash" role="note" style="margin:0 0 14px"><b>Am selben Tag schon eingeplant:</b> ${cl.map((o) => `${esc(o.name)} (${TYPES[o.type]}, ${ST[o.status]})`).join(', ')}. Reicht das Material für ${cl.length > 1 ? 'alle' : 'beide'} Termine?</div>` : ''}
      <div class="det__grid">
        <div class="box"><h3>Steckbrief</h3><dl class="facts">${facts}${x.ort ? `<dt>Ort</dt><dd>${esc(x.ort)}</dd>` : ''}${x.type !== 'miete' ? `<dt>${isEvent ? 'Location ansehen' : x.type === 'install' ? 'Termin vor Ort' : 'Vorbeibringen'}</dt><dd>${x.besichtigung ? 'gewünscht' : 'nicht nötig'}</dd>` : ''}</dl>
          ${x.note ? `<p class="quote">„${esc(x.note)}“</p>` : ''}</div>
        <div class="box"><h3>Kontakt</h3><dl class="facts">
          ${x.phone ? `<dt>Telefon</dt><dd><a href="tel:${esc(x.phone.replace(/[^\d+]/g, ''))}">${esc(x.phone)}</a></dd>` : ''}
          ${x.email ? `<dt>E-Mail</dt><dd>${esc(x.email)}</dd>` : ''}
          <dt>Erreichbar</dt><dd>${esc(x.rueckruf || 'egal')}</dd></dl></div>
        ${fotos ? `<div class="box" style="grid-column:1/-1"><h3>Fotos vom Kunden</h3><div class="gallery-b">${fotos}</div></div>` : ''}
        <div class="box reply" style="grid-column:1/-1"><h3>Antwort an den Kunden</h3>
          <div class="filters" role="group" aria-label="Art der Antwort" style="padding:0 0 12px;border:0">
            ${modes.map(([m, l]) => `<button type="button" data-mode="${m}" aria-pressed="${mode === m}">${l}</button>`).join('')}
          </div>
          ${mode === 'besichtigung' ? `<div class="wish" style="margin-bottom:10px">${days.map((d) => `<button type="button" class="btn btn--ghost" style="width:auto;min-height:40px;margin:0${day && d.toDateString() === day.toDateString() ? ';border-color:var(--brass);font-weight:700' : ''}" data-day="${d.toISOString()}">${esc(dayLabel(d))}</button>`).join('')}</div>` : ''}
          <label class="sr-only" for="r-text">Nachricht</label>
          <textarea id="r-text" data-reply>${esc(replyText(x))}</textarea>
          <div class="actions">
            <button class="btn" type="button" data-send>${x.email ? 'Per E-Mail senden' : 'Per SMS senden'} <small>(Demo)</small></button>
            ${x.status !== 'erledigt' ? '<button class="btn btn--ghost" type="button" data-status="erledigt">Erledigt</button>' : ''}
          </div>
          ${x.reply ? '<p class="sent">✓ Antwort gesendet (Demo)</p>' : ''}
          <p class="hint">Im echten System: Mail oder SMS an den Kunden, bestätigte Termine landen im Kalender, das Angebot entsteht direkt aus dem Steckbrief.</p>
        </div>
      </div>` + liveBox();
    drawQr();
    const busy = (btn, text) => { $$('.reply .btn', detail).forEach((b) => { b.disabled = true; }); btn.textContent = text; };
    $$('[data-mode]', detail).forEach((b) => b.addEventListener('click', () => { mode = b.dataset.mode; renderDetail(); }));
    $$('[data-day]', detail).forEach((b) => b.addEventListener('click', () => { day = new Date(b.dataset.day); renderDetail(); }));
    $('[data-send]', detail).addEventListener('click', async (e) => {
      busy(e.currentTarget, 'Wird gesendet …');
      const next = { angebot: x.type === 'reparatur' ? 'kontakt' : 'angebot', besichtigung: 'kontakt', rueckruf: x.status === 'neu' ? 'kontakt' : x.status, zusage: 'gebucht' }[mode];
      await Store.setStatus(x.id, next, $('[data-reply]', detail).value);
      await refresh();
    });
    $$('[data-status]', detail).forEach((b) => b.addEventListener('click', async (e) => { busy(e.currentTarget, 'Wird gespeichert …'); await Store.setStatus(x.id, b.dataset.status); await refresh(); }));
  }

  const kundeUrl = () => new URL('./', location.href).href;
  const liveBox = () => `<div class="live"><div data-qr></div><div><b>Live ausprobieren</b><br>Code mit dem Handy scannen und eine Feier oder Miete anfragen – die Anfrage erscheint hier nach wenigen Sekunden, sortiert nach Datum.<br><a href="${esc(kundeUrl())}" target="_blank" rel="noopener">Kundenseite öffnen</a> · <button class="linkbtn" type="button" data-reset>Demo zurücksetzen</button></div></div>`;
  function drawQr() {
    const box = $('[data-qr]');
    if (box && window.qrcode && location.protocol.startsWith('http')) {
      const q = qrcode(0, 'M'); q.addData(kundeUrl()); q.make();
      box.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
      const svg = box.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenseite'); svg.style.cssText = 'width:108px;height:108px;background:#fff;border-radius:8px'; }
    }
    $('[data-reset]')?.addEventListener('click', async () => { await Store.reset(); sel = null; known = null; await refresh(); });
  }

  list.addEventListener('click', (e) => { const li = e.target.closest('[data-id]'); if (li) { sel = li.dataset.id; mode = 'angebot'; day = null; renderList(); renderDetail(); } });
  list.addEventListener('keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset.id) { e.preventDefault(); e.target.click(); } });
  $$('[data-f]').forEach((b) => b.addEventListener('click', () => { filter = b.dataset.f; $$('[data-f]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false')); renderList(); }));

  let toastTimer = null;
  function toast(x, n) {
    const t = $('[data-toast]');
    $('[data-toast-title]').textContent = n > 1 ? `${n} neue Anfragen` : `Neue Anfrage: ${x.name}`;
    $('[data-toast-text]').textContent = TYPES[x.type] + (x.datum ? ` · ${fmt(x.datum)}` : '') + (clashes(x).length ? ' · Termin doppelt!' : '');
    t.hidden = false; clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 7000);
  }
  async function refresh() {
    items = sortItems(await Store.list());
    renderList();
    known = new Set(items.map((x) => x.id));
    if (!document.activeElement?.matches?.('[data-reply]')) renderDetail();
    $('[data-live]').textContent = Store.isOnline() ? 'Live – neue Anfragen erscheinen automatisch' : 'Offline-Demo (nur dieses Gerät)';
  }
  refresh();
  setInterval(async () => {
    const before = new Set(items.map((x) => x.id));
    const fresh = sortItems(await Store.list());
    const sig = (a) => a.map((x) => x.id + x.status + (x.reply || '').length).join('|');
    if (sig(fresh) !== sig(items)) {
      const added = fresh.filter((x) => !before.has(x.id));
      items = fresh; known = before; renderList(); known = new Set(items.map((x) => x.id));
      if (!document.activeElement?.matches?.('[data-reply]')) renderDetail();
      if (added.length) toast(added[0], added.length);
    }
  }, 3000);
})();

/* Büro-Ansicht der Konopka-Demo: Anfragen live, Steckbrief mit Gerüstfläche, Fotos, Antwort mit einem Klick */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const WDL = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
  const TYPES = { fassade: 'Fassadengerüst', dach: 'Dachgerüst', verleih: 'Gerüst mieten', sonstiges: 'Sonstiges' };
  // Grobe Gerüstfläche aus Länge × obere Höhengrenze (nur Orientierung fürs Angebot)
  const area = (x) => { const d = x.details || {}; const l = parseFloat(String(d['Länge'] || '').replace(',', '.')); const h = { 'bis 6 m': 6, '6–9 m': 9, '9–12 m': 12, 'über 12 m': 15 }[d['Höhe']]; return l && h ? Math.round(l * h) : 0; };
  const ST = { neu: 'Neu', besichtigung: 'Aufmaß geplant', angebot: 'Angebot raus', erledigt: 'Erledigt' };
  const ago = (t) => { const s = Date.now() / 1000 - t; if (s < 60) return 'gerade eben'; if (s < 3600) return `vor ${Math.round(s / 60)} Min.`; if (s < 86400) return `vor ${Math.round(s / 3600)} Std.`; const d = Math.round(s / 86400); return d === 1 ? 'gestern' : `vor ${d} Tagen`; };
  const summary = (x) => Object.values(x.details || {}).slice(0, 3).join(' · ') + (x.ort ? ' · ' + x.ort.replace(/^\d{5}\s*/, '') : '');
  const nextDays = () => { const out = []; const d = new Date(); d.setDate(d.getDate() + 1); while (out.length < 4) { if (d.getDay() && d.getDay() !== 6) out.push(new Date(d)); d.setDate(d.getDate() + 1); } return out; };
  const dayLabel = (d) => `${WDL[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`;

  let items = [], sel = null, filter = 'alle', known = null, mode = 'besichtigung', day = null;
  const list = $('[data-items]'), detail = $('[data-detail]');

  function renderList() {
    const shown = items.filter((x) => filter === 'alle' || (filter === 'neu' ? x.status === 'neu' : x.type === filter));
    list.innerHTML = shown.map((x) => `<li class="item${x.status === 'neu' ? ' item--new' : ''}${known && !known.has(x.id) ? ' item--flash' : ''}" data-id="${esc(x.id)}" tabindex="0" role="button"${sel === x.id ? ' aria-current="true"' : ''}>
      <div class="item__top"><span class="tag${x.type === 'fassade' ? ' tag--termin' : ''}">${TYPES[x.type] || x.type}</span><span>${ago(x.created)}</span></div>
      <b>${esc(x.name)}</b><p>${esc(summary(x))}</p>${(x.fotos || []).length ? `<img class="item__thumb" src="${esc(x.fotos[0])}" alt="">` : ''}</li>`).join('') || '<li class="item"><p>Keine Anfragen in dieser Ansicht.</p></li>';
    $('[data-k-neu]').textContent = items.filter((x) => x.status === 'neu').length;
    $('[data-k-bes]').textContent = items.filter((x) => x.besichtigung && x.status !== 'erledigt').length;
    $('[data-k-foto]').textContent = items.filter((x) => x.status !== 'erledigt').reduce((n, x) => n + area(x), 0).toLocaleString('de-DE');
    const n = items.filter((x) => x.status === 'neu').length;
    document.title = (n ? `(${n}) ` : '') + 'Anfragen · Büro (Demo)';
  }

  function replyText(x) {
    const pl = /^Familie\b/.test(x.name);
    const name = pl ? x.name : x.name.replace(/\s*\(.*\)$/, '');
    const anrede = pl ? `Guten Tag ${name}` : `Guten Tag ${name}`;
    const gruss = '\n\nViele Grüße\nIhr Team von Konopka Gerüstbau';
    const was = TYPES[x.type] || 'Ihr Vorhaben';
    if (x.type === 'verleih' && mode !== 'rueckruf') return `${anrede},\n\nvielen Dank für Ihre Anfrage (${x.details?.Was || 'Mietgerüst'}). Das Gerüst ist für Sie reserviert. ${x.details?.['Übergabe'] === 'Lieferung' ? 'Wir liefern' : 'Sie können es abholen'} ${day ? 'am ' + dayLabel(day) : '…'}.${gruss}`;
    if (mode === 'besichtigung') return `${anrede},\n\nvielen Dank für Ihre Anfrage (${was}). Gerne schauen wir uns das Gebäude vor Ort an und messen auf. Passt Ihnen ${day ? dayLabel(day) : '…'} am ${x.rueckruf === 'vormittags' ? 'Vormittag' : 'Nachmittag'}?${gruss}`;
    if (mode === 'rueckruf') return `${anrede},\n\nvielen Dank für Ihre Anfrage. Wir rufen Sie ${x.rueckruf && x.rueckruf !== 'egal' ? x.rueckruf + ' ' : ''}kurz an, um ein paar Details zu klären.${gruss}`;
    return `${anrede},\n\nvielen Dank für Ihre Anfrage${(x.fotos || []).length ? ' und die Fotos' : ''}. Damit können wir gut arbeiten – Ihr Angebot schicken wir Ihnen in den nächsten Tagen.${gruss}`;
  }

  function renderDetail() {
    const x = items.find((i) => i.id === sel);
    if (!x) { detail.innerHTML = '<p class="office__empty">Wählen Sie links eine Anfrage.</p>' + liveBox(); drawQr(); return; }
    const facts = Object.entries(x.details || {}).map(([k, v]) => `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join('');
    const fotos = (x.fotos || []).map((f, i) => `<a href="${esc(f)}" target="_blank" rel="noopener" aria-label="Foto ${i + 1} groß öffnen"><img src="${esc(f)}" alt="Foto ${i + 1} von ${esc(x.name)}"></a>`).join('');
    const days = nextDays(); if (!day) day = days[0];
    detail.innerHTML = `
      <div class="det__head"><div><h2>${esc(x.name)}</h2><p>${TYPES[x.type]} · ${esc(x.id)} · eingegangen ${ago(x.created)}</p></div><span class="st st--${x.status}">${ST[x.status]}</span></div>
      <div class="det__grid">
        <div class="box"><h3>Steckbrief</h3><dl class="facts">${facts}${area(x) ? `<dt>Gerüstfläche</dt><dd><b>ca. ${area(x).toLocaleString('de-DE')} m²</b> <small>(grob geschätzt)</small></dd>` : ''}<dt>Ort</dt><dd>${esc(x.ort || '–')}</dd><dt>Wann</dt><dd>${esc(x.wann || '–')}</dd><dt>Aufmaß</dt><dd>${x.besichtigung ? 'gewünscht' : 'nicht nötig'}</dd></dl>
          ${x.details?.['Aufstellfläche'] === 'öffentlicher Gehweg' ? '<p class="quote">Hinweis: Gerüst auf öffentlichem Gehweg – Sondernutzung bei der Gemeinde beantragen.</p>' : ''}${x.note ? `<p class="quote">„${esc(x.note)}“</p>` : ''}</div>
        <div class="box"><h3>Kontakt</h3><dl class="facts">
          ${x.phone ? `<dt>Telefon</dt><dd><a href="tel:${esc(x.phone.replace(/[^\d+]/g, ''))}">${esc(x.phone)}</a></dd>` : ''}
          ${x.email ? `<dt>E-Mail</dt><dd>${esc(x.email)}</dd>` : ''}
          <dt>Rückruf</dt><dd>${esc(x.rueckruf || 'egal')}</dd></dl></div>
        ${fotos ? `<div class="box" style="grid-column:1/-1"><h3>Fotos vom Kunden</h3><div class="gallery-b">${fotos}</div></div>` : ''}
        <div class="box reply" style="grid-column:1/-1"><h3>Antwort an den Kunden</h3>
          <div class="filters" role="group" aria-label="Art der Antwort" style="padding:0 0 12px;border:0">
            <button type="button" data-mode="besichtigung" aria-pressed="${mode === 'besichtigung'}">${x.type === 'verleih' ? 'Reservierung bestätigen' : 'Aufmaß vorschlagen'}</button>
            <button type="button" data-mode="rueckruf" aria-pressed="${mode === 'rueckruf'}">Rückruf ankündigen</button>
            <button type="button" data-mode="angebot" aria-pressed="${mode === 'angebot'}">Angebot folgt</button>
          </div>
          ${mode === 'besichtigung' ? `<div class="wish" style="margin-bottom:10px">${days.map((d) => `<button type="button" class="btn btn--ghost" style="width:auto;min-height:40px;margin:0${day && d.toDateString() === day.toDateString() ? ';border-color:var(--brass);font-weight:700' : ''}" data-day="${d.toISOString()}">${esc(dayLabel(d))}</button>`).join('')}</div>` : ''}
          <label class="sr-only" for="r-text">Nachricht</label>
          <textarea id="r-text" data-reply>${esc(replyText(x))}</textarea>
          <div class="actions">
            <button class="btn" type="button" data-send>${x.phone ? 'Per SMS senden' : 'Per E-Mail senden'} <small>(Demo)</small></button>
            ${x.status !== 'erledigt' ? '<button class="btn btn--ghost" type="button" data-status="erledigt">Erledigt</button>' : ''}
          </div>
          ${x.reply ? '<p class="sent">✓ Antwort gesendet (Demo)</p>' : ''}
          <p class="hint">Im echten System: SMS oder E-Mail an den Kunden, der Termin landet im Kalender, das Angebot entsteht direkt aus dem Steckbrief.</p>
        </div>
      </div>` + liveBox();
    drawQr();
    const busy = (btn, text) => { $$('.reply .btn', detail).forEach((b) => { b.disabled = true; }); btn.textContent = text; };
    $$('[data-mode]', detail).forEach((b) => b.addEventListener('click', () => { mode = b.dataset.mode; renderDetail(); }));
    $$('[data-day]', detail).forEach((b) => b.addEventListener('click', () => { day = new Date(b.dataset.day); renderDetail(); }));
    $('[data-send]', detail).addEventListener('click', async (e) => {
      busy(e.currentTarget, 'Wird gesendet …');
      await Store.setStatus(x.id, { besichtigung: 'besichtigung', rueckruf: x.status === 'neu' ? 'besichtigung' : x.status, angebot: 'angebot' }[mode], $('[data-reply]', detail).value);
      await refresh();
    });
    $$('[data-status]', detail).forEach((b) => b.addEventListener('click', async (e) => { busy(e.currentTarget, 'Wird gespeichert …'); await Store.setStatus(x.id, b.dataset.status); await refresh(); }));
  }

  const kundeUrl = () => new URL('./', location.href).href;
  const liveBox = () => `<div class="live"><div data-qr></div><div><b>Live ausprobieren</b><br>Code mit dem Handy scannen, Gerüstart wählen und ein Foto machen – die Anfrage erscheint hier nach wenigen Sekunden, mit Bild.<br><a href="${esc(kundeUrl())}" target="_blank" rel="noopener">Kundenseite öffnen</a> · <button class="linkbtn" type="button" data-reset>Demo zurücksetzen</button></div></div>`;
  function drawQr() {
    const box = $('[data-qr]');
    if (box && window.qrcode && location.protocol.startsWith('http')) {
      const q = qrcode(0, 'M'); q.addData(kundeUrl()); q.make();
      box.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
      const svg = box.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenseite'); svg.style.cssText = 'width:108px;height:108px;background:#fff;border-radius:8px'; }
    }
    $('[data-reset]')?.addEventListener('click', async () => { await Store.reset(); sel = null; known = null; await refresh(); });
  }

  list.addEventListener('click', (e) => { const li = e.target.closest('[data-id]'); if (li) { sel = li.dataset.id; mode = 'besichtigung'; day = null; renderList(); renderDetail(); } });
  list.addEventListener('keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset.id) { e.preventDefault(); e.target.click(); } });
  $$('[data-f]').forEach((b) => b.addEventListener('click', () => { filter = b.dataset.f; $$('[data-f]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false')); renderList(); }));

  let toastTimer = null;
  function toast(x, n) {
    const t = $('[data-toast]');
    $('[data-toast-title]').textContent = n > 1 ? `${n} neue Anfragen` : `Neue Anfrage: ${x.name}`;
    $('[data-toast-text]').textContent = TYPES[x.type] + ((x.fotos || []).length ? ` · ${(x.fotos || []).length} Foto${x.fotos.length === 1 ? '' : 's'}` : '');
    t.hidden = false; clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 7000);
  }
  async function refresh() {
    items = await Store.list();
    renderList();
    known = new Set(items.map((x) => x.id));
    if (!document.activeElement?.matches?.('[data-reply]')) renderDetail();
    $('[data-live]').textContent = Store.isOnline() ? 'Live – neue Anfragen erscheinen automatisch' : 'Offline-Demo (nur dieses Gerät)';
  }
  refresh();
  setInterval(async () => {
    const before = new Set(items.map((x) => x.id));
    const fresh = await Store.list();
    const sig = (a) => a.map((x) => x.id + x.status + (x.reply || '').length).join('|');
    if (sig(fresh) !== sig(items)) {
      const added = fresh.filter((x) => !before.has(x.id));
      items = fresh; known = before; renderList(); known = new Set(items.map((x) => x.id));
      if (!document.activeElement?.matches?.('[data-reply]')) renderDetail();
      if (added.length) toast(added[0], added.length);
    }
  }, 3000);
})();

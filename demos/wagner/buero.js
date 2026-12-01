/* Büro-Ansicht der Demo: Anliegen live, Antwort mit einem Klick */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const WD = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
  const WDL = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
  const TYPES = { termin: 'Termin', feuerstaette: 'Neue Feuerstätte', nachweis: 'Nachweis', energie: 'Energieberatung' };
  const ST = { neu: 'Neu', arbeit: 'In Arbeit', erledigt: 'Erledigt' };
  const dayDe = (iso, long) => { const d = new Date(iso.slice(0, 10) + 'T12:00'); return `${(long ? WDL : WD)[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`; };
  const ago = (t) => { const s = Date.now() / 1000 - t; if (s < 60) return 'gerade eben'; if (s < 3600) return `vor ${Math.round(s / 60)} Min.`; if (s < 86400) return `vor ${Math.round(s / 3600)} Std.`; const d = Math.round(s / 86400); return d === 1 ? 'gestern' : `vor ${d} Tagen`; };
  const summary = (x) => {
    if (x.type === 'termin') return x.wunsch?.art === 'zugang' ? 'Nicht da – Zugang: ' + (x.note || '') : 'Wunsch: ' + (x.wunsch?.tage || []).map((t) => dayDe(t)).join(', ') + (x.wunsch?.zeit && x.wunsch.zeit !== 'egal' ? ' · ' + x.wunsch.zeit : '');
    if (x.type === 'feuerstaette') return (x.details?.art || '') + ' · ' + x.address;
    if (x.type === 'energie') return (x.details?.themen || []).join(', ');
    return (x.details?.art || '') + ' · ' + x.address;
  };

  let items = [], sel = null, filter = 'alle', known = null;
  const list = $('[data-items]'), detail = $('[data-detail]');

  function renderList() {
    const shown = items.filter((x) => filter === 'alle' || (filter === 'neu' ? x.status === 'neu' : x.type === filter));
    list.innerHTML = shown.map((x) => `<li class="item${x.status === 'neu' ? ' item--new' : ''}${known && !known.has(x.id) ? ' item--flash' : ''}" data-id="${esc(x.id)}" tabindex="0" role="button"${sel === x.id ? ' aria-current="true"' : ''}>
      <div class="item__top"><span class="tag${x.type === 'termin' ? ' tag--termin' : ''}">${TYPES[x.type]}</span><span>${ago(x.created)}</span></div>
      <b>${esc(x.name)}</b><p>${esc(summary(x))}</p></li>`).join('') || '<li class="item"><p>Keine Anliegen in dieser Ansicht.</p></li>';
    $('[data-k-neu]').textContent = items.filter((x) => x.status === 'neu').length;
    $('[data-k-termin]').textContent = items.filter((x) => x.type === 'termin' && x.status !== 'erledigt').length;
    $('[data-k-all]').textContent = items.length;
    const n = items.filter((x) => x.status === 'neu').length;
    document.title = (n ? `(${n}) ` : '') + 'Anliegen · Büro (Demo)';
  }

  function replyText(x, day) {
    const pl = /^Familie\b/.test(x.name);
    const first = x.name.replace(/\s*\(.*\)$/, '').split(/\s+/)[0];
    const hi = pl ? 'Hallo zusammen' : `Hallo ${first}`;
    const dein = pl ? 'eure' : 'deine', Dein = pl ? 'Euer' : 'Dein', dich = pl ? 'euch' : 'dich';
    const gruss = '\n\nViele Grüße\nRobert Wagner';
    if (x.type === 'termin' && x.wunsch?.art === 'verschieben') {
      const zeit = x.wunsch.zeit === 'nachmittags' ? 'zwischen 12 und 16 Uhr' : 'zwischen 8 und 12 Uhr';
      return `${hi},\n\ndanke für ${dein} Nachricht. ${Dein} neuer Termin: ${day ? dayDe(day, true) : '…'} ${zeit}.${gruss}`;
    }
    if (x.type === 'termin') return `${hi},\n\ndanke für den Hinweis zum Zugang – wir kommen wie angekündigt.${gruss}`;
    if (x.type === 'feuerstaette') return `${hi},\n\ndanke für ${dein} Meldung (${x.details?.art || 'Feuerstätte'}). Für die Abnahme schlage ich folgenden Termin vor: …${gruss}`;
    if (x.type === 'energie') return `${hi},\n\ndanke für ${dein} Anfrage zur Energieberatung. Ich rufe ${dich} in den nächsten Tagen für ein kurzes Vorgespräch an.${gruss}`;
    return `${hi},\n\n${Dein} Nachweis ist bei uns eingegangen und eingetragen.${gruss}`;
  }

  function renderDetail() {
    const x = items.find((i) => i.id === sel);
    if (!x) { detail.innerHTML = '<p class="office__empty">Wähl links ein Anliegen.</p>' + liveBox(); drawQr(); return; }
    let what = '';
    if (x.type === 'termin') {
      const t = x.termin || {};
      what = `<dl><dt>Angekündigt</dt><dd>${t.wann ? esc(dayDe(t.wann, true) + ' ' + t.wann.slice(11) + ' Uhr') : '–'}</dd><dt>Arbeit</dt><dd>${esc(t.was || '–')}</dd><dt>Zettel-Nr.</dt><dd>${esc(t.code || 'ohne Zettel')}</dd></dl>`;
      what += x.wunsch?.art === 'verschieben'
        ? `<h3 style="margin-top:16px">Wunschtage${x.wunsch.zeit && x.wunsch.zeit !== 'egal' ? ' · ' + esc(x.wunsch.zeit) : ''}</h3><div class="wish">${(x.wunsch.tage || []).map((d) => `<span>${esc(dayDe(d, true))}</span>`).join('')}</div>`
        : '<h3 style="margin-top:16px">Kunde ist nicht da – Zugang möglich</h3>';
    } else if (x.type === 'feuerstaette') {
      what = `<dl><dt>Art</dt><dd>${esc(x.details?.art)}</dd><dt>Eingebaut</dt><dd>${x.details?.datum ? esc(dayDe(x.details.datum, true)) : '–'}</dd><dt>Fotos</dt><dd>${esc((x.details?.dateien || []).join(', ') || '–')}</dd></dl>`;
    } else if (x.type === 'energie') {
      what = `<dl><dt>Themen</dt><dd>${esc((x.details?.themen || []).join(', '))}</dd><dt>Gebäude</dt><dd>${esc(x.details?.gebaeude || '–')}</dd></dl>`;
    } else {
      what = `<dl><dt>Art</dt><dd>${esc(x.details?.art)}</dd><dt>Dateien</dt><dd>${esc((x.details?.dateien || []).join(', ') || '–')}</dd></dl>`;
    }
    if (x.note) what += `<p class="quote">„${esc(x.note)}“</p>`;
    const days = x.type === 'termin' && x.wunsch?.art === 'verschieben' ? (x.wunsch.tage || []) : [];
    detail.innerHTML = `
      <div class="det__head"><div><h2>${esc(x.name)}</h2><p>${TYPES[x.type]} · ${esc(x.id)} · eingegangen ${ago(x.created)}</p></div><span class="st st--${x.status}">${ST[x.status]}</span></div>
      <div class="det__grid">
        <div class="box"><h3>Anliegen</h3>${what}</div>
        <div class="box"><h3>Kontakt</h3><dl>
          <dt>Adresse</dt><dd>${esc(x.address || '–')}</dd>
          ${x.phone ? `<dt>Telefon</dt><dd><a href="tel:${esc(x.phone.replace(/[^\d+]/g, ''))}">${esc(x.phone)}</a></dd>` : ''}
          ${x.email ? `<dt>E-Mail</dt><dd>${esc(x.email)}</dd>` : ''}</dl></div>
        <div class="box reply" style="grid-column:1/-1"><h3>Antwort an den Kunden</h3>
          ${days.length ? `<div class="wish" style="margin-bottom:10px">${days.map((d, i) => `<button type="button" class="btn btn--ghost" style="width:auto;min-height:40px;margin:0" data-day="${esc(d)}">${esc(dayDe(d))} übernehmen</button>`).join('')}</div>` : ''}
          <label class="sr-only" for="r-text">Nachricht</label>
          <textarea id="r-text" data-reply>${esc(x.reply || replyText(x, days[0]))}</textarea>
          <div class="actions">
            <button class="btn" type="button" data-send>${x.phone ? 'Per SMS senden' : 'Per E-Mail senden'} <small>(Demo)</small></button>
            ${x.status === 'neu' ? '<button class="btn btn--ghost" type="button" data-status="arbeit">In Arbeit</button>' : ''}
            ${x.status !== 'erledigt' ? '<button class="btn btn--ghost" type="button" data-status="erledigt">Erledigt</button>' : ''}
          </div>
          ${x.status === 'erledigt' && x.reply ? '<p class="sent">✓ Antwort gesendet (Demo)</p>' : ''}
          <p class="hint">Im echten System: SMS oder E-Mail an den Kunden, der Termin wandert in deinen Kalender bzw. deine Kehrbuch-Software.</p>
        </div>
      </div>` + liveBox();
    drawQr();
    $$('[data-day]', detail).forEach((b) => b.addEventListener('click', () => { $('[data-reply]', detail).value = replyText(x, b.dataset.day); }));
    const busy = (btn, text) => { $$('.reply .btn', detail).forEach((b) => { b.disabled = true; }); btn.textContent = text; };
    $('[data-send]', detail).addEventListener('click', async (e) => { busy(e.currentTarget, 'Wird gesendet …'); await Store.setStatus(x.id, 'erledigt', $('[data-reply]', detail).value); await refresh(); });
    $$('[data-status]', detail).forEach((b) => b.addEventListener('click', async (e) => { busy(e.currentTarget, 'Wird gespeichert …'); await Store.setStatus(x.id, b.dataset.status); await refresh(); }));
  }

  const kundeUrl = () => new URL('index.html#termin', location.href).href;
  const liveBox = () => `<div class="live"><div data-qr></div><div><b>Live ausprobieren</b><br>Code mit dem Handy scannen und einen Termin verschieben – das Anliegen erscheint hier nach wenigen Sekunden.<br><a href="${esc(kundeUrl())}" target="_blank" rel="noopener">Kundenseite öffnen</a> · <button class="linkbtn" type="button" data-reset>Demo zurücksetzen</button></div></div>`;
  function drawQr() {
    const box = $('[data-qr]');
    if (box && window.qrcode && location.protocol.startsWith('http')) {
      const q = qrcode(0, 'M'); q.addData(kundeUrl()); q.make();
      box.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
      const svg = box.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenseite'); svg.style.cssText = 'width:108px;height:108px;background:#fff;border-radius:8px'; }
    }
    $('[data-reset]')?.addEventListener('click', async () => { await Store.reset(); sel = null; known = null; await refresh(); });
  }

  list.addEventListener('click', (e) => { const li = e.target.closest('[data-id]'); if (li) { sel = li.dataset.id; renderList(); renderDetail(); } });
  list.addEventListener('keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset.id) { e.preventDefault(); e.target.click(); } });
  $$('[data-f]').forEach((b) => b.addEventListener('click', () => { filter = b.dataset.f; $$('[data-f]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false')); renderList(); }));

  async function refresh() {
    items = await Store.list();
    renderList();
    known = new Set(items.map((x) => x.id));
    const editing = document.activeElement?.matches?.('[data-reply]');
    if (!editing) renderDetail();
    $('[data-live]').textContent = Store.isOnline() ? 'Live – neue Anliegen erscheinen automatisch' : 'Offline-Demo (nur dieses Gerät)';
  }
  let toastTimer = null;
  function toast(x, n) {
    const t = $('[data-toast]');
    $('[data-toast-title]').textContent = n > 1 ? `${n} neue Anliegen` : `Neues Anliegen: ${x.name}`;
    $('[data-toast-text]').textContent = TYPES[x.type] + (x.type === 'termin' ? ' · ' + summary(x) : '');
    t.hidden = false; clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 7000);
  }
  refresh();
  setInterval(async () => {
    const before = new Set(items.map((x) => x.id));
    const fresh = await Store.list();
    if (fresh.length !== items.length || fresh.some((x) => !before.has(x.id)) || JSON.stringify(fresh) !== JSON.stringify(items)) {
      const added = fresh.filter((x) => !before.has(x.id));
      items = fresh; known = before; renderList(); known = new Set(items.map((x) => x.id));
      if (added.length) toast(added[0], added.length);
      if (!document.activeElement?.matches?.('[data-reply]')) renderDetail();
    }
  }, 3000);
})();

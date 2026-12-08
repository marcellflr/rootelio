/* Kundenseite der IT-Eventsolutions-Demo: Anfrage nach Anlass, mit Veranstaltungsdatum, Technik-Auswahl und Miet-Merkliste */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

  // Fragen je Anlass – das, was ein Veranstaltungstechniker vor dem Angebot wissen will
  const TECHNIK = ['Beschallung', 'Partylicht', 'Bühnenlicht', 'Mikrofon für Reden', 'DJ-Technik', 'Beamer & Leinwand', 'Bühne'];
  const SERVICE = { k: 'Service', type: 'chips', opts: ['Lieferung & Aufbau', 'mit Techniker vor Ort', 'selbst abholen'], req: true };
  // Beispiel-Katalog – echte Artikel und Preise kommen von IT-Eventsolutions
  const KATALOG = [
    ['Aktiv-Lautsprecher (Paar)', 'für Feiern bis ca. 80 Gäste'],
    ['Subwoofer', 'mehr Bass für die Tanzfläche'],
    ['Funkmikrofon', 'für Reden und Moderation'],
    ['Mischpult', 'klein, für Musik + Mikrofon'],
    ['LED-Scheinwerfer (Set)', 'Raum- oder Bühnenlicht'],
    ['Nebelmaschine', 'inkl. Fluid'],
    ['Beamer & Leinwand', 'für Präsentation oder Diashow'],
  ];
  const Q = {
    feier: { title: 'Hochzeit & private Feier', datum: true, q: [
      { k: 'Anlass', type: 'chips', opts: ['Hochzeit', 'Geburtstag', 'Jubiläum', 'Abiball', 'Sonstige Feier'], req: true },
      { k: 'Gäste', type: 'num', unit: 'Gäste (ungefähr)', ph: 'z. B. 80', req: true },
      { k: 'Location', type: 'chips', opts: ['drinnen', 'draußen', 'Zelt'] },
      { k: 'Technik', type: 'multi', opts: TECHNIK.filter((t) => t !== 'Bühne'), req: true },
      SERVICE,
      { k: 'Budget', type: 'chips', opts: ['bis 500 €', '500 – 1.500 €', 'über 1.500 €', 'weiß nicht'] },
    ] },
    firma: { title: 'Firmenevent & Tagung', datum: true, q: [
      { k: 'Art', type: 'chips', opts: ['Tagung / Seminar', 'Präsentation / Hausmesse', 'Firmenfeier', 'Sonstiges'], req: true },
      { k: 'Teilnehmer', type: 'num', unit: 'Personen (ungefähr)', ph: 'z. B. 60', req: true },
      { k: 'Technik', type: 'multi', opts: ['Funkmikrofone', 'Beamer & Leinwand', 'Beschallung', 'Raumlicht', 'Bühne'], req: true },
      { k: 'Betreuung', type: 'chips', opts: ['mit Techniker vor Ort', 'nur Aufbau & Abbau'], req: true },
    ] },
    openair: { title: 'Vereinsfest & Open Air', datum: true, q: [
      { k: 'Art', type: 'chips', opts: ['Vereinsfest', 'Stadtfest / Markt', 'Konzert', 'Sonstiges'], req: true },
      { k: 'Besucher', type: 'num', unit: 'Besucher (ungefähr)', ph: 'z. B. 500', req: true },
      { k: 'Bühne', type: 'chips', opts: ['ja, mit Dach', 'ja, ohne Dach', 'nicht nötig'] },
      { k: 'Technik', type: 'multi', opts: ['große Beschallung', 'Bühnenlicht', 'Band-Technik', 'Moderation', 'Stromverteilung'], req: true },
      { k: 'Betreuung', type: 'chips', opts: ['mit Techniker vor Ort', 'nur Aufbau & Abbau'], req: true },
    ] },
    miete: { title: 'Technik mieten', datum: true, q: [
      { k: 'Merkliste', type: 'cat', opts: KATALOG, req: true },
      { k: 'Mietdauer', type: 'chips', opts: ['1 Tag', 'Wochenende', 'länger'], req: true },
      { k: 'Übergabe', type: 'chips', opts: ['selbst abholen', 'bitte liefern'], req: true },
    ] },
    install: { title: 'Festinstallation & Verkauf', datum: false, q: [
      { k: 'Wo', type: 'chips', opts: ['Gastronomie / Bar', 'Saal / Stadthalle', 'Seminarraum', 'Fitnessstudio', 'Hotel', 'Sonstiges'], req: true },
      { k: 'Was', type: 'multi', opts: ['Beschallung', 'Licht', 'Video / Beamer', 'Wartung vorhandener Anlage'], req: true },
      { k: 'Raumgröße', type: 'num', unit: 'm² (ungefähr)', ph: 'z. B. 150' },
    ] },
    reparatur: { title: 'Reparatur', datum: false, q: [
      { k: 'Gerät', type: 'chips', opts: ['Lautsprecher / Box', 'Endstufe / Verstärker', 'Mischpult', 'Scheinwerfer', 'Sonstiges'], req: true },
      { k: 'Fehler', type: 'area', ph: 'Was passiert genau? z. B. brummt, kein Ton, flackert …', req: true },
    ] },
  };
  const PHOTO = {
    reparatur: ['Fotos vom Gerät?', 'Typenschild und – wenn sichtbar – die defekte Stelle. Das hilft bei der Einschätzung.', 'z. B. Fehler tritt erst nach 20 Minuten auf'],
    install: ['Fotos vom Raum?', 'Ein, zwei Bilder vom Raum und der vorhandenen Technik reichen für eine erste Einschätzung.', 'z. B. Decke ist abgehängt, Strom nur an einer Wand'],
    event: ['Fotos von der Location?', 'Saal, Garten, Zelt – ein Foto zeigt oft mehr als jede Beschreibung. Gerne auch der Stromanschluss.', 'z. B. Trauung draußen, Feier danach im Saal'],
  };

  const form = $('[data-view="anfrage"]');
  let type = null, vals = {}, photos = [];

  const scroller = () => { const sc = $('.device__screen'); return sc && sc.scrollHeight > sc.clientHeight + 1 && getComputedStyle(sc).overflowY !== 'visible' ? sc : window; };
  const toTop = () => scroller().scrollTo({ top: 0 });
  const show = (name) => {
    $$('[data-view]').forEach((v) => { v.hidden = v.dataset.view !== name; });
    toTop();
    const h = $(`[data-view="${name}"] h1, [data-view="${name}"] h2:not([hidden])`); if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
  };
  const step = (n) => {
    $$('[data-step]', form).forEach((s) => { s.hidden = s.dataset.step !== String(n); });
    $$('[data-s]', form).forEach((i) => i.classList.toggle('on', Number(i.dataset.s) <= n));
    toTop();
    const h = $(`[data-step="${n}"] h2`, form); if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
  };

  const picked = (k) => (vals[k] ? vals[k].split(', ') : []);
  function renderQuestions() {
    const box = $('[data-questions]', form);
    box.innerHTML = Q[type].q.map((q, i) => {
      const id = `q${i}`;
      const lab = esc(q.k) + (q.req ? '' : ' <small>(optional)</small>');
      const errP = `<p class="err" data-err="${id}"></p>`;
      if (q.type === 'chips') return `<fieldset class="field"><legend>${lab}</legend><div class="chips">${q.opts.map((o) => `<label class="chip"><input type="radio" name="${id}" value="${esc(o)}"${vals[q.k] === o ? ' checked' : ''}><span>${esc(o)}</span></label>`).join('')}</div>${errP}</fieldset>`;
      if (q.type === 'multi') return `<fieldset class="field"><legend>${q.k === 'Technik' ? 'Was brauchen Sie?' : lab} <small>(mehrere möglich)</small></legend><div class="chips chips--multi">${q.opts.map((o) => `<label class="chip"><input type="checkbox" name="${id}" value="${esc(o)}"${picked(q.k).includes(o) ? ' checked' : ''}><span>${esc(o)}</span></label>`).join('')}</div>${errP}</fieldset>`;
      if (q.type === 'cat') return `<fieldset class="field"><legend>Ihre Merkliste <small>(mehrere möglich)</small></legend><div class="cat">${q.opts.map(([o, d]) => `<label class="chip"><input type="checkbox" name="${id}" value="${esc(o)}"${picked(q.k).includes(o) ? ' checked' : ''}><span><b>${esc(o)}</b><small>${esc(d)}</small></span></label>`).join('')}<p class="cat__note">Beispiel-Katalog für die Demo – Artikel und Abholpreise trägt IT-Eventsolutions selbst ein.</p></div>${errP}</fieldset>`;
      if (q.type === 'num') return `<div class="field"><label for="${id}">${lab}</label><div class="unit"><input id="${id}" name="${id}" type="text" inputmode="numeric" value="${esc((vals[q.k] || '').replace(/ .*$/, ''))}" placeholder="${esc(q.ph || '')}"><span>${esc(q.unit)}</span></div>${errP}</div>`;
      return `<div class="field"><label for="${id}">${lab}</label><textarea id="${id}" name="${id}" placeholder="${esc(q.ph || '')}">${esc(vals[q.k] || '')}</textarea>${errP}</div>`;
    }).join('');
  }
  const readQuestions = () => {
    Q[type].q.forEach((q, i) => {
      let v;
      if (q.type === 'multi' || q.type === 'cat') v = $$(`input[name="q${i}"]:checked`, form).map((x) => x.value).join(', ');
      else v = ((form.elements[`q${i}`] || {}).value || '').trim();
      if (v && q.type === 'num') v = v.replace(/[^\d]/g, '') + (q.unit.startsWith('m²') ? ' m²' : '');
      if (v) vals[q.k] = v; else delete vals[q.k];
    });
  };

  const isoToday = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const fmtDate = (iso) => { const [y, m, d] = iso.split('-'); return `${d}.${m}.${y}`; };
  const daysUntil = (iso) => Math.round((new Date(iso + 'T12:00:00') - new Date(isoToday() + 'T12:00:00')) / 86400000);
  const isEvent = () => ['feier', 'firma', 'openair'].includes(type);

  $$('[data-type]').forEach((b) => b.addEventListener('click', () => {
    type = b.dataset.type; vals = {}; photos = [];
    form.reset(); $('[data-photos]', form).innerHTML = '';
    $('[data-q-title]', form).textContent = Q[type].title;
    const p = PHOTO[type] || PHOTO.event;
    $('[data-photo-title]', form).textContent = type === 'miete' ? 'Noch etwas dazu?' : p[0];
    $('[data-photo-sub]', form).textContent = type === 'miete' ? 'Fotos brauchen wir für die Miete nicht – aber vielleicht eine Frage oder ein Hinweis?' : p[1];
    $('[data-photo-box]', form).hidden = type === 'miete';
    form.elements.note.placeholder = type === 'miete' ? 'z. B. Abholung erst Freitag nach 17 Uhr möglich?' : p[2];
    // Schritt 3: Datum + Ort passend zum Anliegen
    const dat = Q[type].datum;
    $('[data-datum]', form).hidden = !dat;
    $('[data-datum-label]', form).textContent = type === 'miete' ? 'Ab wann brauchen Sie die Technik?' : 'Wann ist die Veranstaltung?';
    form.elements.datum.min = isoToday();
    $('[data-ort-label]', form).textContent = isEvent() ? 'Wo findet sie statt? (PLZ und Ort)' : type === 'miete' ? 'Ihr Ort (für die Lieferung)' : 'PLZ und Ort';
    $('[data-ort-field]', form).hidden = type === 'miete';
    $('[data-where-title]', form).textContent = dat ? 'Wann und wo?' : 'Wo?';
    $('[data-besichtigung-label]', form).textContent = isEvent() ? 'Location vorher gemeinsam ansehen' : type === 'install' ? 'Termin vor Ort gewünscht' : 'Gerät vorbeibringen';
    $('[data-besichtigung-sub]', form).textContent = isEvent() ? 'Wir schauen uns Raum, Strom und Wege an – vor allem bei größeren Veranstaltungen sinnvoll.' : type === 'install' ? 'Wir messen den Raum aus und hören uns die vorhandene Anlage an.' : 'Sie bringen das Gerät zu uns nach Dillenburg – wir melden uns mit einem Termin.';
    $('[data-besichtigung]', form).hidden = type === 'miete';
    form.elements.besichtigung.checked = type !== 'reparatur' && type !== 'firma';
    $('[data-datebox]', form).hidden = true;
    renderQuestions(); show('anfrage'); step(1);
  }));
  $$('[data-back]').forEach((b) => b.addEventListener('click', () => show('start')));

  form.elements.datum.addEventListener('change', () => {
    const v = form.elements.datum.value; const box = $('[data-datebox]', form);
    if (!v || daysUntil(v) < 0) { box.hidden = true; return; }
    const n = daysUntil(v);
    box.innerHTML = `<b>${n}</b><span>${n === 1 ? 'Tag' : 'Tage'} bis ${type === 'miete' ? 'zur Abholung' : 'zur Veranstaltung'}.${n <= 14 ? ' Kurzfristig? Kein Problem – Ihre Anfrage wird im Büro markiert.' : ' Gut geplant – so ist die Wunschtechnik noch frei.'}</span>`;
    box.hidden = false;
  });

  const err = (map) => {
    $$('[data-err]', form).forEach((e) => { e.textContent = map[e.dataset.err] || ''; });
    const first = Object.keys(map)[0];
    if (first) { const el = form.elements[first]; const f = el && el.focus ? el : el && el[0] ? el[0] : $(`[data-err="${first}"]`, form); f?.focus?.(); }
    return !first;
  };

  $$('[data-next]', form).forEach((b) => b.addEventListener('click', () => {
    const n = Number(b.dataset.next);
    if (n === 2) {
      readQuestions();
      const e = {};
      Q[type].q.forEach((q, i) => {
        if (!q.req || vals[q.k]) return;
        e[`q${i}`] = q.type === 'num' ? 'Bitte ungefähr angeben – Schätzen reicht.' : q.type === 'cat' ? 'Bitte mindestens einen Artikel auf die Merkliste setzen.' : q.type === 'multi' ? 'Bitte mindestens eins auswählen.' : 'Bitte kurz auswählen oder beschreiben.';
      });
      if (!err(e)) return;
    }
    if (n === 4) {
      const e = {};
      if (Q[type].datum) {
        const d = form.elements.datum.value;
        if (!d) e.datum = 'Bitte das Datum angeben – davon hängt ab, welche Technik frei ist.';
        else if (daysUntil(d) < 0) e.datum = 'Das Datum liegt in der Vergangenheit.';
      }
      if (type !== 'miete' && !/\d{5}|\p{L}{3,}/u.test((form.elements.ort.value || '').trim())) e.ort = 'Bitte PLZ oder Ort angeben.';
      if (!err(e)) return;
      const d = form.elements.datum.value;
      $('[data-summary]', form).innerHTML = `<b>${esc(Q[type].title)}</b>${Q[type].datum && d ? `<span>Datum: ${esc(fmtDate(d))}</span>` : ''}${Object.entries(vals).map(([k, v]) => `<span>${esc(k)}: ${esc(v)}</span>`).join('')}<span>${type === 'miete' ? '' : esc(form.elements.ort.value) + ' · '}${photos.length} Foto${photos.length === 1 ? '' : 's'}</span>`;
    }
    step(n);
  }));

  // Fotos im Browser verkleinern (max. 1000 px, JPEG) – spart Datenvolumen und Speicher
  const shrink = (file) => new Promise((resolve) => {
    const img = new Image();
    img.onload = () => {
      const s = Math.min(1, 1000 / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      let q = 0.72, url = c.toDataURL('image/jpeg', q);
      while (url.length > 380000 && q > 0.3) { q -= 0.12; url = c.toDataURL('image/jpeg', q); }
      URL.revokeObjectURL(img.src); resolve(url);
    };
    img.onerror = () => resolve(null);
    img.src = URL.createObjectURL(file);
  });
  const drawPhotos = () => {
    $('[data-photos]', form).innerHTML = photos.map((p, i) => `<figure><img src="${p}" alt="Foto ${i + 1}"><button type="button" data-del="${i}" aria-label="Foto ${i + 1} entfernen">×</button></figure>`).join('');
  };
  $('[data-photo-input]', form).addEventListener('change', async (e) => {
    for (const f of [...e.target.files].slice(0, 3 - photos.length)) { const u = await shrink(f); if (u) photos.push(u); }
    e.target.value = ''; drawPhotos();
  });
  $('[data-photos]', form).addEventListener('click', (e) => { const b = e.target.closest('[data-del]'); if (b) { photos.splice(Number(b.dataset.del), 1); drawPhotos(); } });

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = {};
    const phone = form.elements.phone.value.trim(), email = form.elements.email.value.trim();
    if (!form.elements.name.value.trim()) e.name = 'Wie dürfen wir Sie ansprechen?';
    if (phone && !/^[+0-9][0-9 ()/.-]{4,}$/.test(phone)) e.phone = 'Die Telefonnummer sieht unvollständig aus.';
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) e.email = 'Die E-Mail-Adresse sieht unvollständig aus.';
    if (!phone && !email) e.phone = 'Bitte Telefon oder E-Mail angeben – sonst können wir nicht antworten.';
    if (!err(e)) return;
    const btn = form.querySelector('button[type=submit]'); btn.disabled = true; const label = btn.textContent; btn.textContent = photos.length ? 'Fotos werden gesendet …' : 'Wird gesendet …';
    const item = { type, details: vals, fotos: photos, name: form.elements.name.value.trim(), phone, email,
      ort: type === 'miete' ? '' : form.elements.ort.value.trim(), datum: Q[type].datum ? form.elements.datum.value : '',
      besichtigung: type !== 'miete' && form.elements.besichtigung.checked,
      rueckruf: form.querySelector('input[name=rueckruf]:checked')?.value || '', note: form.elements.note.value.trim() };
    try {
      const saved = await Store.create(item);
      $('[data-done-text]').textContent = type === 'miete' ? 'Wir prüfen, ob alles auf Ihrer Merkliste zum Termin frei ist, und melden uns mit Preis und Abholzeit.'
        : type === 'reparatur' ? 'Wir schauen uns Ihre Beschreibung an und melden uns mit einer ersten Einschätzung.'
          : 'Wir melden uns mit einem Vorschlag, der zu Ihrer Veranstaltung und Ihrem Budget passt.';
      $('[data-done-ref]').textContent = 'Anfrage ' + saved.id;
      const rr = { egal: 'zu einer passenden Zeit', vormittags: 'vormittags', nachmittags: 'nachmittags', abends: 'abends' }[item.rueckruf] || '';
      const lines = [phone ? `Wir rufen Sie ${rr} unter ${esc(phone)} an.` : `Wir antworten Ihnen per E-Mail an ${esc(email)}.`];
      if (item.datum) lines.push(`Ihr Termin am ${esc(fmtDate(item.datum))} ist vorgemerkt – verbindlich wird er mit unserer Bestätigung.`);
      if (photos.length) lines.push(`Ihre ${photos.length} Foto${photos.length === 1 ? ' ist' : 's sind'} bei uns angekommen.`);
      $('[data-done-list]').innerHTML = lines.map((l) => `<li>${l}</li>`).join('');
      show('done');
    } catch (x) {
      err({ phone: x.message === 'limit' ? 'Die Demo hat gerade genug Einträge – bitte später nochmal.' : 'Das hat nicht geklappt. Bitte nochmal versuchen.' });
    } finally { btn.disabled = false; btn.textContent = label; }
  });

  // Direktlinks wie …/#miete
  const fromHash = () => { const h = location.hash.slice(1); const b = $(`[data-type="${h}"]`); if (b && $('[data-view="start"]').hidden === false) b.click(); };
  fromHash(); window.addEventListener('hashchange', fromHash);

  const qr = $('[data-qr-kunde]');
  if (qr && window.qrcode && location.protocol.startsWith('http')) {
    const q = qrcode(0, 'M'); q.addData(new URL('./', location.href).href); q.make();
    qr.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
    const svg = qr.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenansicht'); }
  } else if (qr) qr.closest('.side__qr').hidden = true;
})();

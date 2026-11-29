/* Kundenseite der Demo: vier Anliegen, Schwerpunkt „Termin verschieben“ */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const WD = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
  const WDL = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const de = (d) => `${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.`;

  // Am Laptop läuft die Kundenseite im Handy-Rahmen: dort scrollt der Bildschirm, nicht das Fenster
  const scroller = () => { const sc = document.querySelector('.device__screen'); return sc && sc.scrollHeight > sc.clientHeight + 1 && getComputedStyle(sc).overflowY !== 'visible' ? sc : window; };
  const toTop = () => scroller().scrollTo({ top: 0 });
  const show = (name) => {
    $$('[data-view]').forEach((v) => { v.hidden = v.dataset.view !== name; });
    toTop();
    const v = $(`[data-view="${name}"]`);
    (v.querySelector('h2, h1') || v).setAttribute('tabindex', '-1');
    (v.querySelector('h2, h1') || v).focus({ preventScroll: true });
    if (name !== 'start') history.replaceState(null, '', '#' + name); else history.replaceState(null, '', location.pathname);
  };
  $$('[data-go]').forEach((b) => b.addEventListener('click', () => { reset(b.dataset.go); show(b.dataset.go); }));
  $$('[data-back]').forEach((b) => b.addEventListener('click', () => show('start')));

  const err = (form, map) => {
    $$('[data-err]', form).forEach((e) => { e.textContent = map[e.dataset.err] || ''; });
    $$('input, textarea', form).forEach((i) => i.removeAttribute('aria-invalid'));
    Object.keys(map).forEach((k) => form.elements[k]?.setAttribute?.('aria-invalid', 'true'));
    const first = Object.keys(map)[0];
    if (first) (form.elements[first]?.focus ? form.elements[first] : $(`[data-err="${first}"]`, form))?.focus?.();
    return Object.keys(map).length === 0;
  };
  const val = (form, n) => (form.elements[n]?.value || '').trim();

  /* ── Termin verschieben ── */
  const tf = $('[data-view="termin"]');
  let found = null, noZettel = false;
  const step = (n) => {
    $$('[data-step]', tf).forEach((s) => { s.hidden = s.dataset.step !== String(n); });
    tf.querySelector('[data-s2]').classList.toggle('on', n >= 2);
    tf.querySelector('[data-s3]').classList.toggle('on', n >= 3);
    const h = tf.querySelector(`[data-step="${n}"] h2, [data-step="${n}"] .found b`);
    h?.setAttribute('tabindex', '-1'); h?.focus({ preventScroll: true });
    toTop();
  };
  // Demo: aus Nummer und PLZ einen plausiblen Termin erzeugen (im echten System: Abgleich mit dem Kehrbuch)
  const lookup = (code) => {
    const n = [...code].reduce((a, c) => a + c.charCodeAt(0), 0);
    const d = new Date(); d.setDate(d.getDate() + 2 + (n % 6));
    while (d.getDay() === 0 || d.getDay() === 6) d.setDate(d.getDate() + 1);
    const slot = n % 2 ? '08:00–12:00 Uhr' : '12:00–16:00 Uhr';
    const was = ['Feuerstättenschau', 'Kehren und Messen', 'Abgaswegeüberprüfung'][n % 3];
    return { code, was, date: d, wann: `${WDL[d.getDay()]}, ${de(d)} zwischen ${slot}`, wannKurz: `${iso(d)} ${slot.replace(' Uhr', '')}` };
  };
  const days = () => {
    const box = $('[data-days]', tf);
    const out = [];
    const d = new Date(); d.setDate(d.getDate() + 3);
    const skip = found ? iso(found.date) : '';
    while (out.length < 10) {
      if (d.getDay() !== 0 && d.getDay() !== 6 && iso(d) !== skip) out.push(new Date(d));
      d.setDate(d.getDate() + 1);
    }
    box.innerHTML = out.map((x) => `<label class="chip"><input type="checkbox" name="tage" value="${iso(x)}"><span><b>${WD[x.getDay()]}</b>${de(x)}</span></label>`).join('');
  };
  const syncArt = () => {
    const art = tf.querySelector('input[name=art]:checked').value;
    $('[data-if="verschieben"]', tf).hidden = art !== 'verschieben';
    $('[data-note-label]', tf).textContent = art === 'zugang' ? 'Wie kommen wir rein?' : 'Hinweis für uns';
    $('[data-note-opt]', tf).hidden = art === 'zugang';
    tf.elements.note.placeholder = art === 'zugang' ? 'z. B. Schlüssel liegt bei Familie Roth, Hausnummer 5.' : 'z. B. Bitte vorher kurz anrufen.';
  };
  $$('input[name=art]', tf).forEach((r) => r.addEventListener('change', syncArt));
  tf.elements.code.addEventListener('input', (e) => { e.target.value = e.target.value.replace(/[^\d-]/g, '').slice(0, 9); });

  $('[data-nozettel]', tf).addEventListener('click', () => {
    noZettel = true; found = null;
    $('[data-found]', tf).hidden = true;
    $('[data-address]', tf).hidden = false;
    days(); syncArt(); step(2);
  });
  $$('[data-next]', tf).forEach((b) => b.addEventListener('click', () => {
    const n = Number(b.dataset.next);
    if (n === 2) {
      const e = {};
      if (!/^\d{4}-?\d{3,4}$/.test(val(tf, 'code'))) e.code = 'Bitte die Nummer vom Zettel eingeben, z. B. 2611-0427.';
      if (!/^\d{5}$/.test(val(tf, 'plz'))) e.plz = 'Bitte eine fünfstellige PLZ.';
      if (!err(tf, e)) return;
      noZettel = false;
      found = lookup(val(tf, 'code'));
      $('[data-found]', tf).hidden = false;
      $('[data-address]', tf).hidden = false;
      $('[data-found-when]', tf).textContent = found.wann;
      $('[data-found-what]', tf).textContent = found.was;
      days(); syncArt(); step(2);
    }
    if (n === 3) {
      const art = tf.querySelector('input[name=art]:checked').value;
      const e = {};
      if (art === 'verschieben' && !$$('input[name=tage]:checked', tf).length) e.tage = 'Bitte mindestens einen Tag auswählen.';
      if (art === 'zugang' && val(tf, 'note').length < 5) e.note = 'Bitte kurz beschreiben, wie wir ins Haus kommen.';
      if (!err(tf, e)) return;
      step(3);
    }
  }));
  tf.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = {};
    if (!val(tf, 'name')) e.name = 'Wie dürfen wir dich ansprechen?';
    if (val(tf, 'address').length < 5) e.address = 'Bitte Straße und Ort angeben.';
    if (!val(tf, 'phone') && !val(tf, 'email')) e.phone = 'Bitte Telefon oder E-Mail angeben, damit wir dir antworten können.';
    if (!err(tf, e)) return;
    const art = tf.querySelector('input[name=art]:checked').value;
    const tage = $$('input[name=tage]:checked', tf).map((i) => i.value);
    const item = {
      type: 'termin', name: val(tf, 'name'), phone: val(tf, 'phone'), email: val(tf, 'email'), address: val(tf, 'address'), note: val(tf, 'note'),
      termin: found ? { code: found.code, was: found.was, wann: found.wannKurz } : { code: '', was: 'unbekannt (ohne Zettel)', wann: '' },
      wunsch: { art, tage: art === 'verschieben' ? tage : [], zeit: art === 'verschieben' ? tf.querySelector('input[name=zeit]:checked').value : '' },
    };
    const list = art === 'verschieben'
      ? [`Deine Wunschtage: ${tage.map((t) => { const d = new Date(t + 'T12:00'); return WD[d.getDay()] + ' ' + de(d); }).join(', ')}`, 'Wir prüfen die Route und schicken dir den neuen Termin.', 'Bis dahin musst du nichts weiter tun.']
      : ['Wir kommen wie angekündigt und nutzen deinen Hinweis zum Zugang.', 'Falls etwas unklar ist, rufen wir dich kurz an.'];
    await submit(tf, item, art === 'verschieben' ? 'Wir melden uns innerhalb eines Werktags mit einem neuen Termin.' : 'Danke für den Hinweis – so sparen wir uns beide einen zweiten Termin.', list);
  });

  /* ── Uploads (Demo: nur Vorschau im Browser) ── */
  $$('[data-upload]').forEach((inp) => inp.addEventListener('change', () => {
    const box = inp.closest('.field').querySelector('[data-thumbs]');
    box.innerHTML = '';
    [...inp.files].slice(0, 6).forEach((f) => {
      if (f.type.startsWith('image/')) { const img = new Image(); img.alt = f.name; img.src = URL.createObjectURL(f); box.append(img); }
      else { const s = document.createElement('span'); s.textContent = f.name; box.append(s); }
    });
  }));
  const files = (form) => [...(form.elements.dateien?.files || [])].slice(0, 6).map((f) => f.name);

  /* ── Weitere Anliegen ── */
  const ff = $('[data-view="feuerstaette"]');
  ff.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = {};
    if (!val(ff, 'name')) e.name = 'Wie dürfen wir dich ansprechen?';
    if (val(ff, 'address').length < 5) e.address = 'Wo steht die Feuerstätte?';
    if (!val(ff, 'phone')) e.phone = 'Für die Terminabsprache brauchen wir deine Nummer.';
    if (!err(ff, e)) return;
    await submit(ff, { type: 'feuerstaette', name: val(ff, 'name'), phone: val(ff, 'phone'), address: val(ff, 'address'), note: val(ff, 'note'),
      details: { art: ff.querySelector('input[name=art]:checked').value, datum: val(ff, 'datum'), dateien: files(ff) } },
    'Wir melden uns für einen Termin zur Abnahme.', ['Ab wann du die Feuerstätte nutzen kannst, besprechen wir bei der Terminvereinbarung.', 'Leg dir die Unterlagen des Herstellers bereit.']);
  });
  const nf = $('[data-view="nachweis"]');
  nf.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = {};
    if (!files(nf).length) e.dateien = 'Bitte eine Datei oder ein Foto auswählen.';
    if (!val(nf, 'name')) e.name = 'Wie dürfen wir dich ansprechen?';
    if (val(nf, 'address').length < 5) e.address = 'Für welches Gebäude gilt der Nachweis?';
    if (!err(nf, e)) return;
    await submit(nf, { type: 'nachweis', name: val(nf, 'name'), email: val(nf, 'email'), address: val(nf, 'address'),
      details: { art: nf.querySelector('input[name=art]:checked').value, dateien: files(nf) } },
    'Wir tragen den Nachweis ein.', ['Eine Bestätigung bekommst du per E-Mail, wenn du eine Adresse angegeben hast.']);
  });
  const ef = $('[data-view="energie"]');
  ef.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const themen = $$('input[name=themen]:checked', ef).map((i) => i.value);
    const e = {};
    if (!themen.length) e.themen = 'Bitte mindestens ein Thema wählen.';
    if (!val(ef, 'name')) e.name = 'Wie dürfen wir dich ansprechen?';
    if (!val(ef, 'phone')) e.phone = 'Damit wir einen Termin vereinbaren können.';
    if (!err(ef, e)) return;
    await submit(ef, { type: 'energie', name: val(ef, 'name'), phone: val(ef, 'phone'), address: val(ef, 'address'), note: val(ef, 'note'),
      details: { themen, gebaeude: val(ef, 'gebaeude') } },
    'Ich melde mich für ein kurzes Vorgespräch.', themen.includes('Thermografie') ? ['Thermografie funktioniert am besten in der kalten Jahreszeit – jetzt ist ein guter Zeitpunkt.'] : []);
  });

  /* ── Absenden ── */
  async function submit(form, item, text, list) {
    const btn = form.querySelector('button[type=submit]');
    btn.disabled = true; const label = btn.textContent; btn.textContent = 'Wird gesendet …';
    try {
      const saved = await Store.create(item);
      $('[data-done-text]').textContent = text;
      $('[data-done-ref]').textContent = 'Vorgang ' + saved.id;
      $('[data-done-list]').innerHTML = list.map((l) => `<li>${l.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c])}</li>`).join('');
      show('done');
    } catch (e) {
      alert(e.message === 'limit' ? 'Die Demo hat gerade genug Einträge – bitte später nochmal.' : 'Das hat nicht geklappt. Bitte nochmal versuchen.');
    } finally { btn.disabled = false; btn.textContent = label; }
  }
  function reset(name) {
    const f = $(`[data-view="${name}"]`);
    if (f?.tagName === 'FORM') { f.reset(); $$('[data-err]', f).forEach((e) => { e.textContent = ''; }); $$('[data-thumbs]', f).forEach((t) => { t.innerHTML = ''; }); }
    if (name === 'termin') { found = null; noZettel = false; step(1); $('[data-address]', tf).hidden = true; }
  }

  // Direkt-Links wie …/#termin (z. B. als QR-Code auf dem Ankündigungszettel)
  const fromHash = () => {
    const h = location.hash.slice(1);
    if (['termin', 'feuerstaette', 'nachweis', 'energie'].includes(h) && $(`[data-view="${h}"]`).hidden) { reset(h); show(h); }
  };
  fromHash();
  window.addEventListener('hashchange', fromHash);

  // QR-Code in der Erklärspalte (nur am großen Bildschirm sichtbar)
  const qr = document.querySelector('[data-qr-kunde]');
  if (qr && window.qrcode && location.protocol.startsWith('http')) {
    const q = qrcode(0, 'M'); q.addData(new URL('./#termin', location.href).href); q.make();
    qr.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
    const svg = qr.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenansicht'); }
  } else if (qr) qr.closest('.side__qr').hidden = true;
})();

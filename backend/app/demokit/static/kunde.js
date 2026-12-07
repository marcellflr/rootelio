/* Kundenseite der Demo: Anfrage mit passenden Fragen je Anliegen, Fotos (verkleinert) und Rückrufwunsch */
(() => {
  const D = window.DEMO;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const Q = D.types;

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

  function renderQuestions() {
    $('[data-questions]', form).innerHTML = Q[type].q.map((q, i) => {
      const id = `q${i}`;
      const lab = esc(q.k) + (q.req ? '' : ' <small>(optional)</small>');
      if (q.type === 'chips') return `<fieldset class="field"><legend>${lab}</legend><div class="chips">${q.opts.map((o) => `<label class="chip"><input type="radio" name="${id}" value="${esc(o)}"${vals[q.k] === o ? ' checked' : ''}><span>${esc(o)}</span></label>`).join('')}</div><p class="err" data-err="${id}"></p></fieldset>`;
      if (q.type === 'num') return `<div class="field"><label for="${id}">${lab}</label><div class="unit"><input id="${id}" name="${id}" type="text" inputmode="decimal" value="${esc((vals[q.k] || '').replace(/ .*$/, ''))}" placeholder="${esc(q.ph || '')}"><span>${esc(q.unit || '')}</span></div><p class="err" data-err="${id}"></p></div>`;
      if (q.type === 'area') return `<div class="field"><label for="${id}">${lab}</label><textarea id="${id}" name="${id}" placeholder="${esc(q.ph || '')}">${esc(vals[q.k] || '')}</textarea><p class="err" data-err="${id}"></p></div>`;
      return `<div class="field"><label for="${id}">${lab}</label><input id="${id}" name="${id}" type="text" value="${esc(vals[q.k] || '')}" placeholder="${esc(q.ph || '')}"><p class="err" data-err="${id}"></p></div>`;
    }).join('');
  }
  const readQuestions = () => {
    Q[type].q.forEach((q, i) => {
      const el = form.elements[`q${i}`];
      if (!el) return;
      const v = (el.value || '').trim();
      if (v) vals[q.k] = q.type === 'num' && q.suffix ? `${v} ${q.suffix}` : v; else delete vals[q.k];
    });
  };

  $$('[data-type]').forEach((b) => b.addEventListener('click', () => {
    type = b.dataset.type; vals = {}; photos = [];
    form.reset(); $('[data-photos]', form).innerHTML = '';
    const urgent = type === D.urgent;
    $('[data-wann]').hidden = urgent;
    $('[data-q-title]', form).textContent = Q[type].title;
    renderQuestions(); show('anfrage'); step(1);
  }));
  $$('[data-back]').forEach((b) => b.addEventListener('click', () => show('start')));

  const err = (map) => {
    $$('[data-err]', form).forEach((e) => { e.textContent = map[e.dataset.err] || ''; });
    const first = Object.keys(map)[0];
    if (first) { const el = form.elements[first]; (el && el.focus ? el : $(`[data-err="${first}"]`, form))?.focus?.(); }
    return !first;
  };

  $$('[data-next]', form).forEach((b) => b.addEventListener('click', () => {
    const n = Number(b.dataset.next);
    if (n === 2) {
      readQuestions();
      const e = {};
      Q[type].q.forEach((q, i) => { if (q.req && !vals[q.k]) e[`q${i}`] = q.type === 'num' ? 'Bitte ungefähr angeben – Schätzen reicht.' : 'Bitte kurz auswählen oder beschreiben.'; });
      if (!err(e)) return;
    }
    if (n === 4) {
      const e = {};
      if (!/\d{5}|\p{L}{3,}/u.test((form.elements.ort.value || '').trim())) e.ort = 'Bitte PLZ oder Ort angeben.';
      if (!err(e)) return;
      $('[data-summary]', form).innerHTML = `<b>${esc(Q[type].title)}</b>${Object.entries(vals).map(([k, v]) => `<span>${esc(k)}: ${esc(v)}</span>`).join('')}<span>${photos.length} Foto${photos.length === 1 ? '' : 's'} · ${esc(form.elements.ort.value)}</span>`;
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
    if (!form.elements.name.value.trim()) e.name = 'Wie dürfen wir Sie ansprechen?';
    if (!/^[+0-9][0-9 ()/.-]{4,}$/.test(form.elements.phone.value.trim())) e.phone = 'Für die Rückmeldung brauchen wir Ihre Telefonnummer.';
    if (!err(e)) return;
    const urgent = type === D.urgent;
    const btn = form.querySelector('button[type=submit]'); btn.disabled = true; const label = btn.textContent; btn.textContent = photos.length ? 'Fotos werden gesendet …' : 'Wird gesendet …';
    const item = { type, details: vals, fotos: photos, name: form.elements.name.value.trim(), phone: form.elements.phone.value.trim(), email: form.elements.email.value.trim(),
      ort: form.elements.ort.value.trim(), wann: urgent ? '' : form.querySelector('input[name=wann]:checked')?.value || '', besichtigung: form.elements.besichtigung.checked,
      rueckruf: form.querySelector('input[name=rueckruf]:checked')?.value || '', note: form.elements.note.value.trim() };
    try {
      const saved = await Store.create(item);
      $('[data-done-text]').textContent = urgent ? D.texts.doneUrgent : item.besichtigung ? D.texts.doneVisit : D.texts.doneNoVisit;
      $('[data-done-ref]').textContent = 'Anfrage ' + saved.id;
      const rr = { egal: 'zu einer passenden Zeit', vormittags: 'vormittags', nachmittags: 'nachmittags', abends: 'abends' }[item.rueckruf] || '';
      const lines = [`Wir rufen Sie ${rr} unter ${esc(item.phone)} an.`, photos.length ? `Ihre ${photos.length} Foto${photos.length === 1 ? ' ist' : 's sind'} bei uns angekommen.` : 'Fotos können Sie uns auch später noch schicken.'];
      if (urgent && D.phone) lines.push(`Eilt es sehr? Rufen Sie bitte zusätzlich direkt an: ${esc(D.phone)}.`);
      $('[data-done-list]').innerHTML = lines.map((l) => `<li>${l}</li>`).join('');
      show('done');
    } catch (x) {
      err({ phone: x.message === 'limit' ? 'Die Demo hat gerade genug Einträge – bitte später nochmal.' : 'Das hat nicht geklappt. Bitte nochmal versuchen.' });
    } finally { btn.disabled = false; btn.textContent = label; }
  });

  // Direktlinks wie …/#notfall
  const fromHash = () => { const h = location.hash.slice(1); const b = h && $(`[data-type="${CSS.escape(h)}"]`); if (b && $('[data-view="start"]').hidden === false) b.click(); };
  fromHash(); window.addEventListener('hashchange', fromHash);

  const qr = $('[data-qr-kunde]');
  if (qr && window.qrcode && location.protocol.startsWith('http')) {
    const q = qrcode(0, 'M'); q.addData(new URL('./', location.href).href); q.make();
    qr.innerHTML = q.createSvgTag({ cellSize: 3, margin: 2, scalable: true });
    const svg = qr.querySelector('svg'); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR-Code zur Kundenansicht'); }
  } else if (qr) qr.closest('.side__qr').hidden = true;
})();

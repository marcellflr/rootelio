// ROOTELIO – Website. Kein Framework, keine fremden Skripte.
(() => {
  const d = document;
  d.documentElement.classList.add('js');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Mobile Navigation
  const toggle = d.querySelector('[data-nav-toggle]');
  if (toggle) {
    const set = (open) => { d.body.classList.toggle('nav-open', open); toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Menü schließen' : 'Menü öffnen'); };
    toggle.addEventListener('click', () => set(!d.body.classList.contains('nav-open')));
    d.addEventListener('keydown', (e) => { if (e.key === 'Escape' && d.body.classList.contains('nav-open')) { set(false); toggle.focus(); } });
  }

  // Wechselnde Frage im Hero
  const box = d.querySelector('[data-rotate]');
  if (box && !reduce && box.children.length > 1) {
    const items = [...box.children];
    let i = 0, timer = setInterval(next, 5200);
    function next() { items[i].classList.remove('is-on'); i = (i + 1) % items.length; items[i].classList.add('is-on'); }
    d.addEventListener('visibilitychange', () => { clearInterval(timer); if (!d.hidden) timer = setInterval(next, 5200); });
  }

  // Startseite: Anfrage-Fluss (Handy → Büro)
  const flow = d.querySelector('[data-flow]');
  if (flow) {
    const S = [
      { title: 'Dachschaden melden', chips: ['Ziegel abgedeckt', 'heute noch', '2 Fotos'], tag: 'Notfall', urgent: true, row: 'Dachschaden · Schiefer', where: 'Dillenburg' },
      { title: 'Kehrtermin anfragen', chips: ['Kaminofen', 'nächste Woche', 'vormittags'], tag: 'Neu', row: 'Kehrtermin · Kaminofen', where: 'Eschenburg' },
      { title: 'Gerüst anfragen', chips: ['18 m × 9 m', '4 Wochen', '1 Foto'], tag: 'Neu', row: 'Fassadengerüst · 162 m²', where: 'Herborn' },
    ];
    const $t = flow.querySelector('[data-flow-title]'), $c = flow.querySelector('[data-flow-chips]'), $s = flow.querySelector('[data-flow-send]'), $l = flow.querySelector('[data-flow-list]');
    const li = (h) => { const e = d.createElement('li'); e.innerHTML = h; return e; };
    const esc = (x) => x.replace(/[&<>]/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[m]);
    const row = (x) => { const e = li(`<span class="flow__tag">${esc(x.tag)}</span><b>${esc(x.row)}</b><small>${esc(x.where)} · gerade eben</small>`); e.className = 'is-new' + (x.urgent ? ' is-urgent' : ''); return e; };
    if (reduce) { $l.prepend(row(S[0])); $l.lastElementChild.remove(); }
    else {
      let n = 0, timers = [];
      const later = (ms, f) => timers.push(setTimeout(f, ms));
      const play = () => {
        const x = S[n % S.length]; n++;
        $t.textContent = x.title; $c.innerHTML = '';
        x.chips.forEach((c, i) => later(500 + i * 550, () => $c.append(li(esc(c)))));
        later(2400, () => { $s.classList.remove('is-press'); void $s.offsetWidth; $s.classList.add('is-press'); fly(); });
        later(2900, () => {
          $l.querySelectorAll('.is-new').forEach((e) => { e.classList.remove('is-new', 'is-urgent'); e.querySelector('.flow__tag').textContent = 'Termin'; e.querySelector('small').textContent = e.querySelector('small').textContent.replace('gerade eben', 'vor 5 Min.'); });
          $l.prepend(row(x)); while ($l.children.length > 4) $l.lastElementChild.remove();
        });
        later(6200, play);
      };
      // Leuchtendes „Paket“ fliegt im Bogen vom Absenden-Knopf in die Liste
      const $p = flow.querySelector('[data-flow-packet]');
      const fly = () => {
        if (!$p || !$p.animate || !$s.offsetParent) return;
        const f = flow.getBoundingClientRect(), a = $s.getBoundingClientRect(), b = $l.getBoundingClientRect();
        const x0 = a.left - f.left + a.width / 2 - 9, y0 = a.top - f.top + a.height / 2 - 9;
        const x1 = b.left - f.left + 60, y1 = b.top - f.top + 24;
        const mx = (x0 + x1) / 2, my = Math.min(y0, y1) - 90;
        $p.animate([
          { transform: `translate(${x0}px, ${y0}px) scale(0.4)`, opacity: 0 },
          { transform: `translate(${x0}px, ${y0 - 20}px) scale(1)`, opacity: 1, offset: 0.12 },
          { transform: `translate(${mx}px, ${my}px) scale(1.25)`, opacity: 1, offset: 0.55 },
          { transform: `translate(${x1}px, ${y1}px) scale(0.6)`, opacity: 0 },
        ], { duration: 560, easing: 'cubic-bezier(0.45, 0, 0.25, 1)' });
      };
      let on = false;
      const start = () => { if (!on) { on = true; play(); } };
      const stop = () => { on = false; timers.forEach(clearTimeout); timers = []; };
      if ('IntersectionObserver' in window) new IntersectionObserver(([e]) => (e.isIntersecting && !d.hidden ? start() : stop())).observe(flow);
      else start();
      d.addEventListener('visibilitychange', () => (d.hidden ? stop() : start()));
    }
  }

  // Startseite: „Kommt dir das bekannt vor?“ antippen
  const pains = d.querySelector('[data-pains]'), count = d.querySelector('[data-pains-count]');
  if (pains && count) {
    const items = [...pains.children];
    items.forEach((x) => { const b = d.createElement('button'); b.type = 'button'; b.setAttribute('aria-pressed', 'false'); b.append(...x.childNodes); x.append(b); });
    const upd = () => {
      const k = pains.querySelectorAll('[aria-pressed=true]').length;
      count.hidden = false;
      const ring = `<svg class="ring" viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="14"/><circle class="ring__v" cx="18" cy="18" r="14" style="--p:${k / items.length}"/></svg>`;
      count.innerHTML = ring + '<span>' + (k === 0 ? 'Tipp an, was auf dich zutrifft.' : `<b>${k} von ${items.length}</b> – ${k >= 3 ? 'da steckt ordentlich Zeit drin. Lass uns drüber reden.' : 'schon das lohnt einen Blick.'}`) + '</span>';
    };
    pains.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')); upd(); });
    upd();
  }

  // Einblenden beim Scrollen
  const els = d.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
    els.forEach((el) => io.observe(el));
  } else els.forEach((el) => el.classList.add('is-in'));

  // Danke-Seite: Vorname einsetzen
  const name = new URLSearchParams(location.search).get('name');
  const slot = d.querySelector('[data-name]');
  if (slot && name && /^[\p{L}' -]{1,40}$/u.test(name)) slot.textContent = `Danke, ${name}`;

  // Kontaktformular: prüfen, senden, Fehler zeigen (Server prüft zusätzlich)
  const form = d.querySelector('[data-contact]');
  if (!form) return;
  const MSG = {
    name: 'Wie darf ich dich ansprechen?',
    email: 'Bitte gib eine gültige E-Mail-Adresse an, damit ich dir antworten kann.',
    message: 'Erzähl mir kurz, worum es geht – ein, zwei Sätze reichen.',
    messageShort: 'Ein bisschen mehr darf es sein.',
    phone: 'Diese Telefonnummer sieht nicht ganz richtig aus.',
  };
  const status = form.querySelector('[data-status]');
  const submit = form.querySelector('[data-submit]');
  const label = submit.innerHTML;
  form.querySelector('[data-started]').value = String(Date.now());
  const mail = form.dataset.mail || '';
  const show = (m) => { status.textContent = m; status.hidden = false; };
  if (new URLSearchParams(location.search).get('status') === 'fehler') show(`Da ist etwas schiefgelaufen. Versuch es bitte noch einmal oder schreib mir direkt an ${mail}.`);

  const validate = () => {
    const v = (n) => (form.elements[n]?.value || '').trim();
    const e = {};
    if (!v('name')) e.name = MSG.name;
    if (!/^[^\s@<>()[\]\\,;:"]+@[^\s@<>()[\]\\,;:"]+\.[a-z]{2,}$/i.test(v('email'))) e.email = MSG.email;
    if (v('phone') && !/^[+0-9][0-9 ()/.-]{4,}$/.test(v('phone'))) e.phone = MSG.phone;
    if (!v('message')) e.message = MSG.message; else if (v('message').length < 10) e.message = MSG.messageShort;
    return e;
  };
  const paint = (errors, only) => form.querySelectorAll('[data-error]').forEach((el) => {
    const k = el.dataset.error;
    if (only && !only.has(k)) return;
    el.textContent = errors[k] || '';
    form.elements[k]?.setAttribute('aria-invalid', errors[k] ? 'true' : 'false');
  });
  const touched = new Set();
  form.addEventListener('focusout', (e) => { if (e.target.name && e.target.name !== 'topic') { touched.add(e.target.name); paint(validate(), touched); } });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    status.hidden = true;
    const errors = validate();
    paint(errors);
    const first = Object.keys(errors)[0];
    if (first) { form.elements[first].focus(); return; }
    submit.disabled = true;
    submit.textContent = 'Wird gesendet …';
    try {
      const res = await fetch(form.action, { method: 'POST', headers: { accept: 'application/json' }, body: new FormData(form) });
      const body = await res.json().catch(() => ({}));
      if (res.ok && body.ok) {
        const n = String(form.elements.name.value).trim().split(' ')[0];
        location.href = '/kontakt/danke' + (n ? `?name=${encodeURIComponent(n)}` : '');
        return;
      }
      if (body.errors) { paint(body.errors); show('Bitte prüf noch einmal die markierten Felder.'); }
      else show(`Da ist etwas schiefgelaufen. Deine Eingaben sind noch da – versuch es bitte noch einmal oder schreib mir direkt an ${mail}.`);
    } catch {
      show(`Die Verbindung hat nicht geklappt. Deine Eingaben sind noch da – versuch es bitte noch einmal oder schreib mir direkt an ${mail}.`);
    }
    submit.disabled = false;
    submit.innerHTML = label;
  });
})();

/* Startseite: Bewegung – Wort-Animation, Spotlight, Parallax, Scroll-Text, leuchtende Karten, Fortschritt */
(() => {
  const home = document.querySelector('[data-home]');
  if (!home) return;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(pointer: fine)').matches;
  const $$ = (s, el = home) => [...el.querySelectorAll(s)];

  // Text in Wörter zerlegen (nur Textknoten, Markup wie <b>?</b> bleibt)
  const splitWords = (el, cls) => {
    let i = 0;
    const walk = (node) => [...node.childNodes].forEach((n) => {
      if (n.nodeType === 3) {
        const frag = document.createDocumentFragment();
        n.textContent.split(/(\s+)/).forEach((part) => {
          if (!part) return;
          if (/^\s+$/.test(part)) { frag.append(part); return; }
          const s = document.createElement('span'); s.className = cls; s.style.setProperty('--i', i++); s.textContent = part; frag.append(s);
        });
        n.replaceWith(frag);
      } else if (n.nodeType === 1) { if (n.tagName === 'B') n.style.setProperty('--i', i++); else walk(n); }
    });
    walk(el);
  };
  if (!reduce) $$('.hero__q > span').forEach((s) => splitWords(s, 'w'));

  // Scroll-Text: Wörter leuchten nacheinander auf
  const scrub = home.querySelector('[data-scrub]');
  let words = [];
  if (scrub && !reduce) { splitWords(scrub, 'sw'); words = $$('.sw', scrub); }

  // Fortschrittsbalken, Scroll-Text, Parallax – ein gemeinsamer Scroll-Takt
  const bar = home.querySelector('.progress');
  const par = $$('[data-parallax]');
  let ticking = false;
  const onScroll = () => {
    ticking = false;
    const de = document.documentElement, vh = innerHeight;
    if (bar) bar.style.setProperty('--sp', (scrollY / Math.max(1, de.scrollHeight - vh)).toFixed(4));
    if (words.length) {
      const r = scrub.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, (vh * 0.85 - r.top) / (r.height + vh * 0.4)));
      const lit = Math.round(p * words.length);
      words.forEach((w, i) => w.classList.toggle('is-lit', i < lit));
    }
    par.forEach((el) => {
      const r = el.getBoundingClientRect();
      const c = (r.top + r.height / 2 - vh / 2) / vh;
      el.style.transform = `translate3d(0, ${(c * -40).toFixed(1)}px, 0)`;
    });
  };
  const queue = () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } };
  if (!reduce) { addEventListener('scroll', queue, { passive: true }); addEventListener('resize', queue); onScroll(); }
  else words.forEach((w) => w.classList.add('is-lit'));

  if (reduce || !fine) return;

  // Hero: Spotlight folgt der Maus, Handy und Büro schweben in zwei Ebenen
  const hero = home.querySelector('[data-hero]');
  const desk = home.querySelector('.flow__desk'), phone = home.querySelector('.flow__phone');
  let hr = 0;
  hero?.addEventListener('pointermove', (e) => {
    if (hr) return;
    hr = requestAnimationFrame(() => {
      hr = 0;
      const r = hero.getBoundingClientRect();
      const x = e.clientX - r.left, y = e.clientY - r.top;
      hero.style.setProperty('--mx', x + 'px'); hero.style.setProperty('--my', y + 'px');
      const nx = x / r.width - 0.5, ny = y / r.height - 0.5;
      if (desk) desk.style.transform = `perspective(1200px) translate3d(${nx * -10}px, ${ny * -8}px, 0) rotateY(${nx * 6}deg) rotateX(${ny * -5}deg)`;
      if (phone) phone.style.transform = `perspective(1200px) translate3d(${nx * 22}px, ${ny * 18}px, 0) rotateY(${nx * 10}deg) rotateX(${ny * -8}deg)`;
    });
  });
  hero?.addEventListener('pointerleave', () => { if (desk) desk.style.transform = ''; if (phone) phone.style.transform = ''; });

  // Magnetischer Knopf
  $$('[data-magnetic]').forEach((b) => {
    b.addEventListener('pointermove', (e) => {
      const r = b.getBoundingClientRect();
      b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * 0.25}px, ${(e.clientY - r.top - r.height / 2) * 0.35}px)`;
    });
    b.addEventListener('pointerleave', () => { b.style.transform = ''; });
  });

  // Karten: Licht unterm Mauszeiger
  $$('[data-glow]').forEach((c) => {
    c.addEventListener('pointermove', (e) => {
      const r = c.getBoundingClientRect();
      const x = e.clientX - r.left, y = e.clientY - r.top;
      c.style.setProperty('--x', x + 'px'); c.style.setProperty('--y', y + 'px');
    });
  });
})();

/* Terminbuchung (rootelio.de/termin) */
(() => {
  const box = document.querySelector('[data-booking]');
  if (!box) return;
  // Auf der Kontaktseite ist die Buchung optional: ohne freie Termine bleibt sie einfach ausgeblendet
  const optional = box.hasAttribute('data-booking-optional');
  const wrap = box.closest('[data-booking-wrap]');
  const reveal = (on) => {
    if (!wrap) return;
    wrap.hidden = !on;
    if (on && location.hash === '#termin') requestAnimationFrame(() => wrap.scrollIntoView({ block: 'start' }));
  };
  const API = '/api/termine.php';
  const $ = (s) => box.querySelector(s);
  const show = (name) => box.querySelectorAll('[data-step]').forEach((el) => { el.hidden = el.dataset.step !== name; });
  const call = async (body) => {
    const r = await fetch(API, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) } : { headers: { Accept: 'application/json' } });
    let j = {};
    try { j = await r.json(); } catch (e) { j = { ok: false }; }
    return j;
  };
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const mail = box.dataset.mail || '';
  const params = new URLSearchParams(location.search);

  // ── Absagen über den Link aus der Bestätigungsmail
  const cancelToken = optional ? null : params.get('absagen');
  if (cancelToken) {
    show('cancel');
    const form = $('[data-cancel-form]');
    const msg = $('[data-cancel-msg]');
    call({ action: 'info', token: cancelToken }).then((j) => {
      if (!j.ok) { form.hidden = true; msg.hidden = false; msg.textContent = j.message || 'Diesen Termin gibt es nicht (mehr).'; return; }
      $('[data-cancel-when]').textContent = j.label + ' · ' + j.form;
      if (j.status !== 'booked' || j.past) { form.hidden = true; msg.hidden = false; msg.textContent = j.status !== 'booked' ? 'Dieser Termin ist bereits abgesagt.' : 'Dieser Termin liegt in der Vergangenheit.'; }
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      form.querySelector('button').disabled = true;
      const j = await call({ action: 'cancel', token: cancelToken, reason: form.elements.reason.value });
      form.hidden = true; msg.hidden = false;
      $('[data-cancel-title]').textContent = j.ok ? 'Termin abgesagt' : 'Das hat nicht geklappt';
      msg.innerHTML = j.ok ? 'Danke für die Rückmeldung. Du bekommst eine kurze Bestätigung per Mail. <a href="/termin">Neuen Termin buchen</a>' : esc(j.message || `Bitte schreib mir direkt an ${mail}.`);
    });
    return;
  }

  // ── Buchen
  const daysEl = $('[data-days]'), timesEl = $('[data-times]'), form = $('[data-step=form]');
  const status = form.querySelector('[data-status]');
  let slots = [], forms = {}, chosen = null;
  const fail = (m) => { status.textContent = m; status.hidden = false; status.scrollIntoView({ block: 'center', behavior: 'smooth' }); };

  const renderTimes = (date) => {
    daysEl.querySelectorAll('button').forEach((b) => b.setAttribute('aria-selected', b.dataset.date === date ? 'true' : 'false'));
    timesEl.innerHTML = slots.filter((s) => s.date === date).map((s) => `<button type="button" class="book__time" data-slot="${s.id}">${esc(s.time)} Uhr</button>`).join('');
  };
  const load = async () => {
    show('loading');
    const j = await call();
    slots = (j.ok && j.enabled && j.slots) || [];
    forms = j.forms || {};
    if (!slots.length) { if (optional) reveal(false); else show('empty'); return; }
    const days = [...new Map(slots.map((s) => [s.date, s])).values()];
    daysEl.innerHTML = days.map((s) => {
      const [wd, dm] = s.day.split(', ');
      const n = slots.filter((x) => x.date === s.date).length;
      return `<button type="button" class="book__day" role="tab" data-date="${s.date}" aria-selected="false"><small>${esc(wd)}</small><b>${esc(dm)}</b><small>${n} frei</small></button>`;
    }).join('');
    $('[data-forms]').innerHTML = Object.entries(forms).map(([k, l], i) => `<label class="choice"><input type="radio" name="form" value="${k}"${i === 0 ? ' checked' : ''}><span>${esc(l)}</span></label>`).join('');
    syncForm();
    show('pick');
    renderTimes(days[0].date);
    if (optional) reveal(true);
  };
  daysEl.addEventListener('click', (e) => { const b = e.target.closest('[data-date]'); if (b) renderTimes(b.dataset.date); });
  timesEl.addEventListener('click', (e) => {
    const b = e.target.closest('[data-slot]');
    if (!b) return;
    chosen = slots.find((s) => String(s.id) === b.dataset.slot);
    const ps = $('[data-pick-status]'); if (ps) ps.hidden = true;
    $('[data-chosen]').textContent = chosen.label;
    status.hidden = true;
    show('form');
    form.querySelector('input[name=form]:checked')?.focus();
    form.scrollIntoView({ block: 'start', behavior: 'smooth' });
  });
  $('[data-change]').addEventListener('click', () => { show('pick'); if (chosen) renderTimes(chosen.date); });

  const syncForm = () => {
    const v = form.querySelector('input[name=form]:checked')?.value;
    form.querySelector('[data-for-form=onsite]').hidden = v !== 'onsite';
    form.querySelector('[data-phone-opt]').textContent = v === 'phone' ? '(ich rufe dich an)' : '(optional)';
  };
  form.addEventListener('change', (e) => { if (e.target.name === 'form') syncForm(); });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    status.hidden = true;
    form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
    const v = (n) => (form.elements[n]?.value || '').trim();
    const f = form.querySelector('input[name=form]:checked')?.value || '';
    const errors = {};
    if (!v('name')) errors.name = 'Wie darf ich dich ansprechen?';
    if (!/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v('email'))) errors.email = 'Bitte gib eine gültige E-Mail-Adresse an.';
    if (f === 'phone' && !/^[+0-9][0-9 ()/.-]{4,}$/.test(v('phone'))) errors.phone = 'Für ein Telefongespräch brauche ich deine Nummer.';
    if (f === 'onsite' && v('address').length < 8) errors.address = 'Wohin soll ich kommen? Bitte Straße und Ort angeben.';
    const paint = (errs) => Object.entries(errs).forEach(([k, m]) => { const el = form.querySelector(`[data-error=${k}]`); if (el) el.textContent = m; form.elements[k]?.setAttribute?.('aria-invalid', 'true'); });
    if (Object.keys(errors).length) { paint(errors); form.elements[Object.keys(errors)[0]]?.focus?.(); return; }
    const btn = form.querySelector('[data-submit]');
    btn.disabled = true; const label = btn.textContent; btn.textContent = 'Wird gebucht …';
    const j = await call({ action: 'book', slot: chosen.id, form: f, name: v('name'), company: v('company'), email: v('email'), phone: v('phone'),
      address: v('address'), message: v('message'), website: v('website') });
    btn.disabled = false; btn.textContent = label;
    if (j.ok) {
      $('[data-done-when]').textContent = j.label;
      $('[data-done-how]').innerHTML = j.jitsi ? `Video-Raum: <a href="${esc(j.jitsi)}" target="_blank" rel="noopener">${esc(j.jitsi.replace('https://', ''))}</a>` : esc(j.form) + (f === 'phone' ? ' – ich rufe dich an.' : '');
      try { $('[data-ics]').href = URL.createObjectURL(new Blob([Uint8Array.from(atob(j.ics), (c) => c.charCodeAt(0))], { type: 'text/calendar' })); } catch (err) { $('[data-ics]').hidden = true; }
      show('done');
      $('[data-step=done]').focus();
      window.scrollTo({ top: box.getBoundingClientRect().top + scrollY - 120, behavior: 'smooth' });
      return;
    }
    if (j.errors?.slot) {
      await load();
      const ps = $('[data-pick-status]');
      if (ps) { ps.textContent = j.errors.slot; ps.hidden = false; }
      return;
    }
    if (j.errors) { paint(j.errors); }
    fail(j.message || `Da ist etwas schiefgelaufen. Versuch es bitte noch einmal oder schreib mir an ${mail}.`);
  });
  load().catch(() => (optional ? reveal(false) : show('empty')));
})();

/* Terminbuchung: Buttons stellen sich selbst um, sobald online Termine frei sind –
   ohne dass die Website dafür neu veröffentlicht werden muss. */
(() => {
  const ctas = document.querySelectorAll('[data-cta]');
  const only = document.querySelectorAll('[data-booking-only]');
  if ((!ctas.length && !only.length) || document.querySelector('[data-booking]')) return;
  const apply = (on) => {
    ctas.forEach((a) => {
      const href = on ? a.dataset.ctaOn : a.dataset.ctaOff;
      if (href) a.setAttribute('href', href);
      const label = on ? a.dataset.labelOn : a.dataset.labelOff;
      if (label) a.textContent = label;
    });
    only.forEach((el) => { el.hidden = !on; });
  };
  const KEY = 'rootelio-termine';
  try {
    const c = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    if (c && Date.now() - c.t < 5 * 60 * 1000) { apply(c.on); return; }
  } catch (e) { /* privat */ }
  fetch('/api/termine.php', { headers: { Accept: 'application/json' } })
    .then((r) => r.json())
    .then((j) => {
      const on = !!(j && j.ok && j.enabled && Array.isArray(j.slots) && j.slots.length);
      try { sessionStorage.setItem(KEY, JSON.stringify({ on, t: Date.now() })); } catch (e) { /* privat */ }
      apply(on);
    })
    .catch(() => { /* Werkbank nicht erreichbar: Seite bleibt, wie sie veröffentlicht wurde */ });
})();

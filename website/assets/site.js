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

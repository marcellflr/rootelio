/* Website-Entwurf „Bühne“: Licht an, Spot folgt der Maus, Equalizer, Einblenden beim Scrollen, Merkliste */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const screen = $('.browser__screen');
  const hero = $('[data-hero]');

  // Laptop / Handy umschalten
  $$('[data-viewport]').forEach((b) => b.addEventListener('click', () => {
    $('[data-browser]').classList.toggle('browser--phone', b.dataset.viewport === 'phone');
    $$('[data-viewport]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
  }));
  // Links innerhalb des Entwurfs scrollen nur im Browser-Fenster
  $$('.ws a[href="#"]').forEach((a) => a.addEventListener('click', (e) => e.preventDefault()));
  $$('.ws a[href^="#ws-"]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    const t = $(a.getAttribute('href'));
    screen.scrollTo({ top: t.getBoundingClientRect().top - screen.getBoundingClientRect().top + screen.scrollTop - 60, behavior: calm ? 'auto' : 'smooth' });
  }));

  // Licht an
  setTimeout(() => hero.classList.add('is-on'), calm ? 0 : 350);

  // Equalizer
  const eq = $('[data-eq]');
  eq.innerHTML = Array.from({ length: 44 }, (_, i) => {
    const mid = 1 - Math.abs(i - 21.5) / 26;
    return `<span style="--d:${(0.45 + Math.random() * 0.9).toFixed(2)}s;--dl:-${(Math.random() * 2).toFixed(2)}s;--h:${(0.3 + mid * 0.7 * Math.random() + 0.1).toFixed(2)}"></span>`;
  }).join('');

  // Verfolger-Spot
  let raf = 0;
  hero.addEventListener('pointermove', (e) => {
    if (raf) return;
    raf = requestAnimationFrame(() => {
      const r = hero.getBoundingClientRect();
      hero.style.setProperty('--mx', `${e.clientX - r.left}px`);
      hero.style.setProperty('--my', `${e.clientY - r.top}px`);
      raf = 0;
    });
  });

  // Showmodus
  const show = $('[data-show]');
  show.addEventListener('click', () => {
    const on = !hero.classList.contains('is-show');
    hero.classList.toggle('is-show', on);
    show.setAttribute('aria-pressed', String(on));
    show.textContent = on ? '■ Show beenden' : '▶ Showmodus';
  });

  // Wechselnder Anlass
  const rot = $('[data-rot]');
  const words = ['Ihre Hochzeit', 'Ihre Firmenfeier', 'Ihr Vereinsfest', 'Ihre Tagung', 'Ihren Abiball', 'Ihren Geburtstag'];
  let w = 0;
  if (!calm) setInterval(() => {
    rot.classList.toggle('is-in', false); rot.classList.toggle('is-out', true);
    setTimeout(() => { w = (w + 1) % words.length; rot.textContent = words[w]; rot.classList.toggle('is-out', false); rot.classList.toggle('is-in', true); }, 330);
  }, 2400);

  // Jahre seit 1997
  const years = new Date().getFullYear() - 1997;
  $$('[data-years]').forEach((b) => { b.dataset.count = years; b.textContent = years; });

  // Zähler
  const count = (b) => {
    const to = Number(b.dataset.count); const from = to > 1000 ? 1960 : 0; const t0 = performance.now();
    const tick = (t) => { const p = Math.min(1, (t - t0) / 1400); b.textContent = Math.round(from + (to - from) * (1 - (1 - p) ** 3)); if (p < 1) requestAnimationFrame(tick); };
    requestAnimationFrame(tick);
  };

  // Einblenden beim Scrollen (im Browser-Fenster des Entwurfs)
  const io = new IntersectionObserver((entries) => entries.forEach((en) => {
    if (!en.isIntersecting) return;
    en.target.classList.add('is-in');
    if (!calm) $$('[data-count]', en.target).forEach(count);
    io.unobserve(en.target);
  }), { root: screen, threshold: 0.15 });
  $$('[data-reveal]').forEach((el) => io.observe(el));

  // Leiste wird beim Scrollen fest, Zeitleiste füllt sich
  const nav = $('[data-st-nav]');
  const time = $('[data-time]');
  const onScroll = () => {
    nav.classList.toggle('is-solid', screen.scrollTop > 40);
    const r = time.getBoundingClientRect(); const v = screen.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (v.top + v.height * 0.7 - r.top) / r.height));
    time.style.setProperty('--p', p.toFixed(3));
  };
  screen.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Spotlight auf den Leistungs-Karten
  $$('[data-spot]').forEach((c) => c.addEventListener('pointermove', (e) => {
    const r = c.getBoundingClientRect();
    c.style.setProperty('--x', `${e.clientX - r.left}px`); c.style.setProperty('--y', `${e.clientY - r.top}px`);
  }));

  // Merkliste
  const cart = $('[data-cart]'), n = $('[data-cart-n]');
  $$('[data-add]').forEach((b) => b.addEventListener('click', () => {
    const on = b.getAttribute('aria-pressed') !== 'true';
    b.setAttribute('aria-pressed', String(on));
    b.closest('li').classList.toggle('is-on', on);
    n.textContent = $$('[data-add][aria-pressed=true]').length;
    cart.classList.toggle('is-bump', false); void cart.offsetWidth; cart.classList.toggle('is-bump', true);
  }));
})();

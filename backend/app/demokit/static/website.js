/* Website-Entwurf: Umschalter Laptop/Handy und Sprungmarken im Browser-Rahmen */
document.querySelectorAll('[data-viewport]').forEach((b) => b.addEventListener('click', () => {
  document.querySelector('[data-browser]').classList.toggle('browser--phone', b.dataset.viewport === 'phone');
  document.querySelectorAll('[data-viewport]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
}));
document.querySelectorAll('.ws a[href="#"]').forEach((a) => a.addEventListener('click', (e) => e.preventDefault()));
document.querySelectorAll('.ws a[href^="#ws-"]').forEach((a) => a.addEventListener('click', (e) => {
  e.preventDefault();
  const t = document.querySelector(a.getAttribute('href')); const sc = document.querySelector('.browser__screen');
  sc.scrollTo({ top: t.getBoundingClientRect().top - sc.getBoundingClientRect().top + sc.scrollTop - 8, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}));

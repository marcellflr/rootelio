// ROOTELIO Werkbank – kleine Helfer, ohne Bibliotheken
(() => {
  // Mobiles Menü
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => document.body.classList.toggle('nav-open'));
  document.addEventListener('click', (e) => {
    if (document.body.classList.contains('nav-open') && !e.target.closest('.side') && !e.target.closest('[data-nav-toggle]')) document.body.classList.remove('nav-open');
  });

  // Rückfrage vor gefährlichen Aktionen
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('submit', (e) => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
  });

  // Textbausteine in die Antwort einfügen
  const snippet = document.querySelector('[data-snippet]');
  const body = document.querySelector('[data-reply-body]');
  if (snippet && body) {
    snippet.addEventListener('change', () => {
      const opt = snippet.selectedOptions[0];
      if (!opt || !opt.value) return;
      const text = opt.dataset.body || '';
      body.value = body.value.trim() ? body.value.trimEnd() + '\n\n' + text : text;
      body.focus();
      snippet.value = '';
    });
  }

  // Ungespeicherte Antwort nicht versehentlich verlieren
  document.querySelectorAll('[data-guard]').forEach((form) => {
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  // Strg/Cmd + Enter sendet das Formular
  document.querySelectorAll('textarea').forEach((ta) => {
    ta.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') ta.form?.requestSubmit();
    });
  });

  // Auto-Submit für Auswahlfelder
  document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.requestSubmit()));
})();

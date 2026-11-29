// ROOTELIO Werkbank – kleine Helfer, ohne Bibliotheken
(() => {
  // Mobiles Menü
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => document.body.classList.toggle('nav-open'));
  document.addEventListener('click', (e) => {
    if (document.body.classList.contains('nav-open') && !e.target.closest('.side') && !e.target.closest('[data-nav-toggle]')) document.body.classList.remove('nav-open');
  });

  // Rückfrage beim Klick auf einen bestimmten Knopf (z. B. Festschreiben)
  document.querySelectorAll('[data-confirm-click]').forEach((b) => b.addEventListener('click', (e) => { if (!confirm(b.dataset.confirmClick)) e.preventDefault(); }));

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

  // Seitenleiste aus-/einblenden (Knopf oder ⌃⌘S / Strg+Alt+S), Zustand merken
  const toggleSide = () => {
    const hidden = document.body.classList.toggle('side-hidden');
    try { localStorage.setItem('wb-side', hidden ? 'hidden' : 'shown'); } catch (e) {}
  };
  document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', toggleSide);
  document.addEventListener('keydown', (e) => {
    if (e.key.toLowerCase() === 's' && ((e.ctrlKey && e.metaKey) || (e.ctrlKey && e.altKey))) { e.preventDefault(); toggleSide(); }
  });

  // ⌘/Strg + S speichert den Website-Editor
  const editor = document.querySelector('form.editor, form#vertrag');
  if (editor) {
    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && !e.altKey && !(e.ctrlKey && e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        editor.querySelector('button[value=save]')?.click();
      }
    });
  }

  // Textfelder wachsen mit dem Inhalt
  const grow = (t) => { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight + 2, 640) + 'px'; };
  document.querySelectorAll('textarea[data-autogrow]').forEach((t) => { grow(t); t.addEventListener('input', () => grow(t)); });

  // Wiederholbare Gruppen: Eintrag hinzufügen
  document.querySelectorAll('[data-repeat]').forEach((box) => {
    const items = box.querySelector('[data-items]');
    const tpl = box.querySelector('template[data-template]');
    box.querySelector('[data-add]')?.addEventListener('click', () => {
      const i = 'n' + Date.now().toString(36);
      const frag = tpl.content.cloneNode(true);
      frag.querySelectorAll('[name],[id],[for]').forEach((el) => {
        ['name', 'id', 'for'].forEach((a) => { if (el.hasAttribute(a)) el.setAttribute(a, el.getAttribute(a).replaceAll('__i__', i)); });
      });
      items.appendChild(frag);
      const added = items.lastElementChild;
      added.querySelectorAll('textarea[data-autogrow]').forEach((t) => { grow(t); t.addEventListener('input', () => grow(t)); });
      added.querySelector('input,textarea')?.focus();
      editor?.dispatchEvent(new Event('input'));
    });
  });

  // Bilder: Auswahl lädt sofort hoch, Ziehen & Ablegen funktioniert
  document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type=file]');
    input?.addEventListener('change', () => { if (input.files.length) zone.requestSubmit(); });
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('is-over')));
    zone.addEventListener('drop', (e) => { e.preventDefault(); if (e.dataTransfer?.files.length) { input.files = e.dataTransfer.files; zone.requestSubmit(); } });
  });

  // Laufende Uhr: verstrichene Zeit live anzeigen
  const since = document.querySelectorAll('[data-since]');
  if (since.length) {
    const tick = () => since.forEach((el) => {
      const m = Math.max(0, Math.floor((Date.now() - Date.parse(el.dataset.since)) / 60000));
      el.textContent = Math.floor(m / 60) + ':' + String(m % 60).padStart(2, '0') + ' h';
    });
    tick();
    setInterval(tick, 30000);
  }
})();

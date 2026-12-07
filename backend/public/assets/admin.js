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
      el.textContent = el.hasAttribute('data-since-min') ? m + ' Min.' : Math.floor(m / 60) + ':' + String(m % 60).padStart(2, '0') + ' h';
    });
    tick();
    setInterval(tick, 30000);
  }

  // Erstgespräch: automatisch speichern, Gesprächsform, Fortschritt, Schnellwahl Datum
  const meet = document.querySelector('form[data-autosave]');
  if (meet) {
    const status = document.querySelector('[data-autosave-status]');
    let timer = null, dirty = false;
    const data = () => { const fd = new FormData(meet); fd.set('do', 'autosave'); return fd; };
    const save = async () => {
      if (!dirty) return;
      dirty = false;
      try {
        const r = await fetch(meet.action || location.href, { method: 'POST', body: data(), credentials: 'same-origin' });
        const j = await r.json();
        if (status) status.textContent = j.ok ? '· gespeichert ' + j.at.slice(0, 5) : '· ' + (j.error || 'nicht gespeichert');
      } catch (e) { dirty = true; if (status) status.textContent = '· offline – wird erneut versucht'; }
    };
    const progress = () => meet.querySelectorAll('.meet__sec').forEach((sec) => {
      const fields = [...sec.querySelectorAll('textarea, input[type=checkbox]')];
      const done = fields.filter((f) => (f.type === 'checkbox' ? f.checked : f.value.trim() !== '')).length;
      const out = document.querySelector('[data-progress="' + sec.id + '"]');
      if (out && fields.length) out.textContent = done + '/' + fields.length;
    });
    const changed = () => { dirty = true; if (status) status.textContent = '· …'; clearTimeout(timer); timer = setTimeout(save, 1200); progress(); };
    meet.addEventListener('input', changed);
    meet.addEventListener('change', changed);
    setInterval(save, 15000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden' && dirty) { dirty = false; navigator.sendBeacon(meet.action || location.href, data()); } });
    const showForm = () => {
      const v = meet.querySelector('input[name=form]:checked')?.value;
      document.querySelectorAll('[data-show-form]').forEach((el) => { el.hidden = el.dataset.showForm !== v; });
    };
    meet.querySelectorAll('input[name=form]').forEach((r) => r.addEventListener('change', showForm));
    document.querySelectorAll('[data-set-date]').forEach((b) => b.addEventListener('click', () => {
      const d = new Date(); d.setDate(d.getDate() + Number(b.dataset.days));
      const inp = document.querySelector(b.dataset.setDate);
      inp.value = d.toISOString().slice(0, 10);
      inp.dispatchEvent(new Event('change', { bubbles: true }));
    }));
  }

  document.querySelectorAll('[data-select-all]').forEach((el) => el.addEventListener('focus', () => el.select()));
})();

// Akquise-Board: Karten per Ziehen in eine andere Spalte verschieben (nutzt das Auswahlfeld der Karte)
(() => {
  const board = document.querySelector('[data-board]');
  if (!board) return;
  let dragged = null;
  board.addEventListener('dragstart', (e) => {
    dragged = e.target.closest('[data-lead]');
    if (!dragged) return;
    dragged.classList.add('is-dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', dragged.dataset.lead);
  });
  board.addEventListener('dragend', () => { dragged?.classList.remove('is-dragging'); board.querySelectorAll('.is-over').forEach((c) => c.classList.remove('is-over')); });
  board.addEventListener('dragover', (e) => {
    const col = e.target.closest('[data-stage]');
    if (!col || !dragged) return;
    e.preventDefault();
    board.querySelectorAll('.is-over').forEach((c) => c !== col && c.classList.remove('is-over'));
    col.classList.add('is-over');
  });
  board.addEventListener('drop', (e) => {
    const col = e.target.closest('[data-stage]');
    if (!col || !dragged) return;
    e.preventDefault();
    const sel = dragged.querySelector('[data-stage-select]');
    if (sel && sel.value !== col.dataset.stage) {
      col.querySelector('.board__cards')?.prepend(dragged);
      sel.value = col.dataset.stage;
      sel.form.requestSubmit();
    }
  });
})();

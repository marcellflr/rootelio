/* Gemeinsamer Datenspeicher der Demo (IT-Eventsolutions): api.php auf dem Server, sonst (lokal geöffnet) localStorage */
window.Store = (() => {
  const KEY = 'itev-demo-anfragen';
  let online = location.protocol.startsWith('http');
  const local = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } },
    set(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privat */ } },
  };
  // Veranstaltungstermine relativ zu heute, damit die Demo immer aktuell aussieht
  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const inDays = (n, sat = false) => { const d = new Date(); d.setDate(d.getDate() + n); if (sat) d.setDate(d.getDate() + ((6 - d.getDay() + 7) % 7)); return iso(d); };
  const seed = () => {
    const t = Date.now() / 1000;
    const hochzeit = inDays(40, true);
    return [
      { id: 'A-1046', demo: true, type: 'feier', status: 'neu', created: t - 2400, name: 'Lena Becker', phone: '0171 5550 318', email: '', ort: '35716 Dietzhölztal', datum: hochzeit, besichtigung: true, rueckruf: 'abends',
        details: { Anlass: 'Hochzeit', Gäste: '120', Location: 'drinnen', Technik: 'Beschallung, Partylicht, Mikrofon für Reden', Service: 'Lieferung & Aufbau', Budget: '500 – 1.500 €' }, fotos: [], note: 'Trauung draußen im Garten, Feier danach im Saal vom Dorfgemeinschaftshaus – geht beides?' },
      { id: 'A-1045', demo: true, type: 'firma', status: 'neu', created: t - 3 * 3600, name: 'Daniel Krämer', phone: '0160 5550 442', email: 'd.kraemer@example.com', ort: '35745 Herborn', datum: inDays(9), besichtigung: false, rueckruf: 'vormittags',
        details: { Art: 'Präsentation / Hausmesse', Teilnehmer: '60', Technik: 'Funkmikrofone, Beamer & Leinwand, Beschallung', Betreuung: 'mit Techniker vor Ort' }, fotos: [], note: 'Zwei Vorträge à 30 Minuten, danach Get-together mit Hintergrundmusik.' },
      { id: 'A-1044', demo: true, type: 'openair', status: 'angebot', created: t - 2 * 86400, name: 'Markus Hof (Sportverein)', phone: '0151 5550 977', email: '', ort: '35685 Dillenburg', datum: inDays(75, true), besichtigung: true, rueckruf: 'egal',
        details: { Art: 'Vereinsfest', Besucher: '800', Bühne: 'ja, mit Dach', Technik: 'große Beschallung, Bühnenlicht, Band-Technik', Betreuung: 'mit Techniker vor Ort' }, fotos: [], note: 'Samstagabend zwei Bands, Sonntag Frühschoppen. Angebot ist raus.' },
      { id: 'A-1043', demo: true, type: 'miete', status: 'gebucht', created: t - 86400, name: 'Jonas Wirth (DJ)', phone: '0176 5550 120', email: '', ort: '', datum: inDays(4), besichtigung: false, rueckruf: 'egal',
        details: { Merkliste: 'Aktiv-Lautsprecher (Paar), Funkmikrofon, LED-Scheinwerfer (Set)', Mietdauer: 'Wochenende', Übergabe: 'selbst abholen' }, fotos: [], note: '' },
      { id: 'A-1042', demo: true, type: 'reparatur', status: 'neu', created: t - 26 * 3600, name: 'Petra Sommer', phone: '', email: 'petra.sommer@example.com', ort: '35708 Haiger', datum: '', besichtigung: false, rueckruf: 'egal',
        details: { Gerät: 'Endstufe / Verstärker', Fehler: 'Brummt auf dem linken Kanal, sobald das Gerät warm wird.' }, fotos: [], note: '' },
      { id: 'A-1041', demo: true, type: 'feier', status: 'gebucht', created: t - 6 * 86400, name: 'Familie Roth', phone: '02771 5550 144', email: '', ort: '35683 Dillenburg', datum: hochzeit, besichtigung: false, rueckruf: 'egal',
        details: { Anlass: 'Geburtstag', Gäste: '50', Location: 'drinnen', Technik: 'Beschallung, Partylicht', Service: 'selbst abholen' }, fotos: [], note: '60. Geburtstag im Vereinsheim.' },
    ];
  };
  const localItems = () => local.get() || seed();
  async function api(body) {
    const r = await fetch('api.php', body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : { cache: 'no-store' });
    if (!r.ok && r.status !== 422 && r.status !== 429) throw new Error('HTTP ' + r.status);
    return r.json();
  }
  async function list() {
    if (online) { try { return (await api()).items; } catch (e) { online = false; } }
    return localItems();
  }
  async function create(item) {
    if (online) { try { const j = await api({ action: 'create', item }); if (j.ok) return j.item; throw new Error(j.error); } catch (e) { if (String(e.message).startsWith('HTTP')) online = false; else throw e; } }
    const items = localItems();
    const max = Math.max(1046, ...items.map((x) => parseInt(x.id.slice(2), 10)));
    const full = { ...item, id: 'A-' + (max + 1), demo: false, status: 'neu', created: Date.now() / 1000 };
    try { local.set([full, ...items]); } catch (e) { local.set([{ ...full, fotos: [] }, ...items]); }
    return full;
  }
  async function setStatus(id, status, reply) {
    if (online) { try { await api({ action: 'status', id, status, reply }); return; } catch (e) { online = false; } }
    local.set(localItems().map((x) => (x.id === id ? { ...x, status, reply: reply ?? x.reply } : x)));
  }
  async function reset() {
    if (online) { try { await api({ action: 'reset' }); return; } catch (e) { online = false; } }
    local.set(seed());
  }
  return { list, create, setStatus, reset, isOnline: () => online };
})();

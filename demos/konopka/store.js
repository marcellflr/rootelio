/* Gemeinsamer Datenspeicher der Demo (Konopka): api.php auf dem Server, sonst (lokal geöffnet) localStorage */
window.Store = (() => {
  const KEY = 'konopka-demo-anfragen';
  let online = location.protocol.startsWith('http');
  const local = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } },
    set(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privat */ } },
  };
  const seed = () => {
    const t = Date.now() / 1000;
    return [
      { id: 'A-2031', demo: true, type: 'fassade', status: 'neu', created: t - 1800, name: 'Jana Weber', phone: '0171 5550 231', ort: '35578 Wetzlar', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'nachmittags',
        details: { Wofür: 'Anstrich / Putz', Gebäude: 'Einfamilienhaus', Seiten: 'rundum', 'Länge': '38 m', 'Höhe': '6–9 m', 'Aufstellfläche': 'Pflaster / Asphalt', Standzeit: '2–4 Wochen' }, fotos: [], note: 'Der Maler fängt Mitte des Monats an.' },
      { id: 'A-2030', demo: true, type: 'dach', status: 'neu', created: t - 7200, name: 'Familie Roth', phone: '02773 55 01 44', email: 'roth@example.com', ort: '35708 Haiger', wann: 'so schnell wie möglich', besichtigung: true, rueckruf: 'egal',
        details: { Wofür: 'Dach neu eindecken', 'Länge': '12 m', 'Höhe': '6–9 m', Seiten: '2 Seiten', 'Aufstellfläche': 'öffentlicher Gehweg', Standzeit: '1–2 Monate' }, fotos: [], note: 'Dachdecker ist beauftragt, Start nach Absprache.' },
      { id: 'A-2029', demo: true, type: 'verleih', status: 'neu', created: t - 86400, name: 'Thomas Klein', phone: '0160 5550 870', ort: '35683 Dillenburg', wann: 'flexibel', besichtigung: false, rueckruf: 'vormittags',
        details: { Was: 'Rollgerüst', Arbeitshöhe: '4–6 m', Mietdauer: '1 Woche', 'Übergabe': 'Abholung in Haiger', Wofür: 'Decke im Treppenhaus streichen' }, fotos: [], note: '' },
      { id: 'A-2028', demo: true, type: 'fassade', status: 'angebot', created: t - 2 * 86400, name: 'Sabine Hof (Hausverwaltung)', email: 'sabine.hof@example.com', phone: '06441 5550 12', ort: '35576 Wetzlar', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'egal',
        details: { Wofür: 'Dämmung', Gebäude: 'Mehrfamilienhaus', Seiten: '3 Seiten', 'Länge': '54 m', 'Höhe': '9–12 m', 'Aufstellfläche': 'Rasen / Beet', Standzeit: 'länger' }, fotos: [], note: 'Aufmaß war am Dienstag, Angebot ist raus.' },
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
    const max = Math.max(2031, ...items.map((x) => parseInt(x.id.slice(2), 10)));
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

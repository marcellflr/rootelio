/* Gemeinsamer Datenspeicher der Demo (Arhelger): api.php auf dem Server, sonst (lokal geöffnet) localStorage */
window.Store = (() => {
  const KEY = 'arhelger-demo-anfragen';
  let online = location.protocol.startsWith('http');
  const local = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } },
    set(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privat */ } },
  };
  const seed = () => {
    const t = Date.now() / 1000;
    return [
      { id: 'A-2031', demo: true, type: 'zaun', status: 'neu', created: t - 1800, name: 'Jana Weber', phone: '0171 5550 231', ort: '35745 Herborn', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'nachmittags',
        details: { Art: 'Doppelstabmatte', 'Länge': '24 m', 'Höhe': '1,20 m', 'Gelände': 'leicht geneigt', Tor: 'Gartentor', 'Alter Zaun': 'muss weg' }, fotos: ['img/zaun.webp'], note: 'Hund soll nicht mehr ausbüxen 🙂' },
      { id: 'A-2030', demo: true, type: 'garten', status: 'neu', created: t - 7200, name: 'Familie Roth', phone: '02772 55 01 44', email: 'roth@example.com', ort: '35683 Dillenburg', wann: 'flexibel', besichtigung: true, rueckruf: 'egal',
        details: { Was: 'Hecke schneiden', 'Länge': 'ca. 40 m', 'Höhe': '2–4 m', 'Grünschnitt': 'bitte mitnehmen', Zugang: 'teilweise Hang' }, fotos: ['img/hecke.webp'], note: '' },
      { id: 'A-2029', demo: true, type: 'montage', status: 'besichtigung', created: t - 86400, name: 'Thomas Klein', phone: '0160 5550 870', ort: '35764 Sinn', wann: 'so schnell wie möglich', besichtigung: false, rueckruf: 'vormittags',
        details: { Was: 'Markise', 'Befestigung an': 'Betondecke', Hinweis: 'Halterung ausgerissen nach Sturm' }, fotos: ['img/markise.webp'], note: 'Markise selbst ist noch in Ordnung.' },
      { id: 'A-2028', demo: true, type: 'elektro', status: 'angebot', created: t - 2 * 86400, name: 'Sabine Hof', email: 'sabine.hof@example.com', ort: '35756 Mittenaar', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'egal',
        details: { Was: 'Beleuchtung innen', Raum: 'Wohnzimmer', Wunsch: 'abgehängte Decke mit dimmbaren LED-Spots' }, fotos: ['img/renovierung.webp'], note: '' },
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

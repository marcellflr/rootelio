/* Gemeinsamer Datenspeicher der Demo (JF Bedachung): api.php auf dem Server, sonst (lokal geöffnet) localStorage */
window.Store = (() => {
  const KEY = 'jf-demo-anfragen';
  let online = location.protocol.startsWith('http');
  const local = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } },
    set(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privat */ } },
  };
  const seed = () => {
    const t = Date.now() / 1000;
    return [
      { id: 'A-2031', demo: true, type: 'notfall', status: 'neu', created: t - 900, name: 'Familie Roth', phone: '02771 55 01 44', email: '', ort: '35683 Dillenburg', wann: '', besichtigung: true, rueckruf: 'egal',
        details: { 'Was ist passiert': 'Ziegel / Schiefer abgedeckt', Dringlichkeit: 'heute noch', Dachart: 'Schiefer', Versicherung: 'noch nicht' }, fotos: [], note: 'Nach dem Sturm heute Nacht fehlen über dem Bad ein paar Schieferplatten.' },
      { id: 'A-2030', demo: true, type: 'dach', status: 'neu', created: t - 5400, name: 'Jana Weber', phone: '0171 5550 231', email: '', ort: '35708 Haiger', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'nachmittags',
        details: { Was: 'Dachfenster', Dachart: 'Ziegel / Pfannen', Gebäude: 'Einfamilienhaus' }, fotos: [], note: 'Zwei alte Dachfenster sollen getauscht werden.' },
      { id: 'A-2029', demo: true, type: 'klempner', status: 'neu', created: t - 86400, name: 'Thomas Klein', phone: '0160 5550 870', email: '', ort: '35745 Herborn', wann: 'flexibel', besichtigung: true, rueckruf: 'vormittags',
        details: { Was: 'Dachrinne', Material: 'Zink', Länge: '28 m' }, fotos: [], note: '' },
      { id: 'A-2028', demo: true, type: 'dach', status: 'angebot', created: t - 2 * 86400, name: 'Sabine Hof', phone: '', email: 'sabine.hof@example.com', ort: '35684 Dillenburg', wann: 'in den nächsten Wochen', besichtigung: true, rueckruf: 'egal',
        details: { Was: 'Dämmung', Dachart: 'Schiefer', Fläche: '140 m²', Gebäude: 'Einfamilienhaus' }, fotos: [], note: 'Termin vor Ort war am Montag, Angebot ist raus.' },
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

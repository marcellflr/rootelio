/* Gemeinsamer Datenspeicher der Demo: api.php auf dem Server, sonst (lokal geöffnet) localStorage */
window.Store = (() => {
  const KEY = 'dorndorf-demo-anliegen';
  let online = location.protocol.startsWith('http');
  const local = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } },
    set(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* privat */ } },
  };
  const seed = () => {
    const d = (n) => { const x = new Date(); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); };
    const t = Date.now() / 1000;
    return [
      { id: 'A-1041', demo: true, type: 'termin', status: 'neu', created: t - 1500, name: 'Erika Becker', phone: '02774 51 23 40', address: 'Hauptstraße 41, 35713 Eschenburg-Eibelshausen',
        termin: { code: '2611-0418', was: 'Feuerstättenschau', wann: d(3) + ' 08:00–12:00' }, wunsch: { art: 'verschieben', tage: [d(8), d(9)], zeit: 'nachmittags' }, note: 'Bin vormittags arbeiten.' },
      { id: 'A-1040', demo: true, type: 'termin', status: 'neu', created: t - 5400, name: 'Klaus Weber', phone: '0170 5550 112', address: 'Schulstraße 9, 35713 Eschenburg-Wissenbach',
        termin: { code: '2611-0402', was: 'Kehren und Messen', wann: d(2) + ' 12:00–16:00' }, wunsch: { art: 'zugang', tage: [], zeit: '' }, note: 'Schlüssel liegt bei Familie Roth, Hausnummer 5. Heizraum ist offen.' },
      { id: 'A-1039', demo: true, type: 'feuerstaette', status: 'arbeit', created: t - 86400, name: 'Sandra Hof', phone: '02774 7 01 23', email: 'sandra.hof@example.com', address: 'Wiesenweg 8, 35713 Eschenburg-Hirzenhain',
        details: { art: 'Kaminofen', datum: d(-3), dateien: ['typenschild.jpg', 'aufstellung.jpg'] }, note: 'Ofen wurde vom Fachbetrieb aufgestellt, Abnahme gewünscht.' },
      { id: 'A-1038', demo: true, type: 'energie', status: 'neu', created: t - 2 * 86400, name: 'Familie Schneider', phone: '0151 5550 774', email: 'schneider@example.com', address: 'Bergstraße 21, 35713 Eschenburg-Simmersbach',
        details: { themen: ['Hydraulischer Abgleich', 'Förderung KfW/BAFA'], gebaeude: 'Einfamilienhaus, Baujahr 1978' }, note: 'Wir wollen nächstes Jahr die Fenster und das Dach machen.' },
      { id: 'A-1037', demo: true, type: 'nachweis', status: 'erledigt', created: t - 4 * 86400, name: 'Thomas Lang', email: 'thomas.lang@example.com', address: 'Lindenstraße 2, 35713 Eschenburg-Roth',
        details: { art: 'Kehr- und Messbescheinigung', dateien: ['formblatt-2026.pdf'] }, note: '' },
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
    const max = Math.max(1041, ...items.map((x) => parseInt(x.id.slice(2), 10)));
    const full = { ...item, id: 'A-' + (max + 1), demo: false, status: 'neu', created: Date.now() / 1000 };
    local.set([full, ...items]);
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

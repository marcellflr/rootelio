// Vor dem Zeichnen: ausgeblendete Seitenleiste wiederherstellen (kein Aufblitzen)
try { if (localStorage.getItem('wb-side') === 'hidden' && innerWidth > 900) document.body.classList.add('side-hidden'); } catch (e) {}

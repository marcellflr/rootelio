// Erzeugt die ROOTELIO-Wortmarke als Pfad-SVG (unabhängig von installierten Schriften).
import opentype from 'opentype.js';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';

const fontPath = 'node_modules/@fontsource/geist/files/geist-latin-500-normal.woff';
const buf = readFileSync(fontPath);
const font = opentype.parse(buf.buffer.slice(buf.byteOffset, buf.byteOffset + buf.byteLength));

const size = 100;
const tracking = 0.16 * size; // weite Laufweite
const ooTighten = 0.13 * size; // die beiden O rücken enger zusammen
const word = 'ROOTELIO';
let x = 0;
const paths = [];
for (let i = 0; i < word.length; i++) {
  const g = font.charToGlyph(word[i]);
  const p = g.getPath(x, size * 0.8, size);
  paths.push(p.toPathData(2));
  let adv = (g.advanceWidth / font.unitsPerEm) * size + tracking;
  if (word[i] === 'O' && word[i + 1] === 'O') adv -= tracking + ooTighten;
  x += adv;
}
const width = Math.ceil(x - tracking);
// Bounding Box über alle Pfade
const all = new opentype.Path();
let bb;
{
  let xx = 0; let minY = Infinity, maxY = -Infinity;
  for (let i = 0; i < word.length; i++) {
    const g = font.charToGlyph(word[i]);
    const b = g.getPath(xx, size * 0.8, size).getBoundingBox();
    minY = Math.min(minY, b.y1); maxY = Math.max(maxY, b.y2);
    let adv = (g.advanceWidth / font.unitsPerEm) * size + tracking;
    if (word[i] === 'O' && word[i + 1] === 'O') adv -= tracking + ooTighten;
    xx += adv;
  }
  bb = { minY, maxY };
}
const h = Math.ceil(bb.maxY - bb.minY);
const vb = `0 ${Math.floor(bb.minY)} ${width} ${h}`;
const d = paths.join(' ');
mkdirSync('src/assets', { recursive: true });
writeFileSync('src/assets/logo-path.json', JSON.stringify({ viewBox: vb, d }));
writeFileSync('public/logo.svg', `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vb}" role="img" aria-label="ROOTELIO"><path fill="#13212E" d="${d}"/></svg>\n`);
console.log('ok', vb);

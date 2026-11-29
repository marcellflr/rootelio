import { test } from 'node:test';
import assert from 'node:assert/strict';
import { normalize, validate, looksLikeSpam, safeTopic, MESSAGES } from '../src/lib/contact.ts';

const ok = { name: 'Anna', company: '', email: 'anna@example.com', phone: '', topic: '', message: 'Wir haben zu viele Anfragen.' };

test('gültige Eingabe hat keine Fehler', () => assert.deepEqual(validate(normalize(ok)), {}));
test('Pflichtfelder', () => {
  const e = validate(normalize({}));
  assert.equal(e.name, MESSAGES.name); assert.equal(e.email, MESSAGES.email); assert.equal(e.message, MESSAGES.message);
});
test('ungültige E-Mail und zu kurze Nachricht', () => {
  const e = validate(normalize({ ...ok, email: 'anna@', message: 'hi' }));
  assert.equal(e.email, MESSAGES.email); assert.equal(e.message, MESSAGES.messageShort);
});
test('Telefon optional, aber plausibel', () => {
  assert.equal(validate(normalize({ ...ok, phone: '02771 12345' })).phone, undefined);
  assert.equal(validate(normalize({ ...ok, phone: 'abc' })).phone, MESSAGES.phone);
});
test('Normalisierung entfernt Steuerzeichen und trimmt', () => {
  const d = normalize({ ...ok, name: '  Anna \u0007 Beispiel ', email: ' ANNA@Example.com ' });
  assert.equal(d.name, 'Anna Beispiel'); assert.equal(d.email, 'anna@example.com');
});
test('unbekanntes Thema wird verworfen', () => {
  assert.equal(safeTopic('Website'), 'Website'); assert.equal(safeTopic('<script>'), '');
});
test('Spam-Erkennung', () => {
  assert.equal(looksLikeSpam({ website: 'x' }), true);
  assert.equal(looksLikeSpam({ started: String(Date.now() - 500) }), true);
  assert.equal(looksLikeSpam({ started: String(Date.now() - 10000), message: 'Hallo' }), false);
  assert.equal(looksLikeSpam({ message: 'http://a http://b http://c http://d' }), true);
  assert.equal(looksLikeSpam({}), false);
});

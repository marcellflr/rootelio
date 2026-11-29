// Validierung des Kontaktformulars – wird serverseitig (API) und im Browser genutzt.

export const TOPICS = ['Website', 'Webanwendung / eigenes Werkzeug', 'Automatisierung', 'Weiß ich noch nicht'] as const;

export interface ContactInput {
  name: string;
  company: string;
  email: string;
  phone: string;
  topic: string;
  message: string;
}

export type ContactErrors = Partial<Record<keyof ContactInput, string>>;

export const LIMITS = { name: 120, company: 160, email: 200, phone: 40, message: 5000, messageMin: 10 } as const;

export const MESSAGES = {
  name: 'Wie darf ich dich ansprechen?',
  email: 'Bitte gib eine gültige E-Mail-Adresse an, damit ich dir antworten kann.',
  message: 'Erzähl mir kurz, worum es geht – ein, zwei Sätze reichen.',
  messageShort: 'Ein bisschen mehr darf es sein.',
  phone: 'Diese Telefonnummer sieht nicht ganz richtig aus.',
  tooLong: 'Das ist leider etwas zu lang.',
} as const;

const EMAIL_RE = /^[^\s@<>()[\]\\,;:"]+@[^\s@<>()[\]\\,;:"]+\.[a-z]{2,}$/i;
const PHONE_RE = /^[+0-9][0-9 ()/.-]{4,}$/;

const clean = (v: unknown) =>
  typeof v === 'string' ? v.replace(/\r\n?/g, '\n').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, '').trim() : '';

export function normalize(raw: Record<string, unknown>): ContactInput {
  return {
    name: clean(raw.name).replace(/\s+/g, ' '),
    company: clean(raw.company).replace(/\s+/g, ' '),
    email: clean(raw.email).toLowerCase(),
    phone: clean(raw.phone),
    topic: clean(raw.topic),
    message: clean(raw.message),
  };
}

export function validate(d: ContactInput): ContactErrors {
  const e: ContactErrors = {};
  if (!d.name) e.name = MESSAGES.name;
  else if (d.name.length > LIMITS.name) e.name = MESSAGES.tooLong;

  if (d.company.length > LIMITS.company) e.company = MESSAGES.tooLong;

  if (!d.email || d.email.length > LIMITS.email || !EMAIL_RE.test(d.email)) e.email = MESSAGES.email;

  if (d.phone && (d.phone.length > LIMITS.phone || !PHONE_RE.test(d.phone))) e.phone = MESSAGES.phone;

  if (!d.message) e.message = MESSAGES.message;
  else if (d.message.length < LIMITS.messageMin) e.message = MESSAGES.messageShort;
  else if (d.message.length > LIMITS.message) e.message = MESSAGES.tooLong;

  return e;
}

/** Topic auf erlaubte Werte begrenzen (unbekannte Werte werden verworfen). */
export function safeTopic(topic: string): string {
  return (TOPICS as readonly string[]).includes(topic) ? topic : '';
}

/** Einfache Spam-Heuristik: Honeypot gefüllt oder Formular unrealistisch schnell abgeschickt. */
export function looksLikeSpam(raw: Record<string, unknown>, now = Date.now()): boolean {
  if (clean(raw.website)) return true; // Honeypot
  const started = Number(clean(raw.started));
  if (Number.isFinite(started) && started > 0 && now - started < 3000) return true;
  const msg = clean(raw.message);
  if ((msg.match(/https?:\/\//gi) ?? []).length > 3) return true;
  return false;
}

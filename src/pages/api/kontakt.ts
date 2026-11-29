import type { APIRoute } from 'astro';
import nodemailer from 'nodemailer';
import { normalize, validate, looksLikeSpam, safeTopic, type ContactInput } from '../../lib/contact';

export const prerender = false;

const env = (k: string) => (import.meta.env[k] as string | undefined) ?? process.env[k];

function wantsJson(request: Request) {
  return (request.headers.get('accept') ?? '').includes('application/json');
}

function respond(request: Request, status: number, body: Record<string, unknown>, redirectTo: string) {
  if (wantsJson(request)) {
    return new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' } });
  }
  return new Response(null, { status: 303, headers: { location: redirectTo } });
}

async function sendMail(d: ContactInput) {
  const host = env('SMTP_HOST');
  const to = env('CONTACT_TO');
  if (!host || !to) {
    if (import.meta.env.DEV) {
      console.info('[kontakt] SMTP nicht konfiguriert – Anfrage nur geloggt:', { ...d, message: d.message.slice(0, 80) });
      return;
    }
    throw new Error('SMTP not configured');
  }
  const port = Number(env('SMTP_PORT') ?? 465);
  const transport = nodemailer.createTransport({
    host, port, secure: port === 465,
    auth: { user: env('SMTP_USER'), pass: env('SMTP_PASS') },
  });
  const lines = [
    `Name: ${d.name}`,
    `Unternehmen: ${d.company || '–'}`,
    `E-Mail: ${d.email}`,
    `Telefon: ${d.phone || '–'}`,
    `Thema: ${d.topic || '–'}`,
    '',
    d.message,
  ];
  await transport.sendMail({
    from: { name: 'ROOTELIO Website', address: env('CONTACT_FROM') ?? to },
    to,
    replyTo: { name: d.name, address: d.email },
    subject: `Neue Anfrage: ${d.name}${d.company ? ` (${d.company})` : ''}`,
    text: lines.join('\n'),
  });
}

export const POST: APIRoute = async ({ request }) => {
  let raw: Record<string, unknown>;
  try {
    const type = request.headers.get('content-type') ?? '';
    if (type.includes('application/json')) raw = await request.json();
    else raw = Object.fromEntries((await request.formData()).entries());
  } catch {
    return respond(request, 400, { ok: false, error: 'bad_request' }, '/kontakt?status=fehler');
  }

  // Spam still „annehmen“, damit Bots kein Feedback bekommen
  if (looksLikeSpam(raw)) return respond(request, 200, { ok: true }, '/kontakt/danke');

  const data = normalize(raw);
  data.topic = safeTopic(data.topic);
  const errors = validate(data);
  if (Object.keys(errors).length) return respond(request, 422, { ok: false, errors }, '/kontakt?status=fehler');

  try {
    await sendMail(data);
  } catch (err) {
    console.error('[kontakt] Versand fehlgeschlagen', err instanceof Error ? err.message : err);
    return respond(request, 502, { ok: false, error: 'send_failed' }, '/kontakt?status=fehler');
  }
  return respond(request, 200, { ok: true }, '/kontakt/danke');
};

export const ALL: APIRoute = () => new Response('Method Not Allowed', { status: 405, headers: { allow: 'POST' } });

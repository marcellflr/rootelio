// Zentrale Angaben – hier ändern, nicht in den einzelnen Seiten.
export const site = {
  name: 'ROOTELIO',
  claim: 'Erst verstehen. Dann entwickeln.',
  url: 'https://rootelio.de',
  owner: 'Marcel Löffler',
  firstName: 'Marcel',
  email: 'marcel@rootelio.de',
  phone: null as string | null, // noch keine Telefonnummer
  address: {
    street: 'Birkenstraße 3',
    zip: '35685',
    city: 'Dillenburg',
    region: 'Hessen',
    country: 'DE',
  },
  region: 'Lahn-Dill-Kreis',
  areaServed: ['Dillenburg', 'Haiger', 'Herborn', 'Eschenburg', 'Siegbach', 'Burbach', 'Sinn', 'Lahn-Dill-Kreis'],
  replyTime: 'innerhalb von zwei Werktagen',
  cta: {
    label: 'Lass uns sprechen',
    note: 'Kostenloses Erstgespräch · unverbindlich',
    href: '/kontakt',
  },
} as const;

export const nav = [
  { label: 'Leistungen', href: '/leistungen' },
  { label: 'Arbeitsweise', href: '/arbeitsweise' },
  { label: 'Projekte', href: '/projekte' },
  { label: 'Über mich', href: '/ueber-mich' },
] as const;

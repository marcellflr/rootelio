import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

// Statischer Build für klassisches Webhosting (All-Inkl, Apache).
// Das Kontaktformular läuft über public/api/kontakt.php.
export default defineConfig({
  site: 'https://rootelio.de',
  trailingSlash: 'never',
  output: 'static',
  build: { format: 'file', inlineStylesheets: 'always' },
  integrations: [
    sitemap({ filter: (page) => !page.includes('/kontakt/danke') && !page.includes('/404') }),
  ],
  devToolbar: { enabled: false },
});

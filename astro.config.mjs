import { defineConfig } from 'astro/config';
import netlify from '@astrojs/netlify';
import sitemap from '@astrojs/sitemap';

export default defineConfig({
  site: 'https://rootelio.de',
  trailingSlash: 'never',
  output: 'static',
  adapter: netlify(),
  integrations: [
    sitemap({ filter: (page) => !page.includes('/kontakt/danke') && !page.includes('/404') }),
  ],
  build: { inlineStylesheets: 'always' },
  devToolbar: { enabled: false },
});

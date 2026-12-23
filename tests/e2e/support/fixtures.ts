import { test as base, expect } from '@playwright/test';

/**
 * Setiap tes gagal bila halaman memunculkan error JavaScript, console.error,
 * atau respons HTTP 5xx dari aplikasi.
 */
export const test = base.extend<{ pageProblems: string[] }>({
  pageProblems: [
    async ({ page }, use) => {
      const problems: string[] = [];
      const appHost = new URL(process.env.E2E_BASE_URL ?? 'http://toko-roti.localhost:8085').host;

      page.on('pageerror', (e) => problems.push(`pageerror: ${e.message}`));
      page.on('console', (m) => {
        if (m.type() !== 'error') return;
        // Abaikan error dari frame/skrip pihak ketiga (mis. popup Snap Midtrans sandbox
        // yang melanggar CSP-nya sendiri); hanya error dari aplikasi ini yang dihitung.
        const source = m.location().url;
        if (source && !source.startsWith('data:') && new URL(source).host !== appHost) return;
        if (page.frames().length > 1 && /snap|midtrans|gopay/i.test(m.text())) return;
        const text = m.text();
        // Respons 4xx yang memang diharapkan tes (mis. 404, 429) juga dicetak browser sebagai error.
        if (/status of 4\d\d/.test(text)) return;
        problems.push(`console: ${text}`);
      });
      page.on('response', (r) => {
        if (r.status() >= 500 && new URL(r.url()).host === appHost) {
          problems.push(`HTTP ${r.status()} ${r.url()}`);
        }
      });

      await use(problems);

      expect(problems, `Masalah di halaman:\n${problems.join('\n')}`).toEqual([]);
    },
    { auto: true },
  ],
});

export { expect };

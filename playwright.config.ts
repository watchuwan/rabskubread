import { defineConfig, devices } from '@playwright/test';
import os from 'node:os';
import path from 'node:path';

/**
 * E2E Toko Roti dengan Chromium yang sudah terpasang (tanpa unduh browser).
 * Jalankan: npm run test:e2e
 *
 * Variabel lingkungan:
 *  - E2E_BASE_URL     (default http://toko-roti.localhost:8085)
 *  - PW_CHROMIUM_PATH (default Chromium Playwright build 1243 di ~/Library/Caches/ms-playwright)
 *  - E2E_PHP_CONTAINER (default php85)
 */
const defaultChromium = path.join(
  os.homedir(),
  'Library/Caches/ms-playwright/chromium-1243/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing',
);

export default defineConfig({
  testDir: './tests/e2e',
  outputDir: './tests/e2e/.artifacts/results',
  globalSetup: './tests/e2e/global-setup.ts',
  globalTeardown: './tests/e2e/global-teardown.ts',
  fullyParallel: false,
  workers: 1, // semua spec memakai database development yang sama
  retries: 0,
  timeout: 90_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { outputFolder: './tests/e2e/.artifacts/report', open: 'never' }]],
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://toko-roti.localhost:8085',
    locale: 'id-ID',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
    actionTimeout: 15_000,
    navigationTimeout: 30_000,
  },
  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        launchOptions: { executablePath: process.env.PW_CHROMIUM_PATH ?? defaultChromium },
      },
    },
  ],
});

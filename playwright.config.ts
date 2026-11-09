import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './tests/e2e',

  // Na początek wykonujemy scenariusze pojedynczo.
  fullyParallel: false,
  workers: 1,

  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,

  reporter: 'html',

  use: {
  baseURL:
    process.env.PLAYWRIGHT_BASE_URL ??
    'https://tfb.tfbuddy.local/panel/',

  ignoreHTTPSErrors: process.env.PLAYWRIGHT_IGNORE_HTTPS_ERRORS === '1',

  trace: 'retain-on-failure',
  screenshot: 'only-on-failure',
},

  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
});
// Automated browser tests for the website (B19, DEC-121). Development only: never uploaded.
// Run `npm run e2e:prepare` once (fills the throw-away database), then `npm run e2e`.
import { defineConfig, devices } from '@playwright/test'

const PORT = 8095
const chrome = process.env.PW_CHROME ? { launchOptions: { executablePath: process.env.PW_CHROME } } : {}

export default defineConfig({
  testDir: './e2e',
  timeout: 45_000,
  expect: { timeout: 8_000 },
  fullyParallel: false,
  workers: 1, // one shared test database
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    baseURL: `http://127.0.0.1:${PORT}`,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1366, height: 900 }, ...chrome } },
    { name: 'phone', use: { ...devices['Pixel 7'], ...chrome } },
  ],
  webServer: {
    command: `php backend/artisan serve --host=127.0.0.1 --port=${PORT}`,
    url: `http://127.0.0.1:${PORT}/up`,
    reuseExistingServer: !process.env.CI,
    timeout: 60_000,
    env: {
      DB_DATABASE: process.env.E2E_DB || 'mgr_e2e',
      APP_URL: `http://127.0.0.1:${PORT}`,
      APP_DEBUG: 'false',
      MAIL_MAILER: 'log',
      QUEUE_CONNECTION: 'sync',
      CACHE_STORE: 'array', // no attempt limits between test runs
      SESSION_DRIVER: 'file',
    },
  },
})

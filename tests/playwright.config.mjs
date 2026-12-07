import { defineConfig, devices } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

export default defineConfig({
  testDir: path.join(__dirname, 'e2e'),
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: 0,
  workers: 2,
  timeout: 30_000,
  reporter: [
    ['list'],
    ['json', { outputFile: path.join(rootDir, 'test-results', 'playwright-report.json') }],
  ],
  use: {
    baseURL: 'http://127.0.0.1:8126',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
    {
      name: 'firefox',
      use: { ...devices['Desktop Firefox'] },
    },
    {
      name: 'webkit',
      use: { ...devices['Desktop Safari'] },
    },
  ],
  webServer: [
    {
      command: 'php -S 127.0.0.1:8126 -t public public/router.php',
      cwd: rootDir,
      url: 'http://127.0.0.1:8126/',
      reuseExistingServer: false,
      timeout: 15_000,
      env: {
        JASOLAR_ENV: 'preview',
        JASOLAR_MAIL_TRANSPORT: 'mock',
      },
    },
    {
      command: 'php -S 127.0.0.1:8124 -t public public/router.php',
      cwd: rootDir,
      url: 'http://127.0.0.1:8124/',
      reuseExistingServer: false,
      timeout: 15_000,
      env: {
        JASOLAR_ENV: 'preview',
        JASOLAR_FORMSUBMIT_MODE: 'active-test',
        JASOLAR_MAIL_TRANSPORT: 'mock',
      },
    },
    {
      command: 'php -S 127.0.0.1:8125 -t public public/router.php',
      cwd: rootDir,
      url: 'http://127.0.0.1:8125/',
      reuseExistingServer: false,
      timeout: 15_000,
      env: {
        JASOLAR_MAIL_TRANSPORT: 'mock',
      },
    },
  ],
});

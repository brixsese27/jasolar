import { test, expect } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const ROOT_DIR = process.cwd();
const SHOT_DIR = 'C:\\Users\\seseb\\.gemini\\antigravity\\brain\\82748a13-49af-4f07-be88-c5b3f323445c\\scratch\\screenshots';

test.describe.serial('JASOLAR Hidden Developer Console (/brix/secret)', () => {
  let serverProc = null;
  let tempDir = '';
  let mailLocalFile = '';
  let pinFile = '';
  let baseUrl = '';

  test.beforeAll(async () => {
    tempDir = fs.mkdtempSync(path.join(os.tmpdir(), 'jasolar-dev-secret-'));
    mailLocalFile = path.join(tempDir, 'mail.local.php');
    pinFile = path.join(tempDir, 'storage', 'dev-pin.php');
    const port = 8210 + Math.floor(Math.random() * 35);
    baseUrl = `http://127.0.0.1:${port}`;

    serverProc = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'public', 'public/router.php'], {
      cwd: ROOT_DIR,
      env: {
        ...process.env,
        JASOLAR_ENV: 'production',
        JASOLAR_MAIL_TRANSPORT: 'mock',
        JASOLAR_DB_CONFIG: path.join(tempDir, 'database.local.php'),
        JASOLAR_STORAGE_DIR: path.join(tempDir, 'storage'),
        JASOLAR_DEV_PIN_FILE: pinFile,
        JASOLAR_MAIL_LOCAL_FILE: mailLocalFile,
      },
      stdio: 'ignore',
    });

    const deadline = Date.now() + 15_000;
    while (Date.now() < deadline) {
      try {
        const res = await fetch(`${baseUrl}/`);
        if (res.ok) break;
      } catch {
      }
      await new Promise((r) => setTimeout(r, 150));
    }
  });

  test.afterAll(async () => {
    if (serverProc && !serverProc.killed) {
      serverProc.kill();
    }
    if (tempDir && fs.existsSync(tempDir)) {
      fs.rmSync(tempDir, { recursive: true, force: true });
    }
  });

  test('PIN setup, lock/unlock, SMTP persistence, GSC/GA4/Backup, PIN rotation, and strict security headers', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Full serial developer console workflow runs once on Chromium');
    test.setTimeout(90_000);
    fs.mkdirSync(SHOT_DIR, { recursive: true });

    const pageErrors = [];
    const consoleErrors = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        consoleErrors.push(msg.text());
      }
    });

    // 1. Check /robots.txt and /sitemap.xml do not expose /brix/secret
    const robotsRes = await page.request.get(`${baseUrl}/robots.txt`);
    expect(await robotsRes.text()).not.toContain('brix');
    const sitemapRes = await page.request.get(`${baseUrl}/sitemap.xml`);
    expect(await sitemapRes.text()).not.toContain('brix');

    // 2. First-time setup screen + strict security & noindex headers
    await page.setViewportSize({ width: 1440, height: 900 });
    const setupRes = await page.goto(`${baseUrl}/brix/secret`);
    expect(setupRes?.status()).toBe(200);
    expect(setupRes?.headers()['x-robots-tag']).toContain('noindex');
    expect(setupRes?.headers()['x-frame-options']).toBe('DENY');
    expect(setupRes?.headers()['cache-control']).toContain('no-store');
    expect(setupRes?.headers()['content-security-policy']).toContain("frame-ancestors 'none'");
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    await expect(page.locator('h1')).toContainText('First-Time Developer PIN Setup');
    await page.screenshot({ path: path.join(SHOT_DIR, 'dev-setup-1440.png') });

    // Reject mismatch / invalid PIN (< 6 digits bypassed via JS submit check)
    await page.fill('#dev-setup-pin', '246810');
    await page.fill('#dev-setup-confirm', '999999');
    await page.click('button[type="submit"]');
    await expect(page.locator('.admin-alert--error')).toContainText('PIN confirmation does not match');

    // Complete first-time PIN setup
    await page.fill('#dev-setup-pin', '246810');
    await page.fill('#dev-setup-confirm', '246810');
    await page.click('button[type="submit"]');
    await expect(page.locator('h1, header')).toContainText('Developer Console');
    await expect(page.locator('.admin-alert--success')).toContainText('Developer PIN configured');
    expect(fs.existsSync(pinFile)).toBe(true);

    // Confirm setup screen cannot be re-entered once PIN exists
    await page.evaluate(() => {
      const f = document.createElement('form');
      f.method = 'POST';
      f.action = '/brix/secret';
      const csrf = document.querySelector('input[name="_csrf"]')?.value || '';
      [['_csrf', csrf], ['action', 'setup_pin'], ['pin', '111111'], ['confirm_pin', '111111']].forEach(([n, v]) => {
        const i = document.createElement('input');
        i.name = n;
        i.value = v;
        f.appendChild(i);
      });
      document.body.appendChild(f);
      f.submit();
    });
    await expect(page.locator('.admin-alert--error')).toContainText('Unknown developer action');

    // 3. Lock Console -> wrong PIN fails -> correct PIN unlocks
    await page.click('form:has(input[value="logout"]) button[type="submit"]');
    await expect(page.locator('h1')).toContainText('Developer Console Unlock');
    await page.screenshot({ path: path.join(SHOT_DIR, 'dev-unlock-1440.png') });

    await page.fill('#dev-unlock-pin', '000000');
    await page.click('button[type="submit"]');
    await expect(page.locator('.admin-alert--error')).toContainText('Invalid developer PIN');

    await page.fill('#dev-unlock-pin', '246810');
    await page.click('button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('unlocked');

    // 4a. Test switching to Z.com / cPanel Local Mail mode (bypasses blocked outbound SMTP ports)
    await page.selectOption('#dev-mail-mode', 'cpanel_mail');
    await expect(page.locator('[data-mail-mode-group="smtp"]')).toBeHidden();
    await page.fill('#dev-from-email', 'noreply@jasolarph.com');
    await page.fill('#dev-inquiry-email', 'alontok@jasolarph.com');
    await page.click('form:has(input[value="save_smtp"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Mail delivery settings (cpanel_mail) saved');
    await expect(page.locator('.dev-badge--ok')).toContainText('CPANEL_MAIL Ready');
    expect(fs.readFileSync(mailLocalFile, 'utf8')).toContain("'transport_mode' => 'cpanel_mail'");

    await page.click('form:has(input[value="test_smtp"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Z.com / cPanel Local Mail is ready');

    // 4b. Switch to SMTP config (spaced 16-char App Password -> stripped cleanly, never echoed back in HTML)
    await page.selectOption('#dev-mail-mode', 'smtp');
    await expect(page.locator('[data-mail-mode-group="smtp"]')).toBeVisible();
    await page.fill('#dev-smtp-user', 'adminsmartkeepsake@gmail.com');
    await page.fill('#dev-smtp-pass', 'abcd efgh ijkl mnop');
    await page.fill('#dev-from-email', 'adminsmartkeepsake@gmail.com');
    await page.fill('#dev-inquiry-email', 'alontok@jasolarph.com');
    await page.click('form:has(input[value="save_smtp"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Mail delivery settings (smtp) saved');

    expect(fs.existsSync(mailLocalFile)).toBe(true);
    const writtenMailPhp = fs.readFileSync(mailLocalFile, 'utf8');
    expect(writtenMailPhp).toContain("'abcdefghijklmnop'");
    const consoleHtml = await page.content();
    expect(consoleHtml).not.toContain('abcdefghijklmnop');
    await expect(page.locator('#dev-smtp-pass')).toHaveValue('');

    // Test SMTP Auth + Send Test Email (mock transport)
    await page.click('form:has(input[value="test_smtp"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('SMTP connection & authentication succeeded');

    await page.click('form:has(input[value="send_test_email"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Test email dispatched');

    // 5. Initialize SQLite CMS DB via /admin/setup, then test GSC/GA4 + Backup export
    await page.goto(`${baseUrl}/admin/setup`);
    await page.selectOption('#setup-driver', 'sqlite');
    await page.fill('#setup-username', 'Aldwin Lontok');
    await page.fill('#setup-email', 'owner@jasolarph.com');
    await page.fill('#setup-password', 'InitialPass123!');
    await page.fill('#setup-confirm', 'InitialPass123!');
    await page.selectOption('#setup-q1', 'What is the first name of your childhood best friend?');
    await page.selectOption('#setup-q2', 'What is your favorite Bicolano dish?');
    await page.selectOption('#setup-q3', 'What is the name of your first pet?');
    await page.fill('#setup-a1', 'Marco');
    await page.fill('#setup-a2', 'Bicol Express');
    await page.fill('#setup-a3', 'Bantay');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(new RegExp(`${baseUrl}/admin$`));

    await page.goto(`${baseUrl}/brix/secret`);
    await page.fill('#dev-gsc', 'gsc_token_verified_12345');
    await page.fill('#dev-ga-id', 'G-TEST12345');
    await page.check('input[name="analytics_enabled"]');
    await page.fill('#dev-gmaps-url', 'https://maps.app.goo.gl/jasolarnaga');
    await page.click('form:has(input[value="save_seo_analytics"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('SEO, Analytics, and Google Maps technical settings saved');

    // Verify GSC tag & analytics config appear on homepage
    const homeRes = await page.request.get(`${baseUrl}/`);
    const homeHtml = await homeRes.text();
    expect(homeHtml).toContain('<meta name="google-site-verification" content="gsc_token_verified_12345">');
    expect(homeHtml).toContain('data-analytics-enabled="true"');
    expect(homeHtml).toContain('data-ga-id="G-TEST12345"');

    // Capture full console desktop screenshot
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({ path: path.join(SHOT_DIR, 'dev-console-1440.png'), fullPage: true });

    // Verify mobile layout has zero horizontal overflow + capture mobile screenshot
    await page.setViewportSize({ width: 390, height: 844 });
    const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(mobileOverflow).toBeLessThanOrEqual(0);
    await page.screenshot({ path: path.join(SHOT_DIR, 'dev-console-mobile-390.png') });
    await page.setViewportSize({ width: 1440, height: 900 });

    // Download JSON backup via POST export_backup
    const [download] = await Promise.all([
      page.waitForEvent('download'),
      page.click('form:has(input[value="export_backup"]) button[type="submit"]'),
    ]);
    const dlPath = await download.path();
    expect(dlPath).toBeTruthy();
    const backupJson = JSON.parse(fs.readFileSync(dlPath, 'utf8'));
    expect(backupJson).toHaveProperty('tables');
    expect(backupJson.tables).toHaveProperty('cms_settings');

    // 6. Rotate PIN -> verify old PIN rejected -> new PIN unlocks
    await page.fill('#dev-cur-pin', '246810');
    await page.fill('#dev-new-pin', '135790');
    await page.fill('#dev-confirm-new-pin', '135790');
    await page.click('form:has(input[value="change_pin"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Developer PIN updated');

    await page.click('form:has(input[value="logout"]) button[type="submit"]');
    await page.fill('#dev-unlock-pin', '246810');
    await page.click('button[type="submit"]');
    await expect(page.locator('.admin-alert--error')).toContainText('Invalid developer PIN');

    await page.fill('#dev-unlock-pin', '135790');
    await page.click('button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('unlocked');

    expect(pageErrors).toEqual([]);
    expect(consoleErrors).toEqual([]);
  });
});

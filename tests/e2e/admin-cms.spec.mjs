import { test, expect } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const ROOT_DIR = process.cwd();
const SAMPLE_PHOTO = path.join(ROOT_DIR, 'public', 'assets', 'images', 'brand', 'jasolar-logo-full.png');
const SCREENSHOT_DIR = path.join(ROOT_DIR, 'test-results', 'admin-screenshots');

test.describe.serial('JASOLAR Admin CMS End-to-End Workflows', () => {
  let serverProc = null;
  let tempDir = '';
  let baseUrl = '';
  const createdUploadPaths = [];

  test.beforeAll(async () => {
    tempDir = fs.mkdtempSync(path.join(os.tmpdir(), 'jasolar-cms-test-'));
    const port = 8130 + Math.floor(Math.random() * 60);
    baseUrl = `http://127.0.0.1:${port}`;

    serverProc = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'public', 'public/router.php'], {
      cwd: ROOT_DIR,
      env: {
        ...process.env,
        JASOLAR_ENV: 'production',
        JASOLAR_MAIL_TRANSPORT: 'mock',
        JASOLAR_DB_CONFIG: path.join(tempDir, 'database.local.php'),
        JASOLAR_STORAGE_DIR: path.join(tempDir, 'storage'),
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
    for (const rel of createdUploadPaths) {
      const full = path.join(ROOT_DIR, 'public', rel);
      if (fs.existsSync(full)) {
        fs.rmSync(full, { force: true });
      }
    }
    if (tempDir && fs.existsSync(tempDir)) {
      fs.rmSync(tempDir, { recursive: true, force: true });
    }
  });

  test('Setup wizard, case-insensitive 3-question forgot password, direct password change, and full CMS CRUD', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Full serial CMS DB workflow runs once on Chromium');
    test.setTimeout(120_000);
    fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

    const errors = [];
    page.on('pageerror', (err) => errors.push(`pageerror: ${err.message}`));

    // 1. Unconfigured /admin redirects to /admin/setup with noindex + strict DENY/frame-ancestors headers
    const initRes = await page.goto(`${baseUrl}/admin`);
    expect(page.url()).toContain('/admin/setup');
    expect(initRes?.headers()['x-robots-tag']).toContain('noindex');
    expect(initRes?.headers()['x-frame-options']).toBe('DENY');
    expect(initRes?.headers()['content-security-policy']).toContain("frame-ancestors 'none'");
    expect(initRes?.headers()['content-security-policy']).not.toContain('formsubmit.co');

    await page.selectOption('#setup-driver', 'sqlite');
    await page.fill('#setup-username', 'Aldwin Lontok');
    await page.fill('#setup-email', 'owner@jasolarph.com');
    await page.fill('#setup-password', 'InitialPass123!');
    await page.fill('#setup-confirm', 'InitialPass123!');
    await page.selectOption('#setup-q1', 'What is the first name of your childhood best friend?');
    await page.selectOption('#setup-q2', 'What is your favorite Bicolano dish?');
    await page.selectOption('#setup-q3', '__custom__');
    await page.fill('#setup-q3-custom', 'What is our primary office street name?');
    await page.fill('#setup-a1', 'Marco');
    await page.fill('#setup-a2', 'Bicol Express');
    await page.fill('#setup-a3', 'Dayangdang');
    await page.click('button[type="submit"]');

    await expect(page).toHaveURL(new RegExp(`${baseUrl}/admin$`));
    await expect(page.locator('.admin-alert--success')).toBeVisible();
    await expect(page.locator('.admin-stats-grid')).toContainText('16');
    await expect(page.locator('body')).not.toContainText('SQLITE Connected');
    await expect(page.locator('body')).not.toContainText('MYSQL Connected');

    await page.setViewportSize({ width: 1440, height: 900 });
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'light');
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'admin-dashboard-1440.png'), fullPage: true });

    await page.locator('[data-admin-theme-toggle]').click();
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'dark');
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'admin-dashboard-dark-1440.png'), fullPage: true });
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'dark');
    await page.locator('[data-admin-theme-toggle]').click();
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'light');

    // 2. Logout -> Forgot Password with mixed/upper/lower case security answers
    await page.click('form[action="/admin/logout"] button[type="submit"]');
    await expect(page).toHaveURL(new RegExp(`${baseUrl}/admin/login`));

    await page.goto(`${baseUrl}/admin/forgot-password`);
    await page.fill('#forgot-identifier', 'Aldwin Lontok');
    await page.click('button[type="submit"]');

    await expect(page.locator('#forgot-a1')).toBeVisible();
    await expect(page.locator('label[for="forgot-a3"]')).toContainText('What is our primary office street name?');
    await page.fill('#forgot-a1', '  MARCO ');
    await page.fill('#forgot-a2', 'bicol EXPRESS');
    await page.fill('#forgot-a3', 'DAYANGDANG');
    await page.fill('#forgot-new-pass', 'RecoveredPass456!');
    await page.fill('#forgot-confirm-pass', 'RecoveredPass456!');
    await page.click('button[type="submit"]');

    await expect(page).toHaveURL(new RegExp(`${baseUrl}/admin/login`));
    await expect(page.locator('.admin-alert--success')).toContainText('Password reset successfully');

    // Sign in with recovered password
    await page.fill('#login-identifier', 'owner@jasolarph.com');
    await page.fill('#login-password', 'RecoveredPass456!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(new RegExp(`${baseUrl}/admin$`));

    // 3. Direct Change Password & Update 3 Security Questions (no email verification required)
    await page.goto(`${baseUrl}/admin/account`);
    await page.fill('#acc-cur', 'RecoveredPass456!');
    await page.fill('#acc-new', 'FinalAdminPass789!');
    await page.fill('#acc-confirm', 'FinalAdminPass789!');
    await page.click('form:has(#acc-cur) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Password and account details updated');

    await page.fill('#sq-cur-pass', 'FinalAdminPass789!');
    await page.selectOption('#sq-q1', 'What city or town were you born in?');
    await page.fill('#sq-a1', 'Sipocot');
    await page.selectOption('#sq-q2', 'What is the name of your first pet?');
    await page.fill('#sq-a2', 'Bantay');
    await page.selectOption('#sq-q3', 'What is your favorite vacation destination in the Philippines?');
    await page.fill('#sq-a3', 'Caramoan');
    await page.click('form:has(#sq-cur-pass) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('All 3 security questions and recovery answers updated');

    // 4. Upload a Completed Project with PNG -> GD WebP conversion & live /projects check
    await page.goto(`${baseUrl}/admin/projects`);
    await page.fill('#proj-title', '8 kW Hybrid Residence — Concepcion Naga City');
    await page.selectOption('#proj-category', 'Residential');
    await page.fill('#proj-type', 'Hybrid Solar + 15 kWh LiFePO4');
    await page.fill('#proj-location', 'Concepcion Pequeña, Naga City');
    await page.fill('#proj-capacity', '8 kW Hybrid');
    await page.fill('#proj-date', 'December 2026');
    await page.fill('#proj-desc', 'Completed residential 8 kW hybrid rooftop array engineered and commissioned by JASOLAR.');
    await page.setInputFiles('#proj-image', SAMPLE_PHOTO);
    await page.click('form:has(#proj-title) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('New completed project published');

    const projThumbSrc = await page.locator('.admin-list-item__media img').first().getAttribute('src');
    expect(projThumbSrc).toContain('/uploads/projects/');
    expect(projThumbSrc).toContain('.webp');
    createdUploadPaths.push(projThumbSrc.split('?')[0].replace(/^\//, ''));

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'admin-projects-1440.png'), fullPage: true });
    await page.locator('[data-admin-theme-toggle]').click();
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'dark');
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'admin-projects-dark-1440.png'), fullPage: true });
    await page.locator('[data-admin-theme-toggle]').click();
    await expect(page.locator('html')).toHaveAttribute('data-admin-theme', 'light');

    await page.goto(`${baseUrl}/projects`);
    await expect(page.locator('main')).toContainText('8 kW Hybrid Residence — Concepcion Naga City');
    const liveProjImg = page.locator('main .project-showcase img').first();
    expect(await liveProjImg.evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);

    // 5. Enable Package Pricing and set price on 6 kW Hybrid
    await page.goto(`${baseUrl}/admin/packages`);
    const showPricingBox = page.locator('input[name="show_pricing"]');
    if (!(await showPricingBox.isChecked())) {
      await showPricingBox.check();
    }
    await page.click('form:has(input[name="show_pricing"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toBeVisible();

    await page.locator('.admin-list-item', { hasText: '6 kW Hybrid' }).locator('a', { hasText: 'Edit' }).click();
    await page.fill('#pkg-price', '₱265,000');
    await page.click('form:has(#pkg-price) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Package updated');

    await page.goto(`${baseUrl}/packages`);
    await expect(page.locator('.pkg-price-pill')).toContainText('₱265,000');

    // 6. Upload Team Member (PRC & PEE Licensed Engineer) -> verify on /about
    await page.goto(`${baseUrl}/admin/team`);
    await page.fill('#team-name', 'Engr. Mateo Santos, PEE');
    await page.fill('#team-role', 'Lead Professional Electrical Engineer');
    await page.selectOption('#team-group', 'engineers');
    await page.fill('#team-badge', 'PRC & PEE Licensed');
    await page.fill('#team-bio', 'Oversees load audits, net-metering engineering plans, and electrical safety compliance across Bicol.');
    await page.setInputFiles('#team-photo', SAMPLE_PHOTO);
    await page.click('form:has(#team-name) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Team member added');

    const teamThumbSrc = await page.locator('.admin-list-item__media img').first().getAttribute('src');
    expect(teamThumbSrc).toContain('/uploads/team/');
    createdUploadPaths.push(teamThumbSrc.split('?')[0].replace(/^\//, ''));

    await page.goto(`${baseUrl}/about`);
    await expect(page.locator('#about-team')).toBeVisible();
    await expect(page.locator('#about-team')).toContainText('Engr. Mateo Santos, PEE');

    // 7. Verify auto-seeded Hiring roles, post a new role, test ON/OFF toggle -> verify Banner, Home, /careers, JobPosting JSON-LD, Footer, Sitemap
    await page.goto(`${baseUrl}/admin/careers`);
    await expect(page.locator('.admin-list')).toContainText('PRC-Licensed Electrical Engineers');
    await expect(page.locator('.admin-list')).toContainText('TESDA NC II Installers');
    await expect(page.locator('.admin-list')).toContainText('Master Electricians');
    await expect(page.locator('.admin-list')).toContainText('Sales Representatives');

    // Toggle Hiring OFF first -> verify hidden across Home, Footer, Sitemap, and /careers returns noindex
    await page.locator('input[name="hiring_enabled"]').uncheck();
    await page.click('form:has(input[name="hiring_enabled"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('OFF');

    await page.goto(`${baseUrl}/`);
    await expect(page.locator('[data-hiring-banner]')).toHaveCount(0);
    await expect(page.locator('#careers-hiring')).toHaveCount(0);
    await expect(page.locator('footer.site-footer')).not.toContainText('Careers');

    const offSitemapRes = await page.request.get(`${baseUrl}/sitemap.xml`);
    expect(await offSitemapRes.text()).not.toContain('/careers</loc>');
    const offCareersRes = await page.request.get(`${baseUrl}/careers`);
    expect(offCareersRes.headers()['x-robots-tag']).toContain('noindex');

    // Toggle Hiring back ON & add a custom role -> verify live everywhere
    await page.goto(`${baseUrl}/admin/careers`);
    await page.locator('input[name="hiring_enabled"]').check();
    await page.fill('#car-email', 'hr@jasolarph.com');
    await page.click('form:has(input[name="hiring_enabled"]) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toBeVisible();

    await page.fill('#job-title', 'TESDA-Certified Solar PV Installer');
    await page.fill('#job-summary', 'Hands-on rooftop mounting, DC/AC cabling, and inverter commissioning across Camarines Sur.');
    await page.fill('#job-quals', 'TESDA PV Systems Installation NC II\nExperience with rooftop safety harness');
    await page.click('form:has(#job-title) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Job opening posted');

    await page.goto(`${baseUrl}/`);
    await expect(page.locator('[data-hiring-banner]')).toBeVisible();
    await expect(page.locator('#careers-hiring')).toBeVisible();
    await expect(page.locator('#careers-hiring')).toContainText('TESDA-Certified Solar PV Installer');

    await page.goto(`${baseUrl}/careers`);
    await expect(page.locator('main')).toContainText('TESDA-Certified Solar PV Installer');
    await expect(page.locator('#careers-application-form')).toHaveAttribute('data-form-endpoint', '/api/submit-inquiry');
    const careerSchemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map((s) => JSON.parse(s));
    expect(careerSchemas.some((s) => s['@type'] === 'JobPosting')).toBe(true);
    await expect(page.locator('footer')).toContainText('Careers');

    const sitemapRes = await page.request.get(`${baseUrl}/sitemap.xml`);
    expect(await sitemapRes.text()).toContain('/careers</loc>');

    // 8. Edit Testimonial Name & 5-Star Rating -> verify live on /testimonials without Review schema
    await page.goto(`${baseUrl}/admin/testimonials`);
    await page.locator('.admin-list-item a', { hasText: 'Edit' }).first().click();
    await page.fill('#test-name', 'Carlo Mendoza — Naga City');
    await page.selectOption('#test-rating', '5-of-5');
    await page.click('form:has(#test-name) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toContainText('Testimonial updated');

    await page.goto(`${baseUrl}/testimonials`);
    await expect(page.locator('main')).toContainText('Carlo Mendoza — Naga City');
    const testSchemas = await page.locator('script[type="application/ld+json"]').allTextContents();
    for (const raw of testSchemas) {
      expect(raw).not.toContain('aggregateRating');
      expect(raw).not.toContain('"@type":"Review"');
    }

    // 9. Update Inquiry Recipient Email, CC, and Promo Banner -> verify on /contact
    await page.goto(`${baseUrl}/admin/settings`);
    await page.fill('#set-mail-email', 'sales@jasolarph.com');
    await page.fill('#set-mail-cc', 'ops@jasolarph.com');
    await page.locator('input[name="promo_enabled"]').check();
    await page.fill('#promo-text', 'Free On-Site Roof & Load Audit in Naga City & Camarines Sur!');
    await page.click('form:has(#set-mail-email) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toBeVisible();

    await page.goto(`${baseUrl}/contact`);
    await expect(page.locator('.site-promo-banner')).toContainText('Free On-Site Roof & Load Audit');
    await expect(page.locator('#contact-inquiry-form')).toHaveAttribute('data-form-endpoint', '/api/submit-inquiry');
    await expect(page.locator('#contact-inquiry-form')).toHaveAttribute('data-form-mode', 'active');

    // Capture public screenshots showing CMS-driven updates
    await page.goto(`${baseUrl}/about`, { waitUntil: 'networkidle' });
    await page.locator('#about-team').scrollIntoViewIfNeeded();
    await page.waitForTimeout(450);
    await page.locator('#about-team').screenshot({ path: path.join(SCREENSHOT_DIR, 'public-about-team-1440.png') });

    await page.goto(`${baseUrl}/careers`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(350);
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'public-careers-1440.png'), fullPage: true });

    await page.goto(`${baseUrl}/packages`, { waitUntil: 'networkidle' });
    await page.locator('#hybrid-packages').scrollIntoViewIfNeeded();
    await page.waitForTimeout(450);
    await page.locator('#hybrid-packages').screenshot({ path: path.join(SCREENSHOT_DIR, 'public-packages-priced-1440.png') });

    // 10. Security regressions: SEC-04 reject crafted map URL, SEC-03 escape </script> in JSON-LD, SEC-01 fail-closed 503 on DB outage
    await page.goto(`${baseUrl}/admin/settings`);
    await page.fill('#set-map', 'https://evil.com;script-src/x');
    await page.click('form:has(#set-mail-email) button[type="submit"]');
    await expect(page.locator('.admin-alert--error')).toContainText('Google Maps embed link');

    await page.goto(`${baseUrl}/admin/faqs`);
    await page.fill('#faq-q', 'Does JSON-LD stay safe with </script><meta http-equiv="refresh">?');
    await page.fill('#faq-a', 'Yes, JSON_HEX_TAG escapes </script> cleanly.');
    await page.click('form:has(#faq-q) button[type="submit"]');
    await expect(page.locator('.admin-alert--success')).toBeVisible();
    const faqHtml = await (await page.request.get(`${baseUrl}/`)).text();
    expect(faqHtml).not.toContain('</script><meta http-equiv="refresh">');
    expect(faqHtml).toContain('\\u003C/script\\u003E');

    const dbCfgFile = path.join(tempDir, 'database.local.php');
    const savedCfg = fs.readFileSync(dbCfgFile, 'utf8');
    fs.writeFileSync(dbCfgFile, "<?php\nreturn ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'down', 'username' => 'x', 'password' => 'y'];\n");
    const outageRes = await page.request.get(`${baseUrl}/admin/setup`, { maxRedirects: 0 });
    expect(outageRes.status()).toBe(503);
    fs.writeFileSync(dbCfgFile, savedCfg);

    expect(errors).toEqual([]);
  });
});

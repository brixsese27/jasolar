import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const REQUIRED_WIDTHS = [320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1920, 2560, 3440, 3840];
const SCREENSHOT_DIR = path.resolve(process.cwd(), 'test-results', 'screenshots');

test.describe('Responsive Layout & Viewport Verification', () => {
  test('All 16 required widths have zero horizontal overflow on Home, About, Packages, Projects, Testimonials, and Request Quote', async ({ page }) => {
    test.setTimeout(120_000);
    for (const route of ['/', '/about', '/packages', '/projects', '/testimonials', '/request-quote']) {
      await page.goto(route);
      for (const width of REQUIRED_WIDTHS) {
        await page.setViewportSize({ width, height: 900 });
        await page.waitForTimeout(40);
        const metrics = await page.evaluate(() => ({
          scrollWidth: document.documentElement.scrollWidth,
          innerWidth: window.innerWidth,
        }));
        expect(
          metrics.scrollWidth,
          `Horizontal overflow on ${route} at ${width}px (scrollWidth=${metrics.scrollWidth}, innerWidth=${metrics.innerWidth})`
        ).toBeLessThanOrEqual(metrics.innerWidth);
      }
    }
  });

  test('Mobile quick action bar visibility obeys 768px breakpoint and header logo remains visible', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await expect(page.locator('#mobile-action-bar')).toBeVisible();
    const logoBox = await page.locator('.site-logo__img').boundingBox();
    expect(logoBox?.width).toBeGreaterThan(40);
    expect(logoBox?.height).toBeGreaterThan(24);

    await page.setViewportSize({ width: 1024, height: 768 });
    await page.goto('/');
    await expect(page.locator('#mobile-action-bar')).toBeHidden();
  });

  test('Hero inner container keeps safe horizontal breathing room across viewports', async ({ page }) => {
    await page.goto('/');
    for (const width of [320, 390, 768, 1024, 1440, 1920]) {
      await page.setViewportSize({ width, height: 900 });
      await page.waitForTimeout(40);
      const box = await page.locator('.hero__inner').boundingBox();
      expect(box, `Missing .hero__inner at ${width}px`).not.toBeNull();
      expect(box.x, `Left edge margin too small at ${width}px`).toBeGreaterThanOrEqual(16);
      expect(width - (box.x + box.width), `Right edge margin too small at ${width}px`).toBeGreaterThanOrEqual(16);
    }
  });

  test('Sticky header stays anchored during scroll and anchor links clear sticky header height', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.evaluate(() => window.scrollTo(0, 1200));
    await page.waitForTimeout(80);
    const headerBox = await page.locator('#site-header').boundingBox();
    expect(headerBox?.y ?? -1).toBe(0);

    await page.goto('/packages#grid-tie-packages');
    await page.waitForTimeout(80);
    const targetTop = await page.locator('#grid-tie-packages').evaluate((el) => el.getBoundingClientRect().top);
    const headerHeight = await page.locator('#site-header').evaluate((el) => el.getBoundingClientRect().height);
    expect(targetTop).toBeGreaterThanOrEqual(headerHeight - 2);
  });

  test('Monthly bill tier recommender highlights matching rows cleanly without hiding packages', async ({ page }) => {
    await page.goto('/packages');
    await page.locator('[data-bill-filter="tier-6kw"]').click();
    await expect(page.locator('[data-bill-filter="tier-6kw"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('.pkg-row.pkg-row--matched')).toHaveCount(2);
    await expect(page.locator('.pkg-row')).toHaveCount(8);
    await expect(page.locator('#bill-finder-result')).toContainText('6 kW Hybrid');

    await page.locator('[data-bill-filter="all"]').click();
    await expect(page.locator('.pkg-row.pkg-row--matched')).toHaveCount(0);
  });

  test('Capture representative screenshots on Chromium for visual inspection', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Screenshots captured once via Chromium');
    test.setTimeout(150_000);
    fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

    const targets = [
      { name: 'home-mobile-320-fold', route: '/', width: 320, height: 700, fullPage: false },
      { name: 'home-mobile-390-fold', route: '/', width: 390, height: 844, fullPage: false },
      { name: 'home-mobile-390', route: '/', width: 390, height: 844, fullPage: true },
      { name: 'home-tablet-768', route: '/', width: 768, height: 1024, fullPage: false },
      { name: 'home-mid-950', route: '/', width: 950, height: 780, fullPage: false },
      { name: 'home-desktop-1440', route: '/', width: 1440, height: 900, fullPage: true },
      { name: 'home-desktop-1920', route: '/', width: 1920, height: 1080, fullPage: false },
      { name: 'home-ultrawide-2560', route: '/', width: 2560, height: 1080, fullPage: false },
      { name: 'about-desktop-1440', route: '/about', width: 1440, height: 900, fullPage: true },
      { name: 'services-desktop-1440', route: '/services', width: 1440, height: 900, fullPage: true },
      { name: 'packages-desktop-1440', route: '/packages', width: 1440, height: 900, fullPage: true },
      { name: 'packages-mobile-390', route: '/packages', width: 390, height: 844, fullPage: true },
      { name: 'projects-desktop-1440', route: '/projects', width: 1440, height: 900, fullPage: true },
      { name: 'projects-mobile-390', route: '/projects', width: 390, height: 844, fullPage: true },
      { name: 'contact-desktop-1440', route: '/contact', width: 1440, height: 900, fullPage: true },
      { name: 'quote-mobile-390', route: '/request-quote', width: 390, height: 844, fullPage: true },
      { name: 'quote-desktop-1440', route: '/request-quote', width: 1440, height: 900, fullPage: true },
      { name: 'privacy-desktop-1440', route: '/privacy-policy', width: 1440, height: 900, fullPage: true },
    ];

    for (const item of targets) {
      await page.setViewportSize({ width: item.width, height: item.height });
      await page.goto(item.route, { waitUntil: 'networkidle' });
      // Promote lazy images, scroll smoothly through full height, and decode all images before capture
      const brokenCount = await page.evaluate(async () => {
        document.querySelectorAll('img[loading="lazy"]').forEach((img) => {
          img.loading = 'eager';
        });
        const maxY = document.body.scrollHeight;
        for (let y = 0; y <= maxY; y += 450) {
          window.scrollTo(0, y);
          await new Promise((r) => setTimeout(r, 120));
        }
        window.scrollTo(0, maxY);
        await new Promise((r) => setTimeout(r, 350));

        const imgs = Array.from(document.querySelectorAll('img'));
        await Promise.all(
          imgs.map(async (img) => {
            if (!img.complete) {
              await new Promise((resolve) => {
                img.addEventListener('load', resolve, { once: true });
                img.addEventListener('error', resolve, { once: true });
                setTimeout(resolve, 4000);
              });
            }
            if (typeof img.decode === 'function') {
              await img.decode().catch(() => {});
            }
          })
        );

        window.scrollTo(0, 0);
        await new Promise((r) => setTimeout(r, 350));
        return imgs.filter((img) => !img.complete || img.naturalWidth === 0).length;
      });
      expect(brokenCount, `Broken/unloaded images found on ${item.name}`).toBe(0);

      await page.screenshot({
        path: path.join(SCREENSHOT_DIR, `${item.name}.png`),
        fullPage: item.fullPage,
      });
    }
  });
});

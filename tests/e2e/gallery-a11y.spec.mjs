import { test, expect } from '@playwright/test';

test.describe('Gallery Lightbox, FAQ Accordion & Accessibility Checks', () => {
  test('Projects lightbox opens, navigates with keyboard and thumbnails, and closes on Escape restoring focus', async ({ page }) => {
    await page.goto('/projects');
    const firstProject = page.locator('[data-project-item]').first();
    const triggers = firstProject.locator('[data-lightbox-trigger]');
    await expect(triggers).toHaveCount(3);

    const firstTrigger = triggers.first();
    await expect(firstTrigger).toBeVisible();

    await firstTrigger.click();
    const lightbox = page.locator('#project-lightbox');
    await expect(lightbox).toBeVisible();
    await expect(lightbox).toHaveAttribute('aria-hidden', 'false');
    await expect(page.locator('#lightbox-counter')).toHaveText('1 / 3');
    await expect(page.locator('#lightbox-thumbs .lightbox__thumb-btn')).toHaveCount(3);

    await page.keyboard.press('ArrowRight');
    await expect(page.locator('#lightbox-counter')).toHaveText('2 / 3');

    await page.locator('#lightbox-thumbs .lightbox__thumb-btn').nth(2).click();
    await expect(page.locator('#lightbox-counter')).toHaveText('3 / 3');

    await page.keyboard.press('Escape');
    await expect(lightbox).toHaveAttribute('aria-hidden', 'true');
    await expect(firstTrigger).toBeFocused();
  });

  test('FAQ accordion expands and collapses with proper aria-expanded attributes', async ({ page }) => {
    await page.goto('/');
    const firstTrigger = page.locator('.accordion__trigger').first();
    const panelId = await firstTrigger.getAttribute('aria-controls');
    const panel = page.locator(`#${panelId}`);

    await expect(firstTrigger).toHaveAttribute('aria-expanded', 'false');
    await expect(panel).toBeHidden();

    await firstTrigger.click();
    await expect(firstTrigger).toHaveAttribute('aria-expanded', 'true');
    await expect(panel).toBeVisible();

    await firstTrigger.click();
    await expect(firstTrigger).toHaveAttribute('aria-expanded', 'false');
  });

  test('All images load cleanly (naturalWidth > 0) with non-empty alt text and proper landmarks exist', async ({ page }) => {
    test.setTimeout(90_000);
    for (const route of ['/', '/about', '/services', '/packages', '/projects', '/contact', '/request-quote', '/privacy-policy']) {
      await page.goto(route, { waitUntil: 'networkidle' });

      await expect(page.locator('header#site-header')).toHaveCount(1);
      await expect(page.locator('main#main-content')).toHaveCount(1);
      await expect(page.locator('footer.site-footer')).toHaveCount(1);
      await expect(page.locator('a.skip-link')).toHaveCount(1);

      // Verify skip-link is visually hidden until keyboard focused
      const skipBoxUnfocused = await page.locator('a.skip-link').boundingBox();
      expect(skipBoxUnfocused?.width ?? 0).toBeLessThanOrEqual(2);
      await page.locator('a.skip-link').focus();
      const skipBoxFocused = await page.locator('a.skip-link').boundingBox();
      expect(skipBoxFocused?.width ?? 0).toBeGreaterThan(80);

      // Scroll through page so lazy-loaded images trigger before checking naturalWidth
      await page.evaluate(async () => {
        for (let y = 0; y <= document.body.scrollHeight; y += 500) {
          window.scrollTo(0, y);
          await new Promise((r) => setTimeout(r, 80));
        }
        window.scrollTo(0, 0);
      });

      const imgAudit = await page.locator('main img, header img, footer img').evaluateAll((imgs) =>
        imgs.map((img) => ({
          src: img.getAttribute('src'),
          alt: img.getAttribute('alt'),
          complete: img.complete,
          naturalWidth: img.naturalWidth,
        }))
      );

      for (const img of imgAudit) {
        expect(img.alt?.trim().length, `Missing alt on ${img.src} (${route})`).toBeGreaterThan(0);
        expect(img.complete && img.naturalWidth > 0, `Broken image ${img.src} on ${route}`).toBe(true);
      }
    }
  });
});

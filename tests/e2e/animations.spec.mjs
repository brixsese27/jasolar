import { test, expect } from '@playwright/test';

test.describe('GSAP Animations, Console Hygiene & Reduced Motion', () => {
  test('GSAP & ScrollTrigger initialize with zero console or page errors and keep sections visible', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(`pageerror: ${err.message}`));
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        errors.push(`console.error: ${msg.text()}`);
      }
    });

    await page.goto('/');
    const gsapLoaded = await page.evaluate(() => typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined');
    expect(gsapLoaded).toBe(true);

    // Ensure all company content sections actually rendered (catches PHP variable shadowing)
    await expect(page.locator('.hero__lead')).not.toBeEmpty();
    await expect(page.locator('.family-highlight')).toHaveCount(4);
    await expect(page.locator('.value-cell')).toHaveCount(4);
    await expect(page.locator('.epc-pillar')).toHaveCount(3);
    await expect(page.locator('.process-step')).toHaveCount(4);

    // Scroll down page in steps and check every reveal element settles at full opacity
    await page.evaluate(async () => {
      const steps = 6;
      const maxY = document.body.scrollHeight;
      for (let i = 1; i <= steps; i++) {
        window.scrollTo(0, Math.round((maxY * i) / steps));
        await new Promise((r) => setTimeout(r, 200));
      }
      await new Promise((r) => setTimeout(r, 800));
    });

    const hiddenSections = await page.evaluate(() => {
      return Array.from(document.querySelectorAll('[data-animate="reveal"], [data-animate="stagger-item"]'))
        .filter((el) => parseFloat(getComputedStyle(el).opacity) < 0.99)
        .map((el) => el.tagName + ':' + el.textContent.slice(0, 40));
    });
    expect(hiddenSections).toEqual([]);
    expect(errors).toEqual([]);
  });

  test('Prefers-reduced-motion keeps content immediately visible without entrance hiding', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');

    const heroOpacity = await page.locator('#hero-heading').evaluate((el) => parseFloat(getComputedStyle(el).opacity));
    expect(heroOpacity).toBe(1);

    const footerOpacity = await page.locator('#cta-band-heading').evaluate((el) => parseFloat(getComputedStyle(el).opacity));
    expect(footerOpacity).toBe(1);
  });

  test('JavaScript-disabled context preserves readable content and form accessibility', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/');

    await expect(page.locator('#hero-heading')).toBeVisible();
    await expect(page.locator('#solutions-heading')).toBeVisible();
    await expect(page.locator('#faq-heading')).toBeVisible();

    await page.goto('/packages');
    await expect(page.locator('#hybrid-packages .pkg-row')).toHaveCount(4);
    await expect(page.locator('#grid-tie-packages .pkg-row')).toHaveCount(4);
    await expect(page.locator('.inclusion-item')).toHaveCount(6);

    await page.goto('/about');
    await expect(page.locator('.epc-pillar')).toHaveCount(3);
    await expect(page.locator('.editorial-pillar')).toHaveCount(3);
    await context.close();
  });
});

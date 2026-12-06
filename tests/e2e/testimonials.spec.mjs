import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const SCREENSHOT_DIR = path.resolve(process.cwd(), 'test-results', 'screenshots');

test.describe('Customer Testimonials V10', () => {
  test('Homepage placement, branding palette, zero schema, and content integrity checks', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(`pageerror: ${err.message}`));
    page.on('console', (msg) => {
      if (msg.type() === 'error') errors.push(`console.error: ${msg.text()}`);
    });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');

    const section = page.locator('#testimonials');
    await expect(section).toBeVisible();
    await expect(section.locator('.eyebrow')).toContainText('REAL EXPERIENCES · LOCAL TRUST');
    await expect(page.locator('#testimonials-heading')).toHaveText('Trusted by the People We Power.');
    await expect(section.locator('.section-lead')).toContainText("Hear from people who have experienced JASOLAR's engineering, service, and commitment to quality.");

    const placementOk = await page.evaluate(() => {
      const t = document.getElementById('testimonials');
      const faq = document.getElementById('faq-heading');
      if (!t || !faq) return false;
      return Boolean(t.compareDocumentPosition(faq) & Node.DOCUMENT_POSITION_FOLLOWING);
    });
    expect(placementOk).toBe(true);

    const colors = await page.evaluate(() => {
      const s = document.getElementById('testimonials');
      const card = s?.querySelector('.testimonial-card');
      const quoteBox = s?.querySelector('.testimonial-card__quote-mark');
      return {
        sectionBg: s ? getComputedStyle(s).backgroundColor : '',
        cardBg: card ? getComputedStyle(card).backgroundColor : '',
        quoteColor: quoteBox ? getComputedStyle(quoteBox).color : '',
      };
    });
    expect(colors.sectionBg).toBe('rgb(8, 22, 36)');
    expect(colors.cardBg).toBe('rgb(17, 40, 62)');
    expect(colors.quoteColor).toBe('rgb(245, 184, 0)');

    await expect(section.locator('[data-testimonial-featured]')).toHaveCount(6);
    await expect(section.locator('[data-testimonial-extra]')).toHaveCount(10);

    const allCardsText = await section.locator('.testimonial-card').allInnerTexts();
    expect(allCardsText.length).toBe(16);
    const combined = allCardsText.join('\n');
    expect(combined).not.toMatch(/Highnoon|16 KW battery|32kw hybrid|20kw battery|oreo/i);

    await expect(section.locator('.testimonial-card__star')).toHaveCount(10);
    await expect(section.locator('.testimonial-card__score')).toHaveCount(1);
    await expect(section.locator('.testimonial-card__score')).toContainText('10 / 10');

    const consultationCard = section.locator('.testimonial-card[data-testimonial-id="6"]');
    await expect(consultationCard.locator('.testimonial-card__author')).toContainText('Consultation Feedback');
    await expect(consultationCard.locator('.testimonial-card__status')).toContainText('Pre-Installation Inquiry');

    await expect(section.locator('.testimonials-disclaimer')).toContainText('not guaranteed offers');

    const schemas = await page.locator('script[type="application/ld+json"]').allTextContents();
    for (const raw of schemas) {
      expect(raw).not.toContain('aggregateRating');
      expect(raw).not.toContain('"@type":"Review"');
    }

    expect(errors).toEqual([]);
  });

  test('Responsive 3/2/1 card layouts, controls, keyboard nav, View All, and CTA across viewports', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');

    const section = page.locator('#testimonials');
    await section.scrollIntoViewIfNeeded();
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('01 / 02');
    await expect(section.locator('.testimonials-dot')).toHaveCount(2);

    const visibleDesktop = await page.evaluate(() => {
      const vp = document.querySelector('#testimonials [data-testimonials-viewport]')?.getBoundingClientRect();
      if (!vp) return 0;
      return Array.from(document.querySelectorAll('#testimonials [data-testimonial-featured]')).filter((el) => {
        const r = el.getBoundingClientRect();
        return r.left >= vp.left - 4 && r.right <= vp.right + 4;
      }).length;
    });
    expect(visibleDesktop).toBe(3);

    await page.locator('#testimonials [data-testimonials-next]').click();
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('02 / 02');

    await section.locator('[data-testimonials-stage]').focus();
    await page.keyboard.press('ArrowLeft');
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('01 / 02');
    await page.keyboard.press('ArrowRight');
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('02 / 02');

    const toggleBtn = section.locator('[data-testimonials-toggle]');
    await expect(toggleBtn).toHaveAttribute('aria-expanded', 'false');
    await toggleBtn.click();
    await expect(toggleBtn).toHaveAttribute('aria-expanded', 'true');
    await expect(section.locator('.testimonial-card:visible')).toHaveCount(16);
    await expect(section.locator('[data-testimonials-controls]')).toBeHidden();

    await toggleBtn.click();
    await expect(toggleBtn).toHaveAttribute('aria-expanded', 'false');
    await expect(section.locator('.testimonial-card:visible')).toHaveCount(6);
    await expect(section.locator('[data-testimonials-controls]')).toBeVisible();

    await page.setViewportSize({ width: 768, height: 1024 });
    await page.waitForTimeout(320);
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('01 / 03');
    const visibleTablet = await page.evaluate(() => {
      const vp = document.querySelector('#testimonials [data-testimonials-viewport]')?.getBoundingClientRect();
      if (!vp) return 0;
      return Array.from(document.querySelectorAll('#testimonials [data-testimonial-featured]')).filter((el) => {
        const r = el.getBoundingClientRect();
        return r.left >= vp.left - 4 && r.right <= vp.right + 4;
      }).length;
    });
    expect(visibleTablet).toBe(2);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(320);
    await expect(section.locator('[data-testimonials-counter]')).toHaveText('01 / 06');
    const visibleMobile = await page.evaluate(() => {
      const vp = document.querySelector('#testimonials [data-testimonials-viewport]')?.getBoundingClientRect();
      if (!vp) return 0;
      return Array.from(document.querySelectorAll('#testimonials [data-testimonial-featured]')).filter((el) => {
        const r = el.getBoundingClientRect();
        return r.left >= vp.left - 4 && r.right <= vp.right + 4;
      }).length;
    });
    expect(visibleMobile).toBe(1);

    for (const w of [320, 390, 768, 1024, 1440, 2560, 3840]) {
      await page.setViewportSize({ width: w, height: 900 });
      await page.waitForTimeout(160);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);
      expect(overflow, `Overflow detected at ${w}px`).toBe(true);
    }

    await section.locator('a[data-cta="quote"]').click();
    await expect(page).toHaveURL(/\/request-quote/);
  });

  test('Mobile swipe interaction advances carousel', async ({ browser }) => {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true });
    const page = await context.newPage();
    await page.goto('/');

    const viewport = page.locator('#testimonials [data-testimonials-viewport]');
    await viewport.scrollIntoViewIfNeeded();
    await expect(page.locator('#testimonials [data-testimonials-counter]')).toHaveText('01 / 06');

    const box = await viewport.boundingBox();
    expect(box).not.toBeNull();
    const cy = box.y + box.height / 2;
    await viewport.dispatchEvent('touchstart', {
      touches: [{ identifier: 1, clientX: box.x + box.width * 0.82, clientY: cy }],
      changedTouches: [{ identifier: 1, clientX: box.x + box.width * 0.82, clientY: cy }],
    });
    await viewport.dispatchEvent('touchend', {
      touches: [],
      changedTouches: [{ identifier: 1, clientX: box.x + box.width * 0.18, clientY: cy }],
    });

    await expect(page.locator('#testimonials [data-testimonials-counter]')).toHaveText('02 / 06');
    await context.close();
  });

  test('About Us renders 3 selected testimonials cleanly without duplicating content files', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/about');

    const aboutSection = page.locator('#about-testimonials');
    await aboutSection.scrollIntoViewIfNeeded();
    await expect(aboutSection).toBeVisible();
    await expect(aboutSection.locator('#about-testimonials-heading')).toHaveText('Trusted by the People We Power.');
    await expect(aboutSection.locator('.testimonial-card')).toHaveCount(3);
    await expect(aboutSection.locator('[data-testimonial-id="10"]')).toBeVisible();
    await expect(aboutSection.locator('[data-testimonial-id="11"]')).toBeVisible();
    await expect(aboutSection.locator('[data-testimonial-id="12"]')).toBeVisible();
    await expect(aboutSection.locator('a[data-cta="quote"]')).toHaveAttribute('href', '/request-quote');
  });

  test('Reduced motion and JS-disabled fallback preserve testimonial readability', async ({ browser }) => {
    const rmContext = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 800 } });
    const rmPage = await rmContext.newPage();
    await rmPage.goto('/');
    await rmPage.locator('#testimonials').scrollIntoViewIfNeeded();
    const cardOpacity = await rmPage.locator('#testimonials .testimonial-card').first().evaluate((el) => parseFloat(getComputedStyle(el).opacity));
    expect(cardOpacity).toBe(1);
    await rmContext.close();

    const noJsContext = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 1280, height: 800 } });
    const noJsPage = await noJsContext.newPage();
    await noJsPage.goto('/');
    await expect(noJsPage.locator('#testimonials .testimonial-card')).toHaveCount(16);
    await expect(noJsPage.locator('#testimonials [data-testimonials-controls]')).toBeHidden();
    await noJsPage.goto('/about');
    await expect(noJsPage.locator('#about-testimonials .testimonial-card')).toHaveCount(3);
    await noJsContext.close();
  });

  test('Dedicated /testimonials page, navbar spacing, topic filters, and avatar badges work cleanly', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/testimonials');

    const activeNav = page.locator('.site-nav__link[aria-current="page"]');
    await expect(activeNav).toHaveCount(1);
    await expect(activeNav).toHaveText('Testimonials');

    for (const navWidth of [1120, 1280, 1440]) {
      await page.setViewportSize({ width: navWidth, height: 900 });
      await page.waitForTimeout(80);
      const navMetrics = await page.evaluate(() => {
        const nav = document.querySelector('.site-nav');
        const links = Array.from(document.querySelectorAll('.site-nav__link'));
        const heights = links.map((el) => el.getBoundingClientRect().height);
        const tops = links.map((el) => Math.round(el.getBoundingClientRect().top));
        return {
          navVisible: nav ? getComputedStyle(nav).display !== 'none' : false,
          uniqueTops: new Set(tops).size,
          maxHeight: Math.max(...heights),
          overflow: document.documentElement.scrollWidth > window.innerWidth,
        };
      });
      expect(navMetrics.navVisible, `Nav hidden at ${navWidth}px`).toBe(true);
      expect(navMetrics.uniqueTops, `Nav wrapped at ${navWidth}px`).toBe(1);
      expect(navMetrics.maxHeight, `Link wrapped at ${navWidth}px`).toBeLessThan(54);
      expect(navMetrics.overflow, `Header overflow at ${navWidth}px`).toBe(false);
    }

    await expect(page.locator('#testimonials-page-heading')).toHaveText('Trusted by the People We Power.');
    await expect(page.locator('[data-testimonials-grid] .testimonial-card')).toHaveCount(16);
    await expect(page.locator('[data-testimonials-grid] .testimonial-card__avatar-badge')).toHaveCount(16);

    await page.locator('[data-testimonials-filter="engineering"]').click();
    await expect(page.locator('[data-testimonials-filter="engineering"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('[data-testimonials-grid] .testimonial-card:visible')).toHaveCount(4);

    await page.locator('[data-testimonials-filter="pricing"]').click();
    await expect(page.locator('[data-testimonials-grid] .testimonial-card:visible')).toHaveCount(3);

    await page.locator('[data-testimonials-filter="all"]').click();
    await expect(page.locator('[data-testimonials-grid] .testimonial-card:visible')).toHaveCount(16);
  });

  test('Production build serves approved testimonials on Homepage, About Us, and /testimonials without Review JSON-LD', async ({ request }) => {
    const homeRes = await request.get('http://127.0.0.1:8125/');
    expect(homeRes.status()).toBe(200);
    const homeHtml = await homeRes.text();
    expect(homeHtml).toContain('id="testimonials"');
    expect(homeHtml).not.toContain('aggregateRating');

    const aboutRes = await request.get('http://127.0.0.1:8125/about');
    expect(aboutRes.status()).toBe(200);
    expect(await aboutRes.text()).toContain('id="about-testimonials"');

    const pageRes = await request.get('http://127.0.0.1:8125/testimonials');
    expect(pageRes.status()).toBe(200);
    const pageHtml = await pageRes.text();
    expect(pageHtml).toContain('id="all-testimonials-heading"');
    expect(pageHtml).not.toContain('Development Preview');
    expect(pageHtml).not.toContain('aggregateRating');
  });

  test('Capture testimonial screenshots on Chromium for visual inspection', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Screenshots captured once via Chromium');
    fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/testimonials', { waitUntil: 'networkidle' });
    await page.waitForTimeout(350);
    await page.locator('#site-header').screenshot({ path: path.join(SCREENSHOT_DIR, 'header-desktop-1280.png') });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const section = page.locator('#testimonials');
    await section.scrollIntoViewIfNeeded();
    await page.waitForTimeout(550);
    await section.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-desktop-1440.png') });

    await section.locator('[data-testimonials-toggle]').click();
    await page.waitForTimeout(300);
    await section.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-expanded-1440.png') });
    await section.locator('[data-testimonials-toggle]').click();

    await page.setViewportSize({ width: 768, height: 1024 });
    await section.scrollIntoViewIfNeeded();
    await page.waitForTimeout(450);
    await section.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-tablet-768.png') });

    await page.setViewportSize({ width: 390, height: 844 });
    await section.scrollIntoViewIfNeeded();
    await page.waitForTimeout(450);
    await section.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-mobile-390.png') });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/about', { waitUntil: 'networkidle' });
    const aboutSection = page.locator('#about-testimonials');
    await aboutSection.scrollIntoViewIfNeeded();
    await page.waitForTimeout(550);
    await aboutSection.screenshot({ path: path.join(SCREENSHOT_DIR, 'about-testimonials-1440.png') });

    await page.goto('/testimonials', { waitUntil: 'networkidle' });
    await page.evaluate(async () => {
      const maxY = document.body.scrollHeight;
      for (let y = 0; y <= maxY; y += 500) {
        window.scrollTo(0, y);
        await new Promise((r) => setTimeout(r, 120));
      }
      window.scrollTo(0, maxY);
      await new Promise((r) => setTimeout(r, 350));
      window.scrollTo(0, 0);
      await new Promise((r) => setTimeout(r, 200));
    });
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-page-desktop-1440.png'), fullPage: true });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.evaluate(async () => {
      const maxY = document.body.scrollHeight;
      for (let y = 0; y <= maxY; y += 500) {
        window.scrollTo(0, y);
        await new Promise((r) => setTimeout(r, 100));
      }
      window.scrollTo(0, 0);
      await new Promise((r) => setTimeout(r, 200));
    });
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'testimonials-page-mobile-390.png'), fullPage: true });
  });
});

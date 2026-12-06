import { test, expect } from '@playwright/test';

test.describe('V9 Video Hero, Family Showcase, Model Relocation & Selected States', () => {
  test('Hero video configures autoplay, muted, loop, playsinline, single desktop/mobile variant, and pause control', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/');

    const video = page.locator('#hero-showcase-video');
    await expect(video).toHaveCount(1);
    await expect(video).toHaveAttribute('autoplay', '');
    await expect(video).toHaveAttribute('muted', '');
    await expect(video).toHaveAttribute('loop', '');
    await expect(video).toHaveAttribute('playsinline', '');
    await expect(video).toHaveAttribute('poster', /hero-solar-drone\.webp/);

    const desktopState = await video.evaluate((el) => ({
      src: el.getAttribute('src') || '',
      muted: el.muted,
      loop: el.loop,
      sourceChildren: el.querySelectorAll('source').length,
      canPlayH264: el.canPlayType('video/mp4; codecs="avc1.42E01E"') !== '',
    }));
    expect(desktopState.src).toContain('solar-corporate-showcase-720p.mp4');
    expect(desktopState.muted).toBe(true);
    expect(desktopState.loop).toBe(true);
    expect(desktopState.sourceChildren).toBe(0);

    const toggle = page.locator('#hero-video-toggle');
    if (desktopState.canPlayH264) {
      await expect(toggle).toBeVisible();
      const initialPressed = await toggle.getAttribute('aria-pressed');
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-pressed', initialPressed === 'true' ? 'false' : 'true');
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-pressed', initialPressed || 'false');
    } else {
      await expect(toggle).toBeHidden();
      const posterImg = page.locator('.hero__poster-fallback img');
      await expect(posterImg).toBeVisible();
      expect(await posterImg.evaluate((img) => img.complete && img.naturalWidth > 0)).toBe(true);
    }

    // Mobile viewport selects 480p variant instead of 720p
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    const mobileSrc = await page.locator('#hero-showcase-video').getAttribute('src');
    expect(mobileSrc || '').toContain('solar-corporate-showcase-480p.mp4');
  });

  test('Prefers-reduced-motion skips loading hero video and preserves drone poster fallback', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');

    const posterImg = page.locator('.hero__poster-fallback img');
    await expect(posterImg).toBeVisible();
    const posterLoaded = await posterImg.evaluate((img) => img.complete && img.naturalWidth > 0);
    expect(posterLoaded).toBe(true);

    const videoSrc = await page.locator('#hero-showcase-video').getAttribute('src');
    expect(videoSrc).toBeNull();
    await expect(page.locator('#hero-video-toggle')).toBeHidden();
  });

  test('Family lifestyle showcase and relocated About Us model render cleanly', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('#family-lifestyle-heading')).toHaveText('More Power. More Peace of Mind.');
    const familyImg = page.locator('.family-showcase__media img');
    await familyImg.scrollIntoViewIfNeeded();
    await page.waitForTimeout(120);
    expect(await familyImg.evaluate((img) => img.complete && img.naturalWidth > 0)).toBe(true);

    await page.goto('/about');
    await expect(page.locator('#company-profile-heading')).toHaveText('Local Expertise. Professional Engineering.');
    const aboutModelImg = page.locator('.about-model-frame img');
    await expect(aboutModelImg).toBeVisible();
    expect(await aboutModelImg.evaluate((img) => img.getAttribute('src') || '')).toContain('hero-jasolar-model');
    expect(await aboutModelImg.evaluate((img) => img.complete && img.naturalWidth > 0)).toBe(true);
  });

  test('Selected states display prominent Solar Gold highlights on nav and package filters', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/packages');

    const activeNavBg = await page
      .locator('.site-nav__link[aria-current="page"]')
      .evaluate((el) => getComputedStyle(el).backgroundColor);
    expect(activeNavBg).toBe('rgb(245, 184, 0)');

    const billBtn = page.locator('[data-bill-filter="tier-6kw"]');
    await billBtn.click();
    await expect(billBtn).toHaveCSS('background-color', 'rgb(245, 184, 0)');
  });
});

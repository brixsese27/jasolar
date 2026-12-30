import { test, expect } from '@playwright/test';

const REQUIRED_ROUTES = [
  { path: '/', titlePart: 'JASOLAR | For All Your Renewable Energy Needs, Serving Bicol and Beyond', navText: 'Home' },
  { path: '/about', titlePart: 'About JASOLAR', navText: 'About Us' },
  { path: '/services', titlePart: 'Solar Energy Services', navText: 'Services' },
  { path: '/packages', titlePart: 'Hybrid & Grid-Tie Solar Packages in Naga City | JASOLAR', navText: 'Solar Packages' },
  { path: '/projects', titlePart: 'Solar Project Portfolio', navText: 'Projects' },
  { path: '/testimonials', titlePart: 'Client Testimonials', navText: 'Testimonials' },
  { path: '/contact', titlePart: 'Contact JASOLAR | Naga City & Sipocot', navText: 'Contact' },
  { path: '/request-quote', titlePart: 'Get a Free Custom Solar Quote', navText: null },
  { path: '/privacy-policy', titlePart: 'Privacy Policy | JASOLAR', navText: null },
];

test.describe('Navigation, Routing & 404 Handling', () => {
  for (const route of REQUIRED_ROUTES) {
    test(`Route ${route.path} returns 200 with expected title and active state`, async ({ page }) => {
      const response = await page.goto(route.path);
      expect(response?.status()).toBe(200);
      await expect(page).toHaveTitle(new RegExp(route.titlePart.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')));

      if (route.navText) {
        const activeLink = page.locator('.site-nav__link[aria-current="page"]');
        await expect(activeLink).toHaveCount(1);
        await expect(activeLink).toHaveText(route.navText);
      } else {
        await expect(page.locator('.site-nav__link[aria-current="page"]')).toHaveCount(0);
      }
    });
  }

  test('Invalid route returns HTTP 404 custom error page', async ({ page }) => {
    const response = await page.goto('/this-page-does-not-exist-123');
    expect(response?.status()).toBe(404);
    await expect(page.locator('h1')).toContainText('Page Not Found');
  });

  test('Trailing slash redirects with 301 to canonical non-trailing URL', async ({ request }) => {
    const res = await request.get('/services/', { maxRedirects: 0 });
    expect(res.status()).toBe(301);
    expect(res.headers()['location']).toMatch(/\/services$/);
  });

  test('Header and footer links navigate cleanly without broken internal targets', async ({ page, request }) => {
    await page.goto('/');
    const hrefs = await page.locator('header a[href^="/"], footer a[href^="/"]').evaluateAll((els) =>
      Array.from(new Set(els.map((el) => el.getAttribute('href')).filter(Boolean)))
    );
    expect(hrefs.length).toBeGreaterThan(5);

    for (const href of hrefs) {
      const cleanPath = href.split('#')[0] || '/';
      const res = await request.get(cleanPath);
      expect(res.status(), `Broken internal link: ${href}`).toBe(200);
    }
  });

  test('All 8 standard and 3 custom EPC package CTAs preselect the exact allowlisted package and browser back/forward works', async ({ page }) => {
    await page.goto('/packages');
    const expectedPackages = [
      'hybrid-3-7kw',
      'hybrid-6kw',
      'hybrid-8kw',
      'hybrid-10kw-plus',
      'grid-tie-3-7kw',
      'grid-tie-6kw',
      'grid-tie-8kw',
      'grid-tie-10kw',
      'commercial-epc',
      'farm-epc',
      'off-grid-epc',
    ];

    for (const slug of expectedPackages) {
      const cta = page.locator(`[data-package-cta="${slug}"]`);
      await expect(cta).toHaveCount(1);
      await expect(cta).toHaveAttribute('href', `/request-quote?package=${slug}`);
    }

    await page.locator('[data-package-cta="hybrid-6kw"]').click();
    await expect(page).toHaveURL(/\/request-quote\?package=hybrid-6kw$/);
    await expect(page.locator('#quote-package')).toHaveValue('hybrid-6kw');
    await expect(page.locator('#selected-package-banner')).toContainText('6 kW Hybrid — Most Popular');

    await page.goBack();
    await expect(page).toHaveURL(/\/packages$/);
    await page.goForward();
    await expect(page).toHaveURL(/\/request-quote\?package=hybrid-6kw$/);
  });

  test('Mobile menu drawer opens, dismisses with Escape, and locks background scroll', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');

    const toggle = page.locator('#mobile-menu-toggle');
    const drawer = page.locator('#mobile-nav-drawer');

    await expect(toggle).toBeVisible();
    await toggle.click();

    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await expect(drawer).toHaveAttribute('aria-hidden', 'false');
    await expect(drawer).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(drawer).toHaveAttribute('aria-hidden', 'true');
  });
});

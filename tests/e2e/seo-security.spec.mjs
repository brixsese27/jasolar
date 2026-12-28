import { test, expect } from '@playwright/test';

const PUBLIC_ROUTES = ['/', '/about', '/services', '/packages', '/projects', '/testimonials', '/contact', '/request-quote', '/privacy-policy'];

test.describe('SEO & Security Verification', () => {
  test('All public pages have unique titles, unique descriptions, single H1, canonical, and valid JSON-LD', async ({ page }) => {
    const titles = new Set();
    const descriptions = new Set();

    for (const route of PUBLIC_ROUTES) {
      await page.goto(route);

      const title = await page.title();
      expect(title.length).toBeGreaterThan(10);
      expect(titles.has(title), `Duplicate title on ${route}: ${title}`).toBe(false);
      titles.add(title);

      const desc = await page.locator('meta[name="description"]').getAttribute('content');
      expect(desc?.length).toBeGreaterThan(30);
      expect(descriptions.has(desc), `Duplicate description on ${route}`).toBe(false);
      descriptions.add(desc);

      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('link[rel="canonical"]')).toHaveCount(1);

      // Preview mode must enforce noindex
      const robots = await page.locator('meta[name="robots"]').getAttribute('content');
      expect(robots).toContain('noindex');

      // Validate every JSON-LD block parses cleanly and does not fabricate coordinates, ratings, or reviews
      const schemas = await page.locator('script[type="application/ld+json"]').allTextContents();
      expect(schemas.length).toBeGreaterThanOrEqual(3);
      for (const raw of schemas) {
        const parsed = JSON.parse(raw);
        expect(parsed['@type']).not.toBe('Review');
        expect(parsed.aggregateRating).toBeUndefined();
        expect(parsed.geo).toBeUndefined();
        if (parsed['@type'] === 'LocalBusiness') {
          expect(parsed.address?.streetAddress).toBeTruthy();
          expect(parsed.telephone).toBeTruthy();
          expect(parsed.parentOrganization?.['@id']).toContain('#organization');
        }
      }
    }
  });

  test('GEO structured data (Organization knowsAbout, WebPage speakable, FAQPage, OfferCatalog), H1 spacing, and llms endpoints', async ({ page, request }) => {
    await page.goto('/');
    const homeH1Text = (await page.locator('h1').textContent())?.replace(/\s+/g, ' ').trim();
    expect(homeH1Text).toBe('Powering Better Lives. Building a Brighter Future.');

    const homeSchemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map((s) => JSON.parse(s));
    const org = homeSchemas.find((s) => s['@type'] === 'Organization');
    const webPage = homeSchemas.find((s) => s['@type'] === 'WebPage');
    const homeFaq = homeSchemas.find((s) => s['@type'] === 'FAQPage');

    expect(Array.isArray(org?.knowsAbout) && org.knowsAbout.length >= 6).toBe(true);
    expect(org?.logo?.['@type']).toBe('ImageObject');
    expect(org?.logo?.width).toBe(640);
    expect(org?.logo?.height).toBe(490);
    expect(org?.address?.streetAddress).toBe('17 Dayangdang');
    expect(Array.isArray(org?.location) && org.location.length).toBe(2);
    const areaNames = (org?.areaServed || []).map((a) => a.name);
    for (const expectedArea of ['Camarines Sur', 'Camarines Norte', 'Albay', 'Daet', 'Naga City', 'Iriga City', 'Legazpi City']) {
      expect(areaNames).toContain(expectedArea);
    }
    expect(webPage?.speakable?.['@type']).toBe('SpeakableSpecification');
    expect(Array.isArray(homeFaq?.mainEntity) && homeFaq.mainEntity.length).toBe(6);

    await page.goto('/packages');
    const pkgSchemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map((s) => JSON.parse(s));
    const pkgService = pkgSchemas.find((s) => s['@type'] === 'Service');
    const pkgFaq = pkgSchemas.find((s) => s['@type'] === 'FAQPage');
    expect(pkgService?.hasOfferCatalog?.['@type']).toBe('OfferCatalog');
    expect(pkgService?.hasOfferCatalog?.itemListElement?.length).toBe(3);
    expect(Array.isArray(pkgFaq?.mainEntity) && pkgFaq.mainEntity.length).toBe(5);

    const llmsPreview = await request.get('/llms.txt');
    expect(llmsPreview.status()).toBe(200);
    expect(llmsPreview.headers()['content-type']).toContain('text/plain');
    const llmsPreviewTxt = await llmsPreview.text();
    expect(llmsPreviewTxt).toContain('# JASOLAR');
    expect(llmsPreviewTxt).toContain('\n>');
    expect(llmsPreviewTxt).toContain('alontok@jasolarph.com');
    expect(llmsPreviewTxt).toContain('Government-registered');
    expect(llmsPreviewTxt).toContain('PRC');
    expect(llmsPreviewTxt).toContain('PEE');
    expect(llmsPreviewTxt).toContain('TESDA');
    expect(llmsPreviewTxt).toContain('Camarines Norte');
    expect(llmsPreviewTxt).toContain('Albay');
    expect(llmsPreviewTxt).toContain('Daet');
    expect(llmsPreviewTxt).toContain('Iriga City');
    expect(llmsPreviewTxt).toContain('Legazpi City');

    const homeCreds = page.locator('#credentials');
    await page.goto('/');
    await expect(homeCreds.locator('.credential-card')).toHaveCount(3);
    const homeCredText = await homeCreds.innerText();
    expect(homeCredText).toContain('DOE-Accredited');
    expect(homeCredText).toContain('Government-Registered Business');
    expect(homeCredText).toContain('PRC & PEE Licensed Engineers');
    expect(homeCredText).toContain('TESDA-Certified Solar Installers');

    await page.goto('/about');
    const aboutCreds = page.locator('#about-credentials');
    await expect(aboutCreds.locator('.credential-card')).toHaveCount(3);
    expect(await aboutCreds.innerText()).toContain('TESDA-Certified Solar Installers');

    const llmsFullPreview = await request.get('/llms-full.txt');
    expect(llmsFullPreview.status()).toBe(200);
    expect(llmsFullPreview.headers()['content-type']).toContain('text/plain');
    const llmsFullTxt = await llmsFullPreview.text();
    expect(llmsFullTxt).toContain('Hybrid Solar Packages');
    expect(llmsFullTxt).toContain('Grid-Tie Solar Packages');
    expect(llmsFullTxt).toContain('15 kW to 500 kW+');
    expect(llmsFullTxt).toContain('CASURECO');
  });

  test('sitemap.xml and robots.txt are valid and preview robots.txt allows reading noindex', async ({ request }) => {
    const sitemapRes = await request.get('/sitemap.xml');
    expect(sitemapRes.status()).toBe(200);
    expect(sitemapRes.headers()['content-type']).toContain('application/xml');
    const xml = await sitemapRes.text();
    for (const route of PUBLIC_ROUTES) {
      expect(xml).toContain(route === '/' ? '<loc>http://127.0.0.1:8126/</loc>' : `${route}</loc>`);
    }

    const robotsRes = await request.get('/robots.txt');
    expect(robotsRes.status()).toBe(200);
    const robotsTxt = await robotsRes.text();
    for (const bot of ['Googlebot', 'Google-Extended', 'GPTBot', 'OAI-SearchBot', 'ClaudeBot', 'PerplexityBot']) {
      expect(robotsTxt).toContain(`User-agent: ${bot}`);
    }
    expect(robotsTxt).toContain('Allow: /');
    expect(robotsTxt).toContain('Disallow: /admin/');
    expect(robotsTxt).not.toMatch(/^Disallow:\s*\/\s*$/m);
  });

  test('Security headers present, CSP forbids unsafe-inline, and private directories return 403', async ({ request }) => {
    const res = await request.get('/');
    const headers = res.headers();

    expect(headers['x-content-type-options']).toBe('nosniff');
    expect(headers['x-frame-options']).toBe('SAMEORIGIN');
    expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
    expect(headers['x-robots-tag']).toContain('noindex');
    expect(headers['content-security-policy']).toContain("default-src 'self'");
    expect(headers['content-security-policy']).not.toContain('unsafe-inline');
    expect(headers['content-security-policy']).not.toContain('formsubmit.co');
    expect(headers['content-security-policy']).toContain("connect-src 'self'");

    for (const forbidden of ['/app/config/site.php', '/app/content/company.php', '/.htaccess', '/router.php']) {
      const privRes = await request.get(forbidden);
      expect([403, 404]).toContain(privRes.status());
    }
  });

  test('Contact page and footer display both confirmed addresses and functional phone/email links', async ({ page }) => {
    await page.goto('/contact');
    const mainText = await page.locator('main').innerText();
    expect(mainText).toContain('17 Dayangdang, Naga City 4400');
    expect(mainText).toContain('26 Malubago, Sipocot, Camarines Sur 4408');

    const footerText = await page.locator('footer').innerText();
    expect(footerText).toContain('17 Dayangdang, Naga City 4400');
    expect(footerText).toContain('26 Malubago, Sipocot, Camarines Sur 4408');

    await expect(page.locator('main a[href="tel:+639187777776"]')).toBeVisible();
    await expect(page.locator('main a[href="tel:+639278888881"]')).toBeVisible();
    await expect(page.locator('main a[href="tel:+63548849421"]')).toBeVisible();
    await expect(page.locator('main a[href="mailto:alontok@jasolarph.com"]')).toBeVisible();
  });

  test('Reflected parameter XSS attempt is safely escaped/rejected', async ({ page }) => {
    let dialogFired = false;
    page.on('dialog', () => {
      dialogFired = true;
    });
    await page.goto('/request-quote?package=%22%3E%3Cscript%3Ealert(1)%3C/script%3E');
    expect(dialogFired).toBe(false);
    const bodyText = await page.locator('body').innerHTML();
    expect(bodyText).not.toContain('<script>alert(1)</script>');
  });

  test('Zero-config default production boot enables public SEO, PHPMailer endpoint, and hides preview notices', async ({ request }) => {
    const homeRes = await request.get('http://127.0.0.1:8125/');
    expect(homeRes.status()).toBe(200);
    expect(homeRes.headers()['x-robots-tag']).toBeUndefined();
    const homeHtml = await homeRes.text();
    expect(homeHtml).toContain('data-env="production"');
    expect(homeHtml).toContain('<meta name="robots" content="index, follow">');
    expect(homeHtml).toContain('href="https://jasolarph.com/"');
    expect(homeHtml).not.toContain('Development Preview');
    expect(homeHtml).not.toContain('Preview Build');
    expect(homeHtml).not.toContain('Illustrative Layout Preview');

    const robotsRes = await request.get('http://127.0.0.1:8125/robots.txt');
    expect(robotsRes.status()).toBe(200);
    expect(await robotsRes.text()).toContain('Sitemap: https://jasolarph.com/sitemap.xml');

    const llmsProdRes = await request.get('http://127.0.0.1:8125/llms.txt');
    expect(llmsProdRes.status()).toBe(200);
    const llmsProdTxt = await llmsProdRes.text();
    expect(llmsProdTxt).toContain('https://jasolarph.com/packages');
    expect(llmsProdTxt).toContain('17 Dayangdang, Naga City 4400');
    expect(llmsProdTxt).toContain('26 Malubago, Sipocot, Camarines Sur 4408');

    const llmsFullProdRes = await request.get('http://127.0.0.1:8125/llms-full.txt');
    expect(llmsFullProdRes.status()).toBe(200);
    expect(await llmsFullProdRes.text()).toContain('https://jasolarph.com/llms.txt');

    const sitemapRes = await request.get('http://127.0.0.1:8125/sitemap.xml');
    expect(sitemapRes.status()).toBe(200);
    const sitemapXml = await sitemapRes.text();
    expect(sitemapXml).toContain('<loc>https://jasolarph.com/</loc>');
    expect(sitemapXml).toContain('<loc>https://jasolarph.com/packages</loc>');

    const contactRes = await request.get('http://127.0.0.1:8125/contact');
    expect(contactRes.status()).toBe(200);
    const contactHtml = await contactRes.text();
    expect(contactHtml).toContain('data-form-mode="active"');
    expect(contactHtml).toContain('data-form-endpoint="/api/submit-inquiry"');

    const privacyRes = await request.get('http://127.0.0.1:8125/privacy-policy');
    expect(privacyRes.status()).toBe(200);
    expect(await privacyRes.text()).not.toContain('Draft Policy Notice');

    const projRes = await request.get('http://127.0.0.1:8125/projects');
    expect(projRes.status()).toBe(200);
    const projectsHtml = await projRes.text();
    expect(projectsHtml).toContain('6 kW Hybrid Solar Installation');
    expect(projectsHtml).toContain('Planza, San Fernando, Camarines Sur');
    expect(projectsHtml).not.toContain('Project Portfolio Entries Pending Verification');
    expect(projectsHtml).not.toContain('Illustrative Layout Preview');

    // LocalBusiness branch schemas present on / and /contact without fabricated geo/ratings
    expect(homeHtml).toContain('#localbusiness-naga');
    expect(homeHtml).toContain('#localbusiness-sipocot');
    expect(contactHtml).toContain('#localbusiness-naga');
    expect(contactHtml).toContain('#localbusiness-sipocot');

    // Active /careers is indexable, included in sitemap.xml, and exposes JobPosting schema
    expect(sitemapXml).toContain('/careers</loc>');
    const careersProdRes = await request.get('http://127.0.0.1:8125/careers');
    expect(careersProdRes.status()).toBe(200);
    const careersProdHtml = await careersProdRes.text();
    expect(careersProdHtml).toContain('Build Your Career in Renewable Energy');
    expect(careersProdHtml).toContain('PRC-Licensed Electrical Engineers');
    expect(careersProdHtml).toContain('TESDA NC II Installers');
    expect(careersProdHtml).toContain('Master Electricians');
    expect(careersProdHtml).toContain('Sales Representatives');
    expect(careersProdHtml).toContain('alontok@jasolarph.com');
    expect(careersProdHtml).toContain('"@type":"JobPosting"');

    // Staging host header must enforce strict noindex and omit Sitemap in robots.txt
    const stagingRes = await request.get('http://127.0.0.1:8125/', {
      headers: { Host: 'jasolarph.smartkeepsake.com' },
    });
    expect(stagingRes.status()).toBe(200);
    expect(stagingRes.headers()['x-robots-tag']).toBe('noindex, nofollow, noarchive');
    expect(await stagingRes.text()).toContain('<meta name="robots" content="noindex, nofollow, noarchive">');

    const stagingRobotsRes = await request.get('http://127.0.0.1:8125/robots.txt', {
      headers: { Host: 'jasolarph.smartkeepsake.com' },
    });
    expect(stagingRobotsRes.status()).toBe(200);
    expect(await stagingRobotsRes.text()).not.toContain('Sitemap:');
  });
});

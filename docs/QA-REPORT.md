# JASOLAR Quality Assurance Report

## 1. Testing Environment
- **Runtime:** PHP `8.2.12` CLI built-in server (`php -S 127.0.0.1:8123..8131 -t public public/router.php`) on Windows 11.
- **Automated Test Runner:** `@playwright/test@1.52.0`
- **Browser Engines Tested:**
  - Chromium `136.0.7103.25` (Playwright build `v1169`)
  - Firefox `137.0` (Playwright build `v1482`)
  - WebKit `18.4` (Playwright build `v2158`)
- **Performance & Accessibility Auditing:** Lighthouse CLI `13.7.0` with headless Google Chrome against local `php -S`.
- **Note on Scope:** All automated checks ran against the local PHP development server using mocked FormSubmit responses (`page.route`) for active-endpoint scenarios. Live Z.com cPanel Apache/SSL execution, live FormSubmit inbox delivery, and physical mobile device testing remain pending manual verification.

---

## 2. Playwright End-to-End Test Results (Final V3 Run After Last Edit)
- **Command:** `npx playwright test --config=tests/playwright.config.mjs`
- **Total Tests Executed:** `108` total (`106` passed, `0` failed, `2` intentionally skipped on Firefox/WebKit for Chromium-only screenshot capture).
- **Per-Browser Pass Summary:**
  - **Chromium:** All active tests passed (including screenshot capture on Home, Services, Packages, Projects, Request Quote).
  - **Firefox:** All active tests passed (`1` skipped screenshot test).
  - **WebKit:** All active tests passed (`1` skipped screenshot test).

### Verified Test Suites (`tests/e2e/`)
1. **`navigation.spec.mjs` (All 3 engines):**
   - HTTP `200` and unique titles on `/`, `/about`, `/services`, `/packages`, `/projects`, `/contact`, `/request-quote`, `/privacy-policy`.
   - Active navigation state (`aria-current="page"`) accuracy.
   - HTTP `301` trailing-slash normalization (`/services/` -> `/services`).
   - HTTP `404` on invalid routes.
   - Zero broken internal header/footer links.
   - All 8 standard package CTAs (`hybrid-3-7kw`..`grid-tie-10kw`) and 3 custom EPC CTAs (`commercial-epc`, `farm-epc`, `off-grid-epc`) preselect the exact allowlisted package on `/request-quote` with visible banner confirmation, plus browser back/forward history.
   - Mobile menu drawer open, Escape dismissal, and scroll lock.
2. **`responsive.spec.mjs` (All 3 engines):**
   - Zero horizontal overflow (`scrollWidth <= innerWidth`) verified across **all 15 required widths** (`320px` through `3840px`) on Home, Solar Packages, and Request a Quote.
   - Mobile quick action bar visible at `390px` (`<768px`) and hidden at `1024px` (`>=768px`).
   - Representative Chromium screenshots generated and visually inspected at `390x844`, `768x1024`, and `1440x900`.
3. **`animations.spec.mjs` (All 3 engines):**
   - `window.gsap` and `window.ScrollTrigger` initialized with zero `console.error` or `pageerror` events.
   - Verified rendered counts for hero lead, 4 value cells, 3 EPC pillars, 4 process steps, and 4 Why Solar benefit rows (plus 3 EPC pillars on `/about`), all settling at `opacity: 1`.
   - `prefers-reduced-motion: reduce` keeps elements immediately visible (`opacity: 1`).
   - JavaScript-disabled context (`javaScriptEnabled: false`) keeps all primary content visible and readable.
4. **`forms.spec.mjs` (All 3 engines):**
   - Validation rejects blank required fields, invalid emails, invalid phone strings, and unchecked privacy consent.
   - Accepts legitimate Philippine formats (`0927 888 8881`, `+63 918-777-7776`, `(054) 884 9421`).
   - Preview mode protection triggers zero `formsubmit.co` network requests and preserves inputs.
   - Mocked FormSubmit active endpoint (`127.0.0.1:8124` + `page.route`):
     - Loading/disabled state, `_template: "table"`, `_subject`, reply-to `email`, absence of `_captcha: "false"`, confirmation banner, and input reset on `{ success: "true" }`.
     - Double-click submit fires strictly `1` request.
     - Provider rejection (`success: "false"`), HTTP `500`, invalid HTML response, and network failure retain all user inputs.
     - Request timeout retains inputs and does **not** auto-retry (`attempts === 1`).
     - Unconfigured endpoint displays safe fallback notice with zero network calls.
5. **`seo-security.spec.mjs` (All 3 engines):**
   - Unique `<title>`, unique `<meta name="description">`, single `<h1>`, canonical URL, valid JSON-LD (no fabricated `LocalBusiness` address/ratings), and Preview `noindex` across all 7 routes.
   - `/sitemap.xml` lists all 7 routes cleanly; `/robots.txt` allows crawling so `noindex` is readable.
   - HTTP security headers (`Content-Security-Policy` without `unsafe-inline`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `X-Robots-Tag: noindex, nofollow, noarchive`).
   - Direct requests to `/app/config/site.php`, `/app/content/company.php`, `/.htaccess`, and `/router.php` return `403`.
   - Reflected XSS payload in `?service=` safely ignored/escaped.
   - Production mode server (`127.0.0.1:8125`) hides preview badges, hides illustrative preview projects, renders honest empty portfolio state, and uses configured production canonical domain (`https://jasolarph.com/`).
6. **`gallery-a11y.spec.mjs` (All 3 engines):**
   - Projects lightbox opens, navigates with `ArrowRight`, closes with `Escape`, and restores focus to triggering button.
   - FAQ accordion expands/collapses with `aria-expanded` synchronization.
   - Semantic landmarks (`header#site-header`, `main#main-content`, `footer.site-footer`, `a.skip-link`) present and every image across all 7 routes loads cleanly (`naturalWidth > 0`) with non-empty `alt`.

---

## 3. Defects Discovered & Resolved During QA
1. **Windows `dirname()` Backslash in `app/config/environment.php`:** `dirname('/index.php')` on Windows returned `\`, producing `\/assets/...` URLs. Normalized with `str_replace('\\', '/', dirname($scriptName))`.
2. **PHP Variable Shadowing Between `header.php` and Views:** `header.php` and `footer.php` reused `$company`, overwrote `$company = load_content('company')` in `home.php` and `about.php`, and hid 4 homepage sections + About EPC pillars. Isolated layout variables as `$_hdr*` / `$_ftr*` and renamed content variables to `$companyContent`.
3. **Empty Lightbox `<img>` Placeholder (`app/views/projects.php`):** Initial `<img id="lightbox-image" src="" alt="">` failed image audit. Moved `<img>` creation into `gallery.js` upon opening `#project-lightbox`.
4. **`<picture>` Height Inside Aspect-Ratio Frames (`pages.css`):** Added explicit `width: 100%; height: 100%;` on nested `<picture>` wrappers to eliminate a subtle bottom gap on `commercial-solar`.
5. **Closed Drawer Focus Accessibility (`base.css`):** Author `display: flex` on `.mobile-drawer` overrode the HTML `[hidden]` attribute, triggering Lighthouse's `aria-hidden-focus` check. Added `[hidden] { display: none !important; }`, raising Accessibility from `96` to `100`.
6. **Anchor-Jump GSAP Reveals (`animations.js`) & Services LCP (`services.php`):** Added `end: 'max'` on ScrollTriggers so deep-anchor jumps reveal above/in-viewport sections reliably, and set `priority => true` on the first Services page image.
7. **WebKit `320px` Select Shadow Overflow (`components.css`, `pages.css`):** Prevented long package option text in `#quote-package` from expanding WebKit `documentElement.scrollWidth` at `320px` by adding `min-width: 0`, `text-overflow: ellipsis`, and `overflow-x: clip` on `.form-panel`.

---

## 4. Lighthouse Measurements (Lab Results, Local `php -S`)
*Note: Synthetic Lighthouse runs against single-threaded local `php -S` on Windows with simulated mobile throttling represent laboratory indicators, not production CDN/Apache field data.*

| Audited Page & Mode | Preset | Perf | A11y | Best Practices | SEO | LCP | CLS | TBT |
|---|---|---:|---:|---:|---:|---|---|---|
| `/` (Preview Mode) | Mobile | 71* | 100 | 100 | 69** | 3.7 s | 0 | 460 ms* |
| `/` (Preview Mode) | Desktop | 100 | 100 | 100 | 69** | 0.8 s | 0.01 | 0 ms |
| `/services` (Preview Mode) | Mobile | 87 | 100 | 100 | 69** | 4.1 s | 0 | 0 ms |
| `/request-quote` (Preview Mode) | Mobile | 99 | 100 | 100 | 69** | 1.5 s | 0.045 | 0 ms |
| `/` (Production + `indexing_enabled=true`) | Mobile | 93 | 100 | 100 | 100 | 3.1 s | 0 | 10 ms |
| `/` (Production + `indexing_enabled=true`) | Desktop | 100 | 100 | 100 | 100 | 0.8 s | 0.008 | 0 ms |

*\*Note on `/` Preview Mobile TBT (`460 ms`): single-threaded `php -S` queued concurrent asset requests during that run; the identical `/` Production Mobile run measured `93` Performance and `10 ms` TBT. Multi-worker Apache with `mod_deflate` and `mod_expires` is expected to serve concurrent requests faster.*
*\*\*Preview Mode SEO score (`69`) is intentionally caused by the required `noindex` preview directive (`is-crawlable` audit). When `indexing_enabled=true` in Production Mode, SEO measured `100`.*

---

## 5. Remaining Manual Tests & Known Limitations
- **Physical Device & Native Browser Checks:** Test on real iOS Safari, Android Chrome, and desktop Microsoft Edge.
- **Live Z.com cPanel Verification:** Confirm Apache `mod_rewrite`, PHP `8.2+`, `app/` access denial (`403`/`404`), and trusted HTTPS SSL after authorized deployment.
- **Live FormSubmit Delivery:** Complete recipient email activation on `alontok@jasolarph.com` and verify actual inbox delivery, table formatting, and `Reply-To` behavior.
- **Re-audit Lighthouse on Production HTTPS Host:** Record live Z.com TTFB and mobile LCP after deployment.

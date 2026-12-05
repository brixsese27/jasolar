# JASOLAR Local SEO & Analytics Guide

## 1. Technical SEO Architecture
- **Clean URLs:** `/`, `/about`, `/services`, `/packages`, `/projects`, `/contact`, `/request-quote`, `/privacy-policy`.
- **Canonical & Trailing-Slash Discipline:** Trailing slashes redirect `301` to non-trailing equivalents; `/index.php` redirects `301` to `/`. Every indexable page emits a single `<link rel="canonical">`.
- **Dynamic `sitemap.xml` and `robots.txt`:** Served via `public/index.php` so canonical URLs automatically match the configured production domain.
- **Preview Indexing Protection:** While `environment === 'preview'` or `seo.indexing_enabled === false`, every response sends both `<meta name="robots" content="noindex, nofollow, noarchive">` and HTTP `X-Robots-Tag: noindex, nofollow, noarchive`. `robots.txt` intentionally allows crawling so search bots can read the `noindex` directive.
- **Structured Data (JSON-LD):**
  - `Organization` (with verified phone numbers, email, and Bicol Region `areaServed` — no fabricated address, coordinates, or reviews).
  - `WebSite`
  - `BreadcrumbList` on inner routes
  - `Service` on `/services`
  - *Note:* Upgrade `Organization` to `LocalBusiness` only after a verified customer-facing street address and operating hours are confirmed.

## 2. Local Keyword Strategy (Naga City & Camarines Sur)
Core natural keyword themes integrated across page headings, descriptions, and semantic content without keyword stuffing:
- Solar installation Naga City / solar panel installer Naga City
- Solar energy solutions Naga City
- Hybrid solar packages Naga City / grid-tie solar installation Naga City
- Commercial solar EPC Naga City
- Solar installation Camarines Sur
- Farm and off-grid solar solutions

*Rule:* Use `26 Malubago, Sipocot, Camarines Sur 4408` accurately as a confirmed business location without automatically claiming region-wide service availability beyond `Naga City and nearby areas` until confirmed.

## 3. Google Search Console Setup (Manual Post-Launch Steps)
1. Sign in to [Google Search Console](https://search.google.com/search-console) using the client's authorized Google account.
2. Add a **Domain property** for the confirmed production domain (e.g., `jasolarph.com`).
3. Copy the DNS `TXT` verification record and add it via the client's authorized DNS manager (do not modify unrelated MX/SPF/DKIM/DMARC records).
4. Click **Verify** in Search Console.
5. After confirming `seo.indexing_enabled = true` in production, submit `https://<confirmed-domain>/sitemap.xml` under **Sitemaps**.
6. Inspect key URLs (`/`, `/packages`, `/services`, `/request-quote`, `/contact`) via **URL Inspection** and review **Core Web Vitals** and **Coverage** reports after crawling begins.

## 4. Google Business Profile Optimization Checklist
Complete only with the business owner's authorization:
- [ ] Exact official business name (`JASOLAR` — do not stuff city or service keywords into the name).
- [ ] Primary category (e.g., *Solar Energy Company* / *Solar Energy Equipment Supplier*).
- [ ] Verified phone numbers (`0918 777 7776`, `0927 888 8881`, `(054) 884 9421`) and official website URL.
- [ ] Confirmed business addresses:
  - `17 Dayangdang, Naga City 4400`
  - `26 Malubago, Sipocot, Camarines Sur 4408`
  *(Only create separate Google Business Profile listings if each address independently meets Google's eligibility requirements—such as permanent signage and in-person staffing during stated hours. Do not invent headquarters vs. branch labels or geographic coordinates.)*
- [ ] Confirmed business operating hours.
- [ ] Accurate business description and service list (Hybrid Solar Packages, Grid-Tie Solar Packages, Commercial/Farm/Off-Grid EPC).
- [ ] Authentic company/team/installation photos (never upload AI-generated illustrative images as real site photos).
- [ ] Request genuine reviews from verified customers over time. Local search rankings depend on relevance, distance, and prominence.

## 5. Optional Google Analytics 4 (GA4) Configuration
GA4 is disabled by default (`analytics.enabled => false`). To enable after client approval and Privacy Policy sign-off:
1. Set `'analytics' => ['enabled' => true, 'measurement_id' => 'G-XXXXXXXXXX', 'require_consent' => false]` (or keep `'require_consent' => true` paired with an approved consent banner).
2. `public/assets/js/analytics.js` emits strictly **zero-PII** events:
   - `generate_lead` (only after confirmed FormSubmit acceptance on `/request-quote`)
   - `contact_inquiry_submit` (only after confirmed FormSubmit acceptance on `/contact`)
   - `phone_link_click`, `email_link_click`, `quote_cta_click`, `social_link_click`
3. Customer names, emails, phone numbers, locations, and messages are **never** sent to analytics.

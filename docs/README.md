# JASOLAR Website Documentation

## 1. Project Overview
JASOLAR is a multi-page corporate solar energy and Engineering, Procurement, and Construction (EPC) website designed for residential and commercial property owners across the Bicol Region, Philippines. It is built on a lightweight, database-free PHP 8.2+ architecture compatible with Z.com cPanel shared hosting.

## 2. Technology Stack & Pinned Dependencies
- **Server-Side:** PHP 8.2+ (no framework, no database required in Phase 1), Apache `.htaccess` rewrite & security rules.
- **Frontend:** Semantic HTML5, modular CSS3 (custom design tokens, Grid/Flexbox, fluid typography), modular Vanilla JS (`defer`, strict CSP compatible).
- **Bundled Frontend Vendor Assets (pinned in `package.json`):**
  - `gsap@3.13.0` (GSAP + ScrollTrigger, locally hosted in `public/assets/vendor/gsap/`)
  - `@fontsource/manrope@5.2.6` (locally hosted WOFF2 headings)
  - `@fontsource/inter@5.2.6` (locally hosted WOFF2 body & UI)
- **Form Delivery:** FormSubmit.co AJAX integration (`https://formsubmit.co/ajax/...`) with accessible validation, honeypot (`_honey`), and non-retrying timeout protection.
- **Dev & QA Tooling (`devDependencies` only — never deployed to production):**
  - `@playwright/test@1.52.0`
  - Python `Pillow` (`scripts/optimize-assets.py` for WebP & favicon generation)
  - Lighthouse CLI

## 3. Project Structure
```text
jasolar/
├── app/
│   ├── .htaccess                  # Denies direct HTTP access
│   ├── config/
│   │   ├── environment.php        # Preview/Production detection & base_path resolution
│   │   ├── environment.local.php.example
│   │   ├── media-manifest.php     # Auto-generated WebP variants & natural dimensions
│   │   └── site.php               # Centralized company, contact, FormSubmit, SEO, security config
│   ├── content/
│   │   ├── company.php            # Hero, EPC overview, provisional workflow, Why Solar
│   │   ├── faq.php                # Frequently Asked Questions
│   │   ├── projects.php           # Verified projects + Preview-only illustrative layouts
│   │   ├── services.php           # Solar services & quote form dropdown options
│   │   └── testimonials.php       # Verified customer testimonials (empty until confirmed)
│   ├── includes/
│   │   ├── bootstrap.php          # Config loader & HTTP security/CSP headers
│   │   ├── contact-form.php       # Reusable direct inquiry form
│   │   ├── footer.php             # Pre-footer CTA, corporate footer & legal strip
│   │   ├── functions.php          # Escaping, URL builders, WebP <picture> renderer
│   │   ├── header.php             # Head metadata, utility bar, sticky white navbar, mobile drawer
│   │   ├── icons.php              # Self-contained Lucide-style SVG icon library
│   │   ├── mobile-action-bar.php  # Mobile-only fixed bottom Call / Quote bar
│   │   ├── navigation.php         # Shared navigation route definitions
│   │   ├── quotation-form.php     # Reusable solar quotation request form
│   │   └── seo.php                # Page metadata, Open Graph & JSON-LD structured data
│   └── views/
│       ├── 404.php
│       ├── about.php
│       ├── contact.php
│       ├── home.php
│       ├── privacy-policy.php
│       ├── projects.php
│       ├── request-quote.php
│       └── services.php
├── public/                        # Web document root
│   ├── .htaccess                  # Apache rewrites, caching, compression & security headers
│   ├── index.php                  # Front controller + dynamic /sitemap.xml & /robots.txt
│   ├── router.php                 # Local PHP built-in server router (excluded from release)
│   ├── robots.txt                 # Static fallback
│   ├── site.webmanifest
│   ├── favicon.ico
│   └── assets/
│       ├── css/                   # tokens, base, layouts, components, pages, responsive
│       ├── fonts/                 # Local Manrope & Inter WOFF2 files
│       ├── images/                # Brand logos, favicons, OG image & responsive WebP photos
│       ├── js/                    # main, navigation, animations, forms, gallery, analytics
│       └── vendor/gsap/           # Locally hosted GSAP + ScrollTrigger
├── scripts/
│   ├── build-release.mjs          # Generates clean dist/jasolar-release/ deployment bundle
│   ├── optimize-assets.py         # Converts reference-assets/ PNGs to WebP + favicons + manifest
│   └── sync-vendor.mjs            # Copies pinned GSAP & Fontsource WOFF2 assets into public/
├── tests/
│   ├── playwright.config.mjs
│   └── e2e/                       # Navigation, responsive, animations, forms, SEO/security, a11y
└── docs/
    ├── README.md
    ├── DEPLOYMENT.md
    ├── CONTENT-GUIDE.md
    ├── SEO-GUIDE.md
    ├── QA-REPORT.md
    └── LAUNCH-CHECKLIST.md
```

## 4. Local Development Instructions

### Option A: PHP Built-in Server (Recommended for Development & QA)
```powershell
php -S 127.0.0.1:8123 -t public public/router.php
```
Open `http://127.0.0.1:8123/`.

### Option B: XAMPP Apache Subdirectory
1. Place or symlink the project under `C:\xampp\htdocs\jasolar`.
2. Ensure Apache `mod_rewrite` is enabled in `httpd.conf`.
3. Access `http://localhost/jasolar/public/`. `app/config/environment.php` auto-detects `/jasolar/public` from `SCRIPT_NAME`.

## 5. Available Scripts
- `npm run vendor:sync`: Syncs pinned GSAP and local WOFF2 fonts from `node_modules/`.
- `npm run assets:optimize`: Re-optimizes `reference-assets/` images into WebP and regenerates `app/config/media-manifest.php`.
- `npm run test:e2e`: Runs the Playwright E2E suite across Chromium, Firefox, and WebKit.
- `npm run build:release`: Creates a clean production release folder at `dist/jasolar-release/`.

## 6. Future Phase 2 Compatibility (Admin Dashboard & Database)
Phase 1 intentionally excludes any admin UI, authentication, or MySQL database. However, the architecture isolates data and transport cleanly for Phase 2:
- `app/content/*.php` files return plain structured PHP arrays that can later be backed by database queries or a repository layer without changing `app/views/*.php`.
- `public/assets/js/forms.js` isolates submission inside `submitViaFormSubmit()`, allowing a Phase 2 PHP/JSON API endpoint to save leads to MySQL alongside or instead of FormSubmit without redesigning form markup or validation.

## 7. Known Limitations (Phase 1)
- No database lead storage: business email inbox receives FormSubmit messages (FormSubmit is not a permanent CRM).
- Several factual company details remain unconfirmed and are automatically hidden in Production Mode (see [LAUNCH-CHECKLIST.md](LAUNCH-CHECKLIST.md)).
- Live FormSubmit activation and actual inbox delivery require recipient confirmation on `alontok@jasolarph.com`.

# JASOLAR Content & Asset Update Guide

All company details, contact channels, services, projects, FAQs, and SEO settings are centralized in PHP configuration and content files. Updating business data does **not** require editing page HTML templates.

## 1. Logo & Favicon Replacement
1. Replace `reference-assets/Radiant JA Solar Logo.png` with the updated high-resolution transparent PNG (or update `scripts/optimize-assets.py` if the filename changes).
2. Run:
   ```powershell
   npm run assets:optimize
   ```
3. This automatically regenerates:
   - `public/assets/images/brand/jasolar-logo-mark.webp` (navbar)
   - `public/assets/images/brand/jasolar-logo-full.webp` (footer with tagline)
   - `public/favicon.ico`, PNG favicons, Apple Touch icon, and `og-jasolar.jpg`.

## 2. Contact Information, Business Address, Hours & Social Links
Edit `app/config/site.php` (or override in `app/config/environment.local.php`):

```php
'contact' => [
    'email' => 'alontok@jasolarph.com',
    'globe_display' => '0927 888 8881',
    'globe_href' => 'tel:+639278888881',
    'smart_display' => '0918 777 7776',
    'smart_href' => 'tel:+639187777776',
    'landline_display' => '(054) 884 9421',
    'landline_href' => 'tel:+63548849421',
    'address' => '123 Rizal St., Legazpi City, Albay', // null hides section
    'operating_hours' => 'Monday–Saturday, 8:00 AM – 5:00 PM', // null hides section
    'map_embed_url' => null, // Set to verified https:// embed URL to show click-to-load map
],
'social' => [
    'facebook' => 'https://www.facebook.com/yourpage', // null hides icon/link
    'messenger' => null,
],
```

## 3. Company Profile, Mission, Vision, History & Certifications
Edit `app/content/company.php`:
- Populate `'mission'`, `'vision'`, or `'history'` with strings to automatically reveal those sections on `/about`. Leave `null` to keep them hidden.
- Populate `'certifications' => ['DOE Registered...', ...]` to reveal verified credentials on `/about`.
- Update `'approach'` steps once the client approves the official installation process, and remove `'provisional_note'`.

## 4. Services, Turnkey Solar Packages & Quotation Form Options
- Edit `app/content/packages.php` to manage Hybrid packages (`$hybridPackages`), Grid-Tie packages (`$gridTiePackages`), Custom Commercial/Farm/Off-Grid EPC tiers (`$customEpc`), Inclusions (`$inclusions`), Package FAQs (`$packageFaq`), and the allowlisted quotation package options (`$quotePackageOptions`).
- Edit `app/content/services.php` to manage service descriptions on `/services` and property types on `/request-quote`.
- Adding or modifying an allowlisted key in `$quotePackageOptions` automatically updates the **Interested Solar Package** dropdown and `/request-quote?package=<slug>` validation allowlist.

## 5. Project Photographs & Portfolio Entries
1. Place verified project photos into `public/assets/images/photos/` (optimized WebP) and register them in `app/config/media-manifest.php` (or add to `scripts/optimize-assets.py` and run `npm run assets:optimize`).
2. Add verified entries under `'verified'` in `app/content/projects.php`:
```php
'verified' => [
    [
        'id' => 'legazpi-commercial-01',
        'title' => 'Verified Project Title',
        'category' => 'Commercial', // Residential | Commercial
        'project_type' => 'Grid-Tied Rooftop PV',
        'location' => 'Legazpi City, Albay',
        'capacity' => '50 kWp',
        'completion_date' => 'October 2026',
        'description' => 'Verified installation summary.',
        'image_key' => 'commercial-solar',
        'image_alt' => 'Descriptive alt text of the completed installation',
        'layout' => 'wide', // wide | panoramic
    ],
],
```
When `'verified'` has entries, they automatically replace preview samples. When `'verified'` is empty in Production Mode, the Projects page displays an honest consultation state.

## 6. Customer Testimonials
Add verified entries under `'verified'` in `app/content/testimonials.php` and set `'features' => ['show_testimonials' => true]` in `app/config/site.php`.

## 7. FormSubmit Endpoint & Inquiry Receiving Email
Update `'formsubmit'` in `app/config/site.php` or `app/config/environment.local.php`:
- `'inquiry_email'`: destination business email.
- `'endpoint_token'`: random FormSubmit alias string received after email activation.
- `'activated'`: `true` once verified.

## 8. SEO Metadata
Edit per-route titles, descriptions, and breadcrumb labels in `seo_route_defaults()` inside `app/includes/seo.php`.

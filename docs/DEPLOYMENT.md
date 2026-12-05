# Z.com cPanel Deployment Guide

> [!CAUTION]
> **Do not deploy to the live domain without explicit client authorization.** Always create and verify a complete backup of the existing website first, and warn the website owner **never to republish the old Sitejet Builder site** over the deployed custom website, as Sitejet will overwrite custom files.

## 1. Pre-Deployment Verification
Before uploading any files, confirm in Z.com cPanel:
1. Exact production domain (confirm whether `jasolarph.com` is final).
2. PHP version assigned to the domain (`PHP 8.2` or newer recommended; check **Select PHP Version** / **MultiPHP Manager**).
3. Apache `mod_rewrite` enabled (standard on Z.com cPanel Apache).
4. Exact document root directory for the domain (check **Domains** in cPanel — do not assume `public_html` if the domain points to a subdirectory).
5. Existing files in the document root and active SSL certificate status (**SSL/TLS Status**).

## 2. Mandatory Backup Procedure
1. Open **cPanel -> File Manager** (or connect via authorized SFTP).
2. Compress the current domain document root (and any existing Sitejet files) into a dated `.zip` archive stored **outside** the public web root (e.g., `/home/<cpanel_user>/backups/pre-launch-backup-YYYYMMDD.zip`).
3. Download a local copy of the backup archive and verify it opens cleanly.
4. Record current `.htaccess` rules and SSL settings so rollback is immediate if needed.

## 3. SSL Certificate Verification (Before Forcing HTTPS)
Prior cPanel screenshots showed a self-signed certificate. **Before enabling HTTPS redirects:**
1. In cPanel, open **SSL/TLS Status** (AutoSSL / Let's Encrypt) and issue/verify a trusted SSL certificate covering both `jasolarph.com` and `www.jasolarph.com`.
2. Confirm `https://jasolarph.com` loads with a valid padlock and zero browser certificate warnings.
3. Only after SSL is verified:
   - Uncomment the HTTPS redirect lines inside `public/.htaccess`.
   - Set `'security' => ['hsts_enabled' => true]` in production config.

## 4. Email & DNS Preservation
- **Do not alter** MX, SPF, DKIM, DMARC, Email Routing, or nameserver records unless explicitly authorized.
- `alontok@jasolarph.com` relies on existing cPanel/domain mail routing.

## 5. Building & Uploading the Production Release
1. Run locally:
   ```powershell
   npm run build:release
   ```
   This creates `dist/jasolar-release/` containing only `app/`, `public/`, and root `.htaccess` (excluding `node_modules`, `tests`, `scripts`, `reference-assets`, and `router.php`).

2. **Recommended Placement (Private `app/` Outside Document Root):**
   - Upload the contents of `dist/jasolar-release/public/` directly into the domain's document root (e.g., `public_html/`).
   - Upload `dist/jasolar-release/app/` one level **above** the document root (e.g., `/home/<cpanel_user>/app/`).
   - Verify `public/index.php` resolves `dirname(__DIR__) . '/app'` automatically.
   - *Fallback if cPanel restricts access above document root:* Place `app/` inside the document root alongside `public/index.php` contents, ensure `app/.htaccess` (`Require all denied`) is intact, and verify direct HTTP requests to `/app/config/site.php` return `403 Forbidden`.

3. **Create Production Override (`app/config/environment.local.php`):**
   Copy `app/config/environment.local.php.example` to `app/config/environment.local.php` on the server and set:
   - `'environment' => 'production'`
   - Confirmed `'urls' => ['production' => 'https://jasolarph.com', 'production_confirmed' => true]`
   - `'formsubmit'` settings (see Step 6)
   - `'seo' => ['indexing_enabled' => true]` **only after final content approval**
   - `'features' => ['content_approved' => true]` after client sign-off

## 6. FormSubmit Live Activation Procedure
1. Confirm the final inquiry receiving email (default: `alontok@jasolarph.com`).
2. Temporarily set `'activated' => true`, `'endpoint_token' => null` in `environment.local.php` during initial activation.
3. Submit one authorized test inquiry through `/contact` or `/request-quote` on the live HTTPS domain.
4. Open the activation email sent by FormSubmit to `alontok@jasolarph.com` and click the activation confirmation link.
5. Copy the random alphanumeric **alias token** provided by FormSubmit after activation and set `'endpoint_token' => '<token>'` in `environment.local.php` so the raw email address is no longer exposed in the HTML `data-form-endpoint` attribute.
6. Submit a second authorized test inquiry and confirm actual receipt in the `alontok@jasolarph.com` inbox, verifying the subject line, table formatting, all customer fields, and `Reply-To` behavior.
7. Never disable FormSubmit spam/captcha protection to bypass verification.

## 7. Post-Deployment Smoke Test
- Verify `/` through `/privacy-policy` return `HTTP 200` and `/nonexistent-test` returns `HTTP 404`.
- Confirm `/app/config/site.php` returns `403` or `404` (never `200` or PHP source).
- Verify security headers (`Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) via browser DevTools Network tab.
- Confirm `/sitemap.xml` lists production `https://` canonical URLs and `/robots.txt` points to the sitemap.
- Test mobile menu, FAQ accordion, and both forms.

## 8. Rollback Procedure
If any issue occurs after deployment:
1. Delete or move the newly uploaded files out of the document root.
2. Restore the pre-deployment `.zip` backup created in Section 2 into the document root via **cPanel File Manager -> Extract**.
3. Verify the previous site loads cleanly over HTTPS/HTTP.

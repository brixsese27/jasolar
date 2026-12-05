# JASOLAR Production Launch Checklist

> [!IMPORTANT]
> **Do not mark this build ready for public launch until every applicable blocker below is verified and signed off.**

## 1. Pending Client Information & Approvals
- [ ] Confirm exact production domain (`jasolarph.com` vs alternative).
- [ ] Approve final publication of client-supplied About Us claims (certified engineers, bill savings, 24/7 monitoring, upfront ROI projections, warranties) and confirm whether mission, vision, or formal certifications should be added.
- [ ] Confirm nominal package names vs. calculated DC panel capacities on `/packages` (`3.7 kW` vs `6×620W = 3.72 kW`, `6 kW` vs `10×620W = 6.20 kW`, `8 kW` vs `14×620W = 8.68 kW`, `10 kW` vs `16×620W = 9.92 kW`, `10 kW+` vs `16–20×620W = 9.92–12.40 kW`).
- [ ] Confirm whether either `17 Dayangdang, Naga City 4400` or `26 Malubago, Sipocot, Camarines Sur 4408` carries an official headquarters/branch label and confirm operating hours if applicable.
- [ ] Approve illustrative photographs on informational pages, or supply authentic company/team photos.
- [ ] Supply verified project photos and technical specs for `app/content/projects.php`, **or** confirm keeping the portfolio in its honest empty consultation state in production.
- [ ] Confirm whether wider Bicol Region coverage beyond `Naga City and nearby areas` should be advertised.
- [ ] Confirm official Facebook / social media page URLs (or keep social links hidden).
- [ ] Confirm final Privacy Policy wording (especially retention practices and legal contact details).

## 2. FormSubmit & Lead Delivery Verification
- [ ] Confirm final receiving inbox email (`alontok@jasolarph.com` or updated address).
- [ ] Deploy release and perform an authorized live test submission to trigger FormSubmit activation.
- [ ] Confirm activation link in the recipient inbox.
- [ ] Configure the FormSubmit random alias `endpoint_token` in `app/config/environment.local.php`.
- [ ] Perform a second authorized live test submission and confirm email arrives in the inbox with correct subject, table fields, and `Reply-To` address.
- [ ] Verify anti-spam/captcha behavior does not block legitimate customer inquiries.

## 3. Hosting, SSL & Security Readiness (Z.com cPanel)
- [ ] Create and download a verified backup of the existing website before uploading files.
- [ ] Confirm document root path and PHP 8.2+ compatibility in Z.com cPanel.
- [ ] Replace self-signed SSL with a valid trusted SSL certificate covering root and `www`.
- [ ] Verify HTTPS loads cleanly, then uncomment HTTPS redirect in `public/.htaccess` and enable HSTS (`hsts_enabled => true`).
- [ ] Confirm MX, SPF, DKIM, and DMARC email records remain intact and untouched.
- [ ] Verify private `app/` directory cannot be accessed over HTTP (`403`/`404`).
- [ ] Confirm `environment => 'production'` in `app/config/environment.local.php`.
- [ ] Warn client not to republish Sitejet Builder over the custom deployment.

## 4. SEO & Post-Launch Search Setup
- [ ] Confirm `'seo' => ['indexing_enabled' => true]` only after all above content approvals pass.
- [ ] Verify `https://<domain>/robots.txt` and `https://<domain>/sitemap.xml` return HTTP 200 with canonical HTTPS URLs.
- [ ] Verify `noindex` meta tag and `X-Robots-Tag` header are removed on indexable production pages.
- [ ] Complete Google Search Console DNS TXT verification and submit `sitemap.xml` (manual client account step).
- [ ] Complete Google Business Profile verification & setup (manual client account step).
- [ ] Configure GA4 `measurement_id` if desired and approved.

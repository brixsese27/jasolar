<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$contact = $siteCfg['contact'] ?? [];
$mailCfg = function_exists('jasolar_mail_config') ? jasolar_mail_config() : ($siteCfg['mail'] ?? []);
$smtpReady = function_exists('jasolar_is_mailer_configured') && jasolar_is_mailer_configured($mailCfg);
$hasSavedPassword = trim((string) ($mailCfg['smtp_password'] ?? '')) !== '';
$social = $siteCfg['social'] ?? [];
$promo = $siteCfg['promo_banner'] ?? [];
$addresses = $contact['addresses'] ?? [];
while (count($addresses) < 3) {
    $addresses[] = ['street' => '', 'locality' => '', 'postal' => '', 'full' => ''];
}
?>
<form method="POST" action="<?= e(url('/admin/settings')) ?>" class="admin-form">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>PHPMailer SMTP Email Delivery (Contact, Quote &amp; Careers)</h2>
            <span class="admin-pill <?= $smtpReady ? 'admin-pill--on' : 'admin-pill--off' ?>">
                <?= $smtpReady ? 'SMTP Configured' : 'Needs App Password' ?>
            </span>
        </div>
        <div class="admin-callout">
            <?= icon('info') ?>
            <div>
                <strong>Direct SMTP Delivery via PHPMailer:</strong> Inquiries from Contact Us, Request a Quote, and Careers are sent directly through your configured SMTP account without relying on third-party form forwarding. For Gmail (<code>smtp.gmail.com</code>, port <code>587</code>, <code>TLS</code>), use your 16-character Google App Password.
            </div>
        </div>
        <div class="admin-grid-2">
            <div class="admin-field">
                <label for="set-mail-email">Admin Recipient Email *</label>
                <input type="email" id="set-mail-email" name="mail_inquiry_email" value="<?= e((string) ($mailCfg['inquiry_email'] ?? 'alontok@jasolarph.com')) ?>" required>
            </div>
            <div class="admin-field">
                <label for="set-mail-cc">Optional CC Emails (comma-separated)</label>
                <input type="text" id="set-mail-cc" name="mail_cc_emails" value="<?= e((string) ($mailCfg['cc_emails'] ?? '')) ?>" placeholder="e.g. sales@jasolarph.com, ops@jasolarph.com">
            </div>
            <div class="admin-field">
                <label for="set-smtp-host">SMTP Host *</label>
                <input type="text" id="set-smtp-host" name="smtp_host" value="<?= e((string) ($mailCfg['smtp_host'] ?? 'smtp.gmail.com')) ?>" placeholder="smtp.gmail.com" required>
            </div>
            <div class="admin-field">
                <label for="set-smtp-port">SMTP Port *</label>
                <input type="number" id="set-smtp-port" name="smtp_port" min="1" max="65535" value="<?= e((string) ($mailCfg['smtp_port'] ?? 587)) ?>" required>
            </div>
            <div class="admin-field">
                <label for="set-smtp-encryption">Encryption *</label>
                <select id="set-smtp-encryption" name="smtp_encryption">
                    <option value="tls"<?= (($mailCfg['smtp_encryption'] ?? 'tls') === 'tls') ? ' selected' : '' ?>>STARTTLS (Port 587)</option>
                    <option value="ssl"<?= (($mailCfg['smtp_encryption'] ?? 'tls') === 'ssl') ? ' selected' : '' ?>>SSL / SMTPS (Port 465)</option>
                </select>
            </div>
            <div class="admin-field">
                <label for="set-smtp-username">SMTP Sender Email (Gmail / Account) *</label>
                <input type="email" id="set-smtp-username" name="smtp_username" value="<?= e((string) ($mailCfg['smtp_username'] ?? 'adminsmartkeepsake@gmail.com')) ?>" required>
            </div>
            <div class="admin-field">
                <label for="set-smtp-password">SMTP App Password <?= $hasSavedPassword ? '(Saved — leave blank to keep)' : '*' ?></label>
                <input type="password" id="set-smtp-password" name="smtp_password" value="" autocomplete="new-password" placeholder="<?= $hasSavedPassword ? '•••••••••••••••• (configured)' : 'Paste 16-character Google App Password' ?>">
            </div>
            <div class="admin-field">
                <label for="set-smtp-from-name">Sender Display Name</label>
                <input type="text" id="set-smtp-from-name" name="smtp_from_name" value="<?= e((string) ($mailCfg['from_name'] ?? 'JASOLAR Website Inquiries')) ?>" placeholder="JASOLAR Website Inquiries">
            </div>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Public Contact Details &amp; Office Addresses</h2>
        </div>
        <div class="admin-grid-2">
            <div class="admin-field">
                <label for="set-email">Public Display Email *</label>
                <input type="email" id="set-email" name="contact_email" value="<?= e((string) ($contact['email'] ?? 'alontok@jasolarph.com')) ?>" required>
            </div>
            <div class="admin-field">
                <label for="set-hours">Operating Hours (Optional)</label>
                <input type="text" id="set-hours" name="operating_hours" value="<?= e((string) ($contact['operating_hours'] ?? '')) ?>" placeholder="e.g. Mon–Sat, 8:00 AM – 5:00 PM">
            </div>
            <div class="admin-field">
                <label for="set-globe">Globe Mobile</label>
                <input type="text" id="set-globe" name="globe_display" value="<?= e((string) ($contact['globe_display'] ?? '0927 888 8881')) ?>">
            </div>
            <div class="admin-field">
                <label for="set-smart">Smart Mobile</label>
                <input type="text" id="set-smart" name="smart_display" value="<?= e((string) ($contact['smart_display'] ?? '0918 777 7776')) ?>">
            </div>
            <div class="admin-field">
                <label for="set-landline">Landline</label>
                <input type="text" id="set-landline" name="landline_display" value="<?= e((string) ($contact['landline_display'] ?? '(054) 884 9421')) ?>">
            </div>
            <div class="admin-field">
                <label for="set-map">Google Maps Embed URL (Optional, https://)</label>
                <input type="url" id="set-map" name="map_embed_url" value="<?= e((string) ($contact['map_embed_url'] ?? '')) ?>" placeholder="https://www.google.com/maps/embed?pb=...">
            </div>
            <div class="admin-field admin-field--full">
                <label for="set-gmaps-url">Google Maps / Business Profile URL (Optional, https://)</label>
                <input type="url" id="set-gmaps-url" name="google_maps_url" value="<?= e((string) ($contact['google_maps_url'] ?? '')) ?>" placeholder="https://maps.app.goo.gl/... or https://www.google.com/maps/place/...">
            </div>
        </div>

        <h3 class="admin-subhead">Office Locations (leave blank rows empty to omit)</h3>
<?php foreach ($addresses as $idx => $addr): ?>
        <div class="admin-grid-3">
            <div class="admin-field">
                <label>Branch <?= $idx + 1 ?> Street</label>
                <input type="text" name="addr_street[]" value="<?= e((string) ($addr['street'] ?? '')) ?>" placeholder="e.g. 17 Dayangdang">
            </div>
            <div class="admin-field">
                <label>City / Municipality</label>
                <input type="text" name="addr_locality[]" value="<?= e((string) ($addr['locality'] ?? '')) ?>" placeholder="e.g. Naga City">
            </div>
            <div class="admin-field">
                <label>Postal Code</label>
                <input type="text" name="addr_postal[]" value="<?= e((string) ($addr['postal'] ?? '')) ?>" placeholder="e.g. 4400">
            </div>
        </div>
<?php endforeach; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Official Social Links (Footer &amp; Google SEO <code>sameAs</code>)</h2>
        </div>
        <div class="admin-grid-2">
            <div class="admin-field">
                <label for="soc-fb">Facebook Page URL</label>
                <input type="url" id="soc-fb" name="social_facebook" value="<?= e((string) ($social['facebook'] ?? '')) ?>" placeholder="https://www.facebook.com/...">
            </div>
            <div class="admin-field">
                <label for="soc-msg">Messenger URL</label>
                <input type="url" id="soc-msg" name="social_messenger" value="<?= e((string) ($social['messenger'] ?? '')) ?>" placeholder="https://m.me/...">
            </div>
            <div class="admin-field">
                <label for="soc-ig">Instagram URL</label>
                <input type="url" id="soc-ig" name="social_instagram" value="<?= e((string) ($social['instagram'] ?? '')) ?>" placeholder="https://www.instagram.com/...">
            </div>
            <div class="admin-field">
                <label for="soc-li">LinkedIn URL</label>
                <input type="url" id="soc-li" name="social_linkedin" value="<?= e((string) ($social['linkedin'] ?? '')) ?>" placeholder="https://www.linkedin.com/company/...">
            </div>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Google Search Console Verification</h2>
        </div>
        <div class="admin-grid-2">
            <div class="admin-field admin-field--full">
                <label for="seo-gsc">Google Search Console Verification Meta Token (Optional)</label>
                <input type="text" id="seo-gsc" name="gsc_verification" value="<?= e((string) ($siteCfg['seo']['google_site_verification'] ?? '')) ?>" placeholder="Paste token or full &lt;meta name=&quot;google-site-verification&quot; content=&quot;...&quot;&gt; tag">
            </div>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Top Announcement / Promo Banner</h2>
        </div>
        <label class="admin-toggle">
            <input type="checkbox" name="promo_enabled" value="1"<?= !empty($promo['enabled']) ? ' checked' : '' ?>>
            <span><strong>Show Top Announcement Banner across all public pages</strong></span>
        </label>
        <div class="admin-grid-3">
            <div class="admin-field">
                <label for="promo-text">Banner Message</label>
                <input type="text" id="promo-text" name="promo_text" value="<?= e((string) ($promo['text'] ?? '')) ?>" placeholder="e.g. Free On-Site Roof & Load Audit across Naga City & Camarines Sur!">
            </div>
            <div class="admin-field">
                <label for="promo-cta">Button Label (Optional)</label>
                <input type="text" id="promo-cta" name="promo_cta_label" value="<?= e((string) ($promo['cta_label'] ?? 'Book Free Audit')) ?>">
            </div>
            <div class="admin-field">
                <label for="promo-href">Link Destination</label>
                <input type="text" id="promo-href" name="promo_cta_href" value="<?= e((string) ($promo['cta_href'] ?? '/request-quote')) ?>" placeholder="/request-quote or /packages">
            </div>
        </div>
    </section>

    <div>
        <button type="submit" class="admin-btn admin-btn--gold admin-btn--lg">Save All Site Settings</button>
    </div>
</form>

<section class="admin-card" style="margin-top: 1.5rem;">
    <div class="admin-card__head">
        <h2>Verify PHPMailer SMTP Connection</h2>
    </div>
    <p class="admin-card__sub" style="margin-bottom: 1rem;">
        Send a quick test email to <strong><?= e((string) ($mailCfg['inquiry_email'] ?? 'alontok@jasolarph.com')) ?></strong> using your currently saved SMTP configuration to confirm live inbox delivery.
    </p>
    <form method="POST" action="<?= e(url('/admin/settings')) ?>" class="admin-form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="test_smtp">
        <button type="submit" class="admin-btn admin-btn--outline-dark" id="btn-test-smtp">Send Test Email Now</button>
    </form>
</section>

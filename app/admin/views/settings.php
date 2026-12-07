<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$contact = $siteCfg['contact'] ?? [];
$mailCfg = function_exists('jasolar_mail_config') ? jasolar_mail_config() : ($siteCfg['mail'] ?? []);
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

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Inquiry Email Routing (Contact, Quote &amp; Careers)</h2>
        </div>
        <div class="admin-callout">
            <?= icon('info') ?>
            <div>
                Inquiries submitted through Contact Us, Request a Quote, and Careers are delivered directly to the recipient email inbox below.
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

    <div>
        <button type="submit" class="admin-btn admin-btn--gold admin-btn--lg">Save All Site Settings</button>
    </div>
</form>

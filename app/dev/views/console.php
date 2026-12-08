<?php
declare(strict_types=1);

$csrf = dev_csrf_token();
$branding = site_config('branding', []);
$seoCfg = $siteCfg['seo'] ?? [];
$analyticsCfg = $siteCfg['analytics'] ?? [];
$contactCfg = $siteCfg['contact'] ?? [];
$isMailerReady = jasolar_is_mailer_configured($mailCfg);
?>
<!DOCTYPE html>
<html lang="en-PH" data-admin-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Developer Technical Console | JASOLAR</title>
    <link rel="icon" href="<?= e(url('/favicon.ico')) ?>" sizes="any">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
    <script src="<?= e(asset_url('assets/js/admin-theme.js')) ?>"></script>
    <script src="<?= e(asset_url('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin-body dev-shell">
    <header class="admin-topbar dev-topbar">
        <div class="dev-topbar__inner">
            <a class="admin-auth-logo" href="<?= e(url('/brix/secret')) ?>">
                <img src="<?= e(asset_url((string) ($branding['logo_mark_fallback'] ?? 'assets/images/brand/jasolar-logo-mark.png'))) ?>" alt="JASOLAR" width="44" height="28">
                <div>
                    <strong>JASOLAR Developer Console</strong>
                    <span>Hidden Technical Config (/brix/secret)</span>
                </div>
            </a>
            <div class="admin-topbar__actions">
                <button type="button" class="admin-theme-toggle" data-admin-theme-toggle aria-label="Switch color theme" aria-pressed="false">
                    <span class="admin-theme-toggle__icon admin-theme-toggle__icon--sun" aria-hidden="true"><?= icon('sun') ?></span>
                    <span class="admin-theme-toggle__icon admin-theme-toggle__icon--moon" aria-hidden="true"><?= icon('moon') ?></span>
                    <span class="admin-theme-toggle__label" data-admin-theme-label>Dark Mode</span>
                </button>
                <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/admin')) ?>">Client Admin</a>
                <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Open Site <?= icon('external-link') ?></a>
                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="dev-inline-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="admin-btn admin-btn--navy admin-btn--sm">Lock Console</button>
                </form>
            </div>
        </div>
    </header>

    <main class="dev-main">
<?php if (!empty($flash)): ?>
        <div class="admin-alert admin-alert--<?= e((string) $flash['type']) ?>" role="status">
            <?= icon($flash['type'] === 'error' ? 'alert-circle' : 'check-circle') ?>
            <span><?= e((string) $flash['message']) ?></span>
        </div>
<?php endif; ?>

        <section class="admin-card">
            <div class="admin-card__head">
                <h2>1. Mail Delivery &amp; SMTP / API Configuration (mail.local.php)</h2>
                <?php $currentTransport = (string) ($mailCfg['transport_mode'] ?? 'smtp'); ?>
                <span class="dev-badge <?= $isMailerReady ? 'dev-badge--ok' : 'dev-badge--warn' ?>">
                    <?= $isMailerReady ? e(strtoupper($currentTransport) . ' Ready') : 'Incomplete' ?>
                </span>
            </div>
            <div class="admin-callout">
                <?= icon('info') ?>
                <div>
                    Shared hosting firewalls (like Z.com cPanel) often block outbound Gmail ports <code>587/465</code>. Use <strong>Z.com / cPanel Local Mail</strong> (with <code>From Email: noreply@jasolarph.com</code> or <code>alontok@jasolarph.com</code>), <strong>cPanel SMTP</strong> (<code>mail.jasolarph.com:465 SSL</code>), or <strong>Brevo HTTPS API</strong> (port <code>443</code>).
                </div>
            </div>
            <p class="admin-hint">
                Stored securely outside Git in <code>app/config/mail.local.php</code><?= $mailLocalExists ? ' (file present).' : ' (will be created on save).' ?>
                Leave passwords or API keys blank when updating other fields to keep the saved credential.
            </p>
            <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="save_smtp">

                <div class="admin-field">
                    <label for="dev-mail-mode">Mail Transport Mode</label>
                    <select id="dev-mail-mode" name="transport_mode" data-mail-mode-select>
                        <option value="cpanel_mail"<?= $currentTransport === 'cpanel_mail' ? ' selected' : '' ?>>Z.com / cPanel Local Mail (Recommended &mdash; bypasses SMTP port blocks)</option>
                        <option value="smtp"<?= $currentTransport === 'smtp' ? ' selected' : '' ?>>SMTP Server (cPanel mail.jasolarph.com or Gmail/External)</option>
                        <option value="brevo_api"<?= $currentTransport === 'brevo_api' ? ' selected' : '' ?>>Brevo HTTPS API (Port 443 &mdash; bypasses SMTP port blocks)</option>
                    </select>
                </div>

                <div data-mail-mode-group="smtp" class="<?= $currentTransport === 'smtp' ? '' : 'is-hidden' ?>">
                    <div class="admin-grid-3">
                        <div class="admin-field">
                            <label for="dev-smtp-host">SMTP Host</label>
                            <input type="text" id="dev-smtp-host" name="smtp_host" value="<?= e((string) ($mailCfg['smtp_host'] ?? 'smtp.gmail.com')) ?>"<?= $currentTransport === 'smtp' ? ' required' : '' ?>>
                        </div>
                        <div class="admin-field">
                            <label for="dev-smtp-port">SMTP Port</label>
                            <input type="number" id="dev-smtp-port" name="smtp_port" min="1" max="65535" value="<?= (int) ($mailCfg['smtp_port'] ?? 587) ?>"<?= $currentTransport === 'smtp' ? ' required' : '' ?>>
                        </div>
                        <div class="admin-field">
                            <label for="dev-smtp-enc">Encryption</label>
                            <select id="dev-smtp-enc" name="smtp_encryption">
                                <option value="tls"<?= (($mailCfg['smtp_encryption'] ?? 'tls') === 'tls') ? ' selected' : '' ?>>TLS (STARTTLS · 587)</option>
                                <option value="ssl"<?= (($mailCfg['smtp_encryption'] ?? '') === 'ssl') ? ' selected' : '' ?>>SSL (SMTPS · 465)</option>
                                <option value="none"<?= (($mailCfg['smtp_encryption'] ?? '') === 'none') ? ' selected' : '' ?>>None (Localhost · 25)</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label for="dev-smtp-user">SMTP Username (Email)</label>
                            <input type="email" id="dev-smtp-user" name="smtp_username" value="<?= e((string) ($mailCfg['smtp_username'] ?? '')) ?>"<?= $currentTransport === 'smtp' ? ' required' : '' ?>>
                        </div>
                        <div class="admin-field">
                            <label for="dev-smtp-pass">
                                SMTP / App Password <?= $hasPassword ? '(saved: ' . (int) $passwordLen . ' chars &mdash; leave blank to keep)' : '(required)' ?>
                            </label>
                            <input type="password" id="dev-smtp-pass" name="smtp_password" value="" autocomplete="new-password" placeholder="<?= $hasPassword ? 'Enter new password to replace' : 'Paste SMTP or 16-letter App Password' ?>">
                        </div>
                    </div>
                </div>

                <div data-mail-mode-group="brevo_api" class="<?= $currentTransport === 'brevo_api' ? '' : 'is-hidden' ?>">
                    <div class="admin-field">
                        <label for="dev-api-key">
                            Brevo API Key <?= !empty($hasApiKey) ? '(saved: ' . (int) $apiKeyLen . ' chars &mdash; leave blank to keep)' : '(required)' ?>
                        </label>
                        <input type="password" id="dev-api-key" name="api_key" value="" autocomplete="new-password" placeholder="<?= !empty($hasApiKey) ? 'Enter new xkeysib-... key to replace' : 'Paste xkeysib-... Brevo API key' ?>">
                    </div>
                </div>

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="dev-from-email">From Email (use @jasolarph.com for cPanel Local Mail)</label>
                        <input type="email" id="dev-from-email" name="from_email" value="<?= e((string) ($mailCfg['from_email'] ?? '')) ?>" required>
                    </div>
                    <div class="admin-field">
                        <label for="dev-from-name">From Display Name</label>
                        <input type="text" id="dev-from-name" name="from_name" value="<?= e((string) ($mailCfg['from_name'] ?? 'JASOLAR Website Inquiries')) ?>" required>
                    </div>
                </div>

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="dev-inquiry-email">Inquiry Recipient Email</label>
                        <input type="email" id="dev-inquiry-email" name="inquiry_email" value="<?= e((string) ($mailCfg['inquiry_email'] ?? 'alontok@jasolarph.com')) ?>" required>
                    </div>
                    <div class="admin-field">
                        <label for="dev-cc-emails">CC Emails (Optional, comma-separated)</label>
                        <input type="text" id="dev-cc-emails" name="cc_emails" value="<?= e((string) ($mailCfg['cc_emails'] ?? '')) ?>" placeholder="sales@jasolarph.com">
                    </div>
                </div>

                <div class="dev-inline-actions">
                    <button type="submit" class="admin-btn admin-btn--gold">Save Mail Settings</button>
                </div>
            </form>

            <hr class="dev-divider">

            <div class="admin-grid-2">
                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-inline-card">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="test_smtp">
                    <h3>Live SMTP Auth Check</h3>
                    <p class="admin-hint">Tests TCP + STARTTLS/SSL + Gmail App Password login without sending an email.</p>
                    <button type="submit" class="admin-btn admin-btn--navy admin-btn--sm">Test SMTP Connection</button>
                </form>

                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-inline-card">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="send_test_email">
                    <h3>Send Test Inquiry Email</h3>
                    <div class="dev-test-send-row">
                        <input type="email" name="test_recipient" value="<?= e((string) ($mailCfg['inquiry_email'] ?? '')) ?>" aria-label="Test recipient email" required>
                        <button type="submit" class="admin-btn admin-btn--outline admin-btn--sm">Send Test Email</button>
                    </div>
                </form>
            </div>

            <div class="dev-log-wrap">
                <div class="dev-log-head">
                    <strong>Recent SMTP Error Log (<?= count($recentMailLogs) ?> entries)</strong>
                    <?php if (!empty($recentMailLogs)): ?>
                    <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="dev-inline-form">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="clear_mail_log">
                        <button type="submit" class="admin-btn admin-btn--outline admin-btn--sm">Clear Log</button>
                    </form>
                    <?php endif; ?>
                </div>
                <pre class="dev-log-box"><?= !empty($recentMailLogs) ? e(implode("\n", $recentMailLogs)) : 'No SMTP errors logged yet.' ?></pre>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <h2>2. SEO, Google Search Console, GA4 Analytics &amp; Maps</h2>
                <div class="dev-inline-actions">
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/robots.txt')) ?>" target="_blank" rel="noopener">robots.txt</a>
                    <a class="admin-btn admin-btn--outline admin-btn--sm" href="<?= e(url('/sitemap.xml')) ?>" target="_blank" rel="noopener">sitemap.xml</a>
                </div>
            </div>
            <?php if (!$dbReady): ?>
            <div class="admin-callout">
                <?= icon('alert-circle') ?>
                <div>Initialize the CMS database at <code>/admin/setup</code> first so SEO, Analytics, and Backup settings can persist.</div>
            </div>
            <?php endif; ?>
            <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="save_seo_analytics">

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="dev-gsc">Google Search Console Verification Token</label>
                        <input type="text" id="dev-gsc" name="gsc_verification" value="<?= e((string) ($seoCfg['google_site_verification'] ?? '')) ?>" placeholder="HTML meta tag content token">
                    </div>
                    <div class="admin-field">
                        <label for="dev-ga-id">GA4 Measurement ID</label>
                        <input type="text" id="dev-ga-id" name="analytics_measurement_id" value="<?= e((string) ($analyticsCfg['measurement_id'] ?? '')) ?>" placeholder="G-XXXXXXXXXX">
                    </div>
                </div>

                <div class="admin-grid-2">
                    <label class="admin-toggle">
                        <input type="checkbox" name="analytics_enabled" value="1"<?= !empty($analyticsCfg['enabled']) ? ' checked' : '' ?>>
                        <span><strong>Enable GA4 Tracking</strong> (public pages only)</span>
                    </label>
                    <label class="admin-toggle">
                        <input type="checkbox" name="analytics_require_consent" value="1"<?= !empty($analyticsCfg['require_consent']) ? ' checked' : '' ?>>
                        <span><strong>Require Cookie/Consent Before GA4 Loads</strong></span>
                    </label>
                </div>

                <div class="admin-grid-2">
                    <div class="admin-field">
                        <label for="dev-gmaps-url">Google Maps / GBP Direct URL (https://)</label>
                        <input type="url" id="dev-gmaps-url" name="google_maps_url" value="<?= e((string) ($contactCfg['google_maps_url'] ?? '')) ?>" placeholder="https://maps.app.goo.gl/...">
                    </div>
                    <div class="admin-field">
                        <label for="dev-map-embed">Google Maps Embed URL (https://www.google.com/maps/embed...)</label>
                        <input type="url" id="dev-map-embed" name="map_embed_url" value="<?= e((string) ($contactCfg['map_embed_url'] ?? '')) ?>" placeholder="https://www.google.com/maps/embed?pb=...">
                    </div>
                </div>

                <button type="submit" class="admin-btn admin-btn--gold"<?= !$dbReady ? ' disabled' : '' ?>>Save Technical SEO &amp; Analytics</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <h2>3. Content Backup, Restore &amp; Reset Defaults</h2>
            </div>
            <div class="admin-grid-3">
                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-backup-box">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="export_backup">
                    <h3>1. Download Full Backup</h3>
                    <p class="admin-hint">Export all projects, packages, team, jobs, testimonials, FAQs, and settings as JSON.</p>
                    <button type="submit" class="admin-btn admin-btn--gold admin-btn--sm"<?= !$dbReady ? ' disabled' : '' ?>>Download Backup (.json)</button>
                </form>

                <form method="POST" action="<?= e(url('/brix/secret')) ?>" enctype="multipart/form-data" class="admin-backup-box" data-confirm="Restoring a backup replaces all current CMS database entries. Continue?">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="import_backup">
                    <h3>2. Restore from Backup</h3>
                    <input type="file" name="backup_file" accept="application/json,.json" required<?= !$dbReady ? ' disabled' : '' ?>>
                    <button type="submit" class="admin-btn admin-btn--outline admin-btn--sm"<?= !$dbReady ? ' disabled' : '' ?>>Restore Backup</button>
                </form>

                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-backup-box" data-confirm="Reset default packages, testimonials, and FAQs back to original JASOLAR defaults?">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="reset_defaults">
                    <h3>3. Reset Starter Content</h3>
                    <p class="admin-hint">Restore original default packages, testimonials, and FAQs without changing logins.</p>
                    <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm"<?= !$dbReady ? ' disabled' : '' ?>>Reset Defaults</button>
                </form>
            </div>
        </section>

        <div class="admin-split">
            <section class="admin-card">
                <div class="admin-card__head">
                    <h2>4. System Health &amp; Diagnostics</h2>
                </div>
                <div class="dev-status-grid">
                    <div class="dev-status-item"><span>PHP Version</span><strong><?= e($systemInfo['php_version']) ?></strong></div>
                    <div class="dev-status-item"><span>Environment</span><strong><?= e($systemInfo['environment']) ?></strong></div>
                    <div class="dev-status-item"><span>Database</span><strong><?= $systemInfo['db_ready'] ? e($systemInfo['db_driver'] . ' Ready') : 'Not Initialized' ?></strong></div>
                    <div class="dev-status-item"><span>Active Host</span><strong><?= e($systemInfo['host']) ?></strong></div>
                    <div class="dev-status-item"><span>HTTPS</span><strong><?= $systemInfo['https'] ? 'Yes' : 'No (Local/HTTP)' ?></strong></div>
                    <div class="dev-status-item"><span>Search Indexing</span><strong><?= $systemInfo['indexing_allowed'] ? 'Allowed (Prod)' : 'Blocked (noindex)' ?></strong></div>
                    <?php foreach ($systemInfo['extensions'] as $ext => $loaded): ?>
                    <div class="dev-status-item"><span>ext/<?= e($ext) ?></span><strong class="<?= $loaded ? 'dev-text-ok' : 'dev-text-warn' ?>"><?= $loaded ? 'Loaded' : 'Missing' ?></strong></div>
                    <?php endforeach; ?>
                    <?php foreach ($systemInfo['writable'] as $dirLabel => $isWritable): ?>
                    <div class="dev-status-item"><span><?= e($dirLabel) ?></span><strong class="<?= $isWritable ? 'dev-text-ok' : 'dev-text-warn' ?>"><?= $isWritable ? 'Writable' : 'Not Writable' ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card__head">
                    <h2>5. Change Developer PIN</h2>
                </div>
                <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="change_pin">
                    <div class="admin-field">
                        <label for="dev-cur-pin">Current PIN</label>
                        <input type="password" id="dev-cur-pin" name="current_pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="current-password" required>
                    </div>
                    <div class="admin-field">
                        <label for="dev-new-pin">New PIN (6–12 digits)</label>
                        <input type="password" id="dev-new-pin" name="new_pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="new-password" required>
                    </div>
                    <div class="admin-field">
                        <label for="dev-confirm-new-pin">Confirm New PIN</label>
                        <input type="password" id="dev-confirm-new-pin" name="confirm_pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="admin-btn admin-btn--navy">Update Developer PIN</button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>

<?php
declare(strict_types=1);

$csrf = dev_csrf_token();
$branding = site_config('branding', []);
$pageTitle = $mode === 'setup' ? 'First-Time Developer PIN Setup' : 'Developer Console Unlock';
?>
<!DOCTYPE html>
<html lang="en-PH" data-admin-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= e($pageTitle) ?> | JASOLAR Dev</title>
    <link rel="icon" href="<?= e(url('/favicon.ico')) ?>" sizes="any">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
    <script src="<?= e(asset_url('assets/js/admin-theme.js')) ?>"></script>
    <script src="<?= e(asset_url('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin-auth-body">
    <main class="admin-auth-wrap">
        <div class="admin-auth-card">
            <div class="admin-auth-header">
                <div class="admin-auth-header__top">
                    <a class="admin-auth-logo" href="<?= e(url('/')) ?>">
                        <img src="<?= e(asset_url((string) ($branding['logo_mark_fallback'] ?? 'assets/images/brand/jasolar-logo-mark.png'))) ?>" alt="JASOLAR" width="44" height="28">
                        <div>
                            <strong>JASOLAR</strong>
                            <span>Developer Technical Console</span>
                        </div>
                    </a>
                    <button type="button" class="admin-theme-toggle" data-admin-theme-toggle aria-label="Switch color theme" aria-pressed="false">
                        <span class="admin-theme-toggle__icon admin-theme-toggle__icon--sun" aria-hidden="true"><?= icon('sun') ?></span>
                        <span class="admin-theme-toggle__icon admin-theme-toggle__icon--moon" aria-hidden="true"><?= icon('moon') ?></span>
                        <span class="admin-theme-toggle__label" data-admin-theme-label>Dark Mode</span>
                    </button>
                </div>
                <h1><?= e($pageTitle) ?></h1>
            </div>

<?php if (!empty($flash)): ?>
            <div class="admin-alert admin-alert--<?= e((string) $flash['type']) ?>" role="status">
                <?= icon($flash['type'] === 'error' ? 'alert-circle' : 'check-circle') ?>
                <span><?= e((string) $flash['message']) ?></span>
            </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
            <div class="admin-alert admin-alert--error" role="alert">
                <?= icon('alert-circle') ?>
                <span><?= e((string) $error) ?></span>
            </div>
<?php endif; ?>

<?php if ($mode === 'setup'): ?>
            <div class="admin-callout">
                <?= icon('shield-check') ?>
                <div>Create a <strong>6 to 12 digit PIN</strong> to protect SMTP credentials, Search Console/GA4 setup, and CMS backup tools.</div>
            </div>
            <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="setup_pin">
                <div class="admin-field">
                    <label for="dev-setup-pin">Developer PIN (6–12 digits)</label>
                    <input type="password" id="dev-setup-pin" name="pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="new-password" required autofocus>
                </div>
                <div class="admin-field">
                    <label for="dev-setup-confirm">Confirm Developer PIN</label>
                    <input type="password" id="dev-setup-confirm" name="confirm_pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="new-password" required>
                </div>
                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Save PIN &amp; Open Console</button>
            </form>
<?php else: ?>
            <form method="POST" action="<?= e(url('/brix/secret')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="unlock">
                <div class="admin-field">
                    <label for="dev-unlock-pin">Enter Developer PIN</label>
                    <input type="password" id="dev-unlock-pin" name="pin" class="dev-pin-input" inputmode="numeric" pattern="\d{6,12}" minlength="6" maxlength="12" autocomplete="one-time-code" required autofocus>
                </div>
                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Unlock Console</button>
            </form>
            <p class="admin-hint dev-auth-note">Forgot PIN? Delete <code>app/storage/dev-pin.php</code> in cPanel File Manager to re-run setup.</p>
<?php endif; ?>
        </div>
    </main>
</body>
</html>

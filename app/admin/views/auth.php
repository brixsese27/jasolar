<?php
declare(strict_types=1);

$csrf = admin_csrf_token();
$branding = site_config('branding', []);
$pageTitle = match ($authMode) {
    'setup' => 'First-Time Admin Setup',
    'forgot' => 'Forgot Password — Security Questions',
    default => 'Admin Sign In',
};
?>
<!DOCTYPE html>
<html lang="en-PH" data-admin-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= e($pageTitle) ?> | JASOLAR Admin</title>
    <link rel="icon" href="<?= e(url('/favicon.ico')) ?>" sizes="any">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
    <script src="<?= e(asset_url('assets/js/admin-theme.js')) ?>"></script>
    <script src="<?= e(asset_url('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin-auth-body">
    <main class="admin-auth-wrap<?= $authMode === 'setup' ? ' admin-auth-wrap--wide' : '' ?>">
        <div class="admin-auth-card">
            <div class="admin-auth-header">
                <div class="admin-auth-header__top">
                    <a class="admin-auth-logo" href="<?= e(url('/')) ?>">
                        <img src="<?= e(asset_url((string) ($branding['logo_mark_fallback'] ?? 'assets/images/brand/jasolar-logo-mark.png'))) ?>" alt="JASOLAR" width="44" height="28">
                        <div>
                            <strong>JASOLAR</strong>
                            <span>Admin Portal</span>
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

<?php if ($authMode === 'login'): ?>
            <form method="POST" action="<?= e(url('/admin/login')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <div class="admin-field">
                    <label for="login-identifier">Username or Email</label>
                    <input type="text" id="login-identifier" name="identifier" value="<?= e((string) ($identifier ?? '')) ?>" autocomplete="username" required>
                </div>
                <div class="admin-field">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Sign In to Dashboard</button>
                <div class="admin-auth-links">
                    <a href="<?= e(url('/admin/forgot-password')) ?>">Forgot Password? Reset via Security Questions</a>
                    <a href="<?= e(url('/')) ?>">&larr; Back to JASOLAR Website</a>
                </div>
            </form>

<?php elseif ($authMode === 'forgot'): ?>
<?php if (($step ?? 1) === 1): ?>
            <p class="admin-hint">Enter your Admin username or email to answer your 3 configured security questions and reset your password immediately.</p>
            <form method="POST" action="<?= e(url('/admin/forgot-password')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="recovery_step" value="lookup">
                <div class="admin-field">
                    <label for="forgot-identifier">Admin Username or Email</label>
                    <input type="text" id="forgot-identifier" name="identifier" value="<?= e((string) ($identifier ?? '')) ?>" required>
                </div>
                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Continue to Security Questions</button>
                <div class="admin-auth-links">
                    <a href="<?= e(url('/admin/login')) ?>">&larr; Back to Sign In</a>
                </div>
            </form>
<?php else: ?>
            <p class="admin-hint">Answer all 3 security questions below (uppercase or lowercase both work) and enter your new password.</p>
            <form method="POST" action="<?= e(url('/admin/forgot-password')) ?>" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="recovery_step" value="verify">
                <input type="hidden" name="identifier" value="<?= e((string) ($identifier ?? '')) ?>">

                <div class="admin-field">
                    <label for="forgot-a1">1. <?= e((string) ($targetUser['sec_q1'] ?? 'Security Question 1')) ?></label>
                    <input type="text" id="forgot-a1" name="sec_a1" autocomplete="off" required>
                </div>
                <div class="admin-field">
                    <label for="forgot-a2">2. <?= e((string) ($targetUser['sec_q2'] ?? 'Security Question 2')) ?></label>
                    <input type="text" id="forgot-a2" name="sec_a2" autocomplete="off" required>
                </div>
                <div class="admin-field">
                    <label for="forgot-a3">3. <?= e((string) ($targetUser['sec_q3'] ?? 'Security Question 3')) ?></label>
                    <input type="text" id="forgot-a3" name="sec_a3" autocomplete="off" required>
                </div>

                <hr class="admin-divider">

                <div class="admin-field">
                    <label for="forgot-new-pass">New Password (min. 8 characters)</label>
                    <input type="password" id="forgot-new-pass" name="new_password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="admin-field">
                    <label for="forgot-confirm-pass">Confirm New Password</label>
                    <input type="password" id="forgot-confirm-pass" name="confirm_password" autocomplete="new-password" minlength="8" required>
                </div>
                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Verify Answers &amp; Reset Password</button>
                <div class="admin-auth-links">
                    <a href="<?= e(url('/admin/login')) ?>">&larr; Back to Sign In</a>
                </div>
            </form>
<?php endif; ?>

<?php elseif ($authMode === 'setup'): ?>
            <p class="admin-hint">Connect your database (MySQL on Z.com cPanel or local SQLite) and create the JASOLAR Admin account with 3 security recovery questions. All database tables and initial content are created automatically.</p>
            <form method="POST" action="<?= e(url('/admin/setup')) ?>" class="admin-form" data-setup-form>
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

                <fieldset class="admin-fieldset">
                    <legend>1. Database Connection</legend>
                    <div class="admin-field">
                        <label for="setup-driver">Database Engine</label>
                        <select id="setup-driver" name="driver" data-db-driver-select>
                            <option value="mysql"<?= ($form['driver'] ?? 'mysql') === 'mysql' ? ' selected' : '' ?>>MySQL / MariaDB (Recommended for Z.com cPanel)</option>
                            <option value="sqlite"<?= ($form['driver'] ?? '') === 'sqlite' ? ' selected' : '' ?>>SQLite (Zero-config local database file)</option>
                        </select>
                    </div>
                    <div class="admin-grid-2" data-mysql-fields>
                        <div class="admin-field">
                            <label for="setup-host">MySQL Host</label>
                            <input type="text" id="setup-host" name="db_host" value="<?= e((string) ($form['db_host'] ?? 'localhost')) ?>">
                        </div>
                        <div class="admin-field">
                            <label for="setup-port">Port</label>
                            <input type="text" id="setup-port" name="db_port" value="<?= e((string) ($form['db_port'] ?? '3306')) ?>">
                        </div>
                        <div class="admin-field">
                            <label for="setup-dbname">Database Name</label>
                            <input type="text" id="setup-dbname" name="db_name" value="<?= e((string) ($form['db_name'] ?? '')) ?>" placeholder="e.g. cpaneluser_jasolar">
                        </div>
                        <div class="admin-field">
                            <label for="setup-dbuser">Database Username</label>
                            <input type="text" id="setup-dbuser" name="db_user" value="<?= e((string) ($form['db_user'] ?? '')) ?>" placeholder="e.g. cpaneluser_admin">
                        </div>
                        <div class="admin-field admin-field--full">
                            <label for="setup-dbpass">Database Password</label>
                            <input type="password" id="setup-dbpass" name="db_password" autocomplete="off">
                        </div>
                    </div>
                </fieldset>

                <fieldset class="admin-fieldset">
                    <legend>2. Admin Account</legend>
                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label for="setup-username">Admin Username</label>
                            <input type="text" id="setup-username" name="username" value="<?= e((string) ($form['username'] ?? 'admin')) ?>" required>
                        </div>
                        <div class="admin-field">
                            <label for="setup-email">Admin Email</label>
                            <input type="email" id="setup-email" name="email" value="<?= e((string) ($form['email'] ?? '')) ?>" required>
                        </div>
                        <div class="admin-field">
                            <label for="setup-password">Password (min. 8 characters)</label>
                            <input type="password" id="setup-password" name="password" autocomplete="new-password" minlength="8" required>
                        </div>
                        <div class="admin-field">
                            <label for="setup-confirm">Confirm Password</label>
                            <input type="password" id="setup-confirm" name="password_confirm" autocomplete="new-password" minlength="8" required>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="admin-fieldset">
                    <legend>3. Security Questions for Forgot Password (Choose 3 · Case-Insensitive)</legend>
                    <p class="admin-hint">Pick 3 different questions from the dropdowns (or choose &ldquo;Write my own custom question&rdquo;). You can change these anytime in <strong>Account &amp; Security</strong>. Answers work with both uppercase and lowercase letters.</p>
<?php for ($i = 1; $i <= 3; $i++): ?>
<?php
    $curQ = (string) ($form['sec_q' . $i] ?? ($presets[$i - 1] ?? ''));
    $isCustom = $curQ !== '' && !in_array($curQ, $presets ?? [], true);
?>
                    <div class="admin-grid-2">
                        <div class="admin-field">
                            <label for="setup-q<?= $i ?>">Security Question <?= $i ?></label>
                            <select id="setup-q<?= $i ?>" name="sec_q<?= $i ?>_select" data-sq-select="#setup-q<?= $i ?>-custom" required>
<?php foreach ($presets ?? [] as $p): ?>
                                <option value="<?= e($p) ?>"<?= (!$isCustom && $curQ === $p) ? ' selected' : '' ?>><?= e($p) ?></option>
<?php endforeach; ?>
                                <option value="__custom__"<?= $isCustom ? ' selected' : '' ?>>Write my own custom question&hellip;</option>
                            </select>
                            <input type="text" id="setup-q<?= $i ?>-custom" name="sec_q<?= $i ?>_custom" class="<?= $isCustom ? '' : 'is-hidden' ?>" value="<?= $isCustom ? e($curQ) : '' ?>" placeholder="Type your custom security question"<?= $isCustom ? ' required' : '' ?>>
                        </div>
                        <div class="admin-field">
                            <label for="setup-a<?= $i ?>">Answer <?= $i ?></label>
                            <input type="text" id="setup-a<?= $i ?>" name="sec_a<?= $i ?>" autocomplete="off" placeholder="Case-insensitive answer" required>
                        </div>
                    </div>
<?php endfor; ?>
                </fieldset>

                <button type="submit" class="admin-btn admin-btn--gold admin-btn--full">Initialize Database &amp; Create Admin Account</button>
            </form>
<?php endif; ?>
        </div>
    </main>
</body>
</html>

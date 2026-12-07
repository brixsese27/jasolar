<?php
declare(strict_types=1);

$navLinks = [
    ['key' => 'dashboard', 'path' => '/admin', 'label' => 'Dashboard', 'icon' => 'compass'],
    ['key' => 'projects', 'path' => '/admin/projects', 'label' => 'Projects & Photos', 'icon' => 'sun'],
    ['key' => 'packages', 'path' => '/admin/packages', 'label' => 'Packages & Prices', 'icon' => 'zap'],
    ['key' => 'team', 'path' => '/admin/team', 'label' => 'Engineers & Team', 'icon' => 'award'],
    ['key' => 'careers', 'path' => '/admin/careers', 'label' => 'Hiring & Careers', 'icon' => 'building-2'],
    ['key' => 'testimonials', 'path' => '/admin/testimonials', 'label' => 'Testimonials', 'icon' => 'quote'],
    ['key' => 'faqs', 'path' => '/admin/faqs', 'label' => 'FAQs', 'icon' => 'info'],
    ['key' => 'settings', 'path' => '/admin/settings', 'label' => 'Site & FormSubmit', 'icon' => 'mail'],
    ['key' => 'account', 'path' => '/admin/account', 'label' => 'Account & Backup', 'icon' => 'shield-check'],
];

$csrf = admin_csrf_token();
$branding = site_config('branding', []);
?>
<!DOCTYPE html>
<html lang="en-PH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= e($adminTitle) ?> | JASOLAR Admin</title>
    <link rel="icon" href="<?= e(url('/favicon.ico')) ?>" sizes="any">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
    <script src="<?= e(asset_url('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin-body">
    <div class="admin-shell" data-admin-shell>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin Navigation">
            <div class="admin-brand">
                <a class="admin-brand__link" href="<?= e(url('/admin')) ?>">
                    <img class="admin-brand__img" src="<?= e(asset_url((string) ($branding['logo_mark_fallback'] ?? 'assets/images/brand/jasolar-logo-mark.png'))) ?>" alt="JASOLAR" width="38" height="24">
                    <div>
                        <strong class="admin-brand__name">JASOLAR</strong>
                        <span class="admin-brand__tag">Admin CMS</span>
                    </div>
                </a>
                <button type="button" class="admin-icon-btn admin-sidebar-close" data-admin-nav-close aria-label="Close menu"><?= icon('x') ?></button>
            </div>

            <nav class="admin-nav">
<?php foreach ($navLinks as $link): ?>
                <a class="admin-nav__link<?= $adminSection === $link['key'] ? ' is-active' : '' ?>" href="<?= e(url($link['path'])) ?>">
                    <?= icon($link['icon']) ?>
                    <span><?= e($link['label']) ?></span>
                </a>
<?php endforeach; ?>
            </nav>

            <div class="admin-sidebar__footer">
                <a class="admin-btn admin-btn--outline admin-btn--full" href="<?= e(url('/')) ?>" target="_blank" rel="noopener noreferrer">
                    <span>View Live Site</span>
                    <?= icon('external-link') ?>
                </a>
                <form method="POST" action="<?= e(url('/admin/logout')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button type="submit" class="admin-btn admin-btn--ghost admin-btn--full">Sign Out (<?= e((string) ($adminUser['username'] ?? 'admin')) ?>)</button>
                </form>
            </div>
        </aside>

        <div class="admin-backdrop" data-admin-nav-close></div>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar__left">
                    <button type="button" class="admin-icon-btn admin-menu-trigger" data-admin-nav-open aria-label="Open menu" aria-controls="admin-sidebar" aria-expanded="false">
                        <?= icon('menu') ?>
                    </button>
                    <h1 class="admin-topbar__title"><?= e($adminTitle) ?></h1>
                </div>
                <div class="admin-topbar__right">
                    <span class="admin-db-pill"><?= e(strtoupper(db_driver())) ?> Connected</span>
                    <a class="admin-btn admin-btn--gold admin-btn--sm" href="<?= e(url('/')) ?>" target="_blank" rel="noopener noreferrer">Open Site &rarr;</a>
                </div>
            </header>

            <main class="admin-content">
<?php if (!empty($flash)): ?>
                <div class="admin-alert admin-alert--<?= e((string) $flash['type']) ?>" role="status" aria-live="polite">
                    <?= icon($flash['type'] === 'error' ? 'alert-circle' : 'check-circle') ?>
                    <span><?= e((string) $flash['message']) ?></span>
                </div>
<?php endif; ?>
<?php
$viewPath = APP_PATH . '/admin/views/' . $adminSection . '.php';
if (is_file($viewPath)) {
    require $viewPath;
}
?>
            </main>
        </div>
    </div>
</body>
</html>

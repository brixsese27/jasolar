<?php
declare(strict_types=1);

$showPricing = !empty(site_config('features.show_pricing', false));
$hiringLive = cms_is_hiring_live();
$promoOn = !empty(site_config('promo_banner.enabled', false)) && trim((string) site_config('promo_banner.text', '')) !== '';
$fsEmail = (string) site_config('formsubmit.inquiry_email', 'alontok@jasolarph.com');
?>
<section class="admin-stats-grid" aria-label="Site content overview">
    <a class="admin-stat-card" href="<?= e(url('/admin/projects')) ?>">
        <span class="admin-stat-card__icon"><?= icon('sun') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['projects']) ?></strong>
            <span class="admin-stat-card__label">Published Projects (<?= e((string) $stats['projects_total']) ?> total)</span>
        </div>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/packages')) ?>">
        <span class="admin-stat-card__icon"><?= icon('zap') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['packages']) ?></strong>
            <span class="admin-stat-card__label">Active Solar Packages</span>
        </div>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/team')) ?>">
        <span class="admin-stat-card__icon"><?= icon('award') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['team']) ?></strong>
            <span class="admin-stat-card__label">Engineers &amp; Installers</span>
        </div>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/careers')) ?>">
        <span class="admin-stat-card__icon"><?= icon('building-2') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['jobs']) ?></strong>
            <span class="admin-stat-card__label">Open Hiring Roles</span>
        </div>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/testimonials')) ?>">
        <span class="admin-stat-card__icon"><?= icon('quote') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['testimonials']) ?></strong>
            <span class="admin-stat-card__label">Approved Testimonials</span>
        </div>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/faqs')) ?>">
        <span class="admin-stat-card__icon"><?= icon('info') ?></span>
        <div>
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['faqs']) ?></strong>
            <span class="admin-stat-card__label">Published FAQs</span>
        </div>
    </a>
</section>

<div class="admin-grid-2">
    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Live Feature Status</h2>
            <a class="admin-link" href="<?= e(url('/admin/settings')) ?>">Configure &rarr;</a>
        </div>
        <ul class="admin-status-list">
            <li>
                <span>Package Prices Display</span>
                <span class="admin-pill <?= $showPricing ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $showPricing ? 'Visible on /packages' : 'Consultation Only' ?></span>
            </li>
            <li>
                <span>We Are Hiring (/careers)</span>
                <span class="admin-pill <?= $hiringLive ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $hiringLive ? 'Active & Public' : 'Hidden' ?></span>
            </li>
            <li>
                <span>Top Promo Banner</span>
                <span class="admin-pill <?= $promoOn ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $promoOn ? 'Active' : 'Off' ?></span>
            </li>
            <li>
                <span>FormSubmit Recipient</span>
                <strong class="admin-mono"><?= e($fsEmail) ?></strong>
            </li>
        </ul>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <h2>Quick Actions &amp; System Health</h2>
            <span class="admin-pill admin-pill--on"><?= e((string) $health['driver']) ?></span>
        </div>
        <div class="admin-quick-actions">
            <a class="admin-btn admin-btn--gold" href="<?= e(url('/admin/projects')) ?>">+ Upload New Project</a>
            <a class="admin-btn admin-btn--navy" href="<?= e(url('/admin/packages')) ?>">Edit Packages / Prices</a>
            <a class="admin-btn admin-btn--navy" href="<?= e(url('/admin/team')) ?>">+ Add Engineer / Installer</a>
            <a class="admin-btn admin-btn--outline" href="<?= e(url('/admin/testimonials')) ?>">Edit Testimonials</a>
            <a class="admin-btn admin-btn--outline" href="<?= e(url('/admin/careers')) ?>">Manage Hiring</a>
            <a class="admin-btn admin-btn--outline" href="<?= e(url('/admin/account')) ?>">Change Password / Backup</a>
        </div>
        <div class="admin-health-bar">
            <span>Uploads folder: <strong><?= !empty($health['uploads_writable']) ? 'Writable' : 'Check 755 permissions' ?></strong></span>
            <span>&bull;</span>
            <span>Auto-WebP GD: <strong><?= !empty($health['gd_webp']) ? 'Enabled' : 'JPEG Fallback' ?></strong></span>
        </div>
    </section>
</div>

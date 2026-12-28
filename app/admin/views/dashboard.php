<?php
declare(strict_types=1);

$showPricing = !empty(site_config('features.show_pricing', false));
$hiringLive = cms_is_hiring_live();
$promoOn = !empty(site_config('promo_banner.enabled', false)) && trim((string) site_config('promo_banner.text', '')) !== '';
$mailCfg = function_exists('jasolar_mail_config') ? jasolar_mail_config() : site_config('mail', []);
$fsEmail = (string) ($mailCfg['inquiry_email'] ?? 'alontok@jasolarph.com');
$welcomeName = (string) ($adminUser['username'] ?? 'Admin');
?>
<section class="admin-welcome" aria-label="Dashboard overview">
    <div class="admin-welcome__text">
        <span class="admin-welcome__eyebrow">JASOLAR Website Manager</span>
        <h2>Welcome back, <?= e($welcomeName) ?>.</h2>
        <p>Upload completed solar projects, update package pricing, manage your engineering team, edit testimonials, or adjust inquiry emails anytime.</p>
    </div>
    <div class="admin-welcome__actions">
        <a class="admin-btn admin-btn--gold" href="<?= e(url('/admin/projects')) ?>">+ Upload New Project</a>
        <a class="admin-btn admin-btn--outline-dark" href="<?= e(url('/admin/settings')) ?>">Site &amp; Promo Settings</a>
    </div>
</section>

<section class="admin-stats-grid" aria-label="Site content overview">
    <a class="admin-stat-card" href="<?= e(url('/admin/projects')) ?>">
        <span class="admin-stat-card__icon"><?= icon('sun') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['projects']) ?></strong>
            <span class="admin-stat-card__label">Published Projects</span>
            <span class="admin-stat-card__sub"><?= e((string) $stats['projects_total']) ?> total uploaded</span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/packages')) ?>">
        <span class="admin-stat-card__icon"><?= icon('zap') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['packages']) ?></strong>
            <span class="admin-stat-card__label">Active Solar Packages</span>
            <span class="admin-stat-card__sub"><?= $showPricing ? 'Prices displayed' : 'Consultation mode' ?></span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/team')) ?>">
        <span class="admin-stat-card__icon"><?= icon('award') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['team']) ?></strong>
            <span class="admin-stat-card__label">Engineers &amp; Installers</span>
            <span class="admin-stat-card__sub">PRC, PEE &amp; TESDA profiles</span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/careers')) ?>">
        <span class="admin-stat-card__icon"><?= icon('building-2') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['jobs']) ?></strong>
            <span class="admin-stat-card__label">Open Hiring Roles</span>
            <span class="admin-stat-card__sub"><?= $hiringLive ? 'Live on Banner, Home & /careers' : 'Careers currently hidden' ?></span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/testimonials')) ?>">
        <span class="admin-stat-card__icon"><?= icon('quote') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['testimonials']) ?></strong>
            <span class="admin-stat-card__label">Approved Testimonials</span>
            <span class="admin-stat-card__sub">Homepage &amp; Reviews page</span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
    <a class="admin-stat-card" href="<?= e(url('/admin/faqs')) ?>">
        <span class="admin-stat-card__icon"><?= icon('info') ?></span>
        <div class="admin-stat-card__body">
            <strong class="admin-stat-card__num tabular-nums"><?= e((string) $stats['faqs']) ?></strong>
            <span class="admin-stat-card__label">Published FAQs</span>
            <span class="admin-stat-card__sub">Homepage &amp; Packages</span>
        </div>
        <span class="admin-stat-card__arrow" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
</section>

<div class="admin-grid-2">
    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2>Live Website Controls</h2>
                <p class="admin-card__sub">Click any row to turn features on or off.</p>
            </div>
            <a class="admin-link" href="<?= e(url('/admin/settings')) ?>">All Settings &rarr;</a>
        </div>
        <div class="admin-status-links">
            <a class="admin-status-row" href="<?= e(url('/admin/packages')) ?>">
                <div>
                    <strong>Package Prices Display</strong>
                    <span>Show or hide package amounts on Solar Packages</span>
                </div>
                <span class="admin-pill <?= $showPricing ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $showPricing ? 'Prices Visible' : 'Consultation Only' ?></span>
            </a>
            <a class="admin-status-row" href="<?= e(url('/admin/careers')) ?>">
                <div>
                    <strong>We Are Hiring (/careers)</strong>
                    <span>Top Hiring Banner, Homepage showcase, Footer &amp; /careers</span>
                </div>
                <span class="admin-pill <?= $hiringLive ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $hiringLive ? 'Active & Public' : 'Hidden' ?></span>
            </a>
            <a class="admin-status-row" href="<?= e(url('/admin/settings')) ?>">
                <div>
                    <strong>Top Announcement Banner</strong>
                    <span>Seasonal promos, notices, or free audit highlights</span>
                </div>
                <span class="admin-pill <?= $promoOn ? 'admin-pill--on' : 'admin-pill--off' ?>"><?= $promoOn ? 'Active' : 'Off' ?></span>
            </a>
            <a class="admin-status-row" href="<?= e(url('/admin/settings')) ?>">
                <div>
                    <strong>Inquiry Recipient Email</strong>
                    <span>Receives Contact &amp; Quote submissions automatically</span>
                </div>
                <strong class="admin-mono"><?= e($fsEmail) ?></strong>
            </a>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2>Quick Shortcuts</h2>
                <p class="admin-card__sub">Common tasks you can complete in under a minute.</p>
            </div>
        </div>
        <div class="admin-shortcut-grid">
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/projects')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('sun') ?></span>
                <strong>Upload Completed Project</strong>
                <span>Add rooftop photos, location &amp; kW capacity</span>
            </a>
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/packages')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('zap') ?></span>
                <strong>Update Packages &amp; Prices</strong>
                <span>Edit tiers, inclusions, or enable price tags</span>
            </a>
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/team')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('award') ?></span>
                <strong>Add Engineers &amp; Installers</strong>
                <span>Upload PRC/PEE &amp; TESDA crew photos</span>
            </a>
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/testimonials')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('quote') ?></span>
                <strong>Edit Customer Reviews</strong>
                <span>Add client names, 5-star ratings &amp; quotes</span>
            </a>
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/careers')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('building-2') ?></span>
                <strong>Post a Hiring Opening</strong>
                <span>Publish open roles with direct applications</span>
            </a>
            <a class="admin-shortcut-tile" href="<?= e(url('/admin/account')) ?>">
                <span class="admin-shortcut-tile__icon"><?= icon('shield-check') ?></span>
                <strong>Account &amp; Security</strong>
                <span>Update password and 3 recovery security questions</span>
            </a>
        </div>
<?php if (empty($health['uploads_writable'])): ?>
        <div class="admin-alert admin-alert--error admin-alert--compact" role="alert">
            <?= icon('alert-circle') ?>
            <span>Uploads folder needs write permission (`755`) before photos can be uploaded.</span>
        </div>
<?php endif; ?>
    </section>
</div>

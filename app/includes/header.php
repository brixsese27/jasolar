<?php
declare(strict_types=1);

$routeKey = $routeKey ?? 'home';
$pageMeta = $pageMeta ?? seo_route_defaults($routeKey);
$extraSchemas = $extraSchemas ?? [];
$preloadHero = !empty($preloadHero);

$_hdrSite = site_config();
$_hdrCompany = $_hdrSite['company'] ?? [];
$_hdrContact = $_hdrSite['contact'] ?? [];
$_hdrBranding = $_hdrSite['branding'] ?? [];
$_hdrAnalytics = $_hdrSite['analytics'] ?? [];
$_hdrNavItems = require APP_PATH . '/includes/navigation.php';

$_hdrAnalyticsEnabled = !empty($_hdrAnalytics['enabled']) && !empty($_hdrAnalytics['measurement_id']);
$_hdrHeroManifest = $preloadHero ? media_info((string) ($heroPreloadKey ?? 'hero-solar-drone')) : null;
?>
<!DOCTYPE html>
<html lang="en-PH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <?= render_seo_head($pageMeta, $extraSchemas) ?>

    <link rel="preload" href="<?= e(url('/assets/fonts/manrope-800.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(url('/assets/fonts/manrope-700.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(url('/assets/fonts/inter-400.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php if ($_hdrHeroManifest !== null && !empty($_hdrHeroManifest['variants'])): ?>
<?php
    $_hdrHeroSrcset = [];
    foreach ($_hdrHeroManifest['variants'] as $_hdrW => $_hdrRel) {
        $_hdrHeroSrcset[] = asset_url($_hdrRel) . ' ' . (int) $_hdrW . 'w';
    }
?>
    <link rel="preload" as="image" href="<?= e(asset_url($_hdrHeroManifest['src'])) ?>" imagesrcset="<?= e(implode(', ', $_hdrHeroSrcset)) ?>" imagesizes="100vw" fetchpriority="high">
<?php endif; ?>

<?php if (is_file(dirname(APP_PATH) . '/public/assets/css/site.min.css')): ?>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/site.min.css')) ?>">
<?php else: ?>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/layouts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/pages.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/responsive.css')) ?>">
<?php endif; ?>

<?php
$_hdrHasAnimations = !in_array($routeKey, ['privacy-policy', '404'], true);
$_hdrJsPath = static function (string $name): string {
    $minRel = 'assets/js/' . $name . '.min.js';
    if (is_file(dirname(APP_PATH) . '/public/' . $minRel)) {
        return asset_url($minRel);
    }
    return asset_url('assets/js/' . $name . '.js');
};
?>
<?php if ($_hdrHasAnimations): ?>
    <script src="<?= e(asset_url('assets/vendor/gsap/gsap.min.js')) ?>" defer></script>
    <script src="<?= e(asset_url('assets/vendor/gsap/ScrollTrigger.min.js')) ?>" defer></script>
<?php endif; ?>
<?php if (is_file(dirname(APP_PATH) . '/public/assets/js/core.min.js')): ?>
    <script src="<?= e(asset_url('assets/js/core.min.js')) ?>" defer></script>
<?php else: ?>
    <script src="<?= e(asset_url('assets/js/navigation.js')) ?>" defer></script>
    <script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
    <script src="<?= e(asset_url('assets/js/analytics.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($routeKey === 'home'): ?>
    <script src="<?= e($_hdrJsPath('hero-video')) ?>" defer></script>
<?php endif; ?>
<?php if (in_array($routeKey, ['home', 'about', 'testimonials'], true)): ?>
    <script src="<?= e($_hdrJsPath('testimonials')) ?>" defer></script>
<?php endif; ?>
<?php if ($_hdrHasAnimations): ?>
    <script src="<?= e($_hdrJsPath('animations')) ?>" defer></script>
<?php endif; ?>
<?php if ($routeKey === 'request-quote'): ?>
    <script src="<?= e($_hdrJsPath('load-calculator')) ?>" defer></script>
<?php endif; ?>
<?php if (in_array($routeKey, ['contact', 'request-quote', 'careers'], true)): ?>
    <script src="<?= e($_hdrJsPath('forms')) ?>" defer></script>
<?php endif; ?>
<?php if ($routeKey === 'projects'): ?>
    <script src="<?= e($_hdrJsPath('gallery')) ?>" defer></script>
<?php endif; ?>
</head>
<body data-env="<?= e(site_config('environment', 'production')) ?>" data-analytics-enabled="<?= $_hdrAnalyticsEnabled ? 'true' : 'false' ?>" data-ga-id="<?= $_hdrAnalyticsEnabled ? e((string) $_hdrAnalytics['measurement_id']) : '' ?>" data-analytics-consent="<?= !empty($_hdrAnalytics['require_consent']) ? 'required' : 'granted' ?>">
    <a class="skip-link" href="#main-content">Skip to main content</a>
<?php
$_hdrPromo = $_hdrSite['promo_banner'] ?? [];
$_hdrPromoActive = !empty($_hdrPromo['enabled']) && trim((string) ($_hdrPromo['text'] ?? '')) !== '';
if ($_hdrPromoActive):
    $_hdrPromoText = trim((string) $_hdrPromo['text']);
    $_hdrPromoCtaLabel = trim((string) ($_hdrPromo['cta_label'] ?? ''));
    $_hdrPromoHref = trim((string) ($_hdrPromo['cta_href'] ?? '/request-quote'));
    $_hdrPromoUrl = str_starts_with($_hdrPromoHref, 'https://') ? $_hdrPromoHref : url($_hdrPromoHref);
    $_hdrPromoKey = substr(hash('sha256', $_hdrPromoText . '|' . $_hdrPromoCtaLabel . '|' . $_hdrPromoHref), 0, 12);
?>
    <div class="site-promo-banner" role="region" aria-label="Announcement" data-promo-banner data-promo-key="<?= e($_hdrPromoKey) ?>">
        <div class="container site-promo-banner__inner">
            <div class="site-promo-banner__content">
                <span class="site-promo-banner__badge" aria-hidden="true">
                    <span class="site-promo-banner__dot"></span>
                    <?= icon('zap', 'icon site-promo-banner__icon') ?>
                    <span class="site-promo-banner__badge-label">Promo</span>
                </span>
                <span class="site-promo-banner__text"><?= e($_hdrPromoText) ?></span>
<?php if ($_hdrPromoCtaLabel !== ''): ?>
                <a class="site-promo-banner__cta" href="<?= e($_hdrPromoUrl) ?>">
                    <span><?= e($_hdrPromoCtaLabel) ?></span>
                    <?= icon('arrow-right', 'icon site-promo-banner__cta-icon') ?>
                </a>
<?php endif; ?>
            </div>
            <button type="button" class="site-promo-banner__close" data-promo-dismiss aria-label="Dismiss announcement">
                <?= icon('x', 'icon') ?>
            </button>
        </div>
    </div>
<?php endif; ?>
<?php
$_hdrHiringLive = function_exists('cms_is_hiring_live') && cms_is_hiring_live();
$_hdrCareersData = $_hdrHiringLive ? load_content('careers') : [];
$_hdrOpenJobsCount = $_hdrHiringLive ? count($_hdrCareersData['jobs'] ?? []) : 0;
if ($_hdrHiringLive && !$_hdrPromoActive && $routeKey !== 'careers'):
    $_hdrHiringText = trim((string) ($_hdrCareersData['banner_text'] ?? ''));
    if ($_hdrHiringText === '') {
        $_hdrJobTitles = array_slice(array_map(static fn(array $j): string => (string) ($j['title'] ?? ''), $_hdrCareersData['jobs'] ?? []), 0, 4);
        $_hdrHiringText = 'JA Solar Philippines is hiring across Bicol (' . $_hdrOpenJobsCount . ' Open Roles): ' . implode(', ', array_filter($_hdrJobTitles)) . '.';
    }
    $_hdrHiringKey = 'hire-' . substr(hash('sha256', $_hdrHiringText . '|' . $_hdrOpenJobsCount), 0, 10);
?>
    <div class="site-promo-banner site-hiring-banner" role="region" aria-label="Hiring Announcement" data-promo-banner data-promo-key="<?= e($_hdrHiringKey) ?>" data-hiring-banner>
        <div class="container site-promo-banner__inner">
            <div class="site-promo-banner__content">
                <span class="site-promo-banner__badge" aria-hidden="true">
                    <span class="site-promo-banner__dot"></span>
                    <?= icon('briefcase', 'icon site-promo-banner__icon') ?>
                    <span class="site-promo-banner__badge-label">We Are Hiring</span>
                </span>
                <span class="site-promo-banner__text"><?= e($_hdrHiringText) ?></span>
                <a class="site-promo-banner__cta" href="<?= e(url('/careers')) ?>">
                    <span>View Openings &amp; Apply</span>
                    <?= icon('arrow-right', 'icon site-promo-banner__cta-icon') ?>
                </a>
            </div>
            <button type="button" class="site-promo-banner__close" data-promo-dismiss aria-label="Dismiss hiring notice">
                <?= icon('x', 'icon') ?>
            </button>
        </div>
    </div>
<?php endif; ?>

    <div class="site-utility-bar">
        <div class="container site-utility-bar__inner">
            <div class="site-utility-bar__group">
                <a class="site-utility-bar__item" href="mailto:<?= e((string) $_hdrContact['email']) ?>">
                    <?= icon('mail') ?>
                    <span><?= e((string) $_hdrContact['email']) ?></span>
                </a>
                <a class="site-utility-bar__item tabular-nums" href="<?= e((string) $_hdrContact['globe_href']) ?>">
                    <?= icon('phone') ?>
                    <span>Globe: <?= e((string) $_hdrContact['globe_display']) ?></span>
                </a>
<?php if (!empty($_hdrContact['smart_display']) && !empty($_hdrContact['smart_href'])): ?>
                <a class="site-utility-bar__item tabular-nums" href="<?= e((string) $_hdrContact['smart_href']) ?>">
                    <?= icon('phone') ?>
                    <span>Smart: <?= e((string) $_hdrContact['smart_display']) ?></span>
                </a>
<?php endif; ?>
<?php if (!empty($_hdrContact['landline_display']) && !empty($_hdrContact['landline_href'])): ?>
                <a class="site-utility-bar__item tabular-nums" href="<?= e((string) $_hdrContact['landline_href']) ?>">
                    <?= icon('phone') ?>
                    <span>Landline: <?= e((string) $_hdrContact['landline_display']) ?></span>
                </a>
<?php endif; ?>
            </div>
            <div class="site-utility-bar__group">
                <span class="site-utility-bar__item">
                    <?= icon('map-pin') ?>
                    <span>Serving <?= e((string) ($_hdrCompany['service_area'] ?? 'Naga City and nearby areas')) ?></span>
                </span>
<?php if ($_hdrHiringLive): ?>
                <a class="site-utility-bar__hiring" href="<?= e(url('/careers')) ?>">
                    <?= icon('briefcase') ?>
                    <span>We&rsquo;re Hiring (<?= e((string) $_hdrOpenJobsCount) ?>)</span>
                </a>
<?php endif; ?>
<?php if (is_preview()): ?>
                <span class="badge badge--preview">Development Preview</span>
<?php endif; ?>
            </div>
        </div>
    </div>

    <header class="site-header" id="site-header">
        <div class="container site-header__inner">
            <a class="site-logo" href="<?= e(url('/')) ?>" aria-label="<?= e((string) $_hdrCompany['name']) ?> &mdash; Powering a brighter, Sustainable future (Home)">
                <picture class="site-logo__mark">
                    <source type="image/webp" srcset="<?= e(asset_url((string) $_hdrBranding['logo_mark'])) ?>">
                    <img class="site-logo__img" src="<?= e(asset_url((string) $_hdrBranding['logo_mark_fallback'])) ?>" alt="<?= e((string) $_hdrCompany['name']) ?> emblem" width="440" height="256" decoding="sync">
                </picture>
                <span class="site-logo__text">
                    <span class="site-logo__name"><?= e((string) $_hdrCompany['name']) ?></span>
                    <span class="site-logo__tagline">Powering a brighter,<br>Sustainable future</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="Primary Navigation">
                <ul class="site-nav__list">
<?php foreach ($_hdrNavItems as $_hdrItem): ?>
<?php $_hdrIsCurrent = ($routeKey === $_hdrItem['key']); ?>
                    <li>
                        <a class="site-nav__link" href="<?= e(url($_hdrItem['path'])) ?>"<?= $_hdrIsCurrent ? ' aria-current="page"' : '' ?>>
                            <?= e($_hdrItem['label']) ?>
                        </a>
                    </li>
<?php endforeach; ?>
                </ul>
            </nav>

            <div class="site-header__actions">
                <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                    <span>Get a Quote</span>
                    <?= icon('arrow-right') ?>
                </a>
            </div>

            <button
                type="button"
                class="menu-toggle"
                id="mobile-menu-toggle"
                aria-expanded="false"
                aria-controls="mobile-nav-drawer"
                aria-label="Open navigation menu"
            >
                <?= icon('menu') ?>
            </button>
        </div>
        <div class="site-header__progress" aria-hidden="true">
            <span class="site-header__progress-bar" id="header-progress-bar"></span>
        </div>
    </header>

    <div class="mobile-drawer" id="mobile-nav-drawer" aria-hidden="true" hidden>
        <div class="mobile-drawer__backdrop" data-drawer-close></div>
        <div class="mobile-drawer__panel" role="dialog" aria-modal="true" aria-label="Mobile Navigation">
            <div>
                <div class="mobile-drawer__top">
                    <a class="site-logo site-logo--drawer" href="<?= e(url('/')) ?>" aria-label="<?= e((string) $_hdrCompany['name']) ?> Home">
                        <picture class="site-logo__mark">
                            <source type="image/webp" srcset="<?= e(asset_url((string) $_hdrBranding['logo_mark'])) ?>">
                            <img class="mobile-drawer__logo" src="<?= e(asset_url((string) $_hdrBranding['logo_mark_fallback'])) ?>" alt="<?= e((string) $_hdrCompany['name']) ?> emblem" width="440" height="256">
                        </picture>
                        <span class="site-logo__text">
                            <span class="site-logo__name"><?= e((string) $_hdrCompany['name']) ?></span>
                            <span class="site-logo__tagline">Powering a brighter,<br>Sustainable future</span>
                        </span>
                    </a>
                    <button type="button" class="menu-toggle" id="mobile-menu-close" aria-label="Close navigation menu" data-drawer-close>
                        <?= icon('x') ?>
                    </button>
                </div>

                <nav class="mobile-drawer__nav" aria-label="Mobile Navigation Links">
<?php foreach ($_hdrNavItems as $_hdrItem): ?>
<?php $_hdrIsCurrent = ($routeKey === $_hdrItem['key']); ?>
                    <a class="mobile-drawer__link" href="<?= e(url($_hdrItem['path'])) ?>"<?= $_hdrIsCurrent ? ' aria-current="page"' : '' ?>>
                        <span><?= e($_hdrItem['label']) ?></span>
                        <?= icon('chevron-right') ?>
                    </a>
<?php endforeach; ?>
<?php if ($_hdrHiringLive): ?>
                    <a class="mobile-drawer__link mobile-drawer__link--hiring" href="<?= e(url('/careers')) ?>"<?= $routeKey === 'careers' ? ' aria-current="page"' : '' ?>>
                        <span>Careers <span class="badge badge--popular">Hiring</span></span>
                        <?= icon('chevron-right') ?>
                    </a>
<?php endif; ?>
                </nav>
            </div>

            <div class="mobile-drawer__footer">
                <a class="btn btn--gold btn--full" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                    <span>Request a Free Quotation</span>
                    <?= icon('arrow-right') ?>
                </a>
                <div class="mobile-drawer__contact">
                    <a class="tabular-nums" href="<?= e((string) $_hdrContact['globe_href']) ?>">
                        <?= icon('phone') ?>
                        <span>Globe: <?= e((string) $_hdrContact['globe_display']) ?></span>
                    </a>
                    <a class="tabular-nums" href="<?= e((string) $_hdrContact['smart_href']) ?>">
                        <?= icon('phone') ?>
                        <span>Smart: <?= e((string) $_hdrContact['smart_display']) ?></span>
                    </a>
<?php if (!empty($_hdrContact['landline_display']) && !empty($_hdrContact['landline_href'])): ?>
                    <a class="tabular-nums" href="<?= e((string) $_hdrContact['landline_href']) ?>">
                        <?= icon('phone') ?>
                        <span>Landline: <?= e((string) $_hdrContact['landline_display']) ?></span>
                    </a>
<?php endif; ?>
                    <a href="mailto:<?= e((string) $_hdrContact['email']) ?>">
                        <?= icon('mail') ?>
                        <span><?= e((string) $_hdrContact['email']) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <main id="main-content" tabindex="-1">

<?php
declare(strict_types=1);

$servicesData = load_content('services');
$activeServices = array_values(array_filter($servicesData['items'] ?? [], static fn(array $s): bool => !empty($s['enabled'])));

$extraSchemas = [];
foreach ($activeServices as $svc) {
    $extraSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'serviceType' => (string) $svc['name'],
        'description' => (string) $svc['summary'],
        'provider' => [
            '@id' => absolute_url('/') . '#organization',
        ],
        'areaServed' => [
            '@type' => 'AdministrativeArea',
            'name' => 'Naga City and nearby areas, Camarines Sur, Philippines',
        ],
    ];
}

$showCtaBand = true;
require APP_PATH . '/includes/header.php';
?>
        <!-- Split Editorial Hero -->
        <section class="page-hero" aria-labelledby="services-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Services</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">Turnkey Solar EPC</span>
                        <h1 id="services-hero-heading" class="page-hero__title">Solar Energy Services &amp; Engineering</h1>
                        <p class="page-hero__lead">Established in 2018, JASOLAR designs and installs residential solar, commercial solar EPC (15 kW–500 kW+), and LiFePO4 battery storage systems in Naga City and nearby areas.</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Service overview">
                        <h2 class="page-hero__aside-title">Service Scope</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('home') ?><span>Residential Hybrid &amp; Grid-Tie Solar</span></li>
                            <li><?= icon('building-2') ?><span>Commercial &amp; Industrial Solar EPC</span></li>
                            <li><?= icon('battery-charging') ?><span>LiFePO4 Battery Storage Systems</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Service Category Subnav -->
        <nav class="packages-subnav" aria-label="Service categories">
            <div class="container packages-subnav__inner">
<?php foreach ($activeServices as $svc): ?>
                <a class="packages-subnav__link" href="#<?= e((string) $svc['slug']) ?>"><?= e((string) $svc['short_title']) ?></a>
<?php endforeach; ?>
                <a class="packages-subnav__link" href="<?= e(url('/packages')) ?>">Compare Turnkey Packages &rarr;</a>
            </div>
        </nav>

        <!-- Distinct Alternating Service Sections -->
<?php foreach ($activeServices as $idx => $service): ?>
<?php
    $isDark = ($idx === 1);
    $isWarm = ($idx === 2);
    $sectionClass = $isDark ? 'section section--navy' : ($isWarm ? 'section section--ivory' : 'section section--silver');
    $isReversed = ($idx % 2 === 1);
?>
        <section id="<?= e((string) $service['slug']) ?>" class="<?= $sectionClass ?>" aria-labelledby="svc-heading-<?= e((string) $service['slug']) ?>">
            <div class="container">
                <article class="solution-feature<?= $isReversed ? ' solution-feature--reversed' : '' ?>" data-animate="reveal">
                    <div class="solution-feature__media" data-animate="media-reveal">
                        <?= render_picture((string) $service['image_key'], (string) $service['image_alt'], [
                            'priority' => ($idx === 0),
                            'sizes' => '(max-width: 959px) 100vw, 620px',
                            'img_class' => 'media-cover',
                        ]) ?>
                        <span class="media-tag tabular-nums"><?= e(sprintf('%02d', $idx + 1)) ?> &middot; <?= e((string) $service['short_title']) ?></span>
                    </div>
                    <div class="solution-feature__body">
                        <span class="eyebrow<?= $isDark ? ' eyebrow--light' : '' ?>"><?= e((string) $service['short_title']) ?></span>
                        <h2 id="svc-heading-<?= e((string) $service['slug']) ?>"><?= e((string) $service['name']) ?></h2>
                        <p class="section-lead"><?= e((string) $service['tagline']) ?></p>
                        <p class="solution-feature__desc"><?= e((string) $service['description']) ?></p>
                        <ul class="solution-feature__list">
<?php foreach ($service['highlights'] ?? [] as $highlight): ?>
                            <li>
                                <?= icon('check-circle') ?>
                                <span><?= e((string) $highlight) ?></span>
                            </li>
<?php endforeach; ?>
                        </ul>
                        <div class="solution-feature__actions">
                            <a class="btn btn--gold" href="<?= e(url('/request-quote?package=' . ($service['quote_package'] ?? 'general-consultation'))) ?>" data-cta="quote">
                                <span><?= e((string) $service['cta_label']) ?></span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="link-arrow" href="<?= e(url('/packages')) ?>">
                                <span>Compare Turnkey Packages</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </section>
<?php endforeach; ?>

        <!-- Packages & Consultation Banner -->
        <section class="section section--ocean" aria-labelledby="services-packages-preview-heading">
            <div class="container">
                <div class="projects-empty-showcase" data-animate="reveal">
                    <div class="projects-empty-showcase__media">
                        <?= render_picture('solar-consultation', 'Illustrative solar consultation reviewing site layout and property energy profile', [
                            'sizes' => '(max-width: 859px) 100vw, 620px',
                            'img_class' => 'media-cover',
                        ]) ?>
                    </div>
                    <div class="projects-empty-showcase__body">
                        <span class="eyebrow eyebrow--light">Turnkey Packages</span>
                        <h2 id="services-packages-preview-heading">Browse Turnkey Hybrid &amp; Grid-Tie Packages</h2>
                        <p>Compare our 3.7 kW to 10 kW+ Hybrid and Grid-Tie system configurations alongside custom 15 kW–500 kW+ commercial, agricultural farm, and off-grid EPC solutions.</p>
                        <div class="hero__actions">
                            <a class="btn btn--gold" href="<?= e(url('/packages')) ?>">
                                <span>View Solar Packages</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="btn btn--outline-light" href="<?= e(url('/request-quote?package=general-consultation')) ?>" data-cta="quote">
                                <span>Schedule Free Audit</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

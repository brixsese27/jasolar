<?php
declare(strict_types=1);

$companyContent = load_content('company');
$servicesData = load_content('services');
$packagesContent = load_content('packages');
$projectsData = load_content('projects');
$faqItems = load_content('faq');

$siteCompany = site_config('company', []);
$activeServices = array_values(array_filter($servicesData['items'] ?? [], static fn(array $s): bool => !empty($s['enabled'])));
$verifiedProjects = $projectsData['verified'] ?? [];
$featuredVerified = array_values(array_filter($verifiedProjects, static fn(array $p): bool => !empty($p['featured'])));
$homeVerifiedProjects = array_slice(!empty($featuredVerified) ? $featuredVerified : $verifiedProjects, 0, 3);
$showPreviewProjects = !empty(site_config('features.show_preview_projects')) && empty($verifiedProjects) && is_preview();
$displayProjects = !empty($homeVerifiedProjects) ? $homeVerifiedProjects : ($showPreviewProjects ? ($projectsData['preview_samples'] ?? []) : []);

$heroVideo = site_config('media.hero_video', []);
$heroPosterKey = (string) ($heroVideo['poster_key'] ?? ($companyContent['hero']['image_key'] ?? 'hero-solar-drone'));
$heroDesktopVideo = !empty($heroVideo['desktop_src']) ? asset_url((string) $heroVideo['desktop_src']) : '';
$heroMobileVideo = !empty($heroVideo['mobile_src']) ? asset_url((string) $heroVideo['mobile_src']) : $heroDesktopVideo;
$heroPosterUrl = ($heroPosterInfo = media_info($heroPosterKey)) !== null ? asset_url((string) $heroPosterInfo['src']) : '';
$familyLifestyle = $companyContent['family_lifestyle'] ?? [];

$preloadHero = true;
$heroPreloadKey = $heroPosterKey;
$showCtaBand = true;

$extraSchemas = build_local_business_schemas();
$homeFaqSchema = build_faq_schema($faqItems);
if ($homeFaqSchema !== null) {
    $extraSchemas[] = $homeFaqSchema;
}

require APP_PATH . '/includes/header.php';
$hero = $companyContent['hero'] ?? [];
$aboutOfficial = $companyContent['about_official'] ?? [];
?>

        <section class="hero" aria-labelledby="hero-heading">
            <div class="hero__media">
                <?= render_picture($heroPosterKey, (string) ($hero['image_alt'] ?? 'Illustrative aerial drone view of a sunlit rooftop solar array'), [
                    'priority' => true,
                    'sizes' => '100vw',
                    'class' => 'hero__poster-fallback',
                    'img_class' => 'media-cover object-pos-center',
                ]) ?>
                <video
                    class="hero__video"
                    id="hero-showcase-video"
                    autoplay
                    muted
                    loop
                    playsinline
                    webkit-playsinline="true"
                    preload="none"
                    aria-hidden="true"
<?php if ($heroPosterUrl !== ''): ?>
                    poster="<?= e($heroPosterUrl) ?>"
<?php endif; ?>
                    data-src-desktop="<?= e($heroDesktopVideo) ?>"
                    data-src-mobile="<?= e($heroMobileVideo) ?>"
                ></video>
            </div>
            <div class="hero__scrim" aria-hidden="true"></div>

            <div class="container hero__inner">
                <div class="hero__content">
                    <span class="eyebrow eyebrow--light" data-animate="hero-item"><?= e((string) ($hero['eyebrow'] ?? 'Turnkey Solar EPC · Established 2018')) ?></span>
                    <h1 id="hero-heading" class="hero__title" data-animate="hero-item"><?= nl2br(e(str_replace('. ', ". \n", (string) ($hero['headline'] ?? 'Powering Better Lives. Building a Brighter Future.'))), false) ?></h1>
                    <p class="hero__lead" data-animate="hero-item"><?= e((string) ($hero['subheadline'] ?? '')) ?></p>
                    <div class="hero__actions" data-animate="hero-item">
                        <a class="btn btn--gold btn--lg" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                            <span><?= e((string) ($hero['primary_cta'] ?? 'Get a Free Custom Quote')) ?></span>
                            <?= icon('arrow-right') ?>
                        </a>
                        <a class="btn btn--outline-light btn--lg" href="<?= e(url('/packages')) ?>">
                            <span><?= e((string) ($hero['secondary_cta'] ?? 'Explore Solar Packages')) ?></span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                    <div class="hero__location" data-animate="hero-item">
                        <span class="hero__location-pin">
                            <?= icon('map-pin') ?>
                            <span>Serving <?= e((string) ($siteCompany['service_area'] ?? 'Camarines Sur, Camarines Norte & Albay Provinces')) ?></span>
                        </span>
                        <span><?= e((string) ($siteCompany['service_cities'] ?? 'Daet, Naga City, Iriga City & Legazpi City')) ?></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="credibility-strip" aria-label="Corporate credibility overview">
            <div class="container">
                <div class="credibility-strip__grid">
                    <div class="credibility-strip__item" data-animate="credibility-item">
                        <span class="credibility-strip__icon"><?= icon('clipboard-check') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Complete In-House Execution</strong>
                            <span class="credibility-strip__sub">PRC &amp; PEE licensed engineers, TESDA-certified installers &amp; 24/7 monitoring</span>
                        </div>
                    </div>
                    <div class="credibility-strip__item" data-animate="credibility-item">
                        <span class="credibility-strip__icon"><?= icon('battery-charging') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Hybrid &amp; Grid-Tie Packages</strong>
                            <span class="credibility-strip__sub">3.7 kW–10 kW+ residential tiers plus 15 kW–500 kW+ custom EPC</span>
                        </div>
                    </div>
                    <div class="credibility-strip__item" data-animate="credibility-item">
                        <span class="credibility-strip__icon"><?= icon('shield-check') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Fixed, Transparent Pricing</strong>
                            <span class="credibility-strip__sub">Upfront engineering proposals &amp; indicative ROI clarity after inspection</span>
                        </div>
                    </div>
                    <div class="credibility-strip__item" data-animate="credibility-item">
                        <span class="credibility-strip__icon"><?= icon('award') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Government-Registered EPC</strong>
                            <span class="credibility-strip__sub">Established 2018 &middot; Offices in Naga City &amp; Sipocot</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section section--navy section--compact" aria-labelledby="family-lifestyle-heading">
            <div class="container">
                <article class="family-showcase" data-animate="reveal">
                    <div class="family-showcase__media" data-animate="media-reveal">
                        <?= render_picture((string) ($familyLifestyle['image_key'] ?? 'solar-family-lifestyle'), (string) ($familyLifestyle['image_alt'] ?? 'Illustrative lifestyle photograph of a smiling Filipino family relaxing at home with a rooftop solar array visible outside'), [
                            'loading' => 'lazy',
                            'sizes' => '(max-width: 959px) calc(100vw - 40px), 720px',
                            'img_class' => 'media-cover object-pos-family',
                        ]) ?>
                    </div>
                    <div class="family-showcase__panel">
                        <span class="eyebrow eyebrow--light"><?= e((string) ($familyLifestyle['eyebrow'] ?? 'Energy for Everyday Life')) ?></span>
                        <h2 id="family-lifestyle-heading" class="family-showcase__title"><?= e((string) ($familyLifestyle['heading'] ?? 'More Power. More Peace of Mind.')) ?></h2>
                        <p class="family-showcase__desc"><?= e((string) ($familyLifestyle['description'] ?? '')) ?></p>
                        <ul class="family-highlights" data-animate="stagger-group">
<?php foreach ($familyLifestyle['highlights'] ?? [] as $item): ?>
                            <li class="family-highlight" data-animate="stagger-item">
                                <?= icon((string) ($item['icon'] ?? 'check-circle')) ?>
                                <span><?= e((string) ($item['label'] ?? '')) ?></span>
                            </li>
<?php endforeach; ?>
                        </ul>
                        <div class="family-showcase__actions">
                            <a class="btn btn--gold" href="<?= e(url((string) ($familyLifestyle['cta_href'] ?? '/services#residential-solar'))) ?>">
                                <span><?= e((string) ($familyLifestyle['cta_label'] ?? 'Explore Residential Solar')) ?></span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section class="section section--ivory" aria-labelledby="value-heading">
            <div class="container">
                <div class="about-intro-split">
                    <div data-animate="reveal">
                        <span class="eyebrow">Why Choose JASOLAR</span>
                        <h2 id="value-heading"><?= e((string) ($aboutOfficial['heading'] ?? 'Powering Bicol with Clean, Reliable Energy')) ?></h2>
                        <p class="section-lead"><?= e((string) ($siteCompany['short_description'] ?? '')) ?></p>
                        <p><?= e(rtrim((string) ($aboutOfficial['accountability_lead'] ?? ''), ': ') . '.') ?></p>
                        <div class="value-badge-plaque">
                            <strong class="value-badge-plaque__year">Est. 2018</strong>
                            <span class="value-badge-plaque__text">PRC &amp; PEE Licensed Engineers &amp;<br>TESDA-Certified Installers</span>
                        </div>
                        <div class="hero__actions">
                            <a class="btn btn--primary" href="<?= e(url('/about')) ?>">
                                <span>Read Our Company Story</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>

                    <figure class="about-intro-media" data-animate="media-reveal">
                        <?= render_picture('hero-solar', 'Illustrative architectural rooftop solar photovoltaic installation at sunrise', [
                            'loading' => 'lazy',
                            'sizes' => '(max-width: 959px) 100vw, 580px',
                            'img_class' => 'media-cover object-pos-center',
                        ]) ?>
                        <span class="media-tag">Turnkey Solar EPC &middot; Est. 2018</span>
                    </figure>
                </div>

                <div class="value-grid" data-animate="stagger-group">
<?php foreach (array_values($companyContent['value_pillars'] ?? []) as $idx => $pillar): ?>
                    <article class="value-cell" data-animate="stagger-item">
                        <div class="value-cell__top">
                            <div class="value-cell__icon"><?= icon((string) $pillar['icon']) ?></div>
                            <span class="value-cell__index tabular-nums"><?= e(sprintf('%02d', $idx + 1)) ?></span>
                        </div>
                        <h3 class="value-cell__title"><?= e((string) $pillar['title']) ?></h3>
                        <p class="value-cell__desc"><?= e((string) $pillar['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="section section--ocean" aria-labelledby="home-packages-heading">
            <div class="container">
                <div class="home-pkg-header" data-animate="reveal">
                    <div class="section-header">
                        <span class="eyebrow eyebrow--light">Turnkey Solar Packages</span>
                        <h2 id="home-packages-heading">Engineered Packages &amp; Custom Solar EPC</h2>
                        <p class="section-lead">From 3.7 kW to 10 kW+ residential packages to custom 15 kW–500 kW+ commercial, agricultural farm, and off-grid EPC installations.</p>
                    </div>
                    <div class="home-pkg-header__cta">
                        <a class="btn btn--gold" href="<?= e(url('/packages')) ?>">
                            <span>Compare All Solar Packages</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>

                <div class="home-pkg-grid" data-animate="stagger-group">
                    <article class="home-pkg-card home-pkg-card--featured" data-animate="stagger-item">
                        <div class="home-pkg-card__media">
                            <?= render_picture('hybrid-solar-system', 'Illustrative hybrid solar inverter and LiFePO4 battery unit', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 959px) 100vw, 420px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="home-pkg-card__body">
                            <span class="badge badge--popular">3.7 kW &ndash; 10 kW+ Tiers</span>
                            <h3>Hybrid Solar Packages</h3>
                            <p>Grid + LiFePO4 battery backup for homes seeking lower monthly bills and essential appliance continuity during brownouts and typhoons.</p>
                            <div class="home-pkg-card__footer">
                                <a class="link-arrow" href="<?= e(url('/packages#hybrid-packages')) ?>">
                                    <span>View Hybrid tiers</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>

                    <article class="home-pkg-card" data-animate="stagger-item">
                        <div class="home-pkg-card__media">
                            <?= render_picture('grid-tie-solar-system', 'Illustrative grid-tie solar inverter and AC/DC protection setup', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 959px) 100vw, 420px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="home-pkg-card__body">
                            <span class="badge badge--on-dark">3.7 kW &ndash; 10 kW Tiers</span>
                            <h3>Grid-Tie Solar Packages</h3>
                            <p>Maximum daytime savings without batteries, including CASURECO, CANORECO, and ALECO net-metering application assistance.</p>
                            <div class="home-pkg-card__footer">
                                <a class="link-arrow" href="<?= e(url('/packages#grid-tie-packages')) ?>">
                                    <span>View Grid-Tie tiers</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>

                    <article class="home-pkg-card" data-animate="stagger-item">
                        <div class="home-pkg-card__media">
                            <?= render_picture('solar-farm-epc', 'Illustrative commercial and agricultural farm solar rooftop installation', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 959px) 100vw, 420px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="home-pkg-card__body">
                            <span class="badge badge--on-dark">15 kW &ndash; 500 kW+ EPC</span>
                            <h3>Commercial, Farm &amp; Off-Grid EPC</h3>
                            <p>Custom-engineered systems for commercial buildings, poultry and rice farms, solar pumping, and standalone off-grid properties.</p>
                            <div class="home-pkg-card__footer">
                                <a class="link-arrow" href="<?= e(url('/packages#custom-epc')) ?>">
                                    <span>Explore Custom EPC</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="section section--silver" aria-labelledby="solutions-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow">Core Capabilities</span>
                    <h2 id="solutions-heading">Tailored Solar Energy Solutions</h2>
                    <p class="section-lead">From residential rooftops to commercial facilities and LiFePO4 battery storage, every installation is designed around real electrical demand.</p>
                </div>

                <div class="solutions-stack">
<?php foreach ($activeServices as $idx => $service): ?>
<?php $isReversed = ($idx % 2 === 1); ?>
                    <article class="solution-feature<?= $isReversed ? ' solution-feature--reversed' : '' ?>" data-animate="reveal">
                        <div class="solution-feature__media" data-animate="media-reveal">
                            <?= render_picture((string) $service['image_key'], (string) $service['image_alt'], [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 959px) 100vw, 620px',
                                'img_class' => 'media-cover',
                            ]) ?>
                            <span class="media-tag tabular-nums"><?= e(sprintf('%02d', $idx + 1)) ?> &middot; <?= e((string) $service['short_title']) ?></span>
                        </div>
                        <div class="solution-feature__body">
                            <span class="eyebrow"><?= e((string) $service['short_title']) ?></span>
                            <h3 class="solution-feature__title"><?= e((string) $service['name']) ?></h3>
                            <p class="solution-feature__desc"><?= e((string) $service['description']) ?></p>
                            <ul class="solution-feature__list">
<?php foreach (array_slice($service['highlights'] ?? [], 0, 3) as $item): ?>
                                <li>
                                    <?= icon('check-circle') ?>
                                    <span><?= e((string) $item) ?></span>
                                </li>
<?php endforeach; ?>
                            </ul>
                            <div class="solution-feature__actions">
                                <a class="btn btn--primary btn--sm" href="<?= e(url('/request-quote?package=' . ($service['quote_package'] ?? 'general-consultation'))) ?>" data-cta="quote">
                                    <span><?= e((string) $service['cta_label']) ?></span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="link-arrow" href="<?= e(url('/services#' . $service['slug'])) ?>">
                                    <span>Explore solution details</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="section section--navy" aria-labelledby="epc-heading">
            <div class="container">
                <div class="epc-split">
                    <div data-animate="reveal">
                        <span class="eyebrow eyebrow--light">Turnkey Solar EPC</span>
                        <h2 id="epc-heading"><?= e((string) ($companyContent['epc_overview']['title'] ?? 'Turnkey Solar EPC Built for Long-Term Performance')) ?></h2>
                        <p class="section-lead"><?= e((string) ($companyContent['epc_overview']['lead'] ?? '')) ?></p>
                        <div class="hero__actions">
                            <a class="btn btn--gold" href="<?= e(url('/about')) ?>">
                                <span>About JASOLAR</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="btn btn--outline-light" href="<?= e(url('/packages#package-inclusions')) ?>">
                                <span>See Package Inclusions</span>
                            </a>
                        </div>
                    </div>

                    <div class="epc-media" data-animate="media-reveal">
                        <?= render_picture('solar-engineers', 'Illustrative solar engineering inspection of rooftop photovoltaic panels', [
                            'loading' => 'lazy',
                            'sizes' => '(max-width: 959px) 100vw, 620px',
                            'img_class' => 'media-cover object-pos-top',
                        ]) ?>
                    </div>
                </div>

                <div class="epc-pillars" data-animate="stagger-group">
<?php foreach (array_values($companyContent['epc_overview']['pillars'] ?? []) as $idx => $pillar): ?>
                    <article class="epc-pillar" data-animate="stagger-item">
                        <div class="epc-pillar__head">
                            <span class="epc-pillar__code" aria-hidden="true"><?= e((string) $pillar['code']) ?></span>
                            <span class="epc-pillar__phase tabular-nums">Phase <?= e(sprintf('%02d', $idx + 1)) ?></span>
                        </div>
                        <h3 class="epc-pillar__title"><?= e((string) $pillar['name']) ?></h3>
                        <p class="epc-pillar__desc"><?= e((string) $pillar['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>

                <div class="epc-pillars" data-animate="reveal">
                    <div class="section-header" id="approach-heading">
                        <span class="eyebrow eyebrow--light">Installation Workflow</span>
                        <h3><?= e((string) ($companyContent['approach']['title'] ?? 'How a Solar Project Moves Forward')) ?></h3>
                        <p class="section-lead"><?= e((string) ($companyContent['approach']['lead'] ?? '')) ?></p>
                    </div>
                </div>

                <div class="process-track" data-animate="stagger-group">
                    <div class="process-track__line" aria-hidden="true">
                        <div class="process-track__progress" data-animate="process-line"></div>
                    </div>
<?php foreach ($companyContent['approach']['steps'] ?? [] as $step): ?>
                    <article class="process-step" data-animate="stagger-item">
                        <span class="process-step__num tabular-nums"><?= e((string) $step['step']) ?></span>
                        <h3 class="process-step__title"><?= e((string) $step['title']) ?></h3>
                        <p class="process-step__desc"><?= e((string) $step['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>

                <div class="process-media-pair" data-animate="reveal">
                    <figure class="process-media-box">
                        <div class="process-media-box__frame">
                            <?= render_picture('solar-consultation', 'Illustrative solar consultation reviewing rooftop array layout on laptop', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 767px) 100vw, 480px',
                                'img_class' => 'media-cover object-pos-top',
                            ]) ?>
                        </div>
                        <figcaption class="process-media-box__caption">Illustrative consultation &amp; rooftop layout review prior to system design.</figcaption>
                    </figure>
                    <figure class="process-media-box">
                        <div class="process-media-box__frame">
                            <?= render_picture('solar-installation', 'Illustrative solar photovoltaic installation team mounting rooftop solar panels', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 767px) 100vw, 680px',
                                'img_class' => 'media-cover object-pos-top',
                            ]) ?>
                        </div>
                        <figcaption class="process-media-box__caption">Illustrative rooftop photovoltaic array mounting and commissioning workflow.</figcaption>
                    </figure>
                </div>
            </div>
        </section>

<?php if (!empty($displayProjects)): ?>
        <section class="section section--ocean" aria-labelledby="projects-heading">
            <div class="container">
                <div class="home-pkg-header" data-animate="reveal">
                    <div class="section-header">
                        <span class="eyebrow eyebrow--light"><?= !empty($verifiedProjects) ? 'Completed Installations' : 'Portfolio Architecture' ?></span>
                        <h2 id="projects-heading">Solar Project Portfolio</h2>
                        <p class="section-lead">
<?php if (!empty($verifiedProjects)): ?>
                            Verified residential and commercial solar installations engineered, mounted, and commissioned by JASOLAR across Camarines Sur and the Bicol Region.
<?php else: ?>
                            Illustrative layout previews demonstrating how verified JASOLAR installations will be showcased upon client photo confirmation.
<?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <a class="btn btn--outline-light" href="<?= e(url('/projects')) ?>">
                            <span>Explore Portfolio Page</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>

                <div class="project-showcase" data-animate="reveal">
<?php foreach ($displayProjects as $proj): ?>
<?php
    $projGallery = is_array($proj['gallery'] ?? null) ? array_values($proj['gallery']) : [];
    $isCaseStudy = (($proj['layout'] ?? '') === 'case-study' || !empty($projGallery));
?>
<?php if ($isCaseStudy && !empty($projGallery)): ?>
<?php
    $projId = (string) ($proj['id'] ?? 'featured-project');
    $projTitle = (string) ($proj['title'] ?? 'Solar Project');
    $projLocation = (string) ($proj['location'] ?? '');
    $projCategory = (string) ($proj['category'] ?? '');
    $primaryPhoto = $projGallery[0];
    $secondaryPhotos = array_slice($projGallery, 1, 4);
    $totalPhotos = count($projGallery);
    $projUrl = url('/projects#' . $projId);
    $quotePackage = (string) ($proj['quote_package'] ?? 'general-consultation');
    $quoteCtaLabel = (string) ($proj['quote_cta_label'] ?? 'Request a Similar Quote');
    $specs = is_array($proj['specs'] ?? null) ? $proj['specs'] : [];
?>
                    <article class="project-case">
                        <div class="project-case__gallery">
                            <div class="project-case__stage">
                                <a class="project-lightbox-trigger project-case__stage-trigger" href="<?= e($projUrl) ?>" aria-label="<?= e(($primaryPhoto['label'] ?? 'Aerial Overview') . ' — ' . $totalPhotos . ' Photos Open Gallery for ' . $projTitle) ?>">
                                    <?= render_media_image((string) ($primaryPhoto['image_key'] ?? $proj['image_key'] ?? ''), (string) ($primaryPhoto['image_path'] ?? $proj['image_path'] ?? ''), (string) ($primaryPhoto['alt'] ?? $proj['image_alt']), [
                                        'loading' => 'lazy',
                                        'sizes' => '(max-width: 1023px) 100vw, 720px',
                                        'img_class' => 'media-cover',
                                    ]) ?>
                                    <span class="project-case__stage-scrim" aria-hidden="true"></span>
                                    <span class="project-case__stage-bar" aria-hidden="true">
                                        <span class="project-case__stage-label"><?= e((string) ($primaryPhoto['label'] ?? 'Aerial Overview')) ?></span>
                                        <span class="project-lightbox-hint">
                                            <?= icon('maximize-2') ?>
                                            <span class="tabular-nums"><?= $totalPhotos ?> Photos &middot; Open Gallery</span>
                                        </span>
                                    </span>
                                </a>
                            </div>
<?php if (!empty($secondaryPhotos)): ?>
                            <div class="project-case__thumbs">
<?php foreach ($secondaryPhotos as $photo): ?>
                                <a class="project-thumb" href="<?= e($projUrl) ?>" aria-label="View <?= e((string) ($photo['label'] ?? 'project photo')) ?> in the <?= e($projTitle) ?> gallery">
                                    <?= render_media_image((string) ($photo['image_key'] ?? ''), (string) ($photo['image_path'] ?? ''), (string) ($photo['alt'] ?? $projTitle), [
                                        'loading' => 'lazy',
                                        'sizes' => '(max-width: 559px) 48vw, (max-width: 1023px) 24vw, 190px',
                                        'img_class' => 'media-cover',
                                    ]) ?>
                                    <span class="project-thumb__overlay" aria-hidden="true">
                                        <span class="project-thumb__label"><?= e((string) ($photo['label'] ?? 'View')) ?></span>
                                    </span>
                                </a>
<?php endforeach; ?>
                            </div>
<?php endif; ?>
                        </div>

                        <div class="project-case__content">
                            <div class="project-case__head">
                                <div class="project-case__badges">
                                    <span class="project-verified-badge">
                                        <?= icon('shield-check') ?>
                                        <span>Completed Installation</span>
                                    </span>
<?php if ($projCategory !== ''): ?>
                                    <span class="project-cat-pill"><?= e($projCategory) ?></span>
<?php endif; ?>
                                </div>
                                <h3 class="project-case__title"><?= e($projTitle) ?></h3>
<?php if ($projLocation !== ''): ?>
                                <p class="project-case__location">
                                    <?= icon('map-pin') ?>
                                    <span><?= e($projLocation) ?></span>
                                </p>
<?php endif; ?>
                            </div>

<?php if (!empty($specs)): ?>
                            <dl class="project-case__specs">
<?php foreach ($specs as $spec): ?>
                                <div class="project-spec">
                                    <dt class="project-spec__label"><?= e((string) ($spec['label'] ?? '')) ?></dt>
                                    <dd class="project-spec__value"><?= e((string) ($spec['value'] ?? '')) ?></dd>
                                </div>
<?php endforeach; ?>
                            </dl>
<?php endif; ?>

                            <p class="project-case__desc"><?= e((string) ($proj['description'] ?? '')) ?></p>

                            <div class="project-case__actions">
                                <a class="btn btn--gold btn--sm" href="<?= e($projUrl) ?>">
                                    <span>View <?= $totalPhotos ?>-Photo Gallery</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="btn btn--outline-light btn--sm" href="<?= e(url('/request-quote?package=' . rawurlencode($quotePackage))) ?>" data-cta="quote">
                                    <span><?= e($quoteCtaLabel) ?></span>
                                </a>
                            </div>
                        </div>
                    </article>
<?php elseif (($proj['layout'] ?? 'wide') === 'panoramic'): ?>
                    <article class="project-panoramic">
                        <div class="project-panoramic__media">
                            <?= render_media_image((string) ($proj['image_key'] ?? ''), (string) ($proj['image_path'] ?? ''), (string) $proj['image_alt'], [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 767px) 100vw, 1280px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="project-card__body project-card__body--split">
                            <div>
                                <div class="project-card__meta">
<?php if (!empty($proj['is_illustrative'])): ?>
                                    <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
                                    <span><?= e((string) $proj['category']) ?></span>
                                    <span>&bull;</span>
                                    <span><?= e((string) $proj['project_type']) ?></span>
<?php if (!empty($proj['capacity'])): ?>
                                    <span>&bull;</span>
                                    <span><?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['location']) && empty($proj['is_illustrative'])): ?>
                                    <span>&bull;</span>
                                    <span><?= e((string) $proj['location']) ?></span>
<?php endif; ?>
                                </div>
                                <h3 class="project-card__title"><?= e((string) $proj['title']) ?></h3>
                                <p class="project-card__desc"><?= e((string) $proj['description']) ?></p>
                            </div>
                            <div>
                                <a class="btn btn--gold btn--sm" href="<?= e(url('/projects')) ?>">
                                    <span>Inspect Portfolio</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php else: ?>
                    <article class="project-wide-row">
                        <div class="project-wide-row__media">
                            <?= render_media_image((string) ($proj['image_key'] ?? ''), (string) ($proj['image_path'] ?? ''), (string) $proj['image_alt'], [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 899px) 100vw, 620px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="project-wide-row__body">
                            <div class="project-card__meta">
<?php if (!empty($proj['is_illustrative'])): ?>
                                <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
                                <span><?= e((string) $proj['category']) ?></span>
                                <span>&bull;</span>
                                <span><?= e((string) $proj['project_type']) ?></span>
<?php if (!empty($proj['capacity'])): ?>
                                <span>&bull;</span>
                                <span><?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['location']) && empty($proj['is_illustrative'])): ?>
                                <span>&bull;</span>
                                <span><?= e((string) $proj['location']) ?></span>
<?php endif; ?>
                            </div>
                            <h3 class="project-card__title"><?= e((string) $proj['title']) ?></h3>
                            <p class="project-card__desc"><?= e((string) $proj['description']) ?></p>
                            <div class="hero__actions">
                                <a class="link-arrow" href="<?= e(url('/projects')) ?>">
                                    <span>View full portfolio layout</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php endif; ?>
<?php endforeach; ?>
                </div>
            </div>
        </section>
<?php elseif (is_production()): ?>
        <section class="section section--ocean" aria-labelledby="projects-heading">
            <div class="container">
                <div class="projects-empty-showcase" data-animate="reveal">
                    <div class="projects-empty-showcase__media">
                        <?= render_picture('hero-solar-drone', 'Illustrative aerial solar photovoltaic concept in tropical light', [
                            'loading' => 'lazy',
                            'sizes' => '(max-width: 899px) 100vw, 680px',
                            'img_class' => 'media-cover object-pos-center',
                        ]) ?>
                    </div>
                    <div class="projects-empty-showcase__body">
                        <span class="eyebrow eyebrow--light">Custom Site Planning</span>
                        <h2 id="projects-heading">Engineered for Homes, Businesses &amp; Farms Across Bicol</h2>
                        <p>Verified JASOLAR project photography and case specs are being compiled for publication. Meanwhile, our engineers prepare tailored hybrid, grid-tie, and custom EPC proposals based on an on-site load audit in Naga City and nearby areas.</p>
                        <div class="hero__actions">
                            <a class="btn btn--gold" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                                <span>Get a Free Custom Quote</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="btn btn--outline-light" href="<?= e(url('/projects')) ?>">
                                <span>Project Capabilities</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>

<?php
$credentialSectionOptions = [
    'section_id' => 'credentials',
    'heading_id' => 'credentials-heading',
    'surface' => 'silver',
];
require APP_PATH . '/includes/credentials-section.php';

$testimonialSectionOptions = [
    'mode' => 'carousel',
    'section_id' => 'testimonials',
    'heading_id' => 'testimonials-heading',
];
require APP_PATH . '/includes/testimonials-section.php';
?>

        <section class="section section--navy coverage-band" id="service-coverage" aria-labelledby="coverage-heading">
            <div class="container coverage-band__grid">
                <div class="coverage-band__intro" data-animate="reveal">
                    <h2 id="coverage-heading">Serving Camarines Sur, Camarines Norte &amp; Albay Provinces</h2>
                    <p class="coverage-band__lead">Our in-house PRC/PEE licensed engineers and TESDA-certified crews conduct on-site load audits, typhoon-rated installations, and net-metering coordination across Daet, Naga City, Iriga City, Legazpi City, and surrounding Bicol municipalities.</p>
                    <div class="coverage-band__actions">
                        <a class="btn btn--gold" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                            <span>Schedule a Free On-Site Audit</span>
                            <?= icon('arrow-right') ?>
                        </a>
                        <a class="btn btn--outline-light" href="<?= e(url('/contact')) ?>">
                            <span>View Office Locations</span>
                        </a>
                    </div>
                </div>

                <dl class="coverage-ledger" data-animate="reveal">
                    <div class="coverage-ledger__row">
                        <dt>Provinces Covered</dt>
                        <dd>Camarines Sur &middot; Camarines Norte &middot; Albay</dd>
                    </div>
                    <div class="coverage-ledger__row">
                        <dt>Key Service Hubs</dt>
                        <dd>Daet &middot; Naga City &middot; Iriga City &middot; Legazpi City</dd>
                    </div>
                    <div class="coverage-ledger__row">
                        <dt>Physical Offices</dt>
                        <dd>17 Dayangdang, Naga City &middot; 26 Malubago, Sipocot</dd>
                    </div>
                    <div class="coverage-ledger__row">
                        <dt>Utility Net-Metering</dt>
                        <dd>CASURECO &middot; CANORECO &middot; ALECO</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="section section--ivory" aria-labelledby="faq-heading">
            <div class="container faq-split">
                <div class="faq-split__intro" data-animate="reveal">
                    <span class="eyebrow">Common Questions</span>
                    <h2 id="faq-heading">Frequently Asked Questions</h2>
                    <p class="section-lead">Straightforward answers on solar photovoltaic systems, battery storage, and how custom quotations are prepared.</p>

                    <div class="faq-support-card">
                        <h3>Need a Property-Specific Answer?</h3>
                        <p class="form-hint">Every roof and electrical load is unique. Speak directly with our engineers or request a free on-site load audit.</p>
                        <div class="solution-feature__actions">
                            <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                                <span>Get a Free Custom Quote</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="accordion" data-accordion data-animate="reveal">
<?php foreach ($faqItems as $faq): ?>
<?php
    $btnId = 'faq-trigger-' . $faq['id'];
    $panelId = 'faq-panel-' . $faq['id'];
?>
                    <div class="accordion__item">
                        <h3 class="accordion__heading">
                            <button type="button" class="accordion__trigger" id="<?= e($btnId) ?>" aria-expanded="false" aria-controls="<?= e($panelId) ?>">
                                <span><?= e((string) $faq['question']) ?></span>
                                <?= icon('chevron-down', 'accordion__icon') ?>
                            </button>
                        </h3>
                        <div class="accordion__panel" id="<?= e($panelId) ?>" role="region" aria-labelledby="<?= e($btnId) ?>" hidden>
                            <div class="accordion__panel-inner">
                                <div class="accordion__body">
                                    <p><?= e((string) $faq['answer']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
<?php endforeach; ?>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

<?php
declare(strict_types=1);

$companyContent = load_content('company');
$servicesData = load_content('services');
$packagesContent = load_content('packages');
$projectsData = load_content('projects');
$faqItems = load_content('faq');

$siteCompany = site_config('company', []);
$activeServices = array_values(array_filter($servicesData['items'] ?? [], static fn(array $s): bool => !empty($s['enabled'])));
$homeCoreServices = array_values(array_filter($activeServices, static fn(array $s): bool => ($s['slug'] ?? '') !== 'loan-assistance-insurance'));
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

        <section class="section section--ivory financing-section" id="solar-financing" aria-labelledby="financing-heading">
            <div class="container">
                <div class="financing-split">
                    <div class="financing-intro" data-animate="reveal">
                        <span class="eyebrow">SOLAR FINANCING ASSISTANCE</span>
                        <h2 id="financing-heading">Your Solar Investment, Made More Accessible.</h2>
                        <p class="section-lead">Make the switch to sustainable energy with loan assistance and comprehensive home insurance options for your peace of mind.</p>
                        <div class="financing-intro__actions">
                            <a class="btn btn--gold" href="<?= e(url('/request-quote?financing=1&package=general-consultation')) ?>" data-cta="quote" data-financing-cta="home">
                                <span>Inquire About Financing</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="link-arrow" href="<?= e(url('/services#loan-assistance-insurance')) ?>">
                                <span>Explore Financing Service</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                        <p class="financing-disclaimer" role="note">Financing and insurance are subject to eligibility, approval, and provider terms.</p>
                    </div>

                    <div class="financing-cards" data-animate="stagger-group">
                        <article class="financing-card" data-animate="stagger-item">
                            <div class="financing-card__icon"><?= icon('landmark') ?></div>
                            <h3 class="financing-card__title">Solar Loan Assistance</h3>
                            <p class="financing-card__desc">Professional guidance throughout the financing application process.</p>
                        </article>

                        <article class="financing-card" data-animate="stagger-item">
                            <div class="financing-card__icon"><?= icon('shield-check') ?></div>
                            <h3 class="financing-card__title">Comprehensive Home Insurance</h3>
                            <p class="financing-card__desc">Explore available home protection coverage options.</p>
                        </article>
                    </div>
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
<?php foreach ($homeCoreServices as $idx => $service): ?>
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
                        <span class="eyebrow eyebrow--light">Completed Installations</span>
                        <h2 id="projects-heading">Featured Completed Solar Projects</h2>
                        <p class="section-lead">Actual rooftop solar installations in Naga City, Camarines Sur, and across the Bicol Region—engineered, mounted, and commissioned by our field team.</p>
                    </div>
                    <div>
                        <a class="btn btn--gold" href="<?= e(url('/projects')) ?>" data-home-projects-cta>
                            <span>View All Projects</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>

                <div class="featured-projects-grid" data-animate="stagger-group">
<?php foreach ($displayProjects as $projIdx => $proj): ?>
<?php
    $projGallery = is_array($proj['gallery'] ?? null) ? array_values($proj['gallery']) : [];
    $primaryPhoto = !empty($projGallery) ? $projGallery[0] : null;
    $projId = (string) ($proj['id'] ?? ('project-' . ($projIdx + 1)));
    $projTitle = (string) ($proj['title'] ?? 'Solar Project');
    $projLocation = (string) ($proj['location_short'] ?? $proj['location'] ?? '');
    $projCapacity = trim((string) ($proj['capacity'] ?? ''));
    $totalPhotos = count($projGallery);
    $projUrl = url('/projects#' . $projId);
    $quotePackage = (string) ($proj['quote_package'] ?? 'general-consultation');
?>
                    <article class="featured-project-card" data-animate="stagger-item">
                        <a class="featured-project-card__media" href="<?= e($projUrl) ?>" aria-label="<?= e('View ' . $projTitle . ' in ' . $projLocation) ?>">
                            <?= render_media_image(
                                (string) ($primaryPhoto['image_key'] ?? $proj['image_key'] ?? ''),
                                (string) ($primaryPhoto['image_path'] ?? $proj['image_path'] ?? ''),
                                (string) ($primaryPhoto['alt'] ?? $proj['image_alt'] ?? $projTitle),
                                [
                                    'loading' => 'lazy',
                                    'sizes' => '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 420px',
                                    'img_class' => 'media-cover',
                                ]
                            ) ?>
                            <span class="featured-project-card__scrim" aria-hidden="true"></span>
                            <span class="featured-project-card__badges">
<?php if ($projCapacity !== ''): ?>
                                <span class="badge badge--popular"><?= e($projCapacity) ?></span>
<?php endif; ?>
<?php if ($totalPhotos > 1): ?>
                                <span class="featured-project-card__count tabular-nums"><?= $totalPhotos ?> Photos</span>
<?php endif; ?>
                            </span>
                        </a>
                        <div class="featured-project-card__body">
<?php if ($projLocation !== ''): ?>
                            <p class="featured-project-card__location">
                                <?= icon('map-pin') ?>
                                <span><?= e($projLocation) ?></span>
                            </p>
<?php endif; ?>
                            <h3 class="featured-project-card__title"><?= e($projTitle) ?></h3>
                            <p class="featured-project-card__desc"><?= e((string) ($proj['description'] ?? '')) ?></p>
                            <div class="featured-project-card__actions">
                                <a class="link-arrow" href="<?= e($projUrl) ?>">
                                    <span>View Project Gallery</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="btn btn--outline-light btn--sm" href="<?= e(url('/request-quote?package=' . rawurlencode($quotePackage))) ?>" data-cta="quote">
                                    <span>Request a Quote</span>
                                </a>
                            </div>
                        </div>
                    </article>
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

<?php
$homeCareersLive = function_exists('cms_is_hiring_live') && cms_is_hiring_live();
if ($homeCareersLive):
    $homeCareers = load_content('careers');
    $homeJobs = $homeCareers['jobs'] ?? [];
    $homeCareersEmail = trim((string) ($homeCareers['application_email'] ?? ''));
    if ($homeCareersEmail === '' || filter_var($homeCareersEmail, FILTER_VALIDATE_EMAIL) === false) {
        $homeCareersEmail = (string) site_config('contact.email', 'alontok@jasolarph.com');
    }
    $homeHowToApply = trim((string) ($homeCareers['how_to_apply'] ?? ''));
    if ($homeHowToApply === '') {
        $homeHowToApply = 'Interested applicants may send their updated CV to ' . $homeCareersEmail . ' and indicate their desired position in the email subject line.';
    }
    $homeClosingTagline = trim((string) ($homeCareers['closing_tagline'] ?? 'Join us in powering a brighter, sustainable future.'));
    $homeRoleIcon = static function (string $title): string {
        $t = strtolower($title);
        if (str_contains($t, 'engineer')) {
            return 'award';
        }
        if (str_contains($t, 'installer') || str_contains($t, 'tesda')) {
            return 'wrench';
        }
        if (str_contains($t, 'electrician')) {
            return 'zap';
        }
        if (str_contains($t, 'sales') || str_contains($t, 'representative')) {
            return 'users';
        }
        return 'briefcase';
    };
?>
        <section class="section section--silver home-careers-section" id="careers-hiring" aria-labelledby="home-careers-heading">
            <div class="container">
                <div class="home-careers" data-animate="reveal">
                    <div class="home-careers__top">
                        <div class="home-careers__intro">
                            <div class="home-careers__eyebrow-row">
                                <span class="home-careers__pill">
                                    <span class="site-promo-banner__dot" aria-hidden="true"></span>
                                    <span>We Are Hiring &middot; <?= e((string) count($homeJobs)) ?> Open Roles</span>
                                </span>
                                <span class="eyebrow eyebrow--light"><?= e((string) ($homeCareers['eyebrow'] ?? 'Careers at JA Solar Philippines')) ?></span>
                            </div>
                            <h2 id="home-careers-heading" class="home-careers__title"><?= e((string) ($homeCareers['headline'] ?? 'Build Your Career in Renewable Energy')) ?></h2>
                            <p class="home-careers__lead"><?= e((string) ($homeCareers['intro'] ?? '')) ?></p>
                        </div>
                        <div class="home-careers__top-cta">
                            <a class="btn btn--gold btn--lg" href="mailto:<?= e($homeCareersEmail) ?>?subject=<?= e(rawurlencode('Career Application - JA Solar Philippines')) ?>">
                                <?= icon('send') ?>
                                <span>Apply Now</span>
                            </a>
                            <a class="btn btn--outline-light" href="<?= e(url('/careers')) ?>">
                                <span>Full Job Details</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>

                    <div class="home-careers__openings">
                        <h3 class="home-careers__subhead">Current Job Openings</h3>
                        <div class="home-careers__grid" data-animate="stagger-group">
<?php foreach ($homeJobs as $hJob): ?>
<?php
    $hTitle = (string) ($hJob['title'] ?? '');
    $hDept = (string) ($hJob['department'] ?? '');
    $hLoc = (string) ($hJob['location'] ?? 'Bicol Region');
    $hType = (string) ($hJob['employment_type'] ?? 'Full-Time');
    $hMailto = 'mailto:' . $homeCareersEmail . '?subject=' . rawurlencode('Application - ' . $hTitle);
?>
                            <article class="home-careers__role" data-animate="stagger-item">
                                <div class="home-careers__role-icon" aria-hidden="true">
                                    <?= icon($homeRoleIcon($hTitle)) ?>
                                </div>
                                <div class="home-careers__role-body">
                                    <div class="home-careers__role-meta">
                                        <span class="badge badge--popular"><?= e($hType) ?></span>
<?php if ($hDept !== ''): ?>
                                        <span class="home-careers__role-dept"><?= e($hDept) ?></span>
<?php endif; ?>
                                    </div>
                                    <h4 class="home-careers__role-title"><?= e($hTitle) ?></h4>
                                    <p class="home-careers__role-loc"><?= icon('map-pin') ?> <span><?= e($hLoc) ?></span></p>
                                    <div class="home-careers__role-links">
                                        <a class="link-arrow" href="<?= e($hMailto) ?>">
                                            <span>Email CV</span>
                                            <?= icon('arrow-right') ?>
                                        </a>
                                        <a class="home-careers__role-more" href="<?= e(url('/careers?role=' . rawurlencode((string) ($hJob['slug'] ?? '')) . '#job-' . rawurlencode((string) ($hJob['slug'] ?? '')))) ?>">Details</a>
                                    </div>
                                </div>
                            </article>
<?php endforeach; ?>
                        </div>
                    </div>

                    <div class="home-careers__apply">
                        <div class="home-careers__apply-copy">
                            <span class="home-careers__apply-label"><?= icon('mail') ?> <span>How to Apply</span></span>
                            <p class="home-careers__apply-text"><?= e($homeHowToApply) ?></p>
                            <p class="home-careers__tagline"><?= e($homeClosingTagline) ?></p>
                        </div>
                        <div class="home-careers__apply-actions">
                            <a class="btn btn--gold" href="mailto:<?= e($homeCareersEmail) ?>?subject=<?= e(rawurlencode('Career Application - JA Solar Philippines')) ?>">
                                <?= icon('mail') ?>
                                <span><?= e($homeCareersEmail) ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>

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

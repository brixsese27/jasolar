<?php
declare(strict_types=1);

$companyContent = load_content('company');
$servicesData = load_content('services');
$packagesContent = load_content('packages');
$projectsData = load_content('projects');
$faqItems = load_content('faq');
$testimonialsData = load_content('testimonials');

$siteCompany = site_config('company', []);
$activeServices = array_values(array_filter($servicesData['items'] ?? [], static fn(array $s): bool => !empty($s['enabled'])));
$verifiedProjects = $projectsData['verified'] ?? [];
$showPreviewProjects = !empty(site_config('features.show_preview_projects')) && empty($verifiedProjects) && is_preview();
$displayProjects = !empty($verifiedProjects) ? $verifiedProjects : ($showPreviewProjects ? ($projectsData['preview_samples'] ?? []) : []);

$preloadHero = true;
$heroPreloadKey = (string) ($companyContent['hero']['image_key'] ?? 'hero-jasolar-model');
$showCtaBand = true;

require APP_PATH . '/includes/header.php';
$hero = $companyContent['hero'] ?? [];
$aboutOfficial = $companyContent['about_official'] ?? [];
?>
        <!-- Section 1: Human-Centered Corporate Solar Hero -->
        <section class="hero" aria-labelledby="hero-heading">
            <div class="hero__media" data-animate="hero-media">
                <?= render_picture((string) ($hero['image_key'] ?? 'hero-jasolar-model'), (string) ($hero['image_alt'] ?? 'Illustrative brand photograph of a smiling Filipino model wearing a navy JASOLAR polo shirt beside a rooftop solar photovoltaic array at sunrise'), [
                    'priority' => true,
                    'sizes' => '100vw',
                    'img_class' => 'media-cover object-pos-model',
                ]) ?>
            </div>
            <div class="hero__scrim" aria-hidden="true"></div>

            <div class="container hero__inner">
                <div class="hero__content">
                    <span class="eyebrow eyebrow--light" data-animate="hero-item"><?= e((string) ($hero['eyebrow'] ?? 'Turnkey Solar EPC · Established 2018')) ?></span>
                    <h1 id="hero-heading" class="hero__title" data-animate="hero-item"><?= nl2br(e(str_replace(', ', ",\n", (string) ($hero['headline'] ?? 'Powering a Brighter, Sustainable Future.'))), false) ?></h1>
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
                            <span>Serving <?= e((string) ($siteCompany['service_area'] ?? 'Naga City and nearby areas')) ?></span>
                        </span>
                        <span>Naga City &amp; Sipocot, Camarines Sur</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 2: Compact Corporate Credibility Strip -->
        <section class="credibility-strip" aria-label="Corporate credibility overview">
            <div class="container">
                <div class="credibility-strip__grid">
                    <div class="credibility-strip__item" data-animate="credibility-item">
                        <span class="credibility-strip__icon"><?= icon('clipboard-check') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Complete In-House Execution</strong>
                            <span class="credibility-strip__sub">Load audit, PEE-signed plans, net-metering permits &amp; 24/7 app monitoring</span>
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
                        <span class="credibility-strip__icon"><?= icon('sun') ?></span>
                        <div>
                            <strong class="credibility-strip__label">Established in 2018</strong>
                            <span class="credibility-strip__sub">Tier-1 hardware &amp; local Bicolano technical support</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 3: Editorial Company Introduction & Key Strengths -->
        <section class="section" aria-labelledby="value-heading">
            <div class="container">
                <div class="about-intro-split">
                    <div data-animate="reveal">
                        <span class="eyebrow">01 &middot; Why Choose JASOLAR</span>
                        <h2 id="value-heading"><?= e((string) ($aboutOfficial['heading'] ?? 'Powering Bicol with Clean, Reliable Energy')) ?></h2>
                        <p class="section-lead"><?= e((string) ($siteCompany['short_description'] ?? '')) ?></p>
                        <p><?= e((string) ($aboutOfficial['accountability_lead'] ?? '')) ?></p>
                        <div class="value-badge-plaque">
                            <strong class="value-badge-plaque__year">Est. 2018</strong>
                            <span class="value-badge-plaque__text">Certified Solar Engineers &amp;<br>Local Bicolano Installers</span>
                        </div>
                        <div class="hero__actions">
                            <a class="btn btn--outline-navy" href="<?= e(url('/about')) ?>">
                                <span>Read Our Company Story</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>

                    <figure class="about-intro-media" data-animate="media-reveal">
                        <?= render_picture('hero-solar', 'Illustrative architectural rooftop solar photovoltaic installation at sunrise', [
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

        <!-- Section 4: Turnkey Solar Packages Preview (Directs to /packages for full specs) -->
        <section class="section section--warm" aria-labelledby="home-packages-heading">
            <div class="container">
                <div class="home-pkg-header" data-animate="reveal">
                    <div class="section-header">
                        <span class="eyebrow">02 &middot; Turnkey Solar Packages</span>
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
                                'sizes' => '(max-width: 959px) 100vw, 420px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="home-pkg-card__body">
                            <span class="badge">3.7 kW &ndash; 10 kW Tiers</span>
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
                                'sizes' => '(max-width: 959px) 100vw, 420px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <div class="home-pkg-card__body">
                            <span class="badge">15 kW &ndash; 500 kW+ EPC</span>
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

        <!-- Section 5: Solar Energy Solutions Showcase -->
        <section class="section" aria-labelledby="solutions-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow">03 &middot; Core Capabilities</span>
                    <h2 id="solutions-heading">Tailored Solar Energy Solutions</h2>
                    <p class="section-lead">From residential rooftops to commercial facilities and LiFePO4 battery storage, every installation is designed around real electrical demand.</p>
                </div>

                <div class="solutions-stack">
<?php foreach ($activeServices as $idx => $service): ?>
<?php $isReversed = ($idx % 2 === 1); ?>
                    <article class="solution-feature<?= $isReversed ? ' solution-feature--reversed' : '' ?>" data-animate="reveal">
                        <div class="solution-feature__media" data-animate="media-reveal">
                            <?= render_picture((string) $service['image_key'], (string) $service['image_alt'], [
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

        <!-- Section 6: Turnkey Solar EPC Band -->
        <section class="section section--navy" aria-labelledby="epc-heading">
            <div class="container">
                <div class="epc-split">
                    <div data-animate="reveal">
                        <span class="eyebrow eyebrow--light">04 &middot; Turnkey Solar EPC</span>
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
            </div>
        </section>

        <!-- Section 7: Consultation & Installation Approach -->
        <section class="section" aria-labelledby="approach-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow">05 &middot; Execution Process</span>
                    <h2 id="approach-heading"><?= e((string) ($companyContent['approach']['title'] ?? 'How a Solar Project Moves Forward')) ?></h2>
                    <p class="section-lead"><?= e((string) ($companyContent['approach']['lead'] ?? '')) ?></p>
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
                    <figure class="process-media-box process-media-box--consultation">
                        <div class="process-media-box__frame">
                            <?= render_picture('solar-consultation', 'Illustrative solar consultation reviewing rooftop array layout on laptop', [
                                'sizes' => '(max-width: 767px) 100vw, 480px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <figcaption class="process-media-box__caption">Illustrative consultation &amp; rooftop layout review prior to system design.</figcaption>
                    </figure>
                    <figure class="process-media-box">
                        <div class="process-media-box__frame">
                            <?= render_picture('solar-installation', 'Illustrative solar photovoltaic installation team mounting rooftop solar panels', [
                                'sizes' => '(max-width: 767px) 100vw, 680px',
                                'img_class' => 'media-cover object-pos-top',
                            ]) ?>
                        </div>
                        <figcaption class="process-media-box__caption">Illustrative rooftop photovoltaic array mounting and commissioning workflow.</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <!-- Section 7: Project Showcase (Verified Projects or Preview Illustrative Layouts) -->
<?php if (!empty($displayProjects)): ?>
        <section class="section section--warm" aria-labelledby="projects-heading">
            <div class="container">
                <div class="home-pkg-header" data-animate="reveal">
                    <div class="section-header">
                        <span class="eyebrow">06 &middot; Portfolio Architecture</span>
                        <h2 id="projects-heading">Solar Project Portfolio</h2>
                        <p class="section-lead">
<?php if (!empty($verifiedProjects)): ?>
                            Selected residential and commercial solar installations completed by JASOLAR.
<?php else: ?>
                            Illustrative layout previews demonstrating how verified JASOLAR installations will be showcased upon client photo confirmation.
<?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <a class="btn btn--outline" href="<?= e(url('/projects')) ?>">
                            <span>Explore Portfolio Page</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>

                <div class="project-showcase" data-animate="reveal">
<?php foreach ($displayProjects as $proj): ?>
<?php if (($proj['layout'] ?? 'wide') === 'panoramic'): ?>
                    <article class="project-panoramic">
                        <div class="project-panoramic__media">
                            <?= render_picture((string) $proj['image_key'], (string) $proj['image_alt'], [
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
                                </div>
                                <h3 class="project-card__title"><?= e((string) $proj['title']) ?></h3>
                                <p class="project-card__desc"><?= e((string) $proj['description']) ?></p>
                            </div>
                            <div>
                                <a class="btn btn--outline-navy btn--sm" href="<?= e(url('/projects')) ?>">
                                    <span>Inspect Portfolio</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php else: ?>
                    <article class="project-wide-row">
                        <div class="project-wide-row__media">
                            <?= render_picture((string) $proj['image_key'], (string) $proj['image_alt'], [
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
        <section class="section section--warm" aria-labelledby="projects-heading">
            <div class="container">
                <div class="projects-empty" data-animate="reveal">
                    <span class="eyebrow">Custom Site Planning</span>
                    <h2 id="projects-heading">Discuss a Solar Installation for Your Property</h2>
                    <p>Whether you are evaluating hybrid or grid-tie solar for a home, commercial building, farm, or off-grid site in Naga City and nearby areas, our team prepares tailored system proposals based on your site audit and power demand.</p>
                    <div>
                        <a class="btn btn--primary" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                            <span>Get a Free Custom Quote</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>

        <!-- Section 9: Why Solar Energy -->
        <section class="section" aria-labelledby="why-solar-heading">
            <div class="container why-solar-split">
                <div class="why-solar-split__intro" data-animate="reveal">
                    <span class="eyebrow">07 &middot; Solar Benefits</span>
                    <h2 id="why-solar-heading"><?= e((string) ($companyContent['why_solar']['title'] ?? 'Practical Advantages of Solar Energy')) ?></h2>
                    <p class="section-lead"><?= e((string) ($companyContent['why_solar']['lead'] ?? '')) ?></p>
                    <p class="why-solar-disclaimer"><?= e((string) ($companyContent['why_solar']['disclaimer'] ?? '')) ?></p>
                </div>

                <div class="benefit-list" data-animate="stagger-group">
<?php foreach ($companyContent['why_solar']['points'] ?? [] as $point): ?>
                    <article class="benefit-row" data-animate="stagger-item">
                        <div class="benefit-row__icon"><?= icon((string) $point['icon']) ?></div>
                        <div>
                            <h3 class="benefit-row__title"><?= e((string) $point['title']) ?></h3>
                            <p><?= e((string) $point['description']) ?></p>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Section 9: Two-Column FAQ Layout -->
        <section class="section section--surface" aria-labelledby="faq-heading">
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

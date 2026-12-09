<?php
declare(strict_types=1);

$packagesContent = load_content('packages');
$hero = $packagesContent['hero'] ?? [];
$hybrid = $packagesContent['hybrid'] ?? [];
$gridTie = $packagesContent['grid_tie'] ?? [];
$customEpc = $packagesContent['custom_epc'] ?? [];
$inclusions = $packagesContent['inclusions'] ?? [];
$faqItems = $packagesContent['faq'] ?? [];
$disclaimer = (string) ($packagesContent['disclaimer'] ?? '');
$showPricing = !empty(site_config('features.show_pricing', false));

$extraSchemas = [build_packages_catalog_schema($packagesContent)];
$pkgFaqSchema = build_faq_schema($faqItems);
if ($pkgFaqSchema !== null) {
    $extraSchemas[] = $pkgFaqSchema;
}

$showCtaBand = true;
require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="packages-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Solar Packages</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">Turnkey Solar Solutions</span>
                        <h1 id="packages-hero-heading" class="page-hero__title"><?= e((string) ($hero['title'] ?? 'JASOLAR Turnkey Solar Packages')) ?></h1>
                        <p class="page-hero__lead"><?= e((string) ($hero['intro'] ?? '')) ?></p>
                        <div class="hero__actions">
                            <a class="btn btn--gold" href="<?= e(url('/request-quote?package=hybrid-6kw')) ?>" data-cta="quote">
                                <span>Get a Free Custom Quote</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="btn btn--outline-light" href="<?= e(url('/contact')) ?>">
                                <span>Talk to Our Team</span>
                            </a>
                        </div>
                    </div>
                    <aside class="page-hero__aside" aria-label="Turnkey package highlights">
                        <h2 class="page-hero__aside-title">Consultation-Based Engineering</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('check-circle') ?><span>Hybrid (3.7 kW &ndash; 10 kW+) with LiFePO4 Backup</span></li>
                            <li><?= icon('check-circle') ?><span>Grid-Tie (3.7 kW &ndash; 10 kW) + Net-Metering Support</span></li>
                            <li><?= icon('check-circle') ?><span>Custom Commercial, Farm &amp; Off-Grid (15 kW &ndash; 500 kW+)</span></li>
                            <li><?= icon('shield-check') ?><span>Free On-Site Load Audit &amp; Transparent Pricing</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <nav class="packages-subnav" aria-label="Package categories">
            <div class="container packages-subnav__inner">
                <a class="packages-subnav__link" href="#hybrid-packages">Hybrid Packages</a>
                <a class="packages-subnav__link" href="#grid-tie-packages">Grid-Tie Packages</a>
                <a class="packages-subnav__link" href="#custom-epc">Commercial, Farm &amp; Off-Grid EPC</a>
                <a class="packages-subnav__link" href="#package-inclusions">What&rsquo;s Included</a>
                <a class="packages-subnav__link" href="#packages-faq">Package FAQs</a>
            </div>
        </nav>

        <section id="hybrid-packages" class="section section--ivory" aria-labelledby="hybrid-heading">
            <div class="container">
                <div class="pkg-intro-split" data-animate="reveal">
                    <div>
                        <span class="eyebrow">Grid + Battery Backup</span>
                        <h2 id="hybrid-heading"><?= e((string) ($hybrid['title'] ?? 'Hybrid Solar Packages — Grid + Battery Backup')) ?></h2>
                        <p class="section-lead"><?= e((string) ($hybrid['lead'] ?? '')) ?></p>
<?php if ($showPricing): ?>
                        <p class="pkg-consult-note"><strong>Indicative Turnkey Pricing:</strong> Displayed package rates are standard turnkey estimates subject to confirmation after our free on-site load audit and roof inspection.</p>
<?php else: ?>
                        <p class="pkg-consult-note"><strong>Consultation-Based Pricing:</strong> Monthly figures below show each tier&rsquo;s <em>Ideal Monthly Electricity Bill</em> for sizing guidance, not a fixed package selling price. Upfront turnkey pricing is issued after site inspection.</p>
<?php endif; ?>
                    </div>
                    <figure class="pkg-intro-media" data-animate="media-reveal">
                        <div class="pkg-intro-media__frame">
                            <?= render_picture((string) ($hybrid['image_key'] ?? 'hybrid-solar-system'), (string) ($hybrid['image_alt'] ?? 'Hybrid inverter and LiFePO4 battery system'), [
                                'priority' => true,
                                'sizes' => '(max-width: 959px) 100vw, 560px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <figcaption class="pkg-intro-media__cap">Illustrative hybrid inverter, switchgear, and LiFePO4 battery setup.</figcaption>
                    </figure>
                </div>

                <div class="bill-finder" data-bill-finder>
                    <div class="bill-finder__top">
                        <span class="bill-finder__label">Match Packages to Your Average Monthly Electricity Bill:</span>
                        <p class="bill-finder__status" id="bill-finder-result" aria-live="polite">Showing all 8 Hybrid and Grid-Tie solar tiers below.</p>
                    </div>
                    <div class="bill-finder__controls" role="group" aria-label="Highlight packages by monthly electricity bill">
                        <button type="button" class="bill-finder__btn" data-bill-filter="all" aria-pressed="true">All Tiers</button>
                        <button type="button" class="bill-finder__btn" data-bill-filter="tier-3-7kw" aria-pressed="false">&#8369;4k&ndash;&#8369;6.5k/mo</button>
                        <button type="button" class="bill-finder__btn" data-bill-filter="tier-6kw" aria-pressed="false">&#8369;7k&ndash;&#8369;12k/mo</button>
                        <button type="button" class="bill-finder__btn" data-bill-filter="tier-8kw" aria-pressed="false">&#8369;13k&ndash;&#8369;18k/mo</button>
                        <button type="button" class="bill-finder__btn" data-bill-filter="tier-10kw" aria-pressed="false">&#8369;18k+/mo</button>
                        <button type="button" class="bill-finder__btn" data-bill-filter="custom-epc" aria-pressed="false">Commercial / Farm (15 kW+)</button>
                    </div>
                </div>

                <div class="pkg-table-wrap" data-animate="reveal">
                    <table class="pkg-table">
                        <thead>
                            <tr>
                                <th scope="col">Package</th>
                                <th scope="col">Ideal Monthly Bill</th>
                                <th scope="col">What It Powers</th>
                                <th scope="col">Standard System Setup</th>
                                <th scope="col"><span class="sr-only">Quotation Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
<?php foreach ($hybrid['items'] ?? [] as $pkg): ?>
<?php
    $isPopular = !empty($pkg['popular']);
    $pkgSlug = (string) $pkg['slug'];
    $pkgPrice = trim((string) ($pkg['price_display'] ?? ''));
    $pkgPromo = trim((string) ($pkg['promo_label'] ?? ''));
    $billTier = str_contains($pkgSlug, '3-7kw') ? 'tier-3-7kw'
        : (str_contains($pkgSlug, '6kw') ? 'tier-6kw'
        : (str_contains($pkgSlug, '8kw') ? 'tier-8kw' : 'tier-10kw'));
?>
                            <tr class="pkg-row<?= $isPopular ? ' pkg-row--featured' : '' ?>" data-bill-tier="<?= e($billTier) ?>">
                                <td class="pkg-cell pkg-cell--name" data-label="Package">
                                    <div class="pkg-name-wrap">
                                        <strong class="pkg-title"><?= e((string) $pkg['name']) ?></strong>
<?php if ($pkgPromo !== ''): ?>
                                        <span class="badge badge--popular"><?= e($pkgPromo) ?></span>
<?php elseif ($isPopular): ?>
                                        <span class="badge badge--popular">Most Popular</span>
<?php endif; ?>
<?php if ($showPricing && $pkgPrice !== ''): ?>
                                        <span class="pkg-price-pill tabular-nums"><?= e($pkgPrice) ?></span>
<?php endif; ?>
                                    </div>
                                </td>
                                <td class="pkg-cell pkg-cell--bill tabular-nums" data-label="Ideal Monthly Bill">
                                    <span class="pkg-bill-val"><?= e((string) $pkg['ideal_bill']) ?></span>
                                    <span class="pkg-bill-sub">Est. monthly electricity bill</span>
                                </td>
                                <td class="pkg-cell" data-label="What It Powers">
                                    <span><?= e((string) $pkg['powers']) ?></span>
                                </td>
                                <td class="pkg-cell pkg-cell--setup" data-label="Standard System Setup">
                                    <div class="pkg-spec-chips">
                                        <span class="pkg-spec-chip"><?= icon('sun') ?><span><?= e((string) $pkg['panels_spec']) ?></span></span>
                                        <span class="pkg-spec-chip"><?= icon('zap') ?><span><?= e((string) $pkg['inverter_spec']) ?></span></span>
                                        <span class="pkg-spec-chip pkg-spec-chip--battery"><?= icon('battery-charging') ?><span><?= e((string) $pkg['battery_spec']) ?></span></span>
                                    </div>
                                </td>
                                <td class="pkg-cell pkg-cell--cta" data-label="Action">
                                    <a class="btn <?= $isPopular ? 'btn--gold' : 'btn--outline-navy' ?> btn--sm" href="<?= e(url('/request-quote?package=' . $pkg['slug'])) ?>" data-cta="quote" data-package-cta="<?= e((string) $pkg['slug']) ?>">
                                        <span>Get a Free Custom Quote</span>
                                        <?= icon('arrow-right') ?>
                                    </a>
                                </td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="grid-tie-packages" class="section section--silver" aria-labelledby="grid-tie-heading">
            <div class="container">
                <div class="pkg-intro-split pkg-intro-split--reversed" data-animate="reveal">
                    <div>
                        <span class="eyebrow">Maximum Daytime Savings</span>
                        <h2 id="grid-tie-heading"><?= e((string) ($gridTie['title'] ?? 'Grid-Tie Solar Packages — Maximum Daytime Savings')) ?></h2>
                        <p class="section-lead"><?= e((string) ($gridTie['lead'] ?? '')) ?></p>
                        <p class="pkg-bill-note"><?= e((string) ($gridTie['net_metering_note'] ?? '')) ?></p>
                        <div class="pkg-outage-notice" role="note">
                            <?= icon('info') ?>
                            <span><?= e((string) ($gridTie['outage_note'] ?? '')) ?></span>
                        </div>
                    </div>
                    <figure class="pkg-intro-media" data-animate="media-reveal">
                        <div class="pkg-intro-media__frame">
                            <?= render_picture((string) ($gridTie['image_key'] ?? 'grid-tie-solar-system'), (string) ($gridTie['image_alt'] ?? 'Grid-tie solar inverter and AC/DC protection setup'), [
                                'sizes' => '(max-width: 959px) 100vw, 560px',
                                'img_class' => 'media-cover',
                            ]) ?>
                        </div>
                        <figcaption class="pkg-intro-media__cap">Illustrative grid-tie inverter with AC/DC breakers and net-metering connection.</figcaption>
                    </figure>
                </div>

                <div class="pkg-table-wrap" data-animate="reveal">
                    <table class="pkg-table pkg-table--gridtie">
                        <thead>
                            <tr>
                                <th scope="col">Package</th>
                                <th scope="col">Ideal Monthly Bill</th>
                                <th scope="col">Standard System Setup</th>
                                <th scope="col"><span class="sr-only">Quotation Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
<?php foreach ($gridTie['items'] ?? [] as $pkg): ?>
<?php
    $pkgSlug = (string) $pkg['slug'];
    $pkgPrice = trim((string) ($pkg['price_display'] ?? ''));
    $pkgPromo = trim((string) ($pkg['promo_label'] ?? ''));
    $billTier = str_contains($pkgSlug, '3-7kw') ? 'tier-3-7kw'
        : (str_contains($pkgSlug, '6kw') ? 'tier-6kw'
        : (str_contains($pkgSlug, '8kw') ? 'tier-8kw' : 'tier-10kw'));
?>
                            <tr class="pkg-row" data-bill-tier="<?= e($billTier) ?>">
                                <td class="pkg-cell pkg-cell--name" data-label="Package">
                                    <div class="pkg-name-wrap">
                                        <strong class="pkg-title"><?= e((string) $pkg['name']) ?></strong>
<?php if ($pkgPromo !== ''): ?>
                                        <span class="badge badge--popular"><?= e($pkgPromo) ?></span>
<?php endif; ?>
<?php if ($showPricing && $pkgPrice !== ''): ?>
                                        <span class="pkg-price-pill tabular-nums"><?= e($pkgPrice) ?></span>
<?php endif; ?>
                                    </div>
                                </td>
                                <td class="pkg-cell pkg-cell--bill tabular-nums" data-label="Ideal Monthly Bill">
                                    <span class="pkg-bill-val"><?= e((string) $pkg['ideal_bill']) ?></span>
                                    <span class="pkg-bill-sub">Est. monthly electricity bill</span>
                                </td>
                                <td class="pkg-cell pkg-cell--setup" data-label="Standard System Setup">
                                    <div class="pkg-spec-chips">
                                        <span class="pkg-spec-chip"><?= icon('sun') ?><span><?= e((string) $pkg['panels_spec']) ?></span></span>
                                        <span class="pkg-spec-chip"><?= icon('zap') ?><span><?= e((string) $pkg['inverter_spec']) ?></span></span>
                                    </div>
                                </td>
                                <td class="pkg-cell pkg-cell--cta" data-label="Action">
                                    <a class="btn btn--outline-navy btn--sm" href="<?= e(url('/request-quote?package=' . $pkg['slug'])) ?>" data-cta="quote" data-package-cta="<?= e((string) $pkg['slug']) ?>">
                                        <span>Get a Free Custom Quote</span>
                                        <?= icon('arrow-right') ?>
                                    </a>
                                </td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="section section--navy section--compact pkg-financing-band" id="packages-financing" aria-labelledby="pkg-financing-heading">
            <div class="container">
                <div class="pkg-financing-banner" data-animate="reveal">
                    <div class="pkg-financing-banner__body">
                        <div class="pkg-financing-banner__icons" aria-hidden="true">
                            <?= icon('landmark') ?>
                            <?= icon('shield-check') ?>
                        </div>
                        <div>
                            <span class="eyebrow eyebrow--light">Solar Financing Assistance</span>
                            <h2 id="pkg-financing-heading" class="pkg-financing-banner__title">Loan Assistance &amp; Comprehensive Home Insurance Options Available</h2>
                            <p class="pkg-financing-banner__desc">Planning a residential or commercial solar package in Naga City, Camarines Sur, or across Bicol? Ask our team about guided solar loan assistance and optional comprehensive home insurance coverage.</p>
                            <p class="pkg-financing-banner__disclaimer" role="note">Financing and insurance are subject to eligibility, approval, and provider terms.</p>
                        </div>
                    </div>
                    <div class="pkg-financing-banner__action">
                        <a class="btn btn--gold" href="<?= e(url('/request-quote?financing=1&package=general-consultation')) ?>" data-cta="quote" data-financing-cta="packages">
                            <span>Inquire About Financing</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section id="custom-epc" class="section section--ocean" aria-labelledby="custom-epc-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow eyebrow--light">15 kW to 500 kW+ Engineering</span>
                    <h2 id="custom-epc-heading"><?= e((string) ($customEpc['title'] ?? 'Custom Off-Grid, Commercial & Farm Solar EPC')) ?></h2>
                    <p class="section-lead"><?= e((string) ($customEpc['lead'] ?? '')) ?></p>
                </div>

                <div class="solutions-stack">
<?php foreach ($customEpc['items'] ?? [] as $idx => $epc): ?>
<?php $isReversed = ($idx % 2 === 1); ?>
                    <article class="solution-feature<?= $isReversed ? ' solution-feature--reversed' : '' ?>" data-animate="reveal">
                        <div class="solution-feature__media" data-animate="media-reveal">
                            <?= render_media_image((string) ($epc['image_key'] ?? 'commercial-solar'), (string) ($epc['image_path'] ?? ''), (string) $epc['image_alt'], [
                                'sizes' => '(max-width: 959px) 100vw, 620px',
                                'img_class' => 'media-cover',
                            ]) ?>
                            <span class="media-tag tabular-nums"><?= e(sprintf('%02d', $idx + 1)) ?> &middot; <?= e((string) $epc['title']) ?></span>
                        </div>
                        <div class="solution-feature__body">
                            <span class="badge badge--on-dark"><?= e((string) $epc['capacity_range']) ?></span>
<?php if ($showPricing && !empty($epc['price_display'])): ?>
                            <span class="pkg-price-pill pkg-price-pill--dark tabular-nums"><?= e((string) $epc['price_display']) ?></span>
<?php endif; ?>
                            <h3 class="solution-feature__title"><?= e((string) $epc['title']) ?></h3>
                            <p class="section-lead"><?= e((string) $epc['description']) ?></p>
                            <p class="solution-feature__desc"><?= e((string) $epc['detail']) ?></p>
                            <div class="solution-feature__actions">
                                <a class="btn btn--gold" href="<?= e(url('/request-quote?package=' . $epc['slug'])) ?>" data-cta="quote" data-package-cta="<?= e((string) $epc['slug']) ?>">
                                    <span><?= e((string) $epc['cta_label']) ?></span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="link-arrow" href="<?= e(url('/contact')) ?>">
                                    <span>Talk to Our Team</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>

        <section id="package-inclusions" class="section section--navy" aria-labelledby="inclusions-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow eyebrow--light">Complete Turnkey Scope</span>
                    <h2 id="inclusions-heading"><?= e((string) ($inclusions['title'] ?? 'Included in Every JASOLAR Package')) ?></h2>
                    <p class="section-lead"><?= e((string) ($inclusions['lead'] ?? '')) ?></p>
                </div>

                <div class="inclusions-grid" data-animate="stagger-group">
<?php foreach ($inclusions['items'] ?? [] as $inc): ?>
                    <article class="inclusion-item" data-animate="stagger-item">
                        <div class="inclusion-item__icon"><?= icon((string) $inc['icon']) ?></div>
                        <h3 class="inclusion-item__title"><?= e((string) $inc['title']) ?></h3>
                        <p class="inclusion-item__desc"><?= e((string) $inc['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>

                <p class="pkg-disclaimer-dark" role="note"><?= e($disclaimer) ?></p>
            </div>
        </section>

        <section id="packages-faq" class="section section--ivory" aria-labelledby="packages-faq-heading">
            <div class="container faq-split">
                <div class="faq-split__intro" data-animate="reveal">
                    <span class="eyebrow">Package Guidance</span>
                    <h2 id="packages-faq-heading">Solar Package Questions</h2>
                    <p class="section-lead">Key details on choosing between Hybrid, Grid-Tie, and Custom Solar EPC systems.</p>
                    <div class="faq-support-card">
                        <h3>Unsure Which Tier Fits Your Load?</h3>
                        <p class="form-hint">Share your approximate monthly electricity bill and let our engineering team recommend the right capacity.</p>
                        <div>
                            <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote?package=general-consultation')) ?>" data-cta="quote">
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

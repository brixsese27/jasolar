<?php
declare(strict_types=1);

$testimonialsData = get_display_testimonials();
$sectionMeta = $testimonialsData['section'] ?? [];
$allItems = $testimonialsData['all'] ?? [];
$totalCount = count($allItems);

$showCtaBand = true;
require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="testimonials-page-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Testimonials</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light"><?= e((string) ($sectionMeta['eyebrow'] ?? 'REAL EXPERIENCES · LOCAL TRUST')) ?></span>
                        <h1 id="testimonials-page-heading" class="page-hero__title"><?= e((string) ($sectionMeta['heading'] ?? 'Trusted by the People We Power.')) ?></h1>
                        <p class="page-hero__lead">Hear from homeowners and property owners who have experienced JASOLAR&rsquo;s engineering, site inspections, transparent pricing, and customer support across Camarines Sur, Camarines Norte, and Albay.</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Customer feedback highlights">
                        <h2 class="page-hero__aside-title">What Customers Highlight</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('check-circle') ?><span>Safety-First Engineering Standards</span></li>
                            <li><?= icon('check-circle') ?><span>Drone &amp; Roof Integrity Audits</span></li>
                            <li><?= icon('check-circle') ?><span>All-Branded Tier-1 Equipment</span></li>
                            <li><?= icon('check-circle') ?><span>Transparent Pricing &amp; Local Support</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--navy testimonials-page-section" aria-labelledby="all-testimonials-heading" data-testimonials-filter-root>
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow eyebrow--light">Client &amp; Consultation Feedback</span>
                    <h2 id="all-testimonials-heading">All Customer Feedback</h2>
                    <p class="section-lead"><?= e((string) ($sectionMeta['description'] ?? "Hear from people who have experienced JASOLAR's engineering, service, and commitment to quality.")) ?></p>
                </div>

                <div class="filter-bar" role="group" aria-label="Filter testimonials by topic">
                    <button type="button" class="filter-btn" data-testimonials-filter="all" aria-pressed="true">All Feedback (<?= e((string) $totalCount) ?>)</button>
                    <button type="button" class="filter-btn" data-testimonials-filter="engineering" aria-pressed="false">Engineering &amp; Safety</button>
                    <button type="button" class="filter-btn" data-testimonials-filter="pricing" aria-pressed="false">Transparent Pricing</button>
                    <button type="button" class="filter-btn" data-testimonials-filter="support" aria-pressed="false">Support &amp; Consultation</button>
                    <button type="button" class="filter-btn" data-testimonials-filter="satisfaction" aria-pressed="false">Customer Satisfaction</button>
                </div>

                <p class="testimonials-filter-status" data-testimonials-filter-status aria-live="polite">Showing all <?= e((string) $totalCount) ?> shared customer and consultation reviews.</p>

                <div class="testimonials-compact-grid" data-testimonials-grid data-animate="stagger-group">
<?php foreach ($allItems as $_tpItem): ?>
                    <?= render_testimonial_card($_tpItem, ['data-animate' => 'stagger-item']) . "\n" ?>
<?php endforeach; ?>
                </div>

                <div class="testimonials-footer" data-animate="reveal">
                    <div class="testimonials-actions">
                        <a class="btn btn--gold" href="<?= e(url((string) ($sectionMeta['cta_href'] ?? '/request-quote'))) ?>" data-cta="quote">
                            <span><?= e((string) ($sectionMeta['cta_label'] ?? 'Get a Free Custom Quote')) ?></span>
                            <?= icon('arrow-right') ?>
                        </a>
                        <a class="btn btn--outline-light" href="<?= e(url('/packages')) ?>">
                            <span>Compare Solar Packages</span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
<?php if (!empty($sectionMeta['disclaimer'])): ?>
                    <p class="testimonials-disclaimer"><?= e((string) $sectionMeta['disclaimer']) ?></p>
<?php endif; ?>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

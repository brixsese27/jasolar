<?php
declare(strict_types=1);

$contact = site_config('contact', []);
$showCtaBand = false;

require APP_PATH . '/includes/header.php';
?>
        <section class="page-hero" aria-labelledby="quote-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Request a Quote</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">Custom Solar Quotation</span>
                        <h1 id="quote-hero-heading" class="page-hero__title">Get a Free Custom Solar Quote</h1>
                        <p class="page-hero__lead">Share your property details and energy priorities so our team can schedule a free on-site audit and prepare an upfront proposal for Naga City and nearby areas.</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Quotation scope overview">
                        <h2 class="page-hero__aside-title">Free On-Site Assessment</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('check-circle') ?><span>Electrical Load &amp; Roof Suitability Review</span></li>
                            <li><?= icon('check-circle') ?><span>Hybrid, Grid-Tie &amp; Custom EPC Sizing</span></li>
                            <li><?= icon('shield-check') ?><span>Upfront Pricing &amp; Indicative ROI Projection</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ocean" aria-label="Solar quotation form and guidance">
            <div class="container quote-layout">
                <aside class="quote-sidebar" data-animate="reveal">
                    <div class="quote-prep-card">
                        <span class="eyebrow">Audit Checklist</span>
                        <h2>What Helps Us Prepare Your Assessment</h2>
                        <ul class="quote-prep-list">
                            <li>
                                <?= icon('check-circle') ?>
                                <span>Property category (residential, commercial, farm, or off-grid)</span>
                            </li>
                            <li>
                                <?= icon('check-circle') ?>
                                <span>City or municipality (e.g., Naga City, Sipocot, or nearby areas)</span>
                            </li>
                            <li>
                                <?= icon('check-circle') ?>
                                <span>Approximate monthly electricity bill in PHP, if known</span>
                            </li>
                            <li>
                                <?= icon('check-circle') ?>
                                <span>Preferred Hybrid, Grid-Tie, or custom EPC tier (<a href="<?= e(url('/packages')) ?>">Compare packages</a>)</span>
                            </li>
                        </ul>
                        <p class="form-hint">We never ask for government IDs, payment details, or utility account numbers on this inquiry form.</p>
                    </div>

                    <figure class="quote-consultation-media quote-consultation-media--portrait">
                        <div class="quote-consultation-media__frame">
                            <?= render_picture('solar-family-portrait', 'Illustrative lifestyle portrait of a smiling Filipino family outdoors in front of a sunlit home with rooftop solar panels', [
                                'sizes' => '(max-width: 959px) 100vw, 440px',
                                'img_class' => 'media-cover object-pos-top',
                            ]) ?>
                            <span class="media-tag">Solar-Powered Everyday Living</span>
                        </div>
                        <figcaption class="quote-consultation-media__cap">Illustrative lifestyle portrait of a Filipino family enjoying solar power at home.</figcaption>
                    </figure>

                    <div class="quote-prep-card">
                        <h3>Prefer to Speak Directly?</h3>
                        <ul class="site-footer__contact-list">
                            <li class="site-footer__contact-item tabular-nums">
                                <?= icon('phone') ?>
                                <span>Globe: <a href="<?= e((string) $contact['globe_href']) ?>"><?= e((string) $contact['globe_display']) ?></a></span>
                            </li>
                            <li class="site-footer__contact-item tabular-nums">
                                <?= icon('phone') ?>
                                <span>Smart: <a href="<?= e((string) $contact['smart_href']) ?>"><?= e((string) $contact['smart_display']) ?></a></span>
                            </li>
                            <li class="site-footer__contact-item tabular-nums">
                                <?= icon('phone') ?>
                                <span>Landline: <a href="<?= e((string) $contact['landline_href']) ?>"><?= e((string) $contact['landline_display']) ?></a></span>
                            </li>
                            <li class="site-footer__contact-item">
                                <?= icon('mail') ?>
                                <a href="mailto:<?= e((string) $contact['email']) ?>"><?= e((string) $contact['email']) ?></a>
                            </li>
                        </ul>
                    </div>
                </aside>

                <div data-animate="reveal">
<?php require APP_PATH . '/includes/quotation-form.php'; ?>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

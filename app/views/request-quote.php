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
                        <p class="page-hero__lead">Build your Daytime &amp; Nighttime appliance profile for an instant preliminary sizing guide, or submit your property details for a free on-site audit across Camarines Sur, Camarines Norte, and Albay (Daet, Naga City, Iriga City, and Legazpi City).</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Quotation scope overview">
                        <h2 class="page-hero__aside-title">Free On-Site Assessment</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('check-circle') ?><span>Daytime &amp; Nighttime Appliance Load Review</span></li>
                            <li><?= icon('check-circle') ?><span>Hybrid, Grid-Tie &amp; Custom EPC Sizing</span></li>
                            <li><?= icon('shield-check') ?><span>Upfront Pricing &amp; Indicative ROI Projection</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ocean" aria-label="Solar load calculator and quotation form">
            <div class="container quote-layout quote-layout--calculator">
                <div class="quote-main-stack" data-animate="reveal">
<?php require APP_PATH . '/includes/load-calculator.php'; ?>
<?php require APP_PATH . '/includes/quotation-form.php'; ?>
                </div>

                <aside class="quote-sidebar quote-sidebar--sticky" data-animate="reveal">
                    <div class="load-summary-card" id="load-summary-card" aria-live="polite">
                        <div class="load-summary__top">
                            <div>
                                <span class="eyebrow">Live Load Analysis</span>
                                <h2>Household Energy Profile</h2>
                            </div>
                            <span class="load-summary__badge" id="load-summary-mode-badge">Real-Time</span>
                        </div>

                        <p class="load-summary__lead" id="load-summary-empty">
                            Select appliances on the left (or pick a Starter Preset) to calculate your daytime vs. nighttime kWh and preview a preliminary JASOLAR setup.
                        </p>

                        <div class="load-summary__grid">
                            <div class="load-summary__metric load-summary__metric--day">
                                <span class="load-summary__metric-label"><?= icon('sun') ?> Daytime Load</span>
                                <strong class="load-summary__metric-val tabular-nums" id="load-metric-day-kwh">0.00 kWh</strong>
                                <span class="load-summary__metric-sub">6:00 AM – 6:00 PM</span>
                            </div>
                            <div class="load-summary__metric load-summary__metric--night">
                                <span class="load-summary__metric-label"><?= icon('moon') ?> Nighttime Load</span>
                                <strong class="load-summary__metric-val tabular-nums" id="load-metric-night-kwh">0.00 kWh</strong>
                                <span class="load-summary__metric-sub">6:00 PM – 6:00 AM</span>
                            </div>
                            <div class="load-summary__metric">
                                <span class="load-summary__metric-label">Total Daily Use</span>
                                <strong class="load-summary__metric-val tabular-nums" id="load-metric-total-kwh">0.00 kWh/day</strong>
                                <span class="load-summary__metric-sub tabular-nums" id="load-metric-monthly-kwh">~0 kWh / month</span>
                            </div>
                            <div class="load-summary__metric">
                                <span class="load-summary__metric-label"><?= icon('zap') ?> Est. Peak Load</span>
                                <strong class="load-summary__metric-val load-summary__metric-val--gold tabular-nums" id="load-metric-peak-kw">0.00 kW</strong>
                                <span class="load-summary__metric-sub tabular-nums" id="load-metric-connected-w">0 W connected</span>
                            </div>
                        </div>

                        <div class="load-summary__ratio">
                            <div class="load-summary__ratio-labels tabular-nums">
                                <span id="load-ratio-day-label">Day: 50%</span>
                                <span id="load-ratio-night-label">Night: 50%</span>
                            </div>
                            <progress class="load-summary__bar" id="load-calc-ratio-bar" max="100" value="50" aria-label="Daytime versus nighttime energy share"></progress>
                        </div>

                        <div class="load-summary__sizing is-hidden" id="load-sizing-box">
                            <span class="load-summary__sizing-eyebrow">Preliminary Sizing Guide</span>
                            <h3>Recommended JASOLAR Setup</h3>
                            <dl class="load-summary__specs">
                                <div class="load-summary__spec-row">
                                    <dt>Matched Tier</dt>
                                    <dd id="load-rec-package">—</dd>
                                </div>
                                <div class="load-summary__spec-row">
                                    <dt>Inverter</dt>
                                    <dd id="load-rec-inverter">—</dd>
                                </div>
                                <div class="load-summary__spec-row">
                                    <dt>Solar Array</dt>
                                    <dd class="tabular-nums" id="load-rec-array">—</dd>
                                </div>
                                <div class="load-summary__spec-row">
                                    <dt>Battery Bank</dt>
                                    <dd class="tabular-nums" id="load-rec-battery">—</dd>
                                </div>
                            </dl>

                            <ul class="load-summary__advisories is-hidden" id="load-rec-advisories"></ul>

                            <button type="button" class="btn btn--gold btn--full" id="load-apply-package-btn">
                                <span>Use Recommended Package in Quote Form</span>
                                <?= icon('arrow-right') ?>
                            </button>
                            <p class="load-summary__apply-note is-hidden" id="load-apply-note" role="status"></p>
                            <p class="load-summary__disclaimer">Preliminary sizing guide only (4.0 Bicol PSH &amp; 80% eff.) &mdash; subject to free on-site load audit and roof inspection.</p>
                        </div>
                    </div>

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
                </aside>
            </div>

            <div class="load-mobile-bar is-hidden" id="load-mobile-bar" role="region" aria-label="Estimated solar load summary">
                <div class="load-mobile-bar__stats">
                    <strong class="tabular-nums" id="load-mobile-kwh">0.00 kWh/day</strong>
                    <span id="load-mobile-rec">Add appliances to size</span>
                </div>
                <a class="btn btn--gold btn--sm" href="#load-summary-card" id="load-mobile-jump-btn">View Sizing</a>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

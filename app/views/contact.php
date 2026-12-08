<?php
declare(strict_types=1);

$contact = site_config('contact', []);
$company = site_config('company', []);
$socialLinks = get_active_social_links();
$extraSchemas = build_local_business_schemas();
$showCtaBand = false;

require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="contact-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Contact Us</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">Talk to Our Team</span>
                        <h1 id="contact-hero-heading" class="page-hero__title">Connect With JASOLAR</h1>
                        <p class="page-hero__lead">Reach our team in Naga City and Sipocot, Camarines Sur by phone, email, or direct inquiry for solar installations and custom EPC assessments.</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Direct contact summary">
                        <h2 class="page-hero__aside-title">Direct Lines</h2>
                        <ul class="page-hero__aside-list tabular-nums">
                            <li><?= icon('phone') ?><span>Smart: <?= e((string) $contact['smart_display']) ?></span></li>
                            <li><?= icon('phone') ?><span>Globe: <?= e((string) $contact['globe_display']) ?></span></li>
                            <li><?= icon('phone') ?><span>Landline: <?= e((string) $contact['landline_display']) ?></span></li>
                            <li><?= icon('mail') ?><span><?= e((string) $contact['email']) ?></span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ocean" aria-labelledby="contact-details-heading">
            <div class="container contact-layout">
                <div data-animate="reveal">
                    <span class="eyebrow eyebrow--light">Contact Channels</span>
                    <h2 id="contact-details-heading">Direct Phone, Email &amp; Locations</h2>
                    <p class="section-lead">Looking for a custom quotation for a Hybrid, Grid-Tie, or Commercial EPC system? Use our <a href="<?= e(url('/request-quote')) ?>" data-cta="quote">Get a Quote</a> form to share your property details.</p>

                    <div class="contact-office-panel">
                        <span class="eyebrow eyebrow--light">Confirmed Locations</span>
                        <h3>Visit or Contact Our Bicol Offices</h3>
<?php foreach ($contact['addresses'] ?? [] as $addr): ?>
                        <div class="contact-office-panel__item">
                            <?= icon('building-2') ?>
                            <span><?= e((string) $addr['full']) ?></span>
                        </div>
<?php endforeach; ?>
                        <div class="contact-office-panel__item">
                            <?= icon('map-pin') ?>
                            <span>Provinces Served: <?= e((string) ($company['service_area'] ?? 'Camarines Sur, Camarines Norte & Albay Provinces')) ?></span>
                        </div>
                        <div class="contact-office-panel__item">
                            <?= icon('compass') ?>
                            <span>Key Service Hubs: <?= e((string) ($company['service_cities'] ?? 'Daet, Naga City, Iriga City & Legazpi City')) ?></span>
                        </div>
<?php if (!empty($contact['operating_hours'])): ?>
                        <div class="contact-office-panel__item">
                            <?= icon('clock') ?>
                            <span>Operating Hours: <?= e((string) $contact['operating_hours']) ?></span>
                        </div>
<?php endif; ?>
<?php
$googleMapsUrl = trim((string) ($contact['google_maps_url'] ?? ''));
if ($googleMapsUrl !== '' && str_starts_with($googleMapsUrl, 'https://') && filter_var($googleMapsUrl, FILTER_VALIDATE_URL) !== false):
?>
                        <div class="contact-office-panel__item">
                            <?= icon('external-link') ?>
                            <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer">View on Google Maps</a>
                        </div>
<?php endif; ?>
<?php
$mapEmbedUrl = trim((string) ($contact['map_embed_url'] ?? ''));
if ($mapEmbedUrl !== '' && str_starts_with($mapEmbedUrl, 'https://') && filter_var($mapEmbedUrl, FILTER_VALIDATE_URL) !== false):
?>
                        <div class="contact-office-panel__map" data-map-container data-map-src="<?= e($mapEmbedUrl) ?>">
                            <button type="button" class="btn btn--outline-light btn--sm" data-map-load-btn>
                                <?= icon('map-pin') ?>
                                <span>Load Interactive Map</span>
                            </button>
                        </div>
<?php endif; ?>
                    </div>

                    <div class="contact-channels">
                        <div class="contact-channel">
                            <div class="contact-channel__icon"><?= icon('mail') ?></div>
                            <div>
                                <span class="contact-channel__label">Business Email</span>
                                <a class="contact-channel__value" href="mailto:<?= e((string) $contact['email']) ?>"><?= e((string) $contact['email']) ?></a>
                            </div>
                        </div>

                        <div class="contact-channel">
                            <div class="contact-channel__icon"><?= icon('phone') ?></div>
                            <div>
                                <span class="contact-channel__label">Smart Mobile</span>
                                <a class="contact-channel__value tabular-nums" href="<?= e((string) $contact['smart_href']) ?>"><?= e((string) $contact['smart_display']) ?></a>
                            </div>
                        </div>

                        <div class="contact-channel">
                            <div class="contact-channel__icon"><?= icon('phone') ?></div>
                            <div>
                                <span class="contact-channel__label">Globe Mobile</span>
                                <a class="contact-channel__value tabular-nums" href="<?= e((string) $contact['globe_href']) ?>"><?= e((string) $contact['globe_display']) ?></a>
                            </div>
                        </div>

                        <div class="contact-channel">
                            <div class="contact-channel__icon"><?= icon('phone') ?></div>
                            <div>
                                <span class="contact-channel__label">Landline</span>
                                <a class="contact-channel__value tabular-nums" href="<?= e((string) $contact['landline_href']) ?>"><?= e((string) $contact['landline_display']) ?></a>
                            </div>
                        </div>
                    </div>

<?php if (!empty($socialLinks)): ?>
                    <div class="site-footer__social">
<?php foreach ($socialLinks as $social): ?>
                        <a class="site-footer__social-link" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" data-social-link="<?= e($social['key']) ?>">
                            <?= icon($social['key'] === 'facebook' ? 'facebook' : 'external-link') ?>
                            <span><?= e($social['label']) ?></span>
                        </a>
<?php endforeach; ?>
                    </div>
<?php endif; ?>
                </div>

                <div data-animate="reveal">
<?php require APP_PATH . '/includes/contact-form.php'; ?>
                </div>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

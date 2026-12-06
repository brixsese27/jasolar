<?php
declare(strict_types=1);

$contact = site_config('contact', []);
$company = site_config('company', []);
$socialLinks = get_active_social_links();
$showCtaBand = false;

require APP_PATH . '/includes/header.php';
?>
        <!-- Split Editorial Hero -->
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
                            <span>Primary Service Coverage: <?= e((string) ($company['service_area'] ?? 'Naga City and nearby areas')) ?></span>
                        </div>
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

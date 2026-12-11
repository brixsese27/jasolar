<?php
declare(strict_types=1);

$showCtaBand = $showCtaBand ?? true;
$_ftrSite = site_config();
$_ftrCompany = $_ftrSite['company'] ?? [];
$_ftrContact = $_ftrSite['contact'] ?? [];
$_ftrBranding = $_ftrSite['branding'] ?? [];
$_ftrNavItems = require APP_PATH . '/includes/navigation.php';
$_ftrServicesData = load_content('services');
$_ftrActiveServices = array_filter($_ftrServicesData['items'] ?? [], static fn(array $s): bool => !empty($s['enabled']));
$_ftrSocialLinks = get_active_social_links();
?>
<?php if ($showCtaBand): ?>
        <section class="cta-band" aria-labelledby="cta-band-heading">
            <div class="cta-band__pattern" aria-hidden="true"></div>
            <div class="container">
                <div class="cta-band__card">
                    <div class="cta-band__inner cta-band__inner--with-model">
                        <div class="cta-band__content" data-animate="reveal">
                            <span class="eyebrow eyebrow--light">Turnkey Solar Consultation</span>
                            <h2 id="cta-band-heading" class="cta-band__title">Let&rsquo;s Build Your Energy Future.</h2>
                            <p class="cta-band__lead">Schedule a free on-site load audit and receive fixed, transparent pricing for hybrid, grid-tie, or custom solar EPC systems.</p>
                            <div class="cta-band__meta">
                                <span class="cta-band__meta-item"><?= icon('check-circle') ?><span>Free On-Site Load Audit</span></span>
                                <span class="cta-band__meta-item"><?= icon('shield-check') ?><span>Fixed, Transparent Pricing</span></span>
                                <span class="cta-band__meta-item"><?= icon('map-pin') ?><span>Naga City &amp; Nearby Areas</span></span>
                            </div>
                            <div class="cta-band__actions">
                                <a class="btn btn--gold btn--lg" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                                    <span>Request a Free Quotation</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="btn btn--outline-light btn--lg tabular-nums" href="<?= e((string) $_ftrContact['globe_href']) ?>">
                                    <?= icon('phone') ?>
                                    <span>Call <?= e((string) $_ftrContact['globe_display']) ?></span>
                                </a>
                            </div>
                        </div>
                        <div class="cta-band__model-stage" data-animate="media-reveal">
                            <div class="cta-band__solar-halo" aria-hidden="true"></div>
                            <?= render_picture('hero-jasolar-model-cutout', 'Illustrative JASOLAR corporate brand representative in a navy polo shirt for solar consultation', [
                                'loading' => 'lazy',
                                'sizes' => '(max-width: 959px) 280px, 380px',
                                'class' => 'cta-band__model-picture',
                                'img_class' => 'cta-band__model-img',
                            ]) ?>
                            <span class="cta-band__model-note">Illustrative brand visual.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>
    </main>

    <footer class="site-footer">
        <div class="container site-footer__main">
            <div class="site-footer__brand">
                <a class="site-footer__logo-link" href="<?= e(url('/')) ?>" aria-label="<?= e((string) $_ftrCompany['name']) ?> &mdash; Powering a brighter, Sustainable future (Home)">
                    <picture class="site-footer__logo-mark">
                        <source type="image/webp" srcset="<?= e(asset_url((string) $_ftrBranding['logo_mark'])) ?>">
                        <img class="site-footer__logo-img" src="<?= e(asset_url((string) $_ftrBranding['logo_mark_fallback'])) ?>" alt="<?= e((string) $_ftrCompany['name']) ?> emblem" width="440" height="256" loading="lazy" decoding="async">
                    </picture>
                    <span class="site-footer__logo-text">
                        <span class="site-footer__logo-name"><?= e((string) $_ftrCompany['name']) ?></span>
                        <span class="site-footer__logo-tagline">Powering a brighter,<br>Sustainable future.</span>
                    </span>
                </a>
                <p class="site-footer__desc"><?= e((string) $_ftrCompany['short_description']) ?></p>
                <span class="site-footer__est">
                    <?= icon('shield-check') ?>
                    <span>Est. <?= (int) ($_ftrCompany['established'] ?? 2018) ?> &bull; DOE-Accredited &amp; TESDA-Certified Solar EPC</span>
                </span>
            </div>

            <div>
                <h2 class="site-footer__heading">Company</h2>
                <ul class="site-footer__links">
<?php foreach ($_ftrNavItems as $_ftrItem): ?>
                    <li>
                        <a class="site-footer__link" href="<?= e(url($_ftrItem['path'])) ?>"><?= e($_ftrItem['label']) ?></a>
                    </li>
<?php endforeach; ?>
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/request-quote')) ?>" data-cta="quote">Request a Quote</a>
                    </li>
<?php if (function_exists('cms_is_hiring_live') && cms_is_hiring_live()): ?>
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/careers')) ?>">Careers <span class="badge badge--popular">Hiring</span></a>
                    </li>
<?php endif; ?>
                </ul>
            </div>

            <div>
                <h2 class="site-footer__heading">Solar Solutions</h2>
                <ul class="site-footer__links">
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/packages#hybrid-packages')) ?>">Hybrid Solar Packages</a>
                    </li>
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/packages#grid-tie-packages')) ?>">Grid-Tie Solar Packages</a>
                    </li>
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/packages#custom-epc')) ?>">Custom Commercial &amp; Farm EPC</a>
                    </li>
<?php foreach ($_ftrActiveServices as $_ftrSvc): ?>
                    <li>
                        <a class="site-footer__link" href="<?= e(url('/services#' . $_ftrSvc['slug'])) ?>"><?= e($_ftrSvc['name']) ?></a>
                    </li>
<?php endforeach; ?>
                </ul>
            </div>

            <div>
                <h2 class="site-footer__heading">Contact</h2>
                <ul class="site-footer__contact-list">
                    <li class="site-footer__contact-item">
                        <?= icon('mail') ?>
                        <a href="mailto:<?= e((string) $_ftrContact['email']) ?>"><?= e((string) $_ftrContact['email']) ?></a>
                    </li>
                    <li class="site-footer__contact-item tabular-nums">
                        <?= icon('phone') ?>
                        <span>Smart: <a href="<?= e((string) $_ftrContact['smart_href']) ?>"><?= e((string) $_ftrContact['smart_display']) ?></a></span>
                    </li>
                    <li class="site-footer__contact-item tabular-nums">
                        <?= icon('phone') ?>
                        <span>Globe: <a href="<?= e((string) $_ftrContact['globe_href']) ?>"><?= e((string) $_ftrContact['globe_display']) ?></a></span>
                    </li>
                    <li class="site-footer__contact-item tabular-nums">
                        <?= icon('phone') ?>
                        <span>Landline: <a href="<?= e((string) $_ftrContact['landline_href']) ?>"><?= e((string) $_ftrContact['landline_display']) ?></a></span>
                    </li>
<?php foreach ($_ftrContact['addresses'] ?? [] as $_ftrAddr): ?>
                    <li class="site-footer__contact-item">
                        <?= icon('map-pin') ?>
                        <span><?= e((string) $_ftrAddr['full']) ?></span>
                    </li>
<?php endforeach; ?>
<?php if (!empty($_ftrContact['address'])): ?>
                    <li class="site-footer__contact-item">
                        <?= icon('building-2') ?>
                        <span><?= e((string) $_ftrContact['address']) ?></span>
                    </li>
<?php endif; ?>
<?php if (!empty($_ftrContact['operating_hours'])): ?>
                    <li class="site-footer__contact-item">
                        <?= icon('clock') ?>
                        <span><?= e((string) $_ftrContact['operating_hours']) ?></span>
                    </li>
<?php endif; ?>
                </ul>

<?php if (!empty($_ftrSocialLinks)): ?>
                <div class="site-footer__social">
<?php foreach ($_ftrSocialLinks as $_ftrSocial): ?>
                    <a class="site-footer__social-link" href="<?= e($_ftrSocial['url']) ?>" target="_blank" rel="noopener noreferrer" data-social-link="<?= e($_ftrSocial['key']) ?>">
                        <?= icon($_ftrSocial['key'] === 'facebook' ? 'facebook' : 'external-link') ?>
                        <span><?= e($_ftrSocial['label']) ?></span>
                    </a>
<?php endforeach; ?>
                </div>
<?php endif; ?>
            </div>
        </div>

        <div class="site-footer__legal">
            <div class="container site-footer__legal-inner">
                <p>&copy; <?= date('Y') ?> <?= e((string) $_ftrCompany['name']) ?>. All rights reserved.</p>
                <div class="site-footer__legal-links">
                    <a href="<?= e(url('/privacy-policy')) ?>">Privacy Policy</a>
                    <span class="site-footer__credit">Developed by: <a href="https://www.facebook.com/profile.php?id=61595029408513" target="_blank" rel="noopener noreferrer">Smart Keepsake</a></span>
<?php if (is_preview()): ?>
                    <span class="site-footer__preview-note">Preview Build &mdash; Subject to Client Approval</span>
<?php endif; ?>
                </div>
            </div>
        </div>
    </footer>

<?php require APP_PATH . '/includes/mobile-action-bar.php'; ?>
</body>
</html>

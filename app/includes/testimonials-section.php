<?php
declare(strict_types=1);

$_tsData = get_display_testimonials();
if (empty($_tsData['enabled']) || empty($_tsData['all'])) {
    unset($testimonialSectionOptions, $_tsData);
    return;
}

$_tsOptions = is_array($testimonialSectionOptions ?? null) ? $testimonialSectionOptions : [];
$_tsMode = ($_tsOptions['mode'] ?? 'carousel') === 'compact' ? 'compact' : 'carousel';
$_tsSectionId = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) ($_tsOptions['section_id'] ?? 'testimonials')) ?: 'testimonials';
$_tsHeadingId = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) ($_tsOptions['heading_id'] ?? 'testimonials-heading')) ?: 'testimonials-heading';
$_tsLimit = max(1, (int) ($_tsOptions['limit'] ?? 3));

$_tsMeta = $_tsData['section'] ?? [];
$_tsFeatured = $_tsData['featured'] ?? [];
$_tsRemaining = $_tsData['remaining'] ?? [];
$_tsAll = $_tsData['all'] ?? [];

if ($_tsMode === 'compact') {
    $_tsCompactItems = !empty($_tsData['about']) ? $_tsData['about'] : (!empty($_tsFeatured) ? $_tsFeatured : $_tsAll);
    $_tsCompactItems = array_slice($_tsCompactItems, 0, $_tsLimit);
}

$_tsEyebrow = (string) ($_tsMeta['eyebrow'] ?? 'REAL EXPERIENCES · LOCAL TRUST');
$_tsHeading = (string) ($_tsMeta['heading'] ?? 'Trusted by the People We Power.');
$_tsDescription = (string) ($_tsMeta['description'] ?? "Hear from people who have experienced JASOLAR's engineering, service, and commitment to quality.");
$_tsCtaLabel = (string) ($_tsMeta['cta_label'] ?? 'Get a Free Custom Quote');
$_tsCtaHref = (string) ($_tsMeta['cta_href'] ?? '/request-quote');
$_tsDisclaimer = (string) ($_tsMeta['disclaimer'] ?? '');
$_tsTrackId = $_tsSectionId . '-track';

$_tsRenderCard = static function (array $item, array $attrs = []): string {
    $id = (int) ($item['id'] ?? 0);
    $name = trim((string) ($item['reviewer_name'] ?? ''));
    $attribution = $name !== '' ? $name : trim((string) ($item['attribution_label'] ?? 'Customer Feedback'));
    $isPreInstall = !empty($item['is_pre_installation']);
    $theme = trim((string) ($item['theme'] ?? ''));
    $systemType = trim((string) ($item['system_type'] ?? ''));
    $rating = $item['rating'] ?? null;
    $ratingMax = $item['rating_max'] ?? null;
    $ratingLabel = trim((string) ($item['rating_label'] ?? ''));
    $photo = trim((string) ($item['photo'] ?? ''));
    $reviewText = (string) ($item['review_text'] ?? '');

    $attrParts = [];
    foreach ($attrs as $k => $v) {
        if ($v === true) {
            $attrParts[] = $k;
        } elseif (is_string($v) && $v !== '') {
            $attrParts[] = $k . '="' . e($v) . '"';
        }
    }
    $attrString = !empty($attrParts) ? ' ' . implode(' ', $attrParts) : '';

    ob_start();
    ?>
                        <article class="testimonial-card" data-testimonial-id="<?= e((string) $id) ?>"<?= $attrString ?>>
                            <div class="testimonial-card__top">
                                <span class="testimonial-card__quote-mark" aria-hidden="true"><?= icon('quote') ?></span>
<?php if ($rating !== null && $ratingMax === 5): ?>
                                <div class="testimonial-card__stars" role="img" aria-label="<?= e($ratingLabel !== '' ? $ratingLabel : ((int) $rating . ' out of 5 stars')) ?>">
<?php for ($_s = 0; $_s < (int) $rating; $_s++): ?>
                                    <?= icon('star', 'testimonial-card__star') ?>
<?php endfor; ?>
                                </div>
<?php elseif ($rating !== null && $ratingMax === 10): ?>
                                <span class="testimonial-card__score tabular-nums" aria-label="<?= e($ratingLabel !== '' ? $ratingLabel : ((int) $rating . '/10 rating')) ?>"><?= e((string) (int) $rating) ?> / 10</span>
<?php endif; ?>
                            </div>

                            <blockquote class="testimonial-card__quote">
                                <p>&ldquo;<?= e($reviewText) ?>&rdquo;</p>
                            </blockquote>

                            <footer class="testimonial-card__footer">
                                <div class="testimonial-card__meta">
<?php if ($photo !== ''): ?>
                                    <img class="testimonial-card__avatar" src="<?= e(asset_url($photo)) ?>" alt="<?= e($attribution) ?>" width="40" height="40" loading="lazy">
<?php endif; ?>
                                    <div class="testimonial-card__identity">
                                        <strong class="testimonial-card__author"><?= e($attribution) ?></strong>
<?php if ($isPreInstall): ?>
                                        <span class="testimonial-card__status">Pre-Installation Inquiry</span>
<?php elseif ($theme !== ''): ?>
                                        <span class="testimonial-card__theme"><?= e($theme) ?></span>
<?php endif; ?>
                                    </div>
                                </div>
<?php if ($systemType !== ''): ?>
                                <span class="testimonial-card__system"><?= e($systemType) ?></span>
<?php endif; ?>
                            </footer>
                        </article>
    <?php
    return trim((string) ob_get_clean());
};
?>

        <section class="section section--navy testimonials-section" id="<?= e($_tsSectionId) ?>" aria-labelledby="<?= e($_tsHeadingId) ?>" data-testimonials-root data-testimonials-mode="<?= e($_tsMode) ?>">
            <div class="container">
                <div class="testimonials-header" data-animate="reveal">
                    <div class="section-header testimonials-header__intro">
                        <span class="eyebrow eyebrow--light"><?= e($_tsEyebrow) ?></span>
                        <h2 id="<?= e($_tsHeadingId) ?>"><?= e($_tsHeading) ?></h2>
                        <p class="section-lead"><?= e($_tsDescription) ?></p>
                    </div>
<?php if ($_tsMode === 'carousel' && count($_tsFeatured) > 1): ?>
                    <div class="testimonials-controls" data-testimonials-controls hidden>
                        <span class="testimonials-counter tabular-nums" data-testimonials-counter aria-hidden="true">01 / 01</span>
                        <span class="sr-only" data-testimonials-live aria-live="polite" aria-atomic="true"></span>
                        <div class="testimonials-nav">
                            <button type="button" class="testimonials-nav-btn" data-testimonials-prev aria-label="Previous testimonials">
                                <?= icon('chevron-left') ?>
                            </button>
                            <button type="button" class="testimonials-nav-btn" data-testimonials-next aria-label="Next testimonials">
                                <?= icon('chevron-right') ?>
                            </button>
                        </div>
                    </div>
<?php endif; ?>
                </div>

<?php if ($_tsMode === 'carousel'): ?>
                <div class="testimonials-stage" data-animate="reveal" role="region" aria-roledescription="carousel" aria-label="Customer testimonials" tabindex="0" data-testimonials-stage>
                    <div class="testimonials-viewport" data-testimonials-viewport>
                        <div class="testimonials-track" id="<?= e($_tsTrackId) ?>" data-testimonials-track>
<?php foreach ($_tsFeatured as $_tsItem): ?>
                            <?= $_tsRenderCard($_tsItem, ['data-testimonial-featured' => true]) . "\n" ?>
<?php endforeach; ?>
<?php foreach ($_tsRemaining as $_tsItem): ?>
                            <?= $_tsRenderCard($_tsItem, ['data-testimonial-extra' => true]) . "\n" ?>
<?php endforeach; ?>
                        </div>
                    </div>
                </div>

<?php if (count($_tsFeatured) > 1): ?>
                <div class="testimonials-dots" data-testimonials-dots role="group" aria-label="Testimonials pagination" hidden></div>
<?php endif; ?>
<?php else: ?>
                <div class="testimonials-compact-grid" data-animate="stagger-group">
<?php foreach ($_tsCompactItems as $_tsItem): ?>
                    <?= $_tsRenderCard($_tsItem, ['data-animate' => 'stagger-item']) . "\n" ?>
<?php endforeach; ?>
                </div>
<?php endif; ?>

                <div class="testimonials-footer" data-animate="reveal">
                    <div class="testimonials-actions">
<?php if ($_tsMode === 'carousel' && !empty($_tsRemaining)): ?>
                        <button type="button" class="btn btn--outline-light" data-testimonials-toggle aria-expanded="false" aria-controls="<?= e($_tsTrackId) ?>" hidden>
                            <span data-testimonials-toggle-label>View All Testimonials (<?= e((string) count($_tsAll)) ?>)</span>
                        </button>
<?php endif; ?>
                        <a class="btn btn--gold" href="<?= e(url($_tsCtaHref)) ?>" data-cta="quote">
                            <span><?= e($_tsCtaLabel) ?></span>
                            <?= icon('arrow-right') ?>
                        </a>
                    </div>
<?php if ($_tsDisclaimer !== ''): ?>
                    <p class="testimonials-disclaimer"><?= e($_tsDisclaimer) ?></p>
<?php endif; ?>
                </div>
            </div>
        </section>
<?php
unset(
    $testimonialSectionOptions,
    $_tsData,
    $_tsOptions,
    $_tsMode,
    $_tsSectionId,
    $_tsHeadingId,
    $_tsLimit,
    $_tsMeta,
    $_tsFeatured,
    $_tsRemaining,
    $_tsAll,
    $_tsCompactItems,
    $_tsEyebrow,
    $_tsHeading,
    $_tsDescription,
    $_tsCtaLabel,
    $_tsCtaHref,
    $_tsDisclaimer,
    $_tsTrackId,
    $_tsRenderCard,
    $_tsItem
);

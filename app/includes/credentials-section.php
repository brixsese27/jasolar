<?php
declare(strict_types=1);

$credOptions = $credentialSectionOptions ?? [];
$credSectionId = (string) ($credOptions['section_id'] ?? 'credentials');
$credHeadingId = (string) ($credOptions['heading_id'] ?? 'credentials-heading');
$credSurface = (string) ($credOptions['surface'] ?? 'silver');
$credCompany = load_content('company');
$credentials = $credCompany['credentials'] ?? [];
$credItems = $credentials['items'] ?? [];

if (!empty($credItems)):
    $surfaceClass = $credSurface === 'ivory' ? 'section--ivory' : 'section--silver';
?>
        <section id="<?= e($credSectionId) ?>" class="section <?= e($surfaceClass) ?> credentials-section" aria-labelledby="<?= e($credHeadingId) ?>">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow"><?= e((string) ($credentials['eyebrow'] ?? 'Verified Credentials · Local Accountability')) ?></span>
                    <h2 id="<?= e($credHeadingId) ?>"><?= e((string) ($credentials['title'] ?? 'Licensed Engineers. Certified Installers. Legitimate Operations.')) ?></h2>
                    <p class="section-lead"><?= e((string) ($credentials['lead'] ?? '')) ?></p>
                </div>

                <div class="credentials-grid" data-animate="stagger-group">
<?php foreach ($credItems as $cred): ?>
                    <article class="credential-card" data-animate="stagger-item">
                        <div class="credential-card__top">
                            <span class="credential-card__icon"><?= icon((string) ($cred['icon'] ?? 'shield-check')) ?></span>
                            <span class="credential-card__badge"><?= e((string) ($cred['badge'] ?? '')) ?></span>
                        </div>
                        <h3 class="credential-card__title"><?= e((string) ($cred['title'] ?? '')) ?></h3>
                        <p class="credential-card__desc"><?= e((string) ($cred['description'] ?? '')) ?></p>
<?php if (!empty($cred['highlight'])): ?>
                        <div class="credential-card__meta">
                            <?= icon('check-circle') ?>
                            <span><?= e((string) $cred['highlight']) ?></span>
                        </div>
<?php endif; ?>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>
<?php endif;
unset($credentialSectionOptions, $credOptions, $credSectionId, $credHeadingId, $credSurface, $credCompany, $credentials, $credItems, $surfaceClass);

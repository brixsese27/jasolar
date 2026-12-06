<?php
declare(strict_types=1);

$projectsData = load_content('projects');
$verifiedProjects = $projectsData['verified'] ?? [];
$showPreviewProjects = !empty(site_config('features.show_preview_projects')) && empty($verifiedProjects) && is_preview();
$displayProjects = !empty($verifiedProjects) ? $verifiedProjects : ($showPreviewProjects ? ($projectsData['preview_samples'] ?? []) : []);

$verifiedCategories = array_unique(array_filter(array_map(static fn(array $p): string => (string) ($p['category'] ?? ''), $verifiedProjects)));
$enableFilters = (count($verifiedProjects) >= 4 && count($verifiedCategories) >= 2);

$showCtaBand = true;
require APP_PATH . '/includes/header.php';
?>
        <!-- Split Editorial Hero -->
        <section class="page-hero" aria-labelledby="projects-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Projects</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">Project Showcase</span>
                        <h1 id="projects-hero-heading" class="page-hero__title">Solar Project Portfolio</h1>
                        <p class="page-hero__lead">
<?php if (!empty($verifiedProjects)): ?>
                            Verified residential and commercial solar installations engineered by JASOLAR.
<?php elseif ($showPreviewProjects): ?>
                            Preview portfolio architecture demonstrating how verified JASOLAR installations will be showcased once client photography and capacity documentation are confirmed.
<?php else: ?>
                            Explore how JASOLAR designs and delivers turnkey residential, commercial, agricultural, and off-grid solar EPC installations.
<?php endif; ?>
                        </p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Portfolio focus">
                        <h2 class="page-hero__aside-title">Engineering Focus</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('home') ?><span>Residential Hybrid &amp; Grid-Tie Rooftops</span></li>
                            <li><?= icon('building-2') ?><span>Commercial &amp; Industrial Facilities</span></li>
                            <li><?= icon('compass') ?><span>Agricultural Farms &amp; Off-Grid Resorts</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ocean" aria-labelledby="portfolio-list-heading">
            <div class="container">
                <h2 id="portfolio-list-heading" class="sr-only">Project Entries</h2>

<?php if ($enableFilters): ?>
                <div class="filter-bar" role="group" aria-label="Filter projects by category" data-project-filters>
                    <button type="button" class="filter-btn" data-filter="all" aria-pressed="true">All Projects</button>
<?php foreach ($verifiedCategories as $cat): ?>
                    <button type="button" class="filter-btn" data-filter="<?= e(strtolower($cat)) ?>" aria-pressed="false"><?= e($cat) ?></button>
<?php endforeach; ?>
                </div>
<?php endif; ?>

<?php if (!empty($displayProjects)): ?>
                <div class="project-showcase" data-project-grid>
<?php foreach ($displayProjects as $proj): ?>
<?php
    $info = media_info((string) $proj['image_key']);
    $fullImgUrl = $info !== null ? asset_url($info['src']) : '';
    $isIllustrative = !empty($proj['is_illustrative']);
?>
<?php if (($proj['layout'] ?? 'wide') === 'panoramic'): ?>
                    <article class="project-panoramic" data-project-item data-category="<?= e(strtolower((string) ($proj['category'] ?? ''))) ?>" data-animate="reveal">
                        <div class="project-panoramic__media">
                            <button
                                type="button"
                                class="project-lightbox-trigger"
                                data-lightbox-trigger
                                data-lightbox-src="<?= e($fullImgUrl) ?>"
                                data-lightbox-alt="<?= e((string) $proj['image_alt']) ?>"
                                data-lightbox-title="<?= e((string) $proj['title']) ?>"
                                data-lightbox-meta="<?= e(($isIllustrative ? 'Illustrative Layout Preview — Not an Actual Installation' : (string) ($proj['location'] ?? ''))) ?>"
                                aria-label="Open larger preview of <?= e((string) $proj['title']) ?>"
                            >
                                <?= render_picture((string) $proj['image_key'], (string) $proj['image_alt'], [
                                    'priority' => true,
                                    'sizes' => '(max-width: 767px) 100vw, 1280px',
                                    'img_class' => 'media-cover',
                                ]) ?>
                                <span class="project-lightbox-hint" aria-hidden="true">
                                    <?= icon('maximize-2') ?>
                                    <span>Inspect Preview</span>
                                </span>
                            </button>
                        </div>
                        <div class="project-card__body project-card__body--split">
                            <div>
                                <div class="project-card__meta">
<?php if ($isIllustrative): ?>
                                    <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
<?php if (!empty($proj['category'])): ?>
                                    <span><?= e((string) $proj['category']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['project_type'])): ?>
                                    <span>&bull; <?= e((string) $proj['project_type']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['location'])): ?>
                                    <span>&bull; <?= e((string) $proj['location']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['capacity'])): ?>
                                    <span>&bull; <?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
                                </div>
                                <h3 class="project-card__title"><?= e((string) $proj['title']) ?></h3>
                                <p class="project-card__desc"><?= e((string) $proj['description']) ?></p>
                            </div>
                            <div>
                                <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote?package=commercial-epc')) ?>" data-cta="quote">
                                    <span>Request Commercial Quote</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php else: ?>
                    <article class="project-wide-row" data-project-item data-category="<?= e(strtolower((string) ($proj['category'] ?? ''))) ?>" data-animate="reveal">
                        <div class="project-wide-row__media">
                            <button
                                type="button"
                                class="project-lightbox-trigger"
                                data-lightbox-trigger
                                data-lightbox-src="<?= e($fullImgUrl) ?>"
                                data-lightbox-alt="<?= e((string) $proj['image_alt']) ?>"
                                data-lightbox-title="<?= e((string) $proj['title']) ?>"
                                data-lightbox-meta="<?= e(($isIllustrative ? 'Illustrative Layout Preview — Not an Actual Installation' : (string) ($proj['location'] ?? ''))) ?>"
                                aria-label="Open larger preview of <?= e((string) $proj['title']) ?>"
                            >
                                <?= render_picture((string) $proj['image_key'], (string) $proj['image_alt'], [
                                    'sizes' => '(max-width: 899px) 100vw, 620px',
                                    'img_class' => 'media-cover',
                                ]) ?>
                                <span class="project-lightbox-hint" aria-hidden="true">
                                    <?= icon('maximize-2') ?>
                                    <span>Inspect Preview</span>
                                </span>
                            </button>
                        </div>
                        <div class="project-wide-row__body">
                            <div class="project-card__meta">
<?php if ($isIllustrative): ?>
                                <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
<?php if (!empty($proj['category'])): ?>
                                <span><?= e((string) $proj['category']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['project_type'])): ?>
                                <span>&bull; <?= e((string) $proj['project_type']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['location'])): ?>
                                <span>&bull; <?= e((string) $proj['location']) ?></span>
<?php endif; ?>
                            </div>
                            <h3 class="project-card__title"><?= e((string) $proj['title']) ?></h3>
                            <p class="project-card__desc"><?= e((string) $proj['description']) ?></p>
                            <div class="hero__actions">
                                <a class="btn btn--gold btn--sm" href="<?= e(url('/packages')) ?>">
                                    <span>Explore Turnkey Packages</span>
                                    <?= icon('arrow-right') ?>
                                </a>
                            </div>
                        </div>
                    </article>
<?php endif; ?>
<?php endforeach; ?>
                </div>
<?php else: ?>
                <div class="projects-empty">
                    <span class="eyebrow">Portfolio Updates</span>
                    <h3>Project Portfolio Entries Pending Verification</h3>
                    <p>Verified JASOLAR project photographs and technical case summaries are currently being compiled for publication. In the meantime, you can compare our Turnkey Solar Packages or speak directly with our engineering team about a site assessment in Naga City and nearby areas.</p>
                    <div class="hero__actions">
                        <a class="btn btn--gold" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                            <span>Get a Free Custom Quote</span>
                            <?= icon('arrow-right') ?>
                        </a>
                        <a class="btn btn--outline" href="<?= e(url('/packages')) ?>">
                            <span>Explore Solar Packages</span>
                        </a>
                    </div>
                </div>
<?php endif; ?>
            </div>
        </section>

        <!-- Accessible Image Lightbox -->
        <div class="lightbox" id="project-lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" aria-hidden="true" hidden>
            <div class="lightbox__dialog">
                <div class="lightbox__toolbar">
                    <span class="lightbox__counter tabular-nums" id="lightbox-counter">1 / 1</span>
                    <div class="lightbox__controls">
                        <button type="button" class="lightbox__btn" data-lightbox-prev aria-label="Previous image">
                            <?= icon('chevron-left') ?>
                        </button>
                        <button type="button" class="lightbox__btn" data-lightbox-next aria-label="Next image">
                            <?= icon('chevron-right') ?>
                        </button>
                        <button type="button" class="lightbox__btn" data-lightbox-close aria-label="Close lightbox">
                            <?= icon('x') ?>
                        </button>
                    </div>
                </div>
                <div class="lightbox__stage" id="lightbox-stage"></div>
                <div class="lightbox__caption">
                    <h3 class="lightbox__title" id="lightbox-title"></h3>
                    <p class="lightbox__meta" id="lightbox-meta"></p>
                </div>
            </div>
        </div>
<?php
require APP_PATH . '/includes/footer.php';

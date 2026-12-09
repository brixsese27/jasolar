<?php
declare(strict_types=1);

$projectsData = load_content('projects');
$verifiedProjects = $projectsData['verified'] ?? [];
$showPreviewProjects = !empty(site_config('features.show_preview_projects')) && empty($verifiedProjects) && is_preview();
$displayProjects = !empty($verifiedProjects) ? $verifiedProjects : ($showPreviewProjects ? ($projectsData['preview_samples'] ?? []) : []);

$verifiedCategories = array_unique(array_filter(array_map(static fn(array $p): string => (string) ($p['category'] ?? ''), $verifiedProjects)));
$enableFilters = (count($verifiedProjects) >= 4 && count($verifiedCategories) >= 2);

$extraSchemas = [];
if (!empty($verifiedProjects)) {
    $projectSchemaItems = [];
    foreach (array_values($verifiedProjects) as $idx => $vp) {
        $vpId = (string) ($vp['id'] ?? ('project-' . ($idx + 1)));
        $projectSchemaItems[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'item' => [
                '@type' => 'CreativeWork',
                'name' => trim((string) ($vp['title'] ?? 'Solar Project') . ' — ' . (string) ($vp['location'] ?? '')),
                'description' => (string) ($vp['description'] ?? ''),
                'url' => absolute_url('/projects#' . $vpId),
                'contentLocation' => [
                    '@type' => 'Place',
                    'name' => (string) ($vp['location'] ?? 'Bicol Region, Philippines'),
                ],
            ],
        ];
    }
    $extraSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'JASOLAR Completed Solar Installations in Bicol',
        'itemListElement' => $projectSchemaItems,
    ];
}

if (!empty($displayProjects[0]['image_key']) && media_info((string) $displayProjects[0]['image_key']) !== null) {
    $preloadHero = true;
    $heroPreloadKey = (string) $displayProjects[0]['image_key'];
}

$showCtaBand = true;
require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="projects-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Projects</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light"><?= !empty($verifiedProjects) ? 'Completed Installations' : 'Project Showcase' ?></span>
                        <h1 id="projects-hero-heading" class="page-hero__title">Solar Project Portfolio</h1>
                        <p class="page-hero__lead">
<?php if (!empty($verifiedProjects)): ?>
                            Explore completed solar installation in Naga City, hybrid solar systems in Camarines Sur, solar panel installation in Albay, and tailored solar energy solutions in Bicol.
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
<?php foreach ($displayProjects as $projIdx => $proj): ?>
<?php
    $isIllustrative = !empty($proj['is_illustrative']);
    $projId = (string) ($proj['id'] ?? ('project-' . ($projIdx + 1)));
    $projTitle = (string) ($proj['title'] ?? 'Solar Project');
    $projLocation = (string) ($proj['location'] ?? '');
    $projCategory = (string) ($proj['category'] ?? '');
    $projType = (string) ($proj['project_type'] ?? '');
    $projGallery = is_array($proj['gallery'] ?? null) ? array_values($proj['gallery']) : [];
    $isCaseStudy = (($proj['layout'] ?? '') === 'case-study' || !empty($projGallery));
?>
<?php if ($isCaseStudy && !empty($projGallery)): ?>
<?php
    $primaryPhoto = $projGallery[0];
    $secondaryPhotos = array_slice($projGallery, 1);
    $totalPhotos = count($projGallery);

    $primaryKey = (string) ($primaryPhoto['image_key'] ?? $proj['image_key'] ?? '');
    $primaryPath = trim((string) ($primaryPhoto['image_path'] ?? $proj['image_path'] ?? ''));
    $primaryInfo = $primaryPath === '' ? media_info($primaryKey) : null;
    $primaryFullUrl = $primaryPath !== '' ? asset_url($primaryPath) : ($primaryInfo !== null ? asset_url((string) $primaryInfo['src']) : '');
    $primaryThumbUrl = ($primaryPath === '' && $primaryInfo !== null && !empty($primaryInfo['variants']))
        ? asset_url((string) reset($primaryInfo['variants']))
        : $primaryFullUrl;
    $primaryAlt = (string) ($primaryPhoto['alt'] ?? $proj['image_alt'] ?? $projTitle);
    $primaryLabel = (string) ($primaryPhoto['label'] ?? 'Project Overview');
    $primaryCaption = (string) ($primaryPhoto['caption'] ?? $proj['description'] ?? '');
    $primaryMeta = trim($primaryCaption . ($projLocation !== '' ? ' · ' . $projLocation : ''));

    $quotePackage = (string) ($proj['quote_package'] ?? 'general-consultation');
    $quoteCtaLabel = (string) ($proj['quote_cta_label'] ?? 'Request a Similar Quote');
    $specs = is_array($proj['specs'] ?? null) ? $proj['specs'] : [];
    $highlights = is_array($proj['highlights'] ?? null) ? $proj['highlights'] : [];
?>
                    <article class="project-case" id="<?= e($projId) ?>" data-project-item data-category="<?= e(strtolower($projCategory)) ?>" data-animate="reveal">
                        <div class="project-case__gallery">
                            <div class="project-case__stage">
                                <button
                                    type="button"
                                    class="project-lightbox-trigger project-case__stage-trigger"
                                    data-lightbox-trigger
                                    data-lightbox-src="<?= e($primaryFullUrl) ?>"
                                    data-lightbox-thumb="<?= e($primaryThumbUrl) ?>"
                                    data-lightbox-alt="<?= e($primaryAlt) ?>"
                                    data-lightbox-label="<?= e($primaryLabel) ?>"
                                    data-lightbox-title="<?= e($projTitle . ' — ' . $primaryLabel) ?>"
                                    data-lightbox-meta="<?= e($primaryMeta) ?>"
                                    aria-label="<?= e($primaryLabel . ' — 1 / ' . $totalPhotos . ' View Gallery for ' . $projTitle) ?>"
                                >
                                    <?= render_media_image($primaryKey, $primaryPath, $primaryAlt, [
                                        'priority' => $projIdx === 0,
                                        'sizes' => '(max-width: 1023px) 100vw, 720px',
                                        'img_class' => 'media-cover',
                                    ]) ?>
                                    <span class="project-case__stage-scrim" aria-hidden="true"></span>
                                    <span class="project-case__stage-bar" aria-hidden="true">
                                        <span class="project-case__stage-label"><?= e($primaryLabel) ?></span>
                                        <span class="project-lightbox-hint">
                                            <?= icon('maximize-2') ?>
                                            <span class="tabular-nums">1 / <?= $totalPhotos ?> &middot; View Gallery</span>
                                        </span>
                                    </span>
                                </button>
                            </div>

<?php if (!empty($secondaryPhotos)): ?>
                            <div class="project-case__thumbs" role="group" aria-label="Additional photos for <?= e($projTitle) ?>">
<?php foreach ($secondaryPhotos as $sIdx => $photo): ?>
<?php
    $photoNum = $sIdx + 2;
    $pKey = (string) ($photo['image_key'] ?? '');
    $pPath = trim((string) ($photo['image_path'] ?? ''));
    $pInfo = $pPath === '' ? media_info($pKey) : null;
    $pFullUrl = $pPath !== '' ? asset_url($pPath) : ($pInfo !== null ? asset_url((string) $pInfo['src']) : '');
    $pThumbUrl = ($pPath === '' && $pInfo !== null && !empty($pInfo['variants']))
        ? asset_url((string) reset($pInfo['variants']))
        : $pFullUrl;
    $pAlt = (string) ($photo['alt'] ?? $projTitle);
    $pLabel = (string) ($photo['label'] ?? ('Photo ' . $photoNum));
    $pCaption = (string) ($photo['caption'] ?? '');
    $pMeta = trim($pCaption . ($projLocation !== '' ? ' · ' . $projLocation : ''));
    $pOrient = (string) ($photo['orientation'] ?? 'portrait');
?>
                                <button
                                    type="button"
                                    class="project-thumb<?= $pOrient === 'landscape' ? ' project-thumb--landscape' : '' ?>"
                                    data-lightbox-trigger
                                    data-lightbox-src="<?= e($pFullUrl) ?>"
                                    data-lightbox-thumb="<?= e($pThumbUrl) ?>"
                                    data-lightbox-alt="<?= e($pAlt) ?>"
                                    data-lightbox-label="<?= e($pLabel) ?>"
                                    data-lightbox-title="<?= e($projTitle . ' — ' . $pLabel) ?>"
                                    data-lightbox-meta="<?= e($pMeta) ?>"
                                    aria-label="Open photo <?= $photoNum ?> of <?= $totalPhotos ?>: <?= e($pLabel) ?>"
                                >
                                    <?= render_media_image($pKey, $pPath, $pAlt, [
                                        'loading' => 'lazy',
                                        'sizes' => '(max-width: 559px) 48vw, (max-width: 1023px) 24vw, 190px',
                                        'img_class' => 'media-cover',
                                    ]) ?>
                                    <span class="project-thumb__overlay" aria-hidden="true">
                                        <span class="project-thumb__label"><?= e($pLabel) ?></span>
                                    </span>
                                </button>
<?php endforeach; ?>
                            </div>
<?php endif; ?>

<?php if (!empty($proj['video']) && is_array($proj['video']) && !empty($proj['video']['src'])): ?>
<?php
    $vidSrc = asset_url((string) $proj['video']['src']);
    $vidPosterKey = (string) ($proj['video']['poster_key'] ?? $primaryKey);
    $vidPosterInfo = media_info($vidPosterKey);
    $vidPosterUrl = $vidPosterInfo !== null ? asset_url((string) $vidPosterInfo['src']) : $primaryFullUrl;
    $vidTitle = (string) ($proj['video']['title'] ?? ($projTitle . ' Video'));
    $vidCaption = (string) ($proj['video']['caption'] ?? '');
?>
                            <div class="project-video" data-project-video data-video-src="<?= e($vidSrc) ?>" data-video-poster="<?= e($vidPosterUrl) ?>" data-video-title="<?= e($vidTitle) ?>">
                                <button type="button" class="project-video__trigger" data-video-play-btn aria-label="Play video: <?= e($vidTitle) ?>">
                                    <span class="project-video__play-badge" aria-hidden="true"><?= icon('play') ?></span>
                                    <span class="project-video__meta">
                                        <strong><?= e($vidTitle) ?></strong>
                                        <span><?= e($vidCaption !== '' ? $vidCaption : 'Click to load and play project video') ?></span>
                                    </span>
                                </button>
                                <div class="project-video__player is-hidden" data-video-slot></div>
                            </div>
<?php endif; ?>
                        </div>

                        <div class="project-case__content">
                            <div class="project-case__head">
                                <div class="project-case__badges">
<?php if (!$isIllustrative): ?>
                                    <span class="project-verified-badge">
                                        <?= icon('shield-check') ?>
                                        <span>Completed Installation</span>
                                    </span>
<?php endif; ?>
<?php if ($projCategory !== ''): ?>
                                    <span class="project-cat-pill"><?= e($projCategory) ?></span>
<?php endif; ?>
                                </div>
                                <h3 class="project-case__title"><?= e($projTitle) ?></h3>
<?php if ($projLocation !== ''): ?>
                                <p class="project-case__location">
                                    <?= icon('map-pin') ?>
                                    <span><?= e($projLocation) ?></span>
                                </p>
<?php endif; ?>
                            </div>

<?php if (!empty($specs)): ?>
                            <dl class="project-case__specs">
<?php foreach ($specs as $spec): ?>
                                <div class="project-spec">
                                    <dt class="project-spec__label"><?= e((string) ($spec['label'] ?? '')) ?></dt>
                                    <dd class="project-spec__value"><?= e((string) ($spec['value'] ?? '')) ?></dd>
                                </div>
<?php endforeach; ?>
                            </dl>
<?php endif; ?>

                            <p class="project-case__desc"><?= e((string) ($proj['description'] ?? '')) ?></p>

<?php if (!empty($highlights)): ?>
                            <div class="project-case__scope">
                                <h4 class="project-case__scope-title">Installation Scope</h4>
                                <ul class="project-case__highlights">
<?php foreach ($highlights as $highlight): ?>
                                    <li>
                                        <?= icon('check-circle') ?>
                                        <span><?= e((string) $highlight) ?></span>
                                    </li>
<?php endforeach; ?>
                                </ul>
                            </div>
<?php endif; ?>

                            <div class="project-case__actions">
                                <a class="btn btn--gold btn--sm" href="<?= e(url('/request-quote?package=' . rawurlencode($quotePackage))) ?>" data-cta="quote">
                                    <span><?= e($quoteCtaLabel) ?></span>
                                    <?= icon('arrow-right') ?>
                                </a>
                                <a class="btn btn--outline-light btn--sm" href="<?= e(url('/packages#hybrid-packages')) ?>">
                                    <span>Compare Hybrid Packages</span>
                                </a>
                            </div>
                        </div>
                    </article>
<?php else: ?>
<?php
    $uploadedPath = trim((string) ($proj['image_path'] ?? ''));
    $info = $uploadedPath === '' ? media_info((string) ($proj['image_key'] ?? '')) : null;
    $fullImgUrl = $uploadedPath !== '' ? asset_url($uploadedPath) : ($info !== null ? asset_url((string) $info['src']) : '');
    $thumbImgUrl = ($uploadedPath === '' && $info !== null && !empty($info['variants'])) ? asset_url((string) reset($info['variants'])) : $fullImgUrl;
?>
<?php if (($proj['layout'] ?? 'wide') === 'panoramic'): ?>
                    <article class="project-panoramic" id="<?= e($projId) ?>" data-project-item data-category="<?= e(strtolower($projCategory)) ?>" data-animate="reveal">
                        <div class="project-panoramic__media">
                            <button
                                type="button"
                                class="project-lightbox-trigger"
                                data-lightbox-trigger
                                data-lightbox-src="<?= e($fullImgUrl) ?>"
                                data-lightbox-thumb="<?= e($thumbImgUrl) ?>"
                                data-lightbox-alt="<?= e((string) $proj['image_alt']) ?>"
                                data-lightbox-title="<?= e($projTitle) ?>"
                                data-lightbox-meta="<?= e(($isIllustrative ? 'Illustrative Layout Preview — Not an Actual Installation' : $projLocation)) ?>"
                                aria-label="Open larger preview of <?= e($projTitle) ?>"
                            >
                                <?= render_media_image((string) ($proj['image_key'] ?? ''), $uploadedPath, (string) $proj['image_alt'], [
                                    'priority' => $projIdx === 0,
                                    'sizes' => '(max-width: 767px) 100vw, 1280px',
                                    'img_class' => 'media-cover',
                                ]) ?>
                                <span class="project-lightbox-hint" aria-hidden="true">
                                    <?= icon('maximize-2') ?>
                                    <span>Inspect Photo</span>
                                </span>
                            </button>
                        </div>
                        <div class="project-card__body project-card__body--split">
                            <div>
                                <div class="project-card__meta">
<?php if ($isIllustrative): ?>
                                    <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
<?php if ($projCategory !== ''): ?>
                                    <span><?= e($projCategory) ?></span>
<?php endif; ?>
<?php if ($projType !== ''): ?>
                                    <span>&bull; <?= e($projType) ?></span>
<?php endif; ?>
<?php if ($projLocation !== ''): ?>
                                    <span>&bull; <?= e($projLocation) ?></span>
<?php endif; ?>
<?php if (!empty($proj['capacity'])): ?>
                                    <span>&bull; <?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['completion_date'])): ?>
                                    <span>&bull; <?= e((string) $proj['completion_date']) ?></span>
<?php endif; ?>
                                </div>
                                <h3 class="project-card__title"><?= e($projTitle) ?></h3>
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
                    <article class="project-wide-row" id="<?= e($projId) ?>" data-project-item data-category="<?= e(strtolower($projCategory)) ?>" data-animate="reveal">
                        <div class="project-wide-row__media">
                            <button
                                type="button"
                                class="project-lightbox-trigger"
                                data-lightbox-trigger
                                data-lightbox-src="<?= e($fullImgUrl) ?>"
                                data-lightbox-thumb="<?= e($thumbImgUrl) ?>"
                                data-lightbox-alt="<?= e((string) $proj['image_alt']) ?>"
                                data-lightbox-title="<?= e($projTitle) ?>"
                                data-lightbox-meta="<?= e(($isIllustrative ? 'Illustrative Layout Preview — Not an Actual Installation' : $projLocation)) ?>"
                                aria-label="Open larger preview of <?= e($projTitle) ?>"
                            >
                                <?= render_media_image((string) ($proj['image_key'] ?? ''), $uploadedPath, (string) $proj['image_alt'], [
                                    'sizes' => '(max-width: 899px) 100vw, 620px',
                                    'img_class' => 'media-cover',
                                ]) ?>
                                <span class="project-lightbox-hint" aria-hidden="true">
                                    <?= icon('maximize-2') ?>
                                    <span>Inspect Photo</span>
                                </span>
                            </button>
                        </div>
                        <div class="project-wide-row__body">
                            <div class="project-card__meta">
<?php if ($isIllustrative): ?>
                                <span class="badge badge--illustrative">Illustrative Layout Preview &mdash; Not an Actual Installation</span>
<?php endif; ?>
<?php if ($projCategory !== ''): ?>
                                <span><?= e($projCategory) ?></span>
<?php endif; ?>
<?php if ($projType !== ''): ?>
                                <span>&bull; <?= e($projType) ?></span>
<?php endif; ?>
<?php if ($projLocation !== ''): ?>
                                <span>&bull; <?= e($projLocation) ?></span>
<?php endif; ?>
<?php if (!empty($proj['capacity'])): ?>
                                <span>&bull; <?= e((string) $proj['capacity']) ?></span>
<?php endif; ?>
<?php if (!empty($proj['completion_date'])): ?>
                                <span>&bull; <?= e((string) $proj['completion_date']) ?></span>
<?php endif; ?>
                            </div>
                            <h3 class="project-card__title"><?= e($projTitle) ?></h3>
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
                <div class="lightbox__thumbs" id="lightbox-thumbs" aria-label="Project gallery thumbnails" hidden></div>
            </div>
        </div>
<?php
require APP_PATH . '/includes/footer.php';

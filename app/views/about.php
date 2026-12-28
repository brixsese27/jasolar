<?php
declare(strict_types=1);

$companyContent = load_content('company');
$aboutOfficial = $companyContent['about_official'] ?? [];
$siteCompany = site_config('company', []);
$showCtaBand = true;

require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="about-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">About Us</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light">About JASOLAR</span>
                        <h1 id="about-hero-heading" class="page-hero__title"><?= e((string) ($aboutOfficial['heading'] ?? 'Powering Bicol with Clean, Reliable Energy')) ?></h1>
                        <p class="page-hero__lead">Government-registered solar panel installer in Camarines Sur delivering <?= e((string) ($siteCompany['industry'] ?? 'Solar Energy Solutions and Turnkey EPC')) ?> across <?= e((string) ($siteCompany['service_area'] ?? 'Naga City and nearby areas')) ?>.</p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Company highlights">
                        <h2 class="page-hero__aside-title"><?= e((string) ($aboutOfficial['established_label'] ?? 'Established in 2018')) ?></h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('shield-check') ?><span>Government-Registered · PRC/PEE &amp; TESDA Team</span></li>
                            <li><?= icon('check-circle') ?><span>Complete In-House Execution</span></li>
                            <li><?= icon('check-circle') ?><span>Global Tier-1 Technology</span></li>
                            <li><?= icon('check-circle') ?><span>Fixed, Transparent Pricing</span></li>
                            <li><?= icon('map-pin') ?><span>Naga City &amp; Sipocot, Camarines Sur</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

<?php $aboutStory = $aboutOfficial['story'] ?? []; ?>
        <section class="section section--ivory" aria-labelledby="company-profile-heading">
            <div class="container">
                <div class="about-model-split" data-animate="reveal">
                    <figure class="about-model-figure" data-animate="media-reveal">
                        <div class="about-model-frame about-model-stage">
                            <div class="about-model-stage__solar-arc" aria-hidden="true"></div>
                            <?= render_picture('hero-jasolar-model-cutout', 'Illustrative brand visual featuring the JASOLAR emblem on a dark navy polo shirt against a photovoltaic backdrop', [
                                'priority' => true,
                                'sizes' => '(max-width: 959px) 100vw, 520px',
                                'class' => 'about-model-stage__picture',
                                'img_class' => 'about-model-stage__img object-pos-bottom',
                            ]) ?>
                            <span class="media-tag">Est. 2018 &middot; Sipocot, Bicol &amp; South Luzon</span>
                        </div>
                        <figcaption class="about-model-caption">Illustrative JASOLAR corporate brand photography.</figcaption>
                    </figure>
                    <div class="solution-feature__body about-story">
                        <span class="eyebrow">Our Story</span>
                        <h2 id="company-profile-heading" class="about-subhead"><?= e((string) ($aboutStory['title'] ?? 'From Humble Beginnings to Powering Bicol and South Luzon')) ?></h2>
                        <div class="about-story__prose">
<?php foreach ($aboutStory['paragraphs'] ?? [] as $paragraph): ?>
                            <p><?= e((string) $paragraph) ?></p>
<?php endforeach; ?>
                        </div>
<?php if (!empty($aboutStory['mission'])): ?>
                        <blockquote class="about-story__mission">
                            <p><?= e((string) $aboutStory['mission']) ?></p>
                        </blockquote>
<?php endif; ?>
                        <div class="value-badge-plaque">
                            <strong class="value-badge-plaque__year">Est. 2018</strong>
                            <span class="value-badge-plaque__text">PRC &amp; PEE Licensed Engineers &amp;<br>TESDA-Certified Installers</span>
                        </div>
                        <div class="hero__actions">
                            <a class="btn btn--gold" href="<?= e(url('/packages')) ?>">
                                <span>Explore Solar Packages</span>
                                <?= icon('arrow-right') ?>
                            </a>
                            <a class="btn btn--outline-navy" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                                <span>Get a Free Custom Quote</span>
                            </a>
                        </div>
                    </div>
                </div>
<?php if (!empty($aboutStory['milestones']) && is_array($aboutStory['milestones'])): ?>
                <ol class="about-milestones" data-animate="reveal" aria-label="JASOLAR company milestones">
<?php foreach ($aboutStory['milestones'] as $milestone): ?>
                    <li class="about-milestones__item">
                        <span class="about-milestones__era tabular-nums"><?= e((string) ($milestone['era'] ?? '')) ?></span>
                        <h3 class="about-milestones__title"><?= e((string) ($milestone['title'] ?? '')) ?></h3>
                        <p class="about-milestones__detail"><?= e((string) ($milestone['detail'] ?? '')) ?></p>
                    </li>
<?php endforeach; ?>
                </ol>
<?php endif; ?>
            </div>
        </section>

        <section class="section section--ocean" aria-labelledby="accountability-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow eyebrow--light">Our Commitment</span>
                    <h2 id="accountability-heading">Full Accountability From Day One</h2>
                    <p class="section-lead"><?= e((string) ($aboutOfficial['accountability_lead'] ?? '')) ?></p>
                </div>

                <div class="editorial-three-col" data-animate="stagger-group">
<?php foreach (array_values($aboutOfficial['pillars'] ?? []) as $idx => $pillar): ?>
                    <article class="editorial-pillar" data-animate="stagger-item">
                        <div class="editorial-pillar__head">
                            <div class="value-cell__icon"><?= icon((string) $pillar['icon']) ?></div>
                            <span class="editorial-pillar__num tabular-nums"><?= e(sprintf('%02d', $idx + 1)) ?></span>
                        </div>
                        <h3><?= e((string) $pillar['title']) ?></h3>
                        <p><?= e((string) $pillar['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>

                <div class="about-manifesto" data-animate="reveal">
                    <p class="about-manifesto__quote">&ldquo;<?= e((string) ($aboutOfficial['closing'] ?? '')) ?>&rdquo;</p>
<?php if (!empty($aboutOfficial['disclaimer'])): ?>
                    <p class="about-manifesto__note"><?= e((string) $aboutOfficial['disclaimer']) ?></p>
<?php endif; ?>
                </div>
            </div>
        </section>

        <section class="section section--navy" aria-labelledby="about-epc-heading">
            <div class="container">
                <div class="epc-split">
                    <div data-animate="reveal">
                        <span class="eyebrow eyebrow--light">Methodology</span>
                        <h2 id="about-epc-heading"><?= e((string) ($companyContent['epc_overview']['title'] ?? 'Turnkey Solar EPC Built for Long-Term Performance')) ?></h2>
                        <p class="section-lead"><?= e((string) ($companyContent['epc_overview']['lead'] ?? '')) ?></p>
                    </div>
                    <div class="epc-media" data-animate="media-reveal">
                        <?= render_picture('solar-installation', 'Illustrative solar photovoltaic installation team mounting rooftop solar panels', [
                            'sizes' => '(max-width: 959px) 100vw, 620px',
                            'img_class' => 'media-cover object-pos-top',
                        ]) ?>
                    </div>
                </div>

                <div class="epc-pillars" data-animate="stagger-group">
<?php foreach (array_values($companyContent['epc_overview']['pillars'] ?? []) as $idx => $pillar): ?>
                    <article class="epc-pillar" data-animate="stagger-item">
                        <div class="epc-pillar__head">
                            <span class="epc-pillar__code" aria-hidden="true"><?= e((string) $pillar['code']) ?></span>
                            <span class="epc-pillar__phase tabular-nums">Phase <?= e(sprintf('%02d', $idx + 1)) ?></span>
                        </div>
                        <h3 class="epc-pillar__title"><?= e((string) $pillar['name']) ?></h3>
                        <p class="epc-pillar__desc"><?= e((string) $pillar['description']) ?></p>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>

<?php
$credentialSectionOptions = [
    'section_id' => 'about-credentials',
    'heading_id' => 'about-credentials-heading',
    'surface' => 'ivory',
];
require APP_PATH . '/includes/credentials-section.php';

$teamData = load_content('team');
$teamMembers = $teamData['members'] ?? [];
$teamGroups = $teamData['groups'] ?? [];
if (!empty($teamMembers)):
?>
        <section id="about-team" class="section section--ocean team-section" aria-labelledby="about-team-heading">
            <div class="container">
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow eyebrow--light"><?= e((string) ($teamData['eyebrow'] ?? 'OUR PEOPLE · LICENSED & CERTIFIED')) ?></span>
                    <h2 id="about-team-heading"><?= e((string) ($teamData['title'] ?? 'Meet Our Engineering & Installation Team')) ?></h2>
                    <p class="section-lead"><?= e((string) ($teamData['lead'] ?? '')) ?></p>
                </div>

                <div class="team-grid" data-animate="stagger-group">
<?php foreach ($teamMembers as $member): ?>
<?php $groupLabel = (string) ($teamGroups[$member['team_group']] ?? 'JASOLAR Team'); ?>
                    <article class="team-card" data-animate="stagger-item">
                        <div class="team-card__media">
<?php if (!empty($member['photo_path'])): ?>
                            <img src="<?= e(asset_url((string) $member['photo_path'])) ?>" alt="<?= e((string) $member['full_name'] . ' — ' . (string) $member['role_title']) ?>" class="media-cover object-pos-top" loading="lazy">
<?php else: ?>
                            <div class="team-card__placeholder" aria-hidden="true"><?= icon($member['team_group'] === 'engineers' ? 'award' : 'shield-check') ?></div>
<?php endif; ?>
<?php if (!empty($member['credential_badge'])): ?>
                            <span class="team-card__badge"><?= e((string) $member['credential_badge']) ?></span>
<?php endif; ?>
                        </div>
                        <div class="team-card__body">
                            <span class="team-card__group"><?= e($groupLabel) ?></span>
                            <h3 class="team-card__name"><?= e((string) $member['full_name']) ?></h3>
                            <p class="team-card__role"><?= e((string) $member['role_title']) ?></p>
<?php if (!empty($member['bio'])): ?>
                            <p class="team-card__bio"><?= e((string) $member['bio']) ?></p>
<?php endif; ?>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>
<?php if (cms_is_hiring_live()): ?>
<?php $_abtCareers = load_content('careers'); ?>
                <div class="team-hiring-banner" data-animate="reveal">
                    <div>
                        <span class="badge badge--popular">We Are Hiring</span>
                        <h3><?= e((string) ($_abtCareers['headline'] ?? 'Build Your Career in Renewable Energy')) ?></h3>
                        <p><?= e((string) ($_abtCareers['intro'] ?? 'Explore open engineering, installation, electrical, and sales roles across Bicol.')) ?></p>
                    </div>
                    <a class="btn btn--gold" href="<?= e(url('/careers')) ?>">
                        <span>View Open Positions</span>
                        <?= icon('arrow-right') ?>
                    </a>
                </div>
<?php endif; ?>
            </div>
        </section>
<?php elseif (cms_is_hiring_live()): ?>
<?php $_abtCareers = load_content('careers'); ?>
        <section class="section section--ocean section--compact" aria-labelledby="about-hiring-heading">
            <div class="container">
                <div class="team-hiring-banner" data-animate="reveal">
                    <div>
                        <span class="badge badge--popular">We Are Hiring</span>
                        <h2 id="about-hiring-heading"><?= e((string) ($_abtCareers['headline'] ?? 'Build Your Career in Renewable Energy')) ?></h2>
                        <p><?= e((string) ($_abtCareers['intro'] ?? 'Explore open engineering, installation, electrical, and sales roles across Bicol.')) ?></p>
                    </div>
                    <a class="btn btn--gold" href="<?= e(url('/careers')) ?>">
                        <span>View Open Positions</span>
                        <?= icon('arrow-right') ?>
                    </a>
                </div>
            </div>
        </section>
<?php endif; ?>

        <section class="section section--silver" aria-labelledby="commissioning-heading">
            <div class="container">
                <div class="inspection-card" data-animate="reveal">
                    <div class="inspection-card__media">
                        <?= render_picture('solar-maintenance', 'Illustrative technical inspection of wall-mounted solar inverter and electrical protection gear', [
                            'sizes' => '(max-width: 859px) 100vw, 620px',
                            'img_class' => 'media-cover object-pos-top',
                        ]) ?>
                    </div>
                    <div>
                        <span class="eyebrow">Quality Assurance</span>
                        <h2 id="commissioning-heading">Electrical Safety &amp; System Commissioning</h2>
                        <p class="section-lead">Every photovoltaic and storage deployment requires careful attention to DC/AC protection, inverter configuration, and site verification before handover.</p>
                        <p>During our on-site load audit and roof inspection, JASOLAR reviews roof suitability, electrical capacity, and protective switchgear requirements so property owners receive transparent upfront proposals.</p>
                        <div class="hero__actions">
                            <a class="link-arrow" href="<?= e(url('/request-quote')) ?>" data-cta="quote">
                                <span>Schedule a Free On-Site Audit</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

<?php
$testimonialSectionOptions = [
    'mode' => 'compact',
    'section_id' => 'about-testimonials',
    'heading_id' => 'about-testimonials-heading',
    'limit' => 3,
];
require APP_PATH . '/includes/testimonials-section.php';
require APP_PATH . '/includes/footer.php';

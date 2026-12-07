<?php
declare(strict_types=1);

$careersData = load_content('careers');
$hiringActive = !empty($careersData['enabled']) && !empty($careersData['jobs']);
$jobs = $hiringActive ? ($careersData['jobs'] ?? []) : [];
$applyLink = trim((string) ($careersData['apply_link'] ?? ''));
$contact = site_config('contact', []);
$formConfig = get_form_config('careers');
$selectedRole = trim((string) ($_GET['role'] ?? ''));

$extraSchemas = !empty($jobs) ? build_careers_schemas($jobs) : [];
$showCtaBand = false;
require APP_PATH . '/includes/header.php';
?>

        <section class="page-hero" aria-labelledby="careers-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Careers</span>
                </nav>
                <div class="page-hero__split">
                    <div>
                        <span class="eyebrow eyebrow--light"><?= e((string) ($careersData['eyebrow'] ?? 'CAREERS AT JASOLAR')) ?></span>
                        <h1 id="careers-hero-heading" class="page-hero__title"><?= e((string) ($careersData['headline'] ?? 'Build Clean Energy Careers in Bicol.')) ?></h1>
                        <p class="page-hero__lead"><?= e((string) ($careersData['intro'] ?? '')) ?></p>
                    </div>
                    <aside class="page-hero__aside" aria-label="Work environment highlights">
                        <h2 class="page-hero__aside-title">Why Work With JASOLAR</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('award') ?><span>Work alongside PRC &amp; PEE Licensed Engineers</span></li>
                            <li><?= icon('shield-check') ?><span>Safety-First Installation Culture</span></li>
                            <li><?= icon('map-pin') ?><span>Based in Naga City &amp; Sipocot, Camarines Sur</span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ivory" aria-labelledby="open-roles-heading">
            <div class="container">
<?php if (!empty($jobs)): ?>
                <div class="section-header" data-animate="reveal">
                    <span class="eyebrow">Open Positions</span>
                    <h2 id="open-roles-heading">Current Opportunities (<?= e((string) count($jobs)) ?>)</h2>
                    <p class="section-lead">Review our open technical and engineering roles below and send your application directly to our team.</p>
                </div>

                <div class="careers-list">
<?php foreach ($jobs as $job): ?>
                    <article class="job-card" id="job-<?= e((string) $job['slug']) ?>">
                        <div class="job-card__header">
                            <div>
                                <div class="job-card__badges">
                                    <span class="badge badge--popular"><?= e((string) $job['employment_type']) ?></span>
                                    <span class="job-card__dept"><?= e((string) $job['department']) ?></span>
                                </div>
                                <h3 class="job-card__title"><?= e((string) $job['title']) ?></h3>
                                <p class="job-card__meta">
                                    <span><?= icon('map-pin') ?> <?= e((string) $job['location']) ?></span>
<?php if (!empty($job['salary_range'])): ?>
                                    <span>&bull; <?= e((string) $job['salary_range']) ?></span>
<?php endif; ?>
                                </p>
                            </div>
                            <div class="job-card__actions">
                                <a class="btn btn--gold btn--sm" href="#apply-form-section">
                                    <span>Apply Now</span>
                                    <?= icon('arrow-right') ?>
                                </a>
<?php if ($applyLink !== '' && str_starts_with($applyLink, 'https://')): ?>
                                <a class="btn btn--outline-navy btn--sm" href="<?= e($applyLink) ?>" target="_blank" rel="noopener noreferrer">
                                    <span>External Apply</span>
                                    <?= icon('external-link') ?>
                                </a>
<?php endif; ?>
                            </div>
                        </div>
<?php if (!empty($job['summary'])): ?>
                        <p class="job-card__summary"><?= e((string) $job['summary']) ?></p>
<?php endif; ?>
                        <div class="job-card__details">
<?php if (!empty($job['qualifications'])): ?>
                            <div>
                                <h4>Qualifications</h4>
                                <p class="job-card__multiline"><?= nl2br(e((string) $job['qualifications']), false) ?></p>
                            </div>
<?php endif; ?>
<?php if (!empty($job['responsibilities'])): ?>
                            <div>
                                <h4>Key Responsibilities</h4>
                                <p class="job-card__multiline"><?= nl2br(e((string) $job['responsibilities']), false) ?></p>
                            </div>
<?php endif; ?>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>
<?php else: ?>
                <div class="projects-empty">
                    <span class="eyebrow">Careers Update</span>
                    <h2 id="open-roles-heading">No Open Positions Right Now</h2>
                    <p>We do not have active public openings posted at the moment, but licensed PRC/PEE engineers and TESDA-certified solar installers are welcome to reach out via <a href="mailto:<?= e((string) ($contact['email'] ?? 'alontok@jasolarph.com')) ?>"><?= e((string) ($contact['email'] ?? 'alontok@jasolarph.com')) ?></a>.</p>
                </div>
<?php endif; ?>
            </div>
        </section>

<?php if (!empty($jobs)): ?>
        <section id="apply-form-section" class="section section--silver" aria-labelledby="apply-form-heading">
            <div class="container container--narrow">
                <div class="form-panel">
                    <div class="form-panel__header">
                        <span class="eyebrow">Direct Application</span>
                        <h2 id="apply-form-heading">Apply for an Open Role</h2>
                        <p class="form-panel__subtitle">Complete the quick form below and include a link to your resume, PRC/TESDA credentials, or brief work background.</p>
                    </div>

                    <form
                        class="form-grid form-grid--2col"
                        id="careers-application-form"
                        method="POST"
<?= ($formConfig['mode'] === 'active' && !empty($formConfig['action'])) ? '                        action="' . e($formConfig['action']) . '"' . "\n" : '' ?>
                        novalidate
                        data-jasolar-form="careers"
                        data-form-mode="<?= e($formConfig['mode']) ?>"
                        data-form-endpoint="<?= e($formConfig['endpoint']) ?>"
                        data-form-subject="<?= e($formConfig['subject']) ?>"
                        data-form-timeout="<?= (int) $formConfig['timeout_ms'] ?>"
                        data-source-page="/careers"
                        data-fallback-email="<?= e((string) ($contact['email'] ?? 'alontok@jasolarph.com')) ?>"
                        data-fallback-phone="<?= e((string) ($contact['globe_display'] ?? '0927 888 8881')) ?>"
                    >
                        <input type="hidden" name="_subject" value="<?= e($formConfig['subject']) ?>">
                        <input type="hidden" name="_template" value="table">
<?php if (!empty($formConfig['cc_emails'])): ?>
                        <input type="hidden" name="_cc" value="<?= e((string) $formConfig['cc_emails']) ?>">
<?php endif; ?>
                        <div class="form-field--full">
                            <div class="form-status is-hidden" id="careers-form-status" role="status" aria-live="polite" tabindex="-1"></div>
                        </div>

                        <div class="hp-field" aria-hidden="true">
                            <label for="careers-honey">Leave this field blank</label>
                            <input type="text" id="careers-honey" name="_honey" tabindex="-1" autocomplete="off" value="">
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="career-full-name">Full Name <span class="form-label__req" aria-hidden="true">*</span></label>
                            <input class="form-input" type="text" id="career-full-name" name="full_name" autocomplete="name" maxlength="120" required aria-describedby="career-full-name-error">
                            <span class="form-error" id="career-full-name-error" role="alert"></span>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="career-role">Position Applying For <span class="form-label__req" aria-hidden="true">*</span></label>
                            <select class="form-select" id="career-role" name="position" required aria-describedby="career-role-error">
                                <option value="">Select open position</option>
<?php foreach ($jobs as $job): ?>
                                <option value="<?= e((string) $job['title']) ?>"<?= $selectedRole === (string) $job['slug'] ? ' selected' : '' ?>><?= e((string) $job['title']) ?> (<?= e((string) $job['location']) ?>)</option>
<?php endforeach; ?>
                            </select>
                            <span class="form-error" id="career-role-error" role="alert"></span>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="career-email">Email Address <span class="form-label__req" aria-hidden="true">*</span></label>
                            <input class="form-input" type="email" id="career-email" name="email" autocomplete="email" maxlength="160" required aria-describedby="career-email-error">
                            <span class="form-error" id="career-email-error" role="alert"></span>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="career-phone">Mobile Number <span class="form-label__req" aria-hidden="true">*</span></label>
                            <input class="form-input" type="tel" id="career-phone" name="phone" autocomplete="tel" maxlength="15" required placeholder="09XX XXX XXXX" aria-describedby="career-phone-error">
                            <span class="form-error" id="career-phone-error" role="alert"></span>
                        </div>

                        <div class="form-field form-field--full">
                            <label class="form-label" for="career-credentials">PRC / PEE License or TESDA Certification &amp; Experience <span class="form-label__req" aria-hidden="true">*</span></label>
                            <textarea class="form-textarea" id="career-credentials" name="message" rows="4" maxlength="2000" required placeholder="Share your license/certification details, years of solar or electrical experience, location, and optional Google Drive/LinkedIn resume link." aria-describedby="career-credentials-error"></textarea>
                            <span class="form-error" id="career-credentials-error" role="alert"></span>
                        </div>

                        <div class="form-field form-field--full">
                            <label class="form-checkbox" for="career-privacy">
                                <input type="checkbox" id="career-privacy" name="privacy_ack" value="accepted" required aria-describedby="career-privacy-error">
                                <span>I consent to JASOLAR reviewing my application details in line with the <a href="<?= e(url('/privacy-policy')) ?>">Privacy Policy</a>.</span>
                            </label>
                            <span class="form-error" id="career-privacy-error" role="alert"></span>
                        </div>

                        <div class="form-field form-field--full">
                            <button type="submit" class="btn btn--gold btn--lg" data-submit-btn>
                                <span data-submit-label>Submit Application</span>
                                <?= icon('arrow-right') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
<?php endif; ?>
<?php
require APP_PATH . '/includes/footer.php';

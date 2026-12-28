<?php
declare(strict_types=1);

$careersData = load_content('careers');
$hiringActive = !empty($careersData['enabled']) && !empty($careersData['jobs']);
$jobs = $hiringActive ? ($careersData['jobs'] ?? []) : [];
$applyLink = trim((string) ($careersData['apply_link'] ?? ''));
$contact = site_config('contact', []);
$applicationEmail = trim((string) ($careersData['application_email'] ?? ''));
if ($applicationEmail === '' || filter_var($applicationEmail, FILTER_VALIDATE_EMAIL) === false) {
    $applicationEmail = (string) ($contact['email'] ?? 'alontok@jasolarph.com');
}
$howToApply = trim((string) ($careersData['how_to_apply'] ?? ''));
if ($howToApply === '') {
    $howToApply = 'Interested applicants may send their updated CV to ' . $applicationEmail . ' and indicate their desired position in the email subject line.';
}
$closingTagline = trim((string) ($careersData['closing_tagline'] ?? 'Join us in powering a brighter, sustainable future.'));
$formConfig = get_form_config('careers');
$selectedRole = trim((string) ($_GET['role'] ?? ''));

$roleIcon = static function (string $title): string {
    $t = strtolower($title);
    if (str_contains($t, 'engineer')) {
        return 'award';
    }
    if (str_contains($t, 'installer') || str_contains($t, 'tesda')) {
        return 'wrench';
    }
    if (str_contains($t, 'electrician')) {
        return 'zap';
    }
    if (str_contains($t, 'sales') || str_contains($t, 'representative')) {
        return 'users';
    }
    return 'briefcase';
};

$extraSchemas = !empty($jobs) ? build_careers_schemas($jobs) : [];
if (!$hiringActive) {
    $pageMeta['indexable'] = false;
    if (is_indexing_allowed() && !headers_sent()) {
        header('X-Robots-Tag: noindex, follow');
    }
}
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
                        <span class="eyebrow eyebrow--light"><?= e((string) ($careersData['eyebrow'] ?? 'Careers at JA Solar Philippines')) ?></span>
                        <h1 id="careers-hero-heading" class="page-hero__title"><?= e((string) ($careersData['headline'] ?? 'Build Your Career in Renewable Energy')) ?></h1>
                        <p class="page-hero__lead"><?= e((string) ($careersData['intro'] ?? '')) ?></p>
<?php if ($hiringActive): ?>
                        <div class="hero__actions careers-hero__actions">
                            <a class="btn btn--gold btn--lg" href="mailto:<?= e($applicationEmail) ?>?subject=<?= e(rawurlencode('Career Application - JA Solar Philippines')) ?>">
                                <?= icon('send') ?>
                                <span>Apply Now</span>
                            </a>
                            <a class="btn btn--outline-light btn--lg" href="#open-roles-heading">
                                <span>View Open Positions (<?= e((string) count($jobs)) ?>)</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
<?php endif; ?>
                    </div>
                    <aside class="page-hero__aside" aria-label="Work environment highlights">
                        <h2 class="page-hero__aside-title">Why Work With JASOLAR</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('award') ?><span>DOE-Accredited &amp; PRC / PEE Engineering Standards</span></li>
                            <li><?= icon('shield-check') ?><span>Safety-First TESDA Installation Culture</span></li>
                            <li><?= icon('map-pin') ?><span>Serving Homes &amp; Businesses Across Bicol</span></li>
                            <li><?= icon('mail') ?><span>Direct CV Review: <?= e($applicationEmail) ?></span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section class="section section--ivory" aria-labelledby="open-roles-heading">
            <div class="container">
<?php if (!empty($jobs)): ?>
                <div class="section-header">
                    <span class="eyebrow">We Are Hiring</span>
                    <h2 id="open-roles-heading">Current Job Openings (<?= e((string) count($jobs)) ?>)</h2>
                    <p class="section-lead">Explore our active opportunities across Bicol. Click <strong>Apply Now</strong> on any position to email your CV with the role pre-filled, or use the quick online application form below.</p>
                </div>

                <div class="careers-grid">
<?php foreach ($jobs as $job): ?>
<?php
    $jobTitle = (string) ($job['title'] ?? '');
    $jobSlug = (string) ($job['slug'] ?? '');
    $jobMailto = 'mailto:' . $applicationEmail . '?subject=' . rawurlencode('Application - ' . $jobTitle);
    $hasExtraDetails = !empty($job['qualifications']) || !empty($job['responsibilities']);
?>
                    <article class="job-card job-card--grid" id="job-<?= e($jobSlug) ?>">
                        <div class="job-card__top">
                            <div class="job-card__icon" aria-hidden="true">
                                <?= icon($roleIcon($jobTitle)) ?>
                            </div>
                            <div class="job-card__badges">
                                <span class="badge badge--popular"><?= e((string) $job['employment_type']) ?></span>
                                <span class="job-card__dept"><?= e((string) $job['department']) ?></span>
                            </div>
                        </div>

                        <h3 class="job-card__title"><?= e($jobTitle) ?></h3>
                        <p class="job-card__meta">
                            <span><?= icon('map-pin') ?> <?= e((string) $job['location']) ?></span>
<?php if (!empty($job['salary_range'])): ?>
                            <span>&bull; <?= e((string) $job['salary_range']) ?></span>
<?php endif; ?>
                        </p>

<?php if (!empty($job['summary'])): ?>
                        <p class="job-card__summary"><?= e((string) $job['summary']) ?></p>
<?php endif; ?>

<?php if ($hasExtraDetails): ?>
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
<?php endif; ?>

                        <div class="job-card__actions">
                            <a class="btn btn--gold btn--sm" href="<?= e($jobMailto) ?>">
                                <?= icon('mail') ?>
                                <span>Apply Now</span>
                            </a>
                            <a class="btn btn--outline-navy btn--sm" href="#apply-form-section" data-career-select-role="<?= e($jobTitle) ?>">
                                <span>Online Form</span>
                                <?= icon('arrow-right') ?>
                            </a>
<?php if ($applyLink !== '' && str_starts_with($applyLink, 'https://')): ?>
                            <a class="btn btn--outline-navy btn--sm" href="<?= e($applyLink) ?>" target="_blank" rel="noopener noreferrer">
                                <span>External Apply</span>
                                <?= icon('external-link') ?>
                            </a>
<?php endif; ?>
                        </div>
                    </article>
<?php endforeach; ?>
                </div>

                <div class="careers-howto">
                    <div class="careers-howto__body">
                        <span class="eyebrow eyebrow--light">How to Apply</span>
                        <h2 class="careers-howto__title">Send Your Updated CV Directly</h2>
                        <p class="careers-howto__text"><?= e($howToApply) ?></p>
                        <p class="careers-howto__tagline"><?= icon('sun') ?> <span><?= e($closingTagline) ?></span></p>
                    </div>
                    <div class="careers-howto__actions">
                        <a class="btn btn--gold btn--lg" href="mailto:<?= e($applicationEmail) ?>?subject=<?= e(rawurlencode('Career Application - JA Solar Philippines')) ?>">
                            <?= icon('send') ?>
                            <span>Apply Now</span>
                        </a>
                        <a class="careers-howto__email" href="mailto:<?= e($applicationEmail) ?>">
                            <?= icon('mail') ?>
                            <span><?= e($applicationEmail) ?></span>
                        </a>
                    </div>
                </div>
<?php else: ?>
                <div class="projects-empty">
                    <span class="eyebrow">Careers Update</span>
                    <h2 id="open-roles-heading">No Open Positions Right Now</h2>
                    <p>We do not have active public openings posted at the moment, but qualified engineers, installers, electricians, and sales professionals are welcome to send their CV to <a href="mailto:<?= e($applicationEmail) ?>"><?= e($applicationEmail) ?></a>.</p>
                </div>
<?php endif; ?>
            </div>
        </section>

<?php if (!empty($jobs)): ?>
        <section id="apply-form-section" class="section section--silver" aria-labelledby="apply-form-heading">
            <div class="container container--narrow">
                <div class="form-panel">
                    <div class="form-panel__header">
                        <span class="eyebrow">Quick Online Application</span>
                        <h2 id="apply-form-heading">Or Apply Directly Online</h2>
                        <p class="form-panel__subtitle">Prefer applying from your phone? Submit your details below and our hiring team at <strong><?= e($applicationEmail) ?></strong> will review your profile.</p>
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
                        data-fallback-email="<?= e($applicationEmail) ?>"
                        data-fallback-phone="<?= e((string) ($contact['globe_display'] ?? '0927 888 8881')) ?>"
                    >
                        <input type="hidden" name="_subject" value="<?= e($formConfig['subject']) ?>">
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
                            <label class="form-label" for="career-credentials">Credentials, Experience &amp; CV Link <span class="form-label__req" aria-hidden="true">*</span></label>
                            <textarea class="form-textarea" id="career-credentials" name="message" rows="4" maxlength="2000" required placeholder="Share your PRC license, TESDA NC II certification, electrical/sales background, location in Bicol, and optional Google Drive/LinkedIn CV link." aria-describedby="career-credentials-error"></textarea>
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

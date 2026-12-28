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
$selectedRoleTitle = '';
foreach ($jobs as $_j) {
    if ($selectedRole !== '' && ($selectedRole === (string) ($_j['slug'] ?? '') || strcasecmp($selectedRole, (string) ($_j['title'] ?? '')) === 0)) {
        $selectedRoleTitle = (string) $_j['title'];
        break;
    }
}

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

        <section class="page-hero careers-hero" aria-labelledby="careers-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Careers</span>
                </nav>
                <div class="page-hero__split">
                    <div>
<?php if ($hiringActive): ?>
                        <div class="careers-hero__badges" data-animate="hero-item">
                            <span class="home-careers__pill">
                                <span class="site-promo-banner__dot" aria-hidden="true"></span>
                                <span>We Are Hiring &middot; <?= e((string) count($jobs)) ?> Open Roles</span>
                            </span>
                            <span class="eyebrow eyebrow--light"><?= e((string) ($careersData['eyebrow'] ?? 'Careers at JA Solar Philippines')) ?></span>
                        </div>
<?php else: ?>
                        <span class="eyebrow eyebrow--light" data-animate="hero-item"><?= e((string) ($careersData['eyebrow'] ?? 'Careers at JA Solar Philippines')) ?></span>
<?php endif; ?>
                        <h1 id="careers-hero-heading" class="page-hero__title" data-animate="hero-item"><?= e((string) ($careersData['headline'] ?? 'Build Your Career in Renewable Energy')) ?></h1>
                        <p class="page-hero__lead" data-animate="hero-item"><?= e((string) ($careersData['intro'] ?? '')) ?></p>
<?php if ($hiringActive): ?>
                        <div class="hero__actions careers-hero__actions" data-animate="hero-item">
                            <a class="btn btn--gold btn--lg" href="#apply-form-section">
                                <?= icon('upload') ?>
                                <span>Apply &amp; Upload CV</span>
                            </a>
                            <a class="btn btn--outline-light btn--lg" href="#open-roles">
                                <span>Explore Open Roles (<?= e((string) count($jobs)) ?>)</span>
                                <?= icon('arrow-right') ?>
                            </a>
                        </div>
<?php endif; ?>
                    </div>
                    <aside class="page-hero__aside careers-hero__aside" aria-label="Work environment highlights" data-animate="hero-item">
                        <h2 class="page-hero__aside-title">Why Build Your Career With Us</h2>
                        <ul class="page-hero__aside-list">
                            <li><?= icon('award') ?><span>DOE-Accredited &amp; PRC / PEE Engineering Standards</span></li>
                            <li><?= icon('shield-check') ?><span>Safety-First TESDA Field Installation Culture</span></li>
                            <li><?= icon('map-pin') ?><span>Serving Residential, Commercial &amp; Farm Projects Across Bicol</span></li>
                            <li><?= icon('mail') ?><span>Direct CV Review: <strong><?= e($applicationEmail) ?></strong></span></li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <section id="open-roles" class="section section--ivory careers-openings-section" aria-labelledby="open-roles-heading">
            <div class="container">
<?php if (!empty($jobs)): ?>
                <div class="careers-section-head">
                    <div>
                        <span class="eyebrow">Current Opportunities</span>
                        <h2 id="open-roles-heading">Current Job Openings</h2>
                        <p class="section-lead">Choose a role below to attach your CV directly online, or email your resume straight to our hiring team.</p>
                    </div>
                    <div class="careers-section-head__stat" aria-label="<?= e((string) count($jobs)) ?> active positions">
                        <strong class="tabular-nums"><?= e(str_pad((string) count($jobs), 2, '0', STR_PAD_LEFT)) ?></strong>
                        <span>Active Roles<br>Across Bicol</span>
                    </div>
                </div>

                <div class="careers-grid">
<?php foreach ($jobs as $jobIdx => $job): ?>
<?php
    $jobTitle = (string) ($job['title'] ?? '');
    $jobSlug = (string) ($job['slug'] ?? '');
    $jobNum = str_pad((string) ($jobIdx + 1), 2, '0', STR_PAD_LEFT);
    $jobMailto = 'mailto:' . $applicationEmail . '?subject=' . rawurlencode('Application - ' . $jobTitle);
    $hasExtraDetails = !empty($job['qualifications']) || !empty($job['responsibilities']);
?>
                    <article class="job-card job-card--grid" id="job-<?= e($jobSlug) ?>" data-animate="careers-card">
                        <span class="job-card__accent" aria-hidden="true"></span>
                        <div class="job-card__top">
                            <div class="job-card__icon" aria-hidden="true">
                                <?= icon($roleIcon($jobTitle)) ?>
                            </div>
                            <div class="job-card__badges">
                                <span class="badge badge--popular"><?= e((string) $job['employment_type']) ?></span>
                                <span class="job-card__dept"><?= e((string) $job['department']) ?></span>
                            </div>
                            <span class="job-card__num tabular-nums" aria-hidden="true"><?= e($jobNum) ?></span>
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

                        <div class="job-card__actions job-card__actions--split">
                            <a class="btn btn--gold btn--sm" href="#apply-form-section" data-career-select-role="<?= e($jobTitle) ?>">
                                <?= icon('upload') ?>
                                <span>Apply with CV</span>
                            </a>
                            <a class="btn btn--outline-navy btn--sm" href="<?= e($jobMailto) ?>">
                                <?= icon('mail') ?>
                                <span>Email Directly</span>
                            </a>
<?php if ($applyLink !== '' && str_starts_with($applyLink, 'https://')): ?>
                            <a class="btn btn--outline-navy btn--sm job-card__action-full" href="<?= e($applyLink) ?>" target="_blank" rel="noopener noreferrer">
                                <span>External Apply</span>
                                <?= icon('external-link') ?>
                            </a>
<?php endif; ?>
                        </div>
                    </article>
<?php endforeach; ?>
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
        <section id="apply-form-section" class="section section--silver careers-apply-section" aria-labelledby="apply-form-heading">
            <div class="container">
                <div class="careers-studio" data-careers-studio>
                    <aside class="careers-studio__rail" aria-label="How to apply instructions">
                        <div class="careers-studio__rail-head">
                            <span class="eyebrow eyebrow--light">How to Apply</span>
                            <h2 class="careers-studio__rail-title">Send Your Application &amp; CV</h2>
                            <p class="careers-studio__rail-lead"><?= e($howToApply) ?></p>
                        </div>

                        <ol class="careers-steps">
                            <li class="careers-steps__item">
                                <span class="careers-steps__num tabular-nums" aria-hidden="true">01</span>
                                <div>
                                    <strong>Select Your Position</strong>
                                    <p>Choose your desired role from our open positions in Bicol.</p>
                                </div>
                            </li>
                            <li class="careers-steps__item">
                                <span class="careers-steps__num tabular-nums" aria-hidden="true">02</span>
                                <div>
                                    <strong>Attach Your Updated CV</strong>
                                    <p>Upload your PDF, DOC, or DOCX resume (up to 5 MB) right in the form.</p>
                                </div>
                            </li>
                            <li class="careers-steps__item">
                                <span class="careers-steps__num tabular-nums" aria-hidden="true">03</span>
                                <div>
                                    <strong>Direct Team Review</strong>
                                    <p>Your CV is delivered straight to our hiring inbox for fast screening.</p>
                                </div>
                            </li>
                        </ol>

                        <div class="careers-studio__direct">
                            <span class="careers-studio__direct-label">Prefer sending via your email app?</span>
                            <a class="btn btn--outline-light btn--sm btn--full" href="mailto:<?= e($applicationEmail) ?>?subject=<?= e(rawurlencode('Career Application - JA Solar Philippines')) ?>">
                                <?= icon('mail') ?>
                                <span>Apply Now &mdash; <?= e($applicationEmail) ?></span>
                            </a>
                        </div>

                        <p class="careers-studio__tagline">
                            <?= icon('sun') ?>
                            <span><?= e($closingTagline) ?></span>
                        </p>
                    </aside>

                    <div class="careers-studio__form-wrap" id="careers-form-card">
                        <div class="careers-studio__form-head">
                            <div>
                                <span class="eyebrow">Direct Online Application</span>
                                <h2 id="apply-form-heading">Apply Directly Online</h2>
                                <p class="form-panel__subtitle">Attach your CV file below or share your credentials — sent straight to <strong><?= e($applicationEmail) ?></strong>.</p>
                            </div>
                            <span class="careers-selected-pill<?= $selectedRoleTitle === '' ? ' is-hidden' : '' ?>" id="career-selected-pill">
                                <?= icon('briefcase') ?>
                                <span id="career-selected-pill-text"><?= e($selectedRoleTitle) ?></span>
                            </span>
                        </div>

                        <div class="careers-role-pills" role="group" aria-label="Quick select position">
<?php foreach ($jobs as $job): ?>
<?php
    $pTitle = (string) ($job['title'] ?? '');
    $isPillSelected = ($selectedRoleTitle !== '' && $selectedRoleTitle === $pTitle);
?>
                            <button
                                type="button"
                                class="careers-role-pill<?= $isPillSelected ? ' is-active' : '' ?>"
                                data-career-role-pill="<?= e($pTitle) ?>"
                                aria-pressed="<?= $isPillSelected ? 'true' : 'false' ?>"
                            >
                                <?= icon($roleIcon($pTitle), 'icon careers-role-pill__icon') ?>
                                <span><?= e($pTitle) ?></span>
                            </button>
<?php endforeach; ?>
                        </div>

                        <form
                            class="form-grid form-grid--2col"
                            id="careers-application-form"
                            method="POST"
                            enctype="multipart/form-data"
<?= ($formConfig['mode'] === 'active' && !empty($formConfig['action'])) ? '                            action="' . e($formConfig['action']) . '"' . "\n" : '' ?>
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
                                <input class="form-input" type="text" id="career-full-name" name="full_name" autocomplete="name" maxlength="120" required placeholder="e.g. Juan Dela Cruz" aria-describedby="career-full-name-error">
                                <span class="form-error" id="career-full-name-error" role="alert"></span>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="career-role">Position Applying For <span class="form-label__req" aria-hidden="true">*</span></label>
                                <select class="form-select" id="career-role" name="position" required aria-describedby="career-role-error">
                                    <option value="">Select open position</option>
<?php foreach ($jobs as $job): ?>
<?php $optTitle = (string) ($job['title'] ?? ''); ?>
                                    <option value="<?= e($optTitle) ?>"<?= $selectedRoleTitle === $optTitle ? ' selected' : '' ?>><?= e($optTitle) ?></option>
<?php endforeach; ?>
                                </select>
                                <span class="form-error" id="career-role-error" role="alert"></span>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="career-email">Email Address <span class="form-label__req" aria-hidden="true">*</span></label>
                                <input class="form-input" type="email" id="career-email" name="email" autocomplete="email" maxlength="160" required placeholder="name@example.com" aria-describedby="career-email-error">
                                <span class="form-error" id="career-email-error" role="alert"></span>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="career-phone">Mobile Number <span class="form-label__req" aria-hidden="true">*</span></label>
                                <input class="form-input" type="tel" id="career-phone" name="phone" autocomplete="tel" maxlength="15" required placeholder="09XX XXX XXXX" aria-describedby="career-phone-error">
                                <span class="form-error" id="career-phone-error" role="alert"></span>
                            </div>

                            <div class="form-field form-field--full">
                                <label class="form-label" for="career-cv-file">Upload CV / Resume <span class="form-label__hint">(PDF, DOC, DOCX &middot; Max 5 MB)</span></label>
                                <div class="cv-dropzone" data-cv-dropzone>
                                    <input
                                        class="cv-dropzone__input"
                                        type="file"
                                        id="career-cv-file"
                                        name="cv_file"
                                        accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                        aria-describedby="career-cv-hint career-cv-error"
                                    >
                                    <div class="cv-dropzone__prompt" data-cv-prompt>
                                        <span class="cv-dropzone__icon" aria-hidden="true"><?= icon('upload') ?></span>
                                        <div class="cv-dropzone__copy">
                                            <strong>Drop your CV / Resume here, or <span class="cv-dropzone__browse">browse file</span></strong>
                                            <span id="career-cv-hint">Accepted formats: PDF, DOC, DOCX &bull; Maximum file size: 5 MB</span>
                                        </div>
                                    </div>
                                    <div class="cv-file-card is-hidden" data-cv-preview>
                                        <span class="cv-file-card__icon" aria-hidden="true"><?= icon('file-text') ?></span>
                                        <div class="cv-file-card__meta">
                                            <strong class="cv-file-card__name" data-cv-name></strong>
                                            <span class="cv-file-card__size tabular-nums" data-cv-size></span>
                                        </div>
                                        <button type="button" class="cv-file-card__remove" data-cv-remove aria-label="Remove attached CV file">
                                            <?= icon('x') ?>
                                            <span>Remove</span>
                                        </button>
                                    </div>
                                </div>
                                <span class="form-error" id="career-cv-error" role="alert"></span>
                            </div>

                            <div class="form-field form-field--full">
                                <label class="form-label" for="career-credentials">Credentials, Experience &amp; Short Note <span class="form-label__hint">(Optional if CV file is attached)</span></label>
                                <textarea class="form-textarea" id="career-credentials" name="message" rows="4" maxlength="2000" placeholder="Share your PRC license, TESDA NC II certification, Master Electrician credentials, years of experience, or preferred city in Bicol." aria-describedby="career-credentials-error"></textarea>
                                <span class="form-error" id="career-credentials-error" role="alert"></span>
                            </div>

                            <div class="form-field form-field--full">
                                <label class="form-checkbox" for="career-privacy">
                                    <input type="checkbox" id="career-privacy" name="privacy_ack" value="accepted" required aria-describedby="career-privacy-error">
                                    <span>I consent to JASOLAR reviewing my application and CV details in line with the <a href="<?= e(url('/privacy-policy')) ?>">Privacy Policy</a>.</span>
                                </label>
                                <span class="form-error" id="career-privacy-error" role="alert"></span>
                            </div>

                            <div class="form-field form-field--full">
                                <button type="submit" class="btn btn--gold btn--lg btn--full careers-submit-btn" data-submit-btn>
                                    <?= icon('send') ?>
                                    <span data-submit-label>Submit Application &amp; CV</span>
                                    <?= icon('arrow-right') ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
<?php endif; ?>
<?php
require APP_PATH . '/includes/footer.php';

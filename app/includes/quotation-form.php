<?php
declare(strict_types=1);

$formConfig = get_form_config('quote');
$contact = site_config('contact', []);
$servicesData = load_content('services');
$packagesData = load_content('packages');

$propertyTypes = $servicesData['property_types'] ?? [];
$packageOptions = $packagesData['quote_package_options'] ?? [];
$selectedPackage = resolve_allowed_package($_GET['package'] ?? null, $_GET['service'] ?? null);
$selectedPackageLabel = $selectedPackage !== '' ? ($packageOptions[$selectedPackage] ?? '') : '';
$sourcePath = $pageMeta['path'] ?? '/request-quote';
?>
<div class="form-panel">
    <div class="form-panel__header">
        <span class="eyebrow">Custom Assessment</span>
        <h2>Solar Quotation Request</h2>
        <p class="form-panel__subtitle">Provide your property overview and energy goals below so the JASOLAR team can schedule your free on-site audit and custom quotation.</p>
    </div>

<?php if ($selectedPackageLabel !== ''): ?>
    <div class="selected-pkg-notice" id="selected-package-banner" role="status">
        <?= icon('check-circle') ?>
        <div>
            <strong>Selected Package:</strong> <span><?= e($selectedPackageLabel) ?></span>
            <span class="selected-pkg-notice__hint">&mdash; You may keep or adjust this selection below before submitting.</span>
        </div>
    </div>
<?php endif; ?>

<?php if ($formConfig['mode'] === 'preview-disabled'): ?>
    <div class="preview-inline-note" role="note">
        <?= icon('info') ?>
        <span><strong>Preview Mode:</strong> Live inquiry dispatch is paused to protect the client inbox. Direct phone &amp; email channels remain active.</span>
    </div>
<?php endif; ?>

    <form
        class="form-grid form-grid--2col"
        id="solar-quote-form"
        method="POST"
<?= ($formConfig['mode'] === 'active' && !empty($formConfig['action'])) ? '        action="' . e($formConfig['action']) . '"' . "\n" : '' ?>
        novalidate
        data-jasolar-form="quote"
        data-form-mode="<?= e($formConfig['mode']) ?>"
        data-form-endpoint="<?= e($formConfig['endpoint']) ?>"
        data-form-subject="<?= e($formConfig['subject']) ?>"
        data-form-timeout="<?= (int) $formConfig['timeout_ms'] ?>"
        data-source-page="<?= e($sourcePath) ?>"
        data-fallback-email="<?= e((string) $contact['email']) ?>"
        data-fallback-phone="<?= e((string) $contact['globe_display']) ?>"
    >
        <input type="hidden" name="_subject" value="<?= e($formConfig['subject']) ?>">
        <input type="hidden" name="_template" value="table">
<?php if (!empty($formConfig['cc_emails'])): ?>
        <input type="hidden" name="_cc" value="<?= e((string) $formConfig['cc_emails']) ?>">
<?php endif; ?>
        <div class="form-field--full">
            <div class="form-status is-hidden" id="quote-form-status" role="status" aria-live="polite" tabindex="-1"></div>
        </div>

        <div class="hp-field" aria-hidden="true">
            <label for="quote-honey">Leave this field blank</label>
            <input type="text" id="quote-honey" name="_honey" tabindex="-1" autocomplete="off" value="">
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-full-name">
                Full Name <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="text" id="quote-full-name" name="full_name" autocomplete="name" maxlength="120" required aria-describedby="quote-full-name-error">
            <span class="form-error" id="quote-full-name-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-company">
                Company / Organization <span class="form-label__opt">(Optional)</span>
            </label>
            <input class="form-input" type="text" id="quote-company" name="company_name" autocomplete="organization" maxlength="140" aria-describedby="quote-company-error">
            <span class="form-error" id="quote-company-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-email">
                Email Address <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="email" id="quote-email" name="email" autocomplete="email" maxlength="160" required aria-describedby="quote-email-error">
            <span class="form-error" id="quote-email-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-phone">
                Contact Number <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input tabular-nums" type="tel" id="quote-phone" name="contact_number" autocomplete="tel" inputmode="numeric" placeholder="e.g. 09278888881" maxlength="11" pattern="[0-9]{7,11}" required aria-describedby="quote-phone-error">
            <span class="form-error" id="quote-phone-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-location">
                Installation Location (City / Municipality) <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="text" id="quote-location" name="installation_location" placeholder="e.g. Naga City or Sipocot, Camarines Sur" maxlength="160" required aria-describedby="quote-location-hint quote-location-error">
            <span class="form-hint" id="quote-location-hint">City or municipality only&mdash;no exact street address required.</span>
            <span class="form-error" id="quote-location-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-property-type">
                Property Type <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <select class="form-select" id="quote-property-type" name="property_type" required aria-describedby="quote-property-type-error">
                <option value="">Select property type</option>
<?php foreach ($propertyTypes as $value => $label): ?>
                <option value="<?= e($label) ?>"><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
            <span class="form-error" id="quote-property-type-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-monthly-bill">
                Average Monthly Electricity Bill (PHP) <span class="form-label__opt">(Optional)</span>
            </label>
            <input class="form-input tabular-nums" type="text" id="quote-monthly-bill" name="monthly_electricity_bill" inputmode="numeric" placeholder="e.g. PHP 8,500" maxlength="60" aria-describedby="quote-monthly-bill-hint quote-monthly-bill-error">
            <span class="form-hint" id="quote-monthly-bill-hint">Enter your approximate monthly bill in PHP if known.</span>
            <span class="form-error" id="quote-monthly-bill-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="quote-package">
                Interested Solar Package <span class="form-label__opt">(Optional)</span>
            </label>
            <select class="form-select" id="quote-package" name="interested_package" aria-describedby="quote-package-error">
                <option value="">Select a package or EPC option (optional)</option>
<?php foreach ($packageOptions as $slug => $label): ?>
                <option value="<?= e($slug) ?>"<?= $selectedPackage === $slug ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
            <span class="form-error" id="quote-package-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full">
            <label class="form-label" for="quote-message">
                Additional Requirements <span class="form-label__opt">(Optional)</span>
            </label>
            <textarea class="form-textarea" id="quote-message" name="additional_requirements" placeholder="Share roof type, target appliances, backup priorities, or preferred site inspection schedule." maxlength="2500" aria-describedby="quote-message-error"></textarea>
            <span class="form-error" id="quote-message-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full form-disclaimer">
            Submitting this form initiates a free consultation and custom quotation request with JASOLAR. System sizing, savings, and ROI figures remain indicative pending an on-site load audit and roof inspection.
        </div>

        <div class="form-field form-field--full">
            <label class="form-checkbox" for="quote-privacy">
                <input class="form-checkbox__input" type="checkbox" id="quote-privacy" name="privacy_consent" value="accepted" required aria-describedby="quote-privacy-error">
                <span>I acknowledge that my inquiry details will be transmitted to JASOLAR to evaluate my quotation request, in accordance with the <a href="<?= e(url('/privacy-policy')) ?>">Privacy Policy</a>.</span>
            </label>
            <span class="form-error" id="quote-privacy-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full form-actions">
            <button type="submit" class="btn btn--gold" data-submit-btn>
                <span data-submit-label>Get a Free Custom Quote</span>
                <?= icon('arrow-right') ?>
            </button>
            <p class="form-hint">Fields marked <span aria-hidden="true">*</span><span class="sr-only">with an asterisk</span> are required.</p>
        </div>
    </form>
</div>

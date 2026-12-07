<?php
declare(strict_types=1);

$formConfig = get_form_config('contact');
$contact = site_config('contact', []);
$sourcePath = $pageMeta['path'] ?? '/contact';
?>
<div class="form-panel">
    <div class="form-panel__header">
        <span class="eyebrow">Direct Inquiry</span>
        <h2>Send a Message to Our Team</h2>
        <p class="form-panel__subtitle">Have a question about solar packages, net-metering, or scheduling a site audit? Write to us below.</p>
    </div>

<?php if ($formConfig['mode'] === 'preview-disabled'): ?>
    <div class="preview-inline-note" role="note">
        <?= icon('info') ?>
        <span><strong>Preview Mode:</strong> Live email dispatch is paused to avoid test alerts to the client inbox.</span>
    </div>
<?php endif; ?>

    <form
        class="form-grid form-grid--2col"
        id="contact-inquiry-form"
        method="POST"
<?= ($formConfig['mode'] === 'active' && !empty($formConfig['action'])) ? '        action="' . e($formConfig['action']) . '"' . "\n" : '' ?>
        novalidate
        data-jasolar-form="contact"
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
            <div class="form-status is-hidden" id="contact-form-status" role="status" aria-live="polite" tabindex="-1"></div>
        </div>

        <div class="hp-field" aria-hidden="true">
            <label for="contact-honey">Leave this field blank</label>
            <input type="text" id="contact-honey" name="_honey" tabindex="-1" autocomplete="off" value="">
        </div>

        <div class="form-field">
            <label class="form-label" for="contact-full-name">
                Full Name <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="text" id="contact-full-name" name="full_name" autocomplete="name" maxlength="120" required aria-describedby="contact-full-name-error">
            <span class="form-error" id="contact-full-name-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="contact-company">
                Company Name <span class="form-label__opt">(Optional)</span>
            </label>
            <input class="form-input" type="text" id="contact-company" name="company_name" autocomplete="organization" maxlength="140" aria-describedby="contact-company-error">
            <span class="form-error" id="contact-company-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="contact-email">
                Email Address <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="email" id="contact-email" name="email" autocomplete="email" maxlength="160" required aria-describedby="contact-email-error">
            <span class="form-error" id="contact-email-error" role="alert"></span>
        </div>

        <div class="form-field">
            <label class="form-label" for="contact-phone">
                Contact Number <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input tabular-nums" type="tel" id="contact-phone" name="contact_number" autocomplete="tel" inputmode="numeric" placeholder="e.g. 09278888881" maxlength="11" pattern="[0-9]{7,11}" required aria-describedby="contact-phone-error">
            <span class="form-error" id="contact-phone-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full">
            <label class="form-label" for="contact-subject">
                Subject <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <input class="form-input" type="text" id="contact-subject" name="subject" maxlength="160" required aria-describedby="contact-subject-error">
            <span class="form-error" id="contact-subject-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full">
            <label class="form-label" for="contact-message">
                Message <span class="form-label__req" aria-hidden="true">*</span>
            </label>
            <textarea class="form-textarea" id="contact-message" name="message" maxlength="2500" required aria-describedby="contact-message-error"></textarea>
            <span class="form-error" id="contact-message-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full">
            <label class="form-checkbox" for="contact-privacy">
                <input class="form-checkbox__input" type="checkbox" id="contact-privacy" name="privacy_consent" value="accepted" required aria-describedby="contact-privacy-error">
                <span>I acknowledge that my inquiry details will be transmitted to JASOLAR to respond to my request, as described in the <a href="<?= e(url('/privacy-policy')) ?>">Privacy Policy</a>.</span>
            </label>
            <span class="form-error" id="contact-privacy-error" role="alert"></span>
        </div>

        <div class="form-field form-field--full form-actions">
            <button type="submit" class="btn btn--gold" data-submit-btn>
                <span data-submit-label>Send Inquiry</span>
                <?= icon('arrow-right') ?>
            </button>
            <p class="form-hint">Fields marked <span aria-hidden="true">*</span><span class="sr-only">with an asterisk</span> are required.</p>
        </div>
    </form>
</div>

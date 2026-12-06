<?php
declare(strict_types=1);

$company = site_config('company', []);
$contact = site_config('contact', []);
$analytics = site_config('analytics', []);
$isApproved = !empty(site_config('features.content_approved'));
$showCtaBand = false;

require APP_PATH . '/includes/header.php';
?>
        <section class="page-hero" aria-labelledby="privacy-hero-heading">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(url('/')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Privacy Policy</span>
                </nav>
                <span class="eyebrow eyebrow--light">Data Privacy &amp; Disclosure</span>
                <h1 id="privacy-hero-heading" class="page-hero__title">Privacy Policy</h1>
                <p class="page-hero__lead">How JASOLAR handles personal information submitted through this website in alignment with the Philippine Data Privacy Act of 2012 (Republic Act No. 10173).</p>
            </div>
        </section>

        <section class="section section--ivory">
            <div class="container container--narrow legal-prose">
<?php if (is_preview() || !$isApproved): ?>
                <div class="legal-notice" role="note">
                    <strong>Draft Policy Notice:</strong> This Privacy Policy accurately reflects the website&rsquo;s technical data-handling behavior during Phase 1 and remains subject to final business owner review and approval prior to public launch.
                </div>
<?php endif; ?>

                <article class="legal-section">
                    <h2>1. Information We Collect</h2>
                    <p>JASOLAR collects only the information you voluntarily provide when submitting a direct contact inquiry or solar quotation request:</p>
                    <ul>
                        <li>Full name and optional company or organization name</li>
                        <li>Email address and contact telephone number</li>
                        <li>General installation location (city/municipality and province) and property type</li>
                        <li>Optional monthly electricity bill range, interested solar service, and inquiry message</li>
                    </ul>
                    <p>We do not request government identification numbers, banking or payment details, exact residential street addresses, or utility account numbers through our website forms.</p>
                </article>

                <article class="legal-section">
                    <h2>2. Purpose of Collection</h2>
                    <p>Your submitted information is used solely to review your solar energy inquiry, communicate with you regarding consultation or quotation requests, and respond to questions directed to the <?= e((string) $company['name']) ?> team. We do not use inquiry submissions for unsolicited marketing subscriptions.</p>
                </article>

                <article class="legal-section">
                    <h2>3. Inquiry Processing &amp; Third-Party Services</h2>
                    <p>Website form submissions are transmitted via HTTPS using FormSubmit (<code>formsubmit.co</code>), a third-party form forwarding service, which delivers your inquiry directly to <?= e((string) $company['name']) ?>&rsquo;s designated business email inbox (<?= e((string) $contact['email']) ?>).</p>
                    <p>FormSubmit acts as an email forwarding intermediary and is not used by JASOLAR as a permanent customer database. Data handling and retention on FormSubmit&rsquo;s infrastructure are subject to FormSubmit&rsquo;s own service terms and privacy practices. Inquiry emails received by JASOLAR are retained only as necessary to respond to and follow up on customer requests.</p>
                </article>

                <article class="legal-section">
                    <h2>4. Website Analytics</h2>
                    <p>
<?php if (!empty($analytics['enabled']) && !empty($analytics['measurement_id'])): ?>
                        Optional website analytics (Google Analytics 4) is configured to measure aggregate interaction events such as page visits and link clicks, without transmitting personal identifiers such as your name, email address, phone number, or inquiry text.
<?php else: ?>
                        Website analytics tracking is currently disabled on this build. No behavioral advertising or cross-site tracking cookies are active.
<?php endif; ?>
                    </p>
                </article>

                <article class="legal-section">
                    <h2>5. Your Data Privacy Rights</h2>
                    <p>Under the Philippine Data Privacy Act of 2012 (RA 10173), you have the right to be informed regarding how your personal data is processed, to request access to or correction of inaccurate inquiry information you submitted, and to request deletion or object to further communication regarding your inquiry.</p>
                </article>

                <article class="legal-section">
                    <h2>6. Contact Us Regarding Privacy</h2>
                    <p>To request access, correction, or removal of inquiry details you submitted, or to ask questions about this Privacy Policy, please contact <?= e((string) $company['name']) ?> directly:</p>
                    <ul>
                        <li>Email: <a href="mailto:<?= e((string) $contact['email']) ?>"><?= e((string) $contact['email']) ?></a></li>
                        <li>Globe: <a href="<?= e((string) $contact['globe_href']) ?>"><?= e((string) $contact['globe_display']) ?></a></li>
                        <li>Smart: <a href="<?= e((string) $contact['smart_href']) ?>"><?= e((string) $contact['smart_display']) ?></a></li>
                        <li>Landline: <a href="<?= e((string) $contact['landline_href']) ?>"><?= e((string) $contact['landline_display']) ?></a></li>
                    </ul>
                </article>
            </div>
        </section>
<?php
require APP_PATH . '/includes/footer.php';

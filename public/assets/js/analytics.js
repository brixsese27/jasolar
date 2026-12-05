/**
 * Optional, privacy-respecting Google Analytics 4 conversion tracking.
 * Inactive by default until measurement ID and privacy consent are configured.
 * Strictly zero PII (never transmits names, emails, phones, addresses, or messages).
 */
(function () {
  'use strict';

  const body = document.body;
  if (!body) return;

  const enabled = body.dataset.analyticsEnabled === 'true';
  const measurementId = (body.dataset.gaId || '').trim();
  const consentState = body.dataset.analyticsConsent || 'required';

  if (!enabled || !measurementId || consentState !== 'granted') {
    return;
  }

  window.dataLayer = window.dataLayer || [];
  function gtag() {
    window.dataLayer.push(arguments);
  }
  window.gtag = gtag;

  const script = document.createElement('script');
  script.async = true;
  script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(measurementId);
  document.head.appendChild(script);

  gtag('js', new Date());
  gtag('config', measurementId, {
    anonymize_ip: true,
  });

  function track(eventName, params) {
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, params || {});
    }
  }

  document.addEventListener('jasolar:form-success', function (event) {
    const formType = event && event.detail ? event.detail.formType : 'contact';
    track(formType === 'quote' ? 'generate_lead' : 'contact_inquiry_submit', {
      form_category: formType,
    });
  });

  document.addEventListener('click', function (event) {
    const link = event.target.closest('a');
    if (!link) return;

    const href = link.getAttribute('href') || '';
    if (href.startsWith('tel:')) {
      track('phone_link_click', { link_location: window.location.pathname });
    } else if (href.startsWith('mailto:')) {
      track('email_link_click', { link_location: window.location.pathname });
    } else if (link.dataset.cta === 'quote') {
      track('quote_cta_click', { link_location: window.location.pathname });
    } else if (link.dataset.socialLink) {
      track('social_link_click', { network: link.dataset.socialLink });
    }
  });
})();

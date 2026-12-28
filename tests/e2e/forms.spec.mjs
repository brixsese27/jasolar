import { test, expect } from '@playwright/test';

test.describe('Form Validation & Preview Protection', () => {
  test('Rejects missing required fields, invalid email, invalid phone, and unchecked privacy', async ({ page }) => {
    await page.goto('/request-quote');

    await page.locator('#quote-full-name').fill('   ');
    await page.locator('#quote-email').fill('invalid-email');
    await page.locator('#quote-phone').fill('abc');
    await page.locator('#solar-quote-form [data-submit-btn]').click();

    await expect(page.locator('#quote-full-name-error')).not.toBeEmpty();
    await expect(page.locator('#quote-email-error')).not.toBeEmpty();
    await expect(page.locator('#quote-phone-error')).not.toBeEmpty();
    await expect(page.locator('#quote-location-error')).not.toBeEmpty();
    await expect(page.locator('#quote-property-type-error')).not.toBeEmpty();
    await expect(page.locator('#quote-privacy-error')).not.toBeEmpty();
  });

  test('Contact Us accepts Philippine phone formats and submits AJAX payload to /api/submit-inquiry', async ({ page }) => {
    const requestedUrls = [];
    const payloads = [];
    await page.route('**/api/submit-inquiry', async (route) => {
      requestedUrls.push(new URL(route.request().url()).pathname);
      payloads.push(route.request().postDataJSON());
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, message: 'Your inquiry has been submitted successfully.' }),
      });
    });

    for (const validPhone of ['09278888881', '09187777776', '0548849421']) {
      await page.goto('/contact');
      await expect(page.locator('#contact-inquiry-form')).toHaveAttribute('data-form-mode', 'active');
      await expect(page.locator('#contact-inquiry-form')).toHaveAttribute(
        'data-form-endpoint',
        '/api/submit-inquiry'
      );

      await page.locator('#contact-full-name').fill('Maria Santos');
      await page.locator('#contact-email').fill('maria@example.com');
      await page.locator('#contact-phone').fill(validPhone);
      await page.locator('#contact-subject').fill('Solar consultation inquiry');
      await page.locator('#contact-message').fill('Requesting consultation details for Naga City property.');
      await page.locator('#contact-privacy').check();
      await page.locator('#contact-inquiry-form [data-submit-btn]').click();

      await expect(page.locator('#contact-phone-error')).toBeEmpty();
      await expect(page.locator('#contact-form-status')).toContainText('Thank you for your inquiry');
      await expect(page.locator('#contact-full-name')).toHaveValue('');
    }

    expect(requestedUrls).toEqual([
      '/api/submit-inquiry',
      '/api/submit-inquiry',
      '/api/submit-inquiry',
    ]);
    expect(payloads[0].name).toBe('Maria Santos');
    expect(payloads[0].form_key).toBe('contact');
    expect(payloads[0]._replyto).toBe('maria@example.com');
    expect(payloads[0]._subject).toBe('New Website Inquiry — JASOLAR');
    expect(payloads[0]._template).toBeUndefined();
  });

  test('Explicit preview-disabled mode blocks external calls and preserves inputs', async ({ page }) => {
    let externalRequests = 0;
    await page.route('**/api/submit-inquiry', (route) => {
      externalRequests++;
      route.abort();
    });

    await page.goto('/contact');
    await page.locator('#contact-inquiry-form').evaluate((el) => {
      el.dataset.formMode = 'preview-disabled';
      el.dataset.formEndpoint = '';
    });

    await page.locator('#contact-full-name').fill('Maria Santos');
    await page.locator('#contact-email').fill('maria@example.com');
    await page.locator('#contact-phone').fill('09278888881');
    await page.locator('#contact-subject').fill('Solar consultation inquiry');
    await page.locator('#contact-message').fill('Testing preview disabled safety guard.');
    await page.locator('#contact-privacy').check();
    await page.locator('#contact-inquiry-form [data-submit-btn]').click();

    await expect(page.locator('#contact-form-status')).toContainText('Preview Mode: Submission Not Sent');
    await expect(page.locator('#contact-full-name')).toHaveValue('Maria Santos');
    expect(externalRequests).toBe(0);
  });

  test('Contact and Quote phone inputs enforce max 11 numeric digits and validate 7 to 11 digits', async ({ page }) => {
    for (const target of [
      { path: '/contact', input: '#contact-phone', error: '#contact-phone-error' },
      { path: '/request-quote', input: '#quote-phone', error: '#quote-phone-error' },
    ]) {
      await page.goto(target.path);
      const phone = page.locator(target.input);
      await expect(phone).toHaveAttribute('maxlength', '11');
      await expect(phone).toHaveAttribute('inputmode', 'numeric');

      await phone.click();
      await phone.pressSequentially('0974633244212323');
      await expect(phone).toHaveValue('09746332442');

      await phone.fill('');
      await phone.pressSequentially('09ab27-888 888199');
      await expect(phone).toHaveValue('09278888881');

      await phone.fill('123456');
      await phone.blur();
      await expect(page.locator(target.error)).toContainText('7 to 11 digits');
    }
  });

  test('Unsafe ?package parameter does not preselect invalid option', async ({ page }) => {
    await page.goto('/request-quote?package=%22%3E%3Cscript%3Ealert(1)%3C/script%3E');
    await expect(page.locator('#quote-package')).toHaveValue('');
  });
});

test.describe('PHPMailer Endpoint & Mocked AJAX Workflows', () => {
  const activeBase = 'http://127.0.0.1:8124';

  async function fillValidQuoteForm(page, url = `${activeBase}/request-quote?package=hybrid-6kw`) {
    await page.goto(url);
    await page.locator('#quote-full-name').fill('Juan Dela Cruz');
    await page.locator('#quote-company').fill('Bicol Ventures');
    await page.locator('#quote-email').fill('juan@example.com');
    await page.locator('#quote-phone').fill('09278888881');
    await page.locator('#quote-location').fill('Naga City, Camarines Sur');
    await page.locator('#quote-property-type').selectOption('Residential');
    await page.locator('#quote-monthly-bill').fill('PHP 9,500');
    await page.locator('#quote-message').fill('Looking at hybrid rooftop solar options.');
    await page.locator('#quote-privacy').check();
  }

  test('Real PHP /api/submit-inquiry endpoint validates, rejects invalid payloads, and accepts valid submissions in mock transport mode', async ({ page, request }) => {
    await fillValidQuoteForm(page);
    await page.locator('#solar-quote-form [data-submit-btn]').click();
    await expect(page.locator('#quote-form-status')).toContainText('Thank you for your inquiry');
    await expect(page.locator('#quote-full-name')).toHaveValue('');

    const badRes = await request.post(`${activeBase}/api/submit-inquiry`, {
      data: { form_key: 'contact', full_name: '', email: 'bad', contact_number: '123', privacy_consent: 'accepted' },
    });
    expect(badRes.status()).toBe(422);
    const badJson = await badRes.json();
    expect(badJson.success).toBe(false);
    expect(badJson.code).toBe('VALIDATION_ERROR');

    const honeyRes = await request.post(`${activeBase}/api/submit-inquiry`, {
      data: { _honey: 'bot-filled', form_key: 'contact' },
    });
    expect(honeyRes.status()).toBe(200);
    expect((await honeyRes.json()).success).toBe(true);
  });

  test('Valid submission shows loading state, sends expected payload, shows success banner, and clears fields', async ({ page }) => {
    let capturedBody = null;
    await page.route('**/api/submit-inquiry', async (route) => {
      capturedBody = route.request().postDataJSON();
      await new Promise((r) => setTimeout(r, 650));
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, message: 'Your inquiry has been submitted successfully.' }),
      });
    });

    await fillValidQuoteForm(page);
    const submitBtn = page.locator('#solar-quote-form [data-submit-btn]');
    const clickPromise = submitBtn.click();

    await expect(submitBtn).toBeDisabled();
    await clickPromise;
    await expect(page.locator('#quote-form-status')).toContainText('Thank you for your inquiry');
    await expect(page.locator('#quote-full-name')).toHaveValue('');
    await expect(page.locator('#quote-email')).toHaveValue('');

    expect(capturedBody.form_key).toBe('quote');
    expect(capturedBody._subject).toBe('New Solar Quotation Request — JASOLAR');
    expect(capturedBody.email).toBe('juan@example.com');
    expect(capturedBody.interested_package).toBe('6 kW Hybrid — Most Popular');
    expect(capturedBody.monthly_electricity_bill).toBe('PHP 9,500');
    expect(capturedBody.form_type).toBe('Solar Quotation Request');
  });

  test('Double-click submit triggers strictly one request', async ({ page }) => {
    let requestCount = 0;
    await page.route('**/api/submit-inquiry', async (route) => {
      requestCount++;
      await new Promise((r) => setTimeout(r, 300));
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, message: 'OK' }),
      });
    });

    await fillValidQuoteForm(page);
    const submitBtn = page.locator('#solar-quote-form [data-submit-btn]');
    await submitBtn.dblclick();
    await expect(page.locator('#quote-form-status')).toContainText('Thank you for your inquiry');
    expect(requestCount).toBe(1);
  });

  test('Mail failure (success: false), HTTP 500, invalid JSON, and network failure retain all user inputs', async ({ page }) => {
    const failureScenarios = [
      async (route) => route.fulfill({ status: 502, contentType: 'application/json', body: JSON.stringify({ success: false, code: 'MAIL_FAILED', message: 'SMTP error.' }) }),
      async (route) => route.fulfill({ status: 500, contentType: 'text/plain', body: 'Server Error' }),
      async (route) => route.fulfill({ status: 200, contentType: 'text/html', body: '<html>Not JSON</html>' }),
      async (route) => route.abort('failed'),
    ];

    for (const handler of failureScenarios) {
      await page.unrouteAll();
      await page.route('**/api/submit-inquiry', handler);

      await fillValidQuoteForm(page);
      await page.locator('#solar-quote-form [data-submit-btn]').click();

      await expect(page.locator('#quote-form-status')).toHaveClass(/form-status--error/);
      await expect(page.locator('#quote-full-name')).toHaveValue('Juan Dela Cruz');
      await expect(page.locator('#quote-email')).toHaveValue('juan@example.com');
      await expect(page.locator('#quote-location')).toHaveValue('Naga City, Camarines Sur');
      await expect(page.locator('#quote-package')).toHaveValue('hybrid-6kw');
    }
  });

  test('Request timeout does not auto-retry and retains inputs', async ({ page }) => {
    let attempts = 0;
    await page.route('**/api/submit-inquiry', async (route) => {
      attempts++;
      await new Promise((r) => setTimeout(r, 1200));
      try {
        await route.fulfill({ status: 200, contentType: 'application/json', body: '{"success":true}' });
      } catch {
        // already aborted by client timeout
      }
    });

    await fillValidQuoteForm(page);
    await page.locator('#solar-quote-form').evaluate((el) => {
      el.dataset.formTimeout = '250';
    });
    await page.locator('#solar-quote-form [data-submit-btn]').click();

    await expect(page.locator('#quote-form-status')).toContainText('timed out');
    await expect(page.locator('#quote-full-name')).toHaveValue('Juan Dela Cruz');
    await page.waitForTimeout(400);
    expect(attempts).toBe(1);
  });

  test('Unconfigured endpoint shows safe fallback message without firing network calls', async ({ page }) => {
    await page.goto(`${activeBase}/contact`);
    let calls = 0;
    await page.route('**/api/submit-inquiry', (route) => {
      calls++;
      route.abort();
    });

    await page.locator('#contact-inquiry-form').evaluate((el) => {
      el.dataset.formMode = 'unconfigured';
      el.dataset.formEndpoint = '';
    });

    await page.locator('#contact-full-name').fill('Ana Reyes');
    await page.locator('#contact-email').fill('ana@example.com');
    await page.locator('#contact-phone').fill('09187777776');
    await page.locator('#contact-subject').fill('General question');
    await page.locator('#contact-message').fill('Testing unconfigured endpoint behavior.');
    await page.locator('#contact-privacy').check();
    await page.locator('#contact-inquiry-form [data-submit-btn]').click();

    await expect(page.locator('#contact-form-status')).toContainText('Online Form Service Not Yet Activated');
    await expect(page.locator('#contact-full-name')).toHaveValue('Ana Reyes');
    expect(calls).toBe(0);
  });

  test('SMTP unconfigured and rate-limit JSON error codes show clear guidance and retain inputs', async ({ page }) => {
    await page.route('**/api/submit-inquiry', async (route) => {
      await route.fulfill({
        status: 503,
        contentType: 'application/json',
        body: JSON.stringify({
          success: false,
          code: 'SMTP_UNCONFIGURED',
          message: 'SMTP credentials missing.',
        }),
      });
    });

    await page.goto('/contact');
    await page.locator('#contact-full-name').fill('Carlos Mendoza');
    await page.locator('#contact-email').fill('carlos@example.com');
    await page.locator('#contact-phone').fill('09187777776');
    await page.locator('#contact-subject').fill('Package question');
    await page.locator('#contact-message').fill('Requesting SMTP guidance test.');
    await page.locator('#contact-privacy').check();
    await page.locator('#contact-inquiry-form [data-submit-btn]').click();

    await expect(page.locator('#contact-form-status')).toHaveClass(/form-status--error/);
    await expect(page.locator('#contact-form-status')).toContainText('Online Form Service Not Yet Configured');
    await expect(page.locator('#contact-full-name')).toHaveValue('Carlos Mendoza');
    await expect(page.locator('#contact-form-status')).toContainText('alontok@jasolarph.com');
  });
});

test.describe('Solar Load Calculator on /request-quote', () => {
  test('Supports Inverter vs Non-Inverter AC wattage, Shower Heater surge warning, Day/Night hours, Custom Appliance, Package apply, and AJAX payload', async ({ page }) => {
    await page.goto('/request-quote');

    // Verify Inverter vs Non-Inverter preview and add both
    await page.locator('#load-ac-hp').selectOption('1.5');
    await expect(page.locator('#load-ac-watts-preview')).toContainText('900 W');
    await page.locator('#load-add-ac-btn').click();
    await expect(page.locator('#load-selected-count')).toHaveText('1');
    await expect(page.locator('#load-metric-night-kwh')).toContainText('7.20 kWh');

    // Switch to Non-Inverter and add a 1.0 HP AC -> 950 W + surge advisory
    await page.locator('[data-ac-type="non-inverter"]').click();
    await page.locator('#load-ac-hp').selectOption('1.0');
    await expect(page.locator('#load-ac-watts-preview')).toContainText('950 W');
    await page.locator('#load-add-ac-btn').click();
    await expect(page.locator('#load-selected-count')).toHaveText('2');
    await expect(page.locator('#load-rec-advisories')).toContainText('starting surge');

    // Add Shower Water Heater -> 3,500 W high peak & resistive advisory
    await page.locator('[data-add-preset="shower-heater"]').click();
    await expect(page.locator('#load-metric-peak-kw')).toContainText('4.01 kW');
    await expect(page.locator('#load-rec-advisories')).toContainText('Shower Water Heater');

    // Adjust Day hours on the first AC item -> real-time Daytime kWh and Day/Night ratio update
    const firstDayInput = page.locator('.load-item').first().locator('input[id^="load-item-day-"]');
    await firstDayInput.fill('4');
    await firstDayInput.dispatchEvent('change');
    await expect(page.locator('#load-metric-day-kwh')).toContainText('5.35 kWh');
    await expect(page.locator('#load-metric-monthly-kwh')).toContainText('kWh / month');

    // Add Custom Appliance
    await page.locator('#load-custom-details summary').click();
    await page.locator('#load-custom-name').fill('Chest Freezer');
    await page.locator('#load-custom-watts').fill('200');
    await page.locator('#load-custom-usage').selectOption('both');
    await page.locator('#load-add-custom-btn').click();
    await expect(page.locator('#load-selected-count')).toHaveText('4');

    // Apply recommended package -> updates #quote-package and reveals #selected-package-banner
    const recText = (await page.locator('#load-rec-package').textContent())?.trim() || '';
    expect(recText.length).toBeGreaterThan(3);
    await page.locator('#load-apply-package-btn').click();
    await expect(page.locator('#selected-package-banner')).toBeVisible();
    await expect(page.locator('#selected-package-banner')).toContainText(recText);

    // Submit quotation with customer email & phone -> payload carries load_profile and resets calculator
    let capturedBody = null;
    await page.route('**/api/submit-inquiry', async (route) => {
      capturedBody = route.request().postDataJSON();
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, message: 'Your inquiry has been submitted successfully.' }),
      });
    });

    await page.locator('#quote-full-name').fill('Elena Navarro');
    await page.locator('#quote-email').fill('elena@example.com');
    await page.locator('#quote-phone').fill('09187777776');
    await page.locator('#quote-location').fill('Naga City');
    await page.locator('#quote-property-type').selectOption('Residential');
    await page.locator('#quote-privacy').check();
    await page.locator('#solar-quote-form [data-submit-btn]').click();

    await expect(page.locator('#quote-form-status')).toContainText('Thank you for your inquiry');
    await expect(page.locator('#load-selected-count')).toHaveText('0');
    expect(capturedBody.email).toBe('elena@example.com');
    expect(capturedBody.contact_number).toBe('09187777776');
    expect(capturedBody.load_profile).toBeTruthy();
    expect(capturedBody.load_profile.system_goal).toBe('hybrid');
    expect(capturedBody.load_profile.items.length).toBe(4);
    expect(capturedBody.load_profile.items[0].name).toContain('Aircon 1.5 HP (Inverter)');
    expect(capturedBody.load_profile.items[1].is_non_inverter_ac).toBe(true);
    expect(capturedBody.load_profile.items[2].is_shower_heater).toBe(true);
    expect(capturedBody.load_profile.items[3].name).toBe('Chest Freezer');
  });

  test('Real PHP /api/submit-inquiry accepts quote payload with load_profile in mock mode and also quick-quote without load_profile', async ({ request }) => {
    const withLoad = await request.post('http://127.0.0.1:8124/api/submit-inquiry', {
      data: {
        form_key: 'quote',
        full_name: 'Marco Rivera',
        email: 'marco@example.com',
        contact_number: '09278888881',
        installation_location: 'Sipocot, Camarines Sur',
        property_type: 'Residential',
        interested_package: '6 kW Hybrid — Most Popular',
        privacy_consent: 'accepted',
        load_profile: {
          system_goal: 'hybrid',
          items: [
            { name: 'Aircon 1.5 HP (Inverter)', qty: 1, watts: 900, day_hours: 2, night_hours: 8 },
            { name: 'Shower Water Heater', qty: 1, watts: 3500, day_hours: 0.5, night_hours: 0.5 },
          ],
        },
      },
    });
    expect(withLoad.status()).toBe(200);
    expect((await withLoad.json()).success).toBe(true);

    const quickOnly = await request.post('http://127.0.0.1:8124/api/submit-inquiry', {
      data: {
        form_key: 'quote',
        full_name: 'Lorna Diaz',
        email: 'lorna@example.com',
        contact_number: '09278888881',
        installation_location: 'Naga City',
        property_type: 'Residential',
        privacy_consent: 'accepted',
      },
    });
    expect(quickOnly.status()).toBe(200);
    expect((await quickOnly.json()).success).toBe(true);
  });

  test('Financing CTAs on Home and Packages preselect financing checkboxes and submit them in the quote payload', async ({ page }) => {
    await page.goto('/');
    await page.locator('[data-financing-cta="home"]').click();
    await expect(page).toHaveURL(/\/request-quote\?financing=1&package=general-consultation$/);
    await expect(page.locator('#quote-interest-loan')).toBeChecked();
    await expect(page.locator('#quote-interest-insurance')).toBeChecked();

    let capturedBody = null;
    await page.route('**/api/submit-inquiry', async (route) => {
      capturedBody = route.request().postDataJSON();
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, message: 'Your inquiry has been submitted successfully.' }),
      });
    });

    await page.locator('#quote-full-name').fill('Paolo Reyes');
    await page.locator('#quote-email').fill('paolo@example.com');
    await page.locator('#quote-phone').fill('09278888881');
    await page.locator('#quote-location').fill('Naga City');
    await page.locator('#quote-property-type').selectOption('Residential');
    await page.locator('#quote-privacy').check();
    await page.locator('#solar-quote-form [data-submit-btn]').click();

    await expect(page.locator('#quote-form-status')).toContainText('Thank you for your inquiry');
    expect(capturedBody.interest_solar_loan).toBe('yes');
    expect(capturedBody.interest_home_insurance).toBe('yes');

    await page.goto('/packages');
    await page.locator('[data-financing-cta="packages"]').click();
    await expect(page).toHaveURL(/\/request-quote\?financing=1&package=general-consultation$/);
    await expect(page.locator('#quote-interest-loan')).toBeChecked();
    await expect(page.locator('#quote-interest-insurance')).toBeChecked();
  });

  test('Careers form supports PDF CV attachment via FormData, syncs role pills, and rejects invalid file types', async ({ page, request }) => {
    await page.goto('http://127.0.0.1:8124/careers');

    // Clicking Apply with CV on Master Electricians syncs both select and role pill
    await page.locator('[data-career-select-role="Master Electricians"]').click();
    await expect(page.locator('#career-role')).toHaveValue('Master Electricians');
    await expect(page.locator('[data-career-role-pill="Master Electricians"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('#career-selected-pill')).toContainText('Master Electricians');

    // Invalid file extension is rejected client-side
    await page.locator('#career-cv-file').setInputFiles({
      name: 'malware.exe',
      mimeType: 'application/octet-stream',
      buffer: Buffer.from('MZfake'),
    });
    await expect(page.locator('#career-cv-error')).toContainText('PDF, DOC, or DOCX');

    // Valid PDF attaches cleanly and submits end-to-end to real PHP mock endpoint without requiring message text
    const validPdf = Buffer.from('%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n');
    await page.locator('#career-cv-file').setInputFiles({
      name: 'Juan_Dela_Cruz_CV.pdf',
      mimeType: 'application/pdf',
      buffer: validPdf,
    });
    await expect(page.locator('[data-cv-preview]')).toBeVisible();
    await expect(page.locator('[data-cv-name]')).toHaveText('Juan_Dela_Cruz_CV.pdf');

    await page.locator('#career-full-name').fill('Juan Dela Cruz');
    await page.locator('#career-email').fill('juan@example.com');
    await page.locator('#career-phone').fill('09278888881');
    await page.locator('#career-privacy').check();

    const responsePromise = page.waitForResponse((res) => res.url().includes('/api/submit-inquiry') && res.request().method() === 'POST');
    await page.locator('#careers-application-form [data-submit-btn]').click();
    const res = await responsePromise;
    expect(res.status()).toBe(200);
    const json = await res.json();
    expect(json.success).toBe(true);
    expect(json.attachment_received).toBe(true);
    await expect(page.locator('#careers-form-status')).toContainText('Application Submitted');
    await expect(page.locator('#careers-form-status')).toContainText('Juan_Dela_Cruz_CV.pdf');

    // Backend rejects spoofed .pdf with PHP/HTML bytes
    const spoofedRes = await request.post('http://127.0.0.1:8124/api/submit-inquiry', {
      multipart: {
        form_key: 'careers',
        full_name: 'Spoof Test',
        position: 'Master Electricians',
        email: 'spoof@example.com',
        phone: '09278888881',
        privacy_ack: 'accepted',
        cv_file: {
          name: 'fake.pdf',
          mimeType: 'application/pdf',
          buffer: Buffer.from('<?php echo "bad"; ?>'),
        },
      },
    });
    expect(spoofedRes.status()).toBe(422);
    const spoofedJson = await spoofedRes.json();
    expect(spoofedJson.success).toBe(false);
    expect(spoofedJson.message).toContain('valid PDF, DOC, or DOCX');
  });
});

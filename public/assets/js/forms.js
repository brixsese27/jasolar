(function () {
  'use strict';

  const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function sanitizePhoneInput(rawValue) {
    let digits = String(rawValue || '').replace(/\D/g, '');
    if (/^639\d{9}$/.test(digits)) {
      digits = '0' + digits.slice(2);
    }
    return digits.slice(0, 11);
  }

  function validatePhoneNumber(rawValue) {
    const trimmed = rawValue.trim();
    if (!trimmed) {
      return 'Please provide a contact telephone or mobile number.';
    }
    if (!/^\d+$/.test(trimmed)) {
      return 'Enter numbers only (up to 11 digits, e.g., 09278888881).';
    }
    if (trimmed.length < 7 || trimmed.length > 11) {
      return 'Enter a valid Philippine contact number (7 to 11 digits, e.g., 09278888881).';
    }
    return '';
  }

  function setFieldError(form, fieldEl, message) {
    const wrapper = fieldEl.closest('.form-field');
    const errorId = fieldEl.getAttribute('aria-describedby') || '';
    const errorEl = errorId
      .split(/\s+/)
      .map(function (id) {
        return id ? document.getElementById(id) : null;
      })
      .find(function (node) {
        return node && node.classList.contains('form-error');
      });

    if (message) {
      fieldEl.setAttribute('aria-invalid', 'true');
      if (wrapper) wrapper.classList.add('has-error');
      if (errorEl) errorEl.textContent = message;
    } else {
      fieldEl.removeAttribute('aria-invalid');
      if (wrapper) wrapper.classList.remove('has-error');
      if (errorEl) errorEl.textContent = '';
    }
  }

  function validateField(form, fieldEl) {
    if (!fieldEl || fieldEl.name === '_honey' || fieldEl.type === 'hidden') {
      return true;
    }

    if (fieldEl.type === 'checkbox') {
      if (fieldEl.required && !fieldEl.checked) {
        setFieldError(form, fieldEl, 'Please acknowledge the Privacy Policy notice before submitting.');
        return false;
      }
      setFieldError(form, fieldEl, '');
      return true;
    }

    const value = fieldEl.value.trim();
    fieldEl.value = value;

    if (fieldEl.required && value === '') {
      const label = form.querySelector('label[for="' + fieldEl.id + '"]');
      const labelText = label ? label.textContent.replace('*', '').trim() : 'This field';
      setFieldError(form, fieldEl, labelText + ' is required.');
      return false;
    }

    if (fieldEl.type === 'tel' && value !== '') {
      const phoneError = validatePhoneNumber(value);
      if (phoneError) {
        setFieldError(form, fieldEl, phoneError);
        return false;
      }
    }

    const maxLen = fieldEl.getAttribute('maxlength');
    if (maxLen && value.length > parseInt(maxLen, 10)) {
      setFieldError(form, fieldEl, 'Input exceeds the maximum allowed length of ' + maxLen + ' characters.');
      return false;
    }

    if (fieldEl.type === 'email' && value !== '' && !EMAIL_REGEX.test(value)) {
      setFieldError(form, fieldEl, 'Please enter a valid email address (for example, name@example.com).');
      return false;
    }

    if (fieldEl.tagName === 'SELECT' && value !== '') {
      const allowedValues = Array.from(fieldEl.options).map(function (opt) {
        return opt.value;
      });
      if (!allowedValues.includes(value)) {
        setFieldError(form, fieldEl, 'Please choose a valid option from the list.');
        return false;
      }
    }

    setFieldError(form, fieldEl, '');
    return true;
  }

  function renderStatusBanner(bannerEl, variant, title, message, fallbackEmail, fallbackPhone) {
    if (!bannerEl) return;

    bannerEl.className = 'form-status form-status--' + variant;
    bannerEl.innerHTML = '';

    const content = document.createElement('div');
    const titleEl = document.createElement('strong');
    titleEl.className = 'form-status__title';
    titleEl.textContent = title;

    const msgEl = document.createElement('p');
    msgEl.textContent = message;

    content.appendChild(titleEl);
    content.appendChild(msgEl);

    if (variant === 'error' || variant === 'info') {
      const fallbackEl = document.createElement('p');
      fallbackEl.className = 'form-status__fallback';
      fallbackEl.textContent =
        'Alternative contact: ' + fallbackEmail + ' or ' + fallbackPhone + '.';
      content.appendChild(fallbackEl);
    }

    bannerEl.appendChild(content);
    bannerEl.classList.remove('is-hidden');
    bannerEl.focus({ preventScroll: false });
  }

  function setSubmittingState(form, isSubmitting) {
    const submitBtn = form.querySelector('[data-submit-btn]');
    const submitLabel = form.querySelector('[data-submit-label]');
    if (!submitBtn || !submitLabel) return;

    if (!submitBtn.dataset.originalLabel) {
      submitBtn.dataset.originalLabel = submitLabel.textContent;
    }

    submitBtn.disabled = isSubmitting;
    submitBtn.setAttribute('aria-busy', isSubmitting ? 'true' : 'false');
    submitLabel.textContent = isSubmitting ? 'Submitting...' : submitBtn.dataset.originalLabel;

    let spinner = submitBtn.querySelector('.form-spinner');
    if (isSubmitting) {
      if (!spinner) {
        spinner = document.createElement('span');
        spinner.className = 'form-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        submitBtn.insertBefore(spinner, submitLabel);
      }
    } else if (spinner) {
      spinner.remove();
    }
  }

  function buildPayload(form, formType) {
    const data = {};
    const elements = form.querySelectorAll('input, select, textarea');
    elements.forEach(function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') {
        if (el.checked) {
          data[el.name] = el.value;
        }
        return;
      }
      if (el.tagName === 'SELECT' && el.value !== '') {
        const selectedOption = el.options[el.selectedIndex];
        data[el.name] = selectedOption ? selectedOption.text : el.value;
        return;
      }
      data[el.name] = el.value.trim();
    });

    data.name = data.full_name || '';
    if (typeof data.load_profile_json === 'string') {
      if (data.load_profile_json !== '') {
        try {
          data.load_profile = JSON.parse(data.load_profile_json);
        } catch (parseErr) {
          // Ignore malformed hidden payload; server validates safely
        }
      }
      delete data.load_profile_json;
    }
    if (data.email) {
      data._replyto = data.email;
    }
    data._subject = form.dataset.formSubject || 'New Website Inquiry — JASOLAR';
    data.form_key = formType;
    data.form_type = formType === 'quote'
      ? 'Solar Quotation Request'
      : (formType === 'careers' ? 'Career Application' : 'Direct Website Inquiry');
    data.source_page = form.dataset.sourcePage || window.location.pathname;
    data.submitted_at = new Date().toISOString();

    return data;
  }

  async function submitInquiry(endpoint, payload, timeoutMs) {
    const controller = new AbortController();
    const timer = window.setTimeout(function () {
      controller.abort();
    }, timeoutMs);

    try {
      const response = await window.fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload),
        signal: controller.signal,
      });

      let parsed = null;
      const text = await response.text();
      try {
        parsed = text ? JSON.parse(text) : null;
      } catch (parseErr) {
        throw new Error('INVALID_RESPONSE');
      }

      const accepted =
        response.ok &&
        parsed !== null &&
        (parsed.success === true || parsed.success === 'true');

      if (!accepted) {
        const providerMsg =
          parsed && typeof parsed.message === 'string' ? parsed.message : 'DELIVERY_FAILED';
        const err = new Error(providerMsg);
        err.code = parsed && typeof parsed.code === 'string' ? parsed.code : 'DELIVERY_FAILED';
        throw err;
      }

      return parsed;
    } catch (err) {
      if (err && err.name === 'AbortError') {
        const timeoutErr = new Error('REQUEST_TIMEOUT');
        timeoutErr.code = 'REQUEST_TIMEOUT';
        throw timeoutErr;
      }
      throw err;
    } finally {
      window.clearTimeout(timer);
    }
  }

  function initForm(form) {
    const formType = form.dataset.jasolarForm || 'contact';
    const bannerEl = form.querySelector('.form-status');
    const fallbackEmail = form.dataset.fallbackEmail || 'alontok@jasolarph.com';
    const fallbackPhone = form.dataset.fallbackPhone || '0927 888 8881';
    let isSubmitting = false;

    const inputs = form.querySelectorAll('input:not([name="_honey"]), select, textarea');
    inputs.forEach(function (field) {
      if (field.type === 'tel') {
        field.addEventListener('paste', function (event) {
          const pasted = event.clipboardData ? event.clipboardData.getData('text') : '';
          if (pasted) {
            event.preventDefault();
            field.value = sanitizePhoneInput(pasted);
            if (field.getAttribute('aria-invalid') === 'true') {
              validateField(form, field);
            }
          }
        });
      }
      field.addEventListener('blur', function () {
        validateField(form, field);
      });
      field.addEventListener('input', function () {
        if (field.type === 'tel') {
          const cleaned = sanitizePhoneInput(field.value);
          if (field.value !== cleaned) {
            field.value = cleaned;
          }
        }
        if (field.tagName === 'SELECT') {
          field.classList.toggle('is-selected', field.value !== '');
        }
        if (field.type === 'checkbox') {
          const labelBox = field.closest('.form-checkbox');
          if (labelBox) {
            labelBox.classList.toggle('is-checked', field.checked);
          }
        }
        if (field.getAttribute('aria-invalid') === 'true') {
          validateField(form, field);
        }
      });
      if (field.tagName === 'SELECT') {
        field.classList.toggle('is-selected', field.value !== '');
        field.addEventListener('change', function () {
          field.classList.toggle('is-selected', field.value !== '');
          validateField(form, field);
        });
      }
      if (field.type === 'checkbox') {
        const labelBox = field.closest('.form-checkbox');
        if (labelBox) {
          labelBox.classList.toggle('is-checked', field.checked);
          field.addEventListener('change', function () {
            labelBox.classList.toggle('is-checked', field.checked);
          });
        }
      }
    });

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (isSubmitting) {
        return;
      }

      let firstInvalid = null;
      let allValid = true;
      inputs.forEach(function (field) {
        const valid = validateField(form, field);
        if (!valid) {
          allValid = false;
          if (!firstInvalid) {
            firstInvalid = field;
          }
        }
      });

      if (!allValid) {
        renderStatusBanner(
          bannerEl,
          'error',
          'Please check the highlighted fields',
          'Some required details are missing or need correction before sending.',
          fallbackEmail,
          fallbackPhone
        );
        if (firstInvalid) {
          firstInvalid.focus();
        }
        return;
      }

      const mode = form.dataset.formMode || 'preview-disabled';
      const endpoint = form.dataset.formEndpoint || '';
      const timeoutMs = parseInt(form.dataset.formTimeout || '15000', 10);

      if (mode === 'preview-disabled') {
        renderStatusBanner(
          bannerEl,
          'info',
          'Preview Mode: Submission Not Sent',
          'Validation succeeded, but live email delivery is disabled in preview mode to protect the client inbox. Your entered details remain in the form.',
          fallbackEmail,
          fallbackPhone
        );
        return;
      }

      if (mode !== 'active' || !endpoint) {
        renderStatusBanner(
          bannerEl,
          'error',
          'Online Form Service Not Yet Activated',
          'This inquiry endpoint is awaiting activation. Please reach JASOLAR directly using the phone or email details below.',
          fallbackEmail,
          fallbackPhone
        );
        return;
      }

      isSubmitting = true;
      setSubmittingState(form, true);
      if (bannerEl) {
        bannerEl.classList.add('is-hidden');
      }

      try {
        const payload = buildPayload(form, formType);
        await submitInquiry(endpoint, payload, timeoutMs);

        form.reset();
        inputs.forEach(function (field) {
          setFieldError(form, field, '');
          if (field.tagName === 'SELECT') {
            field.classList.toggle('is-selected', field.value !== '');
          }
          if (field.type === 'checkbox') {
            const labelBox = field.closest('.form-checkbox');
            if (labelBox) {
              labelBox.classList.toggle('is-checked', field.checked);
            }
          }
        });

        renderStatusBanner(
          bannerEl,
          'success',
          'Inquiry Submitted',
          'Thank you for your inquiry. Your request has been submitted. Please wait for the JASOLAR team to contact you regarding your solar energy requirements.',
          fallbackEmail,
          fallbackPhone
        );

        document.dispatchEvent(
          new CustomEvent('jasolar:form-success', {
            detail: { formType: formType },
          })
        );
      } catch (err) {
        const code = err && err.code ? err.code : '';
        const errMsg = err && typeof err.message === 'string' ? err.message : '';

        let title = 'Unable to Complete Submission';
        let message =
          'We could not confirm delivery of your inquiry right now. Your inputs have been kept intact. Please try again shortly or contact us directly.';

        if (code === 'REQUEST_TIMEOUT') {
          message =
            'The request timed out before receiving a confirmation response. Because your request may still be processing, please check or contact us directly rather than submitting repeatedly. Your inputs have been kept intact.';
        } else if (errMsg === 'INVALID_RESPONSE') {
          message =
            'The mail service returned an unexpected response. Your inputs have been preserved so you do not have to retype them.';
        } else if (code === 'RATE_LIMITED') {
          title = 'Too Many Attempts';
          message =
            'You have sent several inquiries in a short time. Please wait a few minutes before trying again, or reach us directly below. Your inputs have been kept intact.';
        } else if (code === 'SMTP_UNCONFIGURED') {
          title = 'Online Form Service Not Yet Configured';
          message =
            'Email delivery is currently being configured. Please contact JASOLAR directly using the phone or email details below. Your inputs have been kept intact.';
        } else if (code === 'VALIDATION_ERROR' && errMsg) {
          title = 'Please check your submission';
          message = errMsg;
        }

        renderStatusBanner(
          bannerEl,
          'error',
          title,
          message,
          fallbackEmail,
          fallbackPhone
        );
      } finally {
        isSubmitting = false;
        setSubmittingState(form, false);
      }
    });
  }

  document.querySelectorAll('[data-jasolar-form]').forEach(initForm);

  const pkgSelect = document.getElementById('quote-package');
  const pkgBanner = document.getElementById('selected-package-banner');
  if (pkgSelect && pkgBanner) {
    pkgSelect.addEventListener('change', function () {
      const opt = pkgSelect.options[pkgSelect.selectedIndex];
      const textSpan = pkgBanner.querySelector('div > span:not(.selected-pkg-notice__hint)');
      if (!pkgSelect.value) {
        pkgBanner.classList.add('is-hidden');
      } else if (textSpan && opt) {
        textSpan.textContent = opt.text;
        pkgBanner.classList.remove('is-hidden');
      }
    });
  }
})();

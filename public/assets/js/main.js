(function () {
  'use strict';

  document.querySelectorAll('[data-accordion]').forEach(function (accordion) {
    const triggers = Array.from(accordion.querySelectorAll('.accordion__trigger'));

    function setPanelState(btn, open) {
      const panelId = btn.getAttribute('aria-controls');
      const panel = panelId ? document.getElementById(panelId) : null;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!panel) return;

      if (open) {
        panel.hidden = false;
        window.requestAnimationFrame(function () {
          panel.classList.add('is-open');
        });
      } else {
        panel.classList.remove('is-open');
        window.setTimeout(function () {
          if (btn.getAttribute('aria-expanded') === 'false') {
            panel.hidden = true;
          }
        }, 260);
      }
    }

    triggers.forEach(function (btn, idx) {
      btn.addEventListener('click', function () {
        const isOpen = btn.getAttribute('aria-expanded') === 'true';
        setPanelState(btn, !isOpen);
      });

      btn.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown') {
          event.preventDefault();
          triggers[(idx + 1) % triggers.length].focus();
        } else if (event.key === 'ArrowUp') {
          event.preventDefault();
          triggers[(idx - 1 + triggers.length) % triggers.length].focus();
        } else if (event.key === 'Home') {
          event.preventDefault();
          triggers[0].focus();
        } else if (event.key === 'End') {
          event.preventDefault();
          triggers[triggers.length - 1].focus();
        }
      });
    });
  });

  document.querySelectorAll('[data-map-container]').forEach(function (container) {
    const loadBtn = container.querySelector('[data-map-load-btn]');
    const mapSrc = container.dataset.mapSrc || '';
    if (!loadBtn || !mapSrc) return;
    let parsedMapUrl = null;
    try {
      parsedMapUrl = new URL(mapSrc);
    } catch (e) {
      return;
    }
    // Security (SEC-04 / SEC-07): Allow only HTTPS Google Maps embed URLs and sandbox the iframe.
    const allowedMapHosts = ['www.google.com', 'maps.google.com', 'www.google.com.ph'];
    if (
      parsedMapUrl.protocol !== 'https:'
      || !allowedMapHosts.includes(parsedMapUrl.hostname.toLowerCase())
      || !parsedMapUrl.pathname.startsWith('/maps/')
    ) {
      return;
    }

    loadBtn.addEventListener('click', function () {
      const iframe = document.createElement('iframe');
      iframe.src = parsedMapUrl.toString();
      iframe.title = 'JASOLAR Office Location Map';
      iframe.loading = 'lazy';
      iframe.referrerPolicy = 'no-referrer-when-downgrade';
      iframe.sandbox = 'allow-scripts allow-same-origin allow-popups';
      iframe.width = '100%';
      iframe.height = '320';
      container.innerHTML = '';
      container.appendChild(iframe);
    });
  });

  const subnavLinks = Array.from(document.querySelectorAll('.packages-subnav__link[href^="#"]'));
  if (subnavLinks.length > 0 && 'IntersectionObserver' in window) {
    const sections = subnavLinks
      .map(function (link) {
        const targetId = link.getAttribute('href').slice(1);
        const sectionEl = targetId ? document.getElementById(targetId) : null;
        return sectionEl ? { link: link, section: sectionEl } : null;
      })
      .filter(Boolean);

    if (sections.length > 0) {
      const observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            sections.forEach(function (pair) {
              pair.link.classList.toggle('is-active', pair.section === entry.target);
            });
          });
        },
        { rootMargin: '-28% 0px -56% 0px', threshold: 0 }
      );
      sections.forEach(function (pair) {
        observer.observe(pair.section);
      });
    }
  }

  const billFinder = document.querySelector('[data-bill-finder]');
  if (billFinder) {
    const buttons = Array.from(billFinder.querySelectorAll('[data-bill-filter]'));
    const pkgRows = Array.from(document.querySelectorAll('.pkg-row[data-bill-tier]'));
    const statusEl = document.getElementById('bill-finder-result');
    const tierLabels = {
      all: 'Showing all 8 Hybrid and Grid-Tie solar tiers below.',
      'tier-3-7kw': 'Highlighted 3.7 kW Starter Home Hybrid & Grid-Tie tiers for ~PHP 4,000–6,500/mo bills.',
      'tier-6kw': 'Highlighted 6 kW Hybrid (Most Popular) & Grid-Tie tiers for ~PHP 7,000–12,000/mo bills.',
      'tier-8kw': 'Highlighted 8 kW Large Family Hybrid & Grid-Tie tiers for ~PHP 13,000–18,000/mo bills.',
      'tier-10kw': 'Highlighted 10 kW+ Executive / Heavy-Load Hybrid & Grid-Tie tiers for PHP 18,000+/mo bills.',
      'custom-epc': 'Jumped to Custom Commercial, Agricultural Farm & Off-Grid EPC solutions (15 kW to 500 kW+).',
    };

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const filter = btn.getAttribute('data-bill-filter') || 'all';
        buttons.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });

        if (filter === 'custom-epc') {
          pkgRows.forEach(function (row) {
            row.classList.remove('pkg-row--matched', 'pkg-row--dimmed');
          });
          if (statusEl) statusEl.textContent = tierLabels['custom-epc'];
          const customSection = document.getElementById('custom-epc');
          if (customSection) {
            const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            customSection.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
          }
          return;
        }

        pkgRows.forEach(function (row) {
          if (filter === 'all') {
            row.classList.remove('pkg-row--matched', 'pkg-row--dimmed');
          } else {
            const match = row.getAttribute('data-bill-tier') === filter;
            row.classList.toggle('pkg-row--matched', match);
            row.classList.toggle('pkg-row--dimmed', !match);
          }
        });

        if (statusEl) {
          statusEl.textContent = tierLabels[filter] || tierLabels.all;
        }
      });
    });
  }

  document.querySelectorAll('[data-promo-banner]').forEach(function (promoBanner) {
    const promoKey = promoBanner.getAttribute('data-promo-key') || '';
    const storageKey = promoBanner.hasAttribute('data-hiring-banner')
      ? 'jasolar_hiring_dismissed'
      : 'jasolar_promo_dismissed';
    const dismissBtn = promoBanner.querySelector('[data-promo-dismiss]');

    let dismissedKey = '';
    try {
      dismissedKey = window.sessionStorage ? window.sessionStorage.getItem(storageKey) || '' : '';
    } catch (_) {
      dismissedKey = '';
    }

    if (promoKey !== '' && dismissedKey === promoKey) {
      promoBanner.classList.add('is-dismissed');
      promoBanner.hidden = true;
    }

    if (dismissBtn) {
      dismissBtn.addEventListener('click', function () {
        promoBanner.classList.add('is-dismissed');
        promoBanner.hidden = true;
        if (promoKey !== '') {
          try {
            if (window.sessionStorage) {
              window.sessionStorage.setItem(storageKey, promoKey);
            }
          } catch (_) {}
        }
      });
    }
  });

  const roleSelect = document.getElementById('career-role');
  if (roleSelect) {
    const rolePills = Array.from(document.querySelectorAll('[data-career-role-pill]'));
    const selectedBadge = document.getElementById('career-selected-pill');
    const selectedBadgeText = document.getElementById('career-selected-pill-text');
    const formCard = document.getElementById('careers-form-card');
    let highlightTimer = null;

    function syncSelectedRoleUi(value, pulseCard) {
      rolePills.forEach(function (pill) {
        const match = pill.getAttribute('data-career-role-pill') === value && value !== '';
        pill.classList.toggle('is-active', match);
        pill.setAttribute('aria-pressed', match ? 'true' : 'false');
      });
      if (selectedBadge && selectedBadgeText) {
        if (value !== '') {
          selectedBadgeText.textContent = value;
          selectedBadge.classList.remove('is-hidden');
        } else {
          selectedBadgeText.textContent = '';
          selectedBadge.classList.add('is-hidden');
        }
      }
      if (pulseCard && formCard) {
        formCard.classList.remove('is-role-highlighted');
        void formCard.offsetWidth;
        formCard.classList.add('is-role-highlighted');
        if (highlightTimer) window.clearTimeout(highlightTimer);
        highlightTimer = window.setTimeout(function () {
          formCard.classList.remove('is-role-highlighted');
        }, 1200);
      }
    }

    function applyRoleSelection(targetRole, pulseCard) {
      if (!targetRole) return;
      for (let i = 0; i < roleSelect.options.length; i += 1) {
        if (roleSelect.options[i].value === targetRole) {
          roleSelect.value = targetRole;
          roleSelect.dispatchEvent(new Event('change', { bubbles: true }));
          break;
        }
      }
      syncSelectedRoleUi(roleSelect.value, pulseCard);
    }

    roleSelect.addEventListener('change', function () {
      syncSelectedRoleUi(roleSelect.value, false);
    });

    rolePills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        applyRoleSelection(pill.getAttribute('data-career-role-pill') || '', false);
      });
    });

    document.querySelectorAll('[data-career-select-role]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        applyRoleSelection(trigger.getAttribute('data-career-select-role') || '', true);
      });
    });

    document.addEventListener('jasolar:form-success', function (ev) {
      if (ev && ev.detail && ev.detail.formType === 'careers') {
        syncSelectedRoleUi('', false);
      }
    });
  }
})();

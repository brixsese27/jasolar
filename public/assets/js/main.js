/**
 * Shared interactive controls: accessible FAQ accordion, click-to-load map trigger,
 * and reduced-motion-safe smooth anchor navigation.
 */
(function () {
  'use strict';

  // Accessible FAQ Accordion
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

  // Optional click-to-load map integration (activates only when verified map URL is configured)
  document.querySelectorAll('[data-map-container]').forEach(function (container) {
    const loadBtn = container.querySelector('[data-map-load-btn]');
    const mapSrc = container.dataset.mapSrc || '';
    if (!loadBtn || !mapSrc.startsWith('https://')) return;

    loadBtn.addEventListener('click', function () {
      const iframe = document.createElement('iframe');
      iframe.src = mapSrc;
      iframe.title = 'JASOLAR Office Location Map';
      iframe.loading = 'lazy';
      iframe.referrerPolicy = 'no-referrer-when-downgrade';
      iframe.width = '100%';
      iframe.height = '320';
      container.innerHTML = '';
      container.appendChild(iframe);
    });
  });

  // Pre-warm lazy images quietly after initial page load so rapid scrolling,
  // anchor jumps, and full-page screenshots never show blank image frames.
  window.addEventListener('load', function () {
    window.setTimeout(function () {
      document.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
        img.loading = 'eager';
      });
    }, 150);
  });

  // Subnav scroll-spy active pill highlights (Services & Solar Packages pages)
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

  // Interactive Monthly Bill Tier Recommender on /packages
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
})();

/**
 * Sticky header scroll state, accessible mobile drawer navigation,
 * keyboard focus trapping, and smart mobile action bar keyboard clearance.
 */
(function () {
  'use strict';

  const header = document.getElementById('site-header');
  const toggleBtn = document.getElementById('mobile-menu-toggle');
  const drawer = document.getElementById('mobile-nav-drawer');
  const closeTriggers = drawer ? drawer.querySelectorAll('[data-drawer-close]') : [];
  const drawerLinks = drawer ? drawer.querySelectorAll('.mobile-drawer__link, .mobile-drawer__footer a') : [];
  const mobileBar = document.getElementById('mobile-action-bar');

  let lastFocused = null;
  let scrollTicking = false;

  function syncScrollUI() {
    scrollTicking = false;
    const y = window.scrollY || 0;
    if (header) {
      header.classList.toggle('is-scrolled', y > 12);
    }
    if (mobileBar) {
      const shouldFloat = window.innerWidth < 768 && y > 180;
      mobileBar.classList.toggle('is-floating', shouldFloat);
    }
  }

  window.addEventListener(
    'scroll',
    function () {
      if (!scrollTicking) {
        scrollTicking = true;
        window.requestAnimationFrame(syncScrollUI);
      }
    },
    { passive: true }
  );
  syncScrollUI();

  function getFocusableElements(container) {
    return Array.from(
      container.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    ).filter((el) => !el.hasAttribute('hidden') && el.offsetParent !== null);
  }

  function openDrawer() {
    if (!drawer || !toggleBtn) return;
    lastFocused = document.activeElement;
    drawer.hidden = false;
    drawer.setAttribute('aria-hidden', 'false');
    toggleBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');

    window.requestAnimationFrame(function () {
      drawer.classList.add('is-open');
      const closeBtn = document.getElementById('mobile-menu-close');
      if (closeBtn) {
        closeBtn.focus();
      }
    });
  }

  function closeDrawer(restoreFocus) {
    if (!drawer || !toggleBtn || drawer.hidden) return;
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');

    window.setTimeout(function () {
      if (!drawer.classList.contains('is-open')) {
        drawer.hidden = true;
      }
    }, 260);

    if (restoreFocus && lastFocused && typeof lastFocused.focus === 'function') {
      lastFocused.focus();
    }
  }

  if (toggleBtn && drawer) {
    toggleBtn.addEventListener('click', function () {
      const expanded = toggleBtn.getAttribute('aria-expanded') === 'true';
      if (expanded) {
        closeDrawer(true);
      } else {
        openDrawer();
      }
    });

    closeTriggers.forEach(function (btn) {
      btn.addEventListener('click', function () {
        closeDrawer(true);
      });
    });

    drawerLinks.forEach(function (link) {
      link.addEventListener('click', function () {
        closeDrawer(false);
      });
    });

    document.addEventListener('keydown', function (event) {
      if (!drawer.classList.contains('is-open')) return;

      if (event.key === 'Escape') {
        event.preventDefault();
        closeDrawer(true);
        return;
      }

      if (event.key === 'Tab') {
        const focusables = getFocusableElements(drawer);
        if (focusables.length === 0) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });

    window.addEventListener(
      'resize',
      function () {
        if (window.innerWidth >= 1120 && drawer.classList.contains('is-open')) {
          closeDrawer(false);
        }
        syncScrollUI();
      },
      { passive: true }
    );
  }

  // Hide mobile quick action bar when a user focuses a form input on small screens
  // so it never obscures mobile keyboards or submit controls.
  if (mobileBar) {
    document.addEventListener('focusin', function (event) {
      if (window.innerWidth >= 768) return;
      const target = event.target;
      if (target && target.matches('input, select, textarea')) {
        mobileBar.classList.add('is-keyboard-hidden');
      }
    });

    document.addEventListener('focusout', function () {
      window.setTimeout(function () {
        const active = document.activeElement;
        if (!active || !active.matches('input, select, textarea')) {
          mobileBar.classList.remove('is-keyboard-hidden');
        }
      }, 120);
    });
  }
})();

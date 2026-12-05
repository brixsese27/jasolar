/**
 * Accessible project lightbox & optional verified-project category filtering.
 */
(function () {
  'use strict';

  const lightbox = document.getElementById('project-lightbox');
  const triggers = Array.from(document.querySelectorAll('[data-lightbox-trigger]'));

  if (lightbox && triggers.length > 0) {
    const stageEl = document.getElementById('lightbox-stage');
    const titleEl = document.getElementById('lightbox-title');
    const metaEl = document.getElementById('lightbox-meta');
    const counterEl = document.getElementById('lightbox-counter');
    const prevBtn = lightbox.querySelector('[data-lightbox-prev]');
    const nextBtn = lightbox.querySelector('[data-lightbox-next]');
    const closeBtn = lightbox.querySelector('[data-lightbox-close]');

    let currentIndex = 0;
    let lastTrigger = null;
    let touchStartX = null;

    function getActiveTriggers() {
      return triggers.filter(function (btn) {
        const card = btn.closest('[data-project-item]');
        return !card || !card.classList.contains('is-hidden');
      });
    }

    function renderItem(index) {
      const activeList = getActiveTriggers();
      if (activeList.length === 0) return;

      currentIndex = (index + activeList.length) % activeList.length;
      const btn = activeList[currentIndex];
      const src = btn.dataset.lightboxSrc || '';
      const alt = btn.dataset.lightboxAlt || '';
      const title = btn.dataset.lightboxTitle || '';
      const meta = btn.dataset.lightboxMeta || '';

      if (stageEl && src) {
        let imgEl = document.getElementById('lightbox-image');
        if (!imgEl) {
          imgEl = document.createElement('img');
          imgEl.id = 'lightbox-image';
          imgEl.className = 'lightbox__image';
          stageEl.appendChild(imgEl);
        }
        imgEl.src = src;
        imgEl.alt = alt;
      }
      if (titleEl) titleEl.textContent = title;
      if (metaEl) metaEl.textContent = meta;
      if (counterEl) counterEl.textContent = (currentIndex + 1) + ' / ' + activeList.length;
    }

    function openLightbox(triggerBtn) {
      const activeList = getActiveTriggers();
      const idx = activeList.indexOf(triggerBtn);
      lastTrigger = triggerBtn;
      renderItem(idx >= 0 ? idx : 0);

      lightbox.hidden = false;
      lightbox.setAttribute('aria-hidden', 'false');
      document.body.classList.add('no-scroll');

      window.requestAnimationFrame(function () {
        lightbox.classList.add('is-open');
        if (closeBtn) closeBtn.focus();
      });
    }

    function closeLightbox() {
      if (lightbox.hidden) return;
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('no-scroll');

      window.setTimeout(function () {
        if (!lightbox.classList.contains('is-open')) {
          lightbox.hidden = true;
        }
      }, 240);

      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
    }

    triggers.forEach(function (btn) {
      btn.addEventListener('click', function () {
        openLightbox(btn);
      });
    });

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        renderItem(currentIndex - 1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        renderItem(currentIndex + 1);
      });
    }
    if (closeBtn) {
      closeBtn.addEventListener('click', closeLightbox);
    }

    lightbox.addEventListener('click', function (event) {
      if (event.target === lightbox) {
        closeLightbox();
      }
    });

    lightbox.addEventListener(
      'touchstart',
      function (event) {
        if (event.changedTouches && event.changedTouches[0]) {
          touchStartX = event.changedTouches[0].clientX;
        }
      },
      { passive: true }
    );

    lightbox.addEventListener(
      'touchend',
      function (event) {
        if (touchStartX === null || !event.changedTouches || !event.changedTouches[0]) return;
        const deltaX = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;
        if (Math.abs(deltaX) > 48) {
          renderItem(deltaX > 0 ? currentIndex - 1 : currentIndex + 1);
        }
      },
      { passive: true }
    );

    document.addEventListener('keydown', function (event) {
      if (!lightbox.classList.contains('is-open')) return;

      if (event.key === 'Escape') {
        event.preventDefault();
        closeLightbox();
      } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        renderItem(currentIndex - 1);
      } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        renderItem(currentIndex + 1);
      } else if (event.key === 'Tab') {
        const focusables = [prevBtn, nextBtn, closeBtn].filter(Boolean);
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
  }

  // Category filter buttons (rendered only when >=4 verified projects exist)
  const filterGroup = document.querySelector('[data-project-filters]');
  if (filterGroup) {
    const filterButtons = Array.from(filterGroup.querySelectorAll('[data-filter]'));
    const projectItems = Array.from(document.querySelectorAll('[data-project-item]'));

    filterButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const chosen = btn.dataset.filter || 'all';
        filterButtons.forEach(function (other) {
          other.setAttribute('aria-pressed', other === btn ? 'true' : 'false');
        });
        projectItems.forEach(function (item) {
          const cat = item.dataset.category || '';
          const match = chosen === 'all' || cat === chosen;
          item.classList.toggle('is-hidden', !match);
        });
      });
    });
  }
})();

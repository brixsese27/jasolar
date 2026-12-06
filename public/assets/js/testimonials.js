(function () {
  'use strict';

  function initCarousel(root) {
    const stage = root.querySelector('[data-testimonials-stage]');
    const viewport = root.querySelector('[data-testimonials-viewport]');
    const track = root.querySelector('[data-testimonials-track]');
    if (!stage || !viewport || !track) return;

    const featuredCards = Array.from(track.querySelectorAll('[data-testimonial-featured]'));
    const extraCards = Array.from(track.querySelectorAll('[data-testimonial-extra]'));
    if (featuredCards.length === 0) return;

    const controls = root.querySelector('[data-testimonials-controls]');
    const prevBtn = root.querySelector('[data-testimonials-prev]');
    const nextBtn = root.querySelector('[data-testimonials-next]');
    const counterEl = root.querySelector('[data-testimonials-counter]');
    const liveEl = root.querySelector('[data-testimonials-live]');
    const dotsWrap = root.querySelector('[data-testimonials-dots]');
    const toggleBtn = root.querySelector('[data-testimonials-toggle]');
    const toggleLabel = root.querySelector('[data-testimonials-toggle-label]');

    const totalCount = featuredCards.length + extraCards.length;
    const defaultToggleText = toggleLabel
      ? toggleLabel.textContent
      : 'View All Testimonials (' + totalCount + ')';

    let isExpanded = false;
    let currentPage = 0;
    let perView = getPerView();
    let pageCount = Math.max(1, Math.ceil(featuredCards.length / perView));
    let dotButtons = [];
    let programmaticUntil = 0;
    let scrollTimer = null;
    let resizeTimer = null;
    let touchStartX = 0;
    let touchStartY = 0;
    let touchActive = false;
    let lastTouchStamp = 0;

    function getPerView() {
      if (window.innerWidth >= 1024) return 3;
      if (window.innerWidth >= 640) return 2;
      return 1;
    }

    function prefersReducedMotion() {
      return typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function formatTwo(num) {
      return num < 10 ? '0' + num : String(num);
    }

    function refreshScrollTrigger() {
      if (window.ScrollTrigger && typeof window.ScrollTrigger.refresh === 'function') {
        window.ScrollTrigger.refresh();
      }
    }

    function buildDots() {
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      dotButtons = [];
      if (pageCount <= 1 || isExpanded) {
        dotsWrap.hidden = true;
        return;
      }

      dotsWrap.hidden = false;
      for (let i = 0; i < pageCount; i += 1) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'testimonials-dot';
        dot.setAttribute('aria-label', 'Go to testimonials page ' + (i + 1) + ' of ' + pageCount);
        dot.setAttribute('aria-current', i === currentPage ? 'true' : 'false');
        dot.addEventListener('click', function () {
          goToPage(i, { announce: true });
        });
        dotsWrap.appendChild(dot);
        dotButtons.push(dot);
      }
    }

    function updateControlsUI() {
      const showControls = !isExpanded && pageCount > 1;
      if (controls) {
        controls.hidden = !showControls;
      }
      if (dotsWrap) {
        dotsWrap.hidden = !showControls;
      }
      if (counterEl) {
        counterEl.textContent = formatTwo(currentPage + 1) + ' / ' + formatTwo(pageCount);
      }
      if (prevBtn) {
        prevBtn.disabled = currentPage <= 0;
      }
      if (nextBtn) {
        nextBtn.disabled = currentPage >= pageCount - 1;
      }
      dotButtons.forEach(function (dot, idx) {
        dot.setAttribute('aria-current', idx === currentPage ? 'true' : 'false');
      });
    }

    function getPageScrollLeft(pageIndex) {
      if (pageIndex <= 0) return 0;
      const firstIdx = Math.min(
        pageIndex * perView,
        Math.max(0, featuredCards.length - perView)
      );
      const targetCard = featuredCards[firstIdx];
      if (!targetCard) return 0;
      return Math.max(0, targetCard.offsetLeft - track.offsetLeft);
    }

    function goToPage(index, options) {
      if (isExpanded) return;
      const opts = options || {};
      const clamped = Math.max(0, Math.min(pageCount - 1, index));
      currentPage = clamped;

      const left = getPageScrollLeft(clamped);
      const useInstant = Boolean(opts.instant) || prefersReducedMotion();
      programmaticUntil = Date.now() + (useInstant ? 80 : 480);

      if (useInstant) {
        viewport.scrollLeft = left;
      } else if (typeof viewport.scrollTo === 'function') {
        viewport.scrollTo({
          left: left,
          behavior: 'smooth',
        });
      } else {
        viewport.scrollLeft = left;
      }

      updateControlsUI();
      if (opts.announce && liveEl) {
        liveEl.textContent = 'Showing testimonials page ' + (currentPage + 1) + ' of ' + pageCount;
      }
    }

    function syncPageFromScroll() {
      if (isExpanded || Date.now() < programmaticUntil) return;
      const currentLeft = viewport.scrollLeft;
      let nearest = 0;
      let smallestDiff = Infinity;
      for (let i = 0; i < pageCount; i += 1) {
        const diff = Math.abs(getPageScrollLeft(i) - currentLeft);
        if (diff < smallestDiff) {
          smallestDiff = diff;
          nearest = i;
        }
      }
      if (nearest !== currentPage) {
        currentPage = nearest;
        updateControlsUI();
      }
    }

    function applyExpandedState(expanded) {
      isExpanded = expanded;
      root.classList.toggle('is-expanded', expanded);

      extraCards.forEach(function (card) {
        card.hidden = !expanded;
      });

      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      }
      if (toggleLabel) {
        toggleLabel.textContent = expanded ? 'Show Featured Carousel' : defaultToggleText;
      }

      if (expanded) {
        updateControlsUI();
      } else {
        perView = getPerView();
        pageCount = Math.max(1, Math.ceil(featuredCards.length / perView));
        buildDots();
        goToPage(0, { instant: true });
      }

      refreshScrollTrigger();
    }

    function handleSwipeEnd(endX, endY, stamp) {
      if (!touchActive || isExpanded) return;
      touchActive = false;
      const dx = endX - touchStartX;
      const dy = endY - touchStartY;
      if (Math.abs(dx) < 40 || Math.abs(dx) <= Math.abs(dy)) return;
      lastTouchStamp = stamp;
      goToPage(dx < 0 ? currentPage + 1 : currentPage - 1, { announce: true });
    }

    root.classList.add('is-enhanced');
    extraCards.forEach(function (card) {
      card.hidden = true;
    });
    if (toggleBtn && extraCards.length > 0) {
      toggleBtn.hidden = false;
    }

    buildDots();
    goToPage(0, { instant: true });
    refreshScrollTrigger();

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        goToPage(currentPage - 1, { announce: true });
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        goToPage(currentPage + 1, { announce: true });
      });
    }

    if (toggleBtn) {
      toggleBtn.addEventListener('click', function () {
        applyExpandedState(!isExpanded);
      });
    }

    stage.addEventListener('keydown', function (event) {
      if (isExpanded || pageCount <= 1) return;
      if (event.key === 'ArrowRight') {
        event.preventDefault();
        goToPage(currentPage + 1, { announce: true });
      } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        goToPage(currentPage - 1, { announce: true });
      } else if (event.key === 'Home') {
        event.preventDefault();
        goToPage(0, { announce: true });
      } else if (event.key === 'End') {
        event.preventDefault();
        goToPage(pageCount - 1, { announce: true });
      }
    });

    viewport.addEventListener('touchstart', function (event) {
      if (isExpanded || !event.touches || event.touches.length !== 1) return;
      touchStartX = event.touches[0].clientX;
      touchStartY = event.touches[0].clientY;
      touchActive = true;
    }, { passive: true });

    viewport.addEventListener('touchend', function (event) {
      if (!event.changedTouches || event.changedTouches.length === 0) return;
      const touch = event.changedTouches[0];
      handleSwipeEnd(touch.clientX, touch.clientY, Date.now());
    }, { passive: true });

    viewport.addEventListener('pointerdown', function (event) {
      if (isExpanded || event.pointerType === 'mouse') return;
      if (Date.now() - lastTouchStamp < 120) return;
      touchStartX = event.clientX;
      touchStartY = event.clientY;
      touchActive = true;
    });

    viewport.addEventListener('pointerup', function (event) {
      if (event.pointerType === 'mouse') return;
      if (Date.now() - lastTouchStamp < 120) return;
      handleSwipeEnd(event.clientX, event.clientY, Date.now());
    });

    viewport.addEventListener('scroll', function () {
      if (isExpanded) return;
      if (scrollTimer) window.clearTimeout(scrollTimer);
      scrollTimer = window.setTimeout(syncPageFromScroll, 110);
    }, { passive: true });

    window.addEventListener('resize', function () {
      if (resizeTimer) window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(function () {
        if (isExpanded) return;
        const nextPerView = getPerView();
        const nextPageCount = Math.max(1, Math.ceil(featuredCards.length / nextPerView));
        if (nextPerView !== perView || nextPageCount !== pageCount) {
          perView = nextPerView;
          pageCount = nextPageCount;
          currentPage = Math.max(0, Math.min(pageCount - 1, currentPage));
          buildDots();
        }
        goToPage(currentPage, { instant: true });
      }, 140);
    });
  }

  function initFilterBar(root) {
    const buttons = Array.from(root.querySelectorAll('[data-testimonials-filter]'));
    const cards = Array.from(root.querySelectorAll('[data-testimonials-grid] .testimonial-card'));
    const statusEl = root.querySelector('[data-testimonials-filter-status]');
    if (buttons.length === 0 || cards.length === 0) return;

    const labels = {
      all: 'all ' + cards.length + ' shared customer and consultation reviews.',
      engineering: 'reviews highlighting engineering standards and safety.',
      pricing: 'reviews highlighting transparent pricing and value.',
      support: 'reviews highlighting site assessments and customer support.',
      satisfaction: 'reviews highlighting overall customer satisfaction.',
    };

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const filter = btn.getAttribute('data-testimonials-filter') || 'all';
        let visibleCount = 0;

        buttons.forEach(function (item) {
          item.setAttribute('aria-pressed', item === btn ? 'true' : 'false');
        });

        cards.forEach(function (card) {
          const match = filter === 'all' || card.getAttribute('data-testimonial-category') === filter;
          card.hidden = !match;
          if (match) visibleCount += 1;
        });

        if (statusEl) {
          statusEl.textContent = filter === 'all'
            ? 'Showing ' + labels.all
            : 'Showing ' + visibleCount + ' ' + (labels[filter] || 'matching reviews.');
        }

        if (window.ScrollTrigger && typeof window.ScrollTrigger.refresh === 'function') {
          window.ScrollTrigger.refresh();
        }
      });
    });
  }

  document.querySelectorAll('[data-testimonials-root][data-testimonials-mode="carousel"]').forEach(initCarousel);
  document.querySelectorAll('[data-testimonials-filter-root]').forEach(initFilterBar);
})();

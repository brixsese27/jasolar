(function () {
  'use strict';

  const lightbox = document.getElementById('project-lightbox');
  const triggers = Array.from(document.querySelectorAll('[data-lightbox-trigger]'));

  if (lightbox && triggers.length > 0) {
    const stageEl = document.getElementById('lightbox-stage');
    const titleEl = document.getElementById('lightbox-title');
    const metaEl = document.getElementById('lightbox-meta');
    const counterEl = document.getElementById('lightbox-counter');
    const thumbsEl = document.getElementById('lightbox-thumbs');
    const prevBtn = lightbox.querySelector('[data-lightbox-prev]');
    const nextBtn = lightbox.querySelector('[data-lightbox-next]');
    const closeBtn = lightbox.querySelector('[data-lightbox-close]');

    let currentIndex = 0;
    let currentGroupTriggers = [];
    let lastTrigger = null;
    let touchStartX = null;
    let renderedThumbsCount = -1;

    function getActiveTriggers() {
      if (currentGroupTriggers.length > 0) {
        return currentGroupTriggers;
      }
      return triggers.filter(function (btn) {
        const card = btn.closest('[data-project-item]');
        return !card || !card.classList.contains('is-hidden');
      });
    }

    function syncThumbs(activeList) {
      if (!thumbsEl) return;

      if (activeList.length <= 1) {
        thumbsEl.hidden = true;
        thumbsEl.innerHTML = '';
        renderedThumbsCount = 0;
        return;
      }

      if (renderedThumbsCount !== activeList.length) {
        thumbsEl.innerHTML = '';
        activeList.forEach(function (triggerBtn, idx) {
          const thumbBtn = document.createElement('button');
          thumbBtn.type = 'button';
          thumbBtn.className = 'lightbox__thumb-btn';
          const label = triggerBtn.dataset.lightboxLabel || triggerBtn.dataset.lightboxTitle || ('Photo ' + (idx + 1));
          thumbBtn.setAttribute('aria-label', 'View photo ' + (idx + 1) + ' of ' + activeList.length + ': ' + label);

          const img = document.createElement('img');
          img.src = triggerBtn.dataset.lightboxThumb || triggerBtn.dataset.lightboxSrc || '';
          img.alt = '';
          img.loading = 'lazy';
          img.decoding = 'async';
          thumbBtn.appendChild(img);

          thumbBtn.addEventListener('click', function () {
            renderItem(idx);
          });
          thumbsEl.appendChild(thumbBtn);
        });
        renderedThumbsCount = activeList.length;
      }

      thumbsEl.hidden = false;
      const thumbButtons = Array.from(thumbsEl.querySelectorAll('.lightbox__thumb-btn'));
      thumbButtons.forEach(function (thumbBtn, idx) {
        const isCurrent = idx === currentIndex;
        thumbBtn.classList.toggle('is-active', isCurrent);
        if (isCurrent) {
          thumbBtn.setAttribute('aria-current', 'true');
          if (typeof thumbBtn.scrollIntoView === 'function') {
            thumbBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
          }
        } else {
          thumbBtn.removeAttribute('aria-current');
        }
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

      syncThumbs(activeList);
    }

    function openLightbox(triggerBtn) {
      const parentCard = triggerBtn.closest('[data-project-item]');
      currentGroupTriggers = parentCard
        ? Array.from(parentCard.querySelectorAll('[data-lightbox-trigger]'))
        : triggers;
      renderedThumbsCount = -1;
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
        const thumbBtns = thumbsEl && !thumbsEl.hidden
          ? Array.from(thumbsEl.querySelectorAll('.lightbox__thumb-btn'))
          : [];
        const focusables = [prevBtn, nextBtn, closeBtn].concat(thumbBtns).filter(Boolean);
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

  document.querySelectorAll('[data-project-video]').forEach(function (box) {
    const playBtn = box.querySelector('[data-video-play-btn]');
    const slot = box.querySelector('[data-video-slot]');
    const src = box.dataset.videoSrc || '';
    const poster = box.dataset.videoPoster || '';
    const title = box.dataset.videoTitle || 'Project video';
    if (!playBtn || !slot || !src) return;

    playBtn.addEventListener('click', function () {
      if (!slot.querySelector('video')) {
        const video = document.createElement('video');
        video.controls = true;
        video.playsInline = true;
        video.preload = 'metadata';
        video.setAttribute('aria-label', title);
        if (poster) {
          video.poster = poster;
        }
        const source = document.createElement('source');
        source.src = src;
        source.type = 'video/mp4';
        video.appendChild(source);
        slot.appendChild(video);
        slot.classList.remove('is-hidden');
        playBtn.classList.add('is-hidden');
        video.play().catch(function () {
          // User can click native play control if autoplay policy blocks immediate play
        });
      }
    });
  });
})();

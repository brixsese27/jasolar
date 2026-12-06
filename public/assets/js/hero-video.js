/**
 * Progressive, performance-conscious hero background video controller.
 * - Keeps the WebP drone poster complete before video playback starts.
 * - Selects ONE variant (desktop 720p vs mobile 480p), respecting reduced-motion and Save-Data.
 * - Pauses offscreen / hidden tabs automatically and honors manual pause/resume state.
 */
(function () {
  'use strict';

  const video = document.getElementById('hero-showcase-video');
  if (!video) {
    return;
  }

  const toggleBtn = document.getElementById('hero-video-toggle');
  const toggleLabel = toggleBtn ? toggleBtn.querySelector('[data-video-toggle-label]') : null;
  const pauseIcon = toggleBtn ? toggleBtn.querySelector('[data-video-icon="pause"]') : null;
  const playIcon = toggleBtn ? toggleBtn.querySelector('[data-video-icon="play"]') : null;
  const heroSection = video.closest('.hero');

  const prefersReducedMotion =
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
  const saveData = Boolean(conn && conn.saveData);
  const effectiveType = conn && typeof conn.effectiveType === 'string' ? conn.effectiveType : '';
  const slowConnection = effectiveType === 'slow-2g' || effectiveType === '2g';

  if (prefersReducedMotion || saveData || slowConnection) {
    if (toggleBtn) {
      toggleBtn.hidden = true;
    }
    return;
  }

  const desktopSrc = video.dataset.srcDesktop || '';
  const mobileSrc = video.dataset.srcMobile || desktopSrc;
  const isNarrowOr3g = window.innerWidth < 768 || effectiveType === '3g';
  const chosenSrc = isNarrowOr3g && mobileSrc ? mobileSrc : desktopSrc;

  if (!chosenSrc) {
    if (toggleBtn) {
      toggleBtn.hidden = true;
    }
    return;
  }

  let userPaused = false;
  let isHeroVisible = true;
  let isReady = false;
  let hasMediaError = false;

  function handleUnsupportedPlayback() {
    hasMediaError = true;
    video.classList.remove('is-ready');
    if (toggleBtn) {
      toggleBtn.hidden = true;
    }
  }

  function syncToggleUI(isPaused) {
    if (!toggleBtn || hasMediaError) return;
    toggleBtn.hidden = false;
    toggleBtn.setAttribute('aria-pressed', isPaused ? 'true' : 'false');
    toggleBtn.setAttribute(
      'aria-label',
      isPaused ? 'Play solar showcase video background' : 'Pause solar showcase video background'
    );
    if (toggleLabel) {
      toggleLabel.textContent = isPaused ? 'Play video' : 'Pause video';
    }
    if (pauseIcon) {
      pauseIcon.classList.toggle('is-hidden', isPaused);
    }
    if (playIcon) {
      playIcon.classList.toggle('is-hidden', !isPaused);
    }
  }

  function markReady() {
    if (isReady) return;
    isReady = true;
    video.classList.add('is-ready');
  }

  function attemptPlay() {
    if (hasMediaError || userPaused || document.hidden || !isHeroVisible) {
      return;
    }
    video.muted = true;
    video.defaultMuted = true;
    video.loop = true;
    video.playsInline = true;

    const promise = video.play();
    if (promise && typeof promise.then === 'function') {
      promise
        .then(function () {
          markReady();
          syncToggleUI(false);
        })
        .catch(function (err) {
          // Missing codec (e.g. unbranded Chromium without H.264) hides toggle and keeps poster cleanly
          if (video.error || (err && err.name === 'NotSupportedError')) {
            handleUnsupportedPlayback();
            return;
          }
          // Autoplay blocked by browser power/policy guard: keep static drone poster visible cleanly
          video.classList.remove('is-ready');
          syncToggleUI(true);
        });
    } else {
      markReady();
      syncToggleUI(false);
    }
  }

  video.muted = true;
  video.defaultMuted = true;
  video.loop = true;
  video.playsInline = true;
  video.setAttribute('preload', 'metadata');
  video.src = chosenSrc;

  video.addEventListener('playing', markReady);
  video.addEventListener('loadeddata', function () {
    if (!video.paused) {
      markReady();
    }
  });
  video.addEventListener('error', handleUnsupportedPlayback);

  if (toggleBtn) {
    toggleBtn.hidden = true;
    toggleBtn.addEventListener('click', function () {
      if (video.paused || userPaused) {
        userPaused = false;
        attemptPlay();
      } else {
        userPaused = true;
        video.pause();
        syncToggleUI(true);
      }
    });
  }

  if (heroSection && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          isHeroVisible = entry.isIntersecting;
          if (!isHeroVisible) {
            if (!video.paused) {
              video.pause();
            }
          } else {
            attemptPlay();
          }
        });
      },
      { threshold: 0.08 }
    );
    observer.observe(heroSection);
  }

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      if (!video.paused) {
        video.pause();
      }
    } else {
      attemptPlay();
    }
  });

  attemptPlay();
})();

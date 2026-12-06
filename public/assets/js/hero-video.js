/**
 * Progressive, performance-conscious hero background video controller.
 * - Keeps the WebP drone poster complete before video playback starts.
 * - Selects ONE variant (desktop 720p vs mobile 480p), respecting reduced-motion and Save-Data.
 * - Suspends offscreen / hidden tabs automatically while playing ambiently without pause chrome.
 */
(function () {
  'use strict';

  const video = document.getElementById('hero-showcase-video');
  if (!video) {
    return;
  }

  const heroSection = video.closest('.hero');

  const prefersReducedMotion =
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
  const saveData = Boolean(conn && conn.saveData);
  const effectiveType = conn && typeof conn.effectiveType === 'string' ? conn.effectiveType : '';
  const slowConnection = effectiveType === 'slow-2g' || effectiveType === '2g';

  if (prefersReducedMotion || saveData || slowConnection) {
    return;
  }

  const desktopSrc = video.dataset.srcDesktop || '';
  const mobileSrc = video.dataset.srcMobile || desktopSrc;
  const isNarrowOr3g = window.innerWidth < 768 || effectiveType === '3g';
  const chosenSrc = isNarrowOr3g && mobileSrc ? mobileSrc : desktopSrc;

  if (!chosenSrc) {
    return;
  }

  let isHeroVisible = true;
  let isReady = false;
  let hasMediaError = false;

  function handleUnsupportedPlayback() {
    hasMediaError = true;
    video.classList.remove('is-ready');
  }

  function markReady() {
    if (isReady) return;
    isReady = true;
    video.classList.add('is-ready');
  }

  function attemptPlay() {
    if (hasMediaError || document.hidden || !isHeroVisible) {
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
        })
        .catch(function (err) {
          if (video.error || (err && err.name === 'NotSupportedError')) {
            handleUnsupportedPlayback();
            return;
          }
          // Autoplay blocked by browser power/policy guard: keep static drone poster visible cleanly
          video.classList.remove('is-ready');
        });
    } else {
      markReady();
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

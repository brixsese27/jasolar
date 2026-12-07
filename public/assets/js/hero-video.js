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

  if (prefersReducedMotion || saveData) {
    return;
  }

  const desktopSrc = video.dataset.srcDesktop || '';
  const mobileSrc = video.dataset.srcMobile || desktopSrc;
  const isNarrowOr3g = window.innerWidth < 768 || effectiveType === '3g' || effectiveType === '2g' || effectiveType === 'slow-2g';
  const chosenSrc = isNarrowOr3g && mobileSrc ? mobileSrc : desktopSrc;

  if (!chosenSrc) {
    return;
  }

  let isHeroVisible = true;
  let isReady = false;
  let hasMediaError = false;
  let unlockBound = false;

  function handleUnsupportedPlayback() {
    hasMediaError = true;
    video.classList.remove('is-ready');
    video.classList.add('is-unsupported');
  }

  function markReady() {
    if (isReady) return;
    isReady = true;
    video.classList.add('is-ready');
  }

  function bindUnlockOnInteraction() {
    if (unlockBound || hasMediaError) return;
    unlockBound = true;
    const events = ['touchstart', 'pointerdown', 'scroll'];
    function unlock() {
      events.forEach(function (evt) {
        window.removeEventListener(evt, unlock);
      });
      attemptPlay();
    }
    events.forEach(function (evt) {
      window.addEventListener(evt, unlock, { passive: true, once: true });
    });
  }

  function attemptPlay() {
    if (hasMediaError || document.hidden || !isHeroVisible) {
      return;
    }
    video.muted = true;
    video.defaultMuted = true;
    video.setAttribute('muted', '');
    video.loop = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', 'true');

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

          video.classList.remove('is-ready');
          bindUnlockOnInteraction();
        });
    } else {
      markReady();
    }
  }

  let started = false;

  function startVideo() {
    if (started) return;
    started = true;

    video.muted = true;
    video.defaultMuted = true;
    video.setAttribute('muted', '');
    video.loop = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', 'true');
    video.setAttribute('preload', 'metadata');
    video.src = chosenSrc;

    video.addEventListener('playing', markReady);
    video.addEventListener('canplay', function () {
      if (!video.paused) {
        markReady();
      }
    });
    video.addEventListener('loadeddata', function () {
      if (!video.paused) {
        markReady();
      }
    });
    video.addEventListener('timeupdate', function () {
      if (video.currentTime > 0 && !video.paused) {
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
  }

  if (document.readyState === 'complete') {
    startVideo();
  } else {
    window.addEventListener('load', startVideo, { once: true });
  }
})();

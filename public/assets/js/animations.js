/**
 * Refined GSAP & ScrollTrigger motion choreography.
 * Progressive enhancement: elements are visible by default in CSS so content
 * remains readable if JS or GSAP fails to load or if reduced motion is enabled.
 */
(function () {
  'use strict';

  if (typeof window.gsap === 'undefined') {
    return;
  }

  const gsap = window.gsap;
  const ScrollTrigger = window.ScrollTrigger;
  if (ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
  }

  const mm = gsap.matchMedia();

  mm.add('(prefers-reduced-motion: no-preference)', function () {
    // Choreographed Hero Entrance (immediate usability, smooth vertical settle)
    const heroItems = document.querySelectorAll('[data-animate="hero-item"]');
    if (heroItems.length > 0) {
      gsap.from(heroItems, {
        y: 16,
        opacity: 0,
        duration: 0.65,
        stagger: 0.08,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
      });
    }

    const credibilityItems = document.querySelectorAll('[data-animate="credibility-item"]');
    if (credibilityItems.length > 0) {
      gsap.from(credibilityItems, {
        y: 12,
        opacity: 0,
        duration: 0.5,
        stagger: 0.06,
        delay: 0.22,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
      });
    }

    if (!ScrollTrigger) {
      return;
    }

    // Header reading-progress hairline
    const progressBar = document.getElementById('header-progress-bar');
    if (progressBar) {
      gsap.to(progressBar, {
        scaleX: 1,
        ease: 'none',
        scrollTrigger: {
          start: 0,
          end: 'max',
          scrub: 0.15,
        },
      });
    }

    // Desktop-only subtle parallax for featured editorial photography & curtain media reveals
    mm.add('(min-width: 860px)', function () {
      const parallaxImgs = document.querySelectorAll('[data-animate="parallax-img"]');
      parallaxImgs.forEach(function (img) {
        const parentBox = img.closest('figure, .family-showcase__media, .epc-media') || img;
        gsap.fromTo(
          img,
          { scale: 1.05, yPercent: -2 },
          {
            scale: 1.05,
            yPercent: 2,
            ease: 'none',
            scrollTrigger: {
              trigger: parentBox,
              start: 'top bottom',
              end: 'bottom top',
              scrub: true,
            },
          }
        );
      });

      // Subtle architectural zoom on desktop/tablet frames (no clipping delay)
      const mediaContainers = document.querySelectorAll('[data-animate="media-reveal"]');
      mediaContainers.forEach(function (box) {
        const img = box.querySelector('img');
        if (img) {
          gsap.from(img, {
            scale: 1.03,
            duration: 0.55,
            ease: 'power2.out',
            clearProps: 'transform',
            scrollTrigger: {
              trigger: box,
              start: 'top 97%',
              end: 'max',
              once: true,
            },
          });
        }
      });
    });

    // Editorial section reveals
    const revealEls = document.querySelectorAll('[data-animate="reveal"]');
    revealEls.forEach(function (el) {
      gsap.from(el, {
        y: 10,
        opacity: 0,
        duration: 0.42,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: el,
          start: 'top 97%',
          end: 'max',
          once: true,
        },
      });
    });

    // Staggered groups (value grid, EPC pillars, process steps, benefit rows, inclusions)
    const staggerGroups = document.querySelectorAll('[data-animate="stagger-group"]');
    staggerGroups.forEach(function (group) {
      const items = group.querySelectorAll('[data-animate="stagger-item"]');
      if (items.length === 0) return;
      gsap.from(items, {
        y: 10,
        opacity: 0,
        duration: 0.4,
        stagger: 0.05,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: group,
          start: 'top 97%',
          end: 'max',
          once: true,
        },
      });
    });

    // Process track progress hairline on desktop
    const processLine = document.querySelector('[data-animate="process-line"]');
    if (processLine) {
      gsap.from(processLine, {
        scaleX: 0,
        duration: 0.9,
        ease: 'power2.out',
        clearProps: 'transform',
        scrollTrigger: {
          trigger: processLine,
          start: 'top 90%',
          end: 'max',
          once: true,
        },
      });
    }

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () {
        ScrollTrigger.refresh();
      });
    }

    window.addEventListener('load', function () {
      ScrollTrigger.refresh();
    });
  });
})();

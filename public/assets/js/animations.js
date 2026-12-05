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

    // Desktop-only hero image scale settle, subtle parallax & curtain media reveals
    mm.add('(min-width: 860px)', function () {
      const heroMedia = document.querySelector('[data-animate="hero-media"] img');
      const heroSection = document.querySelector('.hero');
      if (heroMedia && heroSection) {
        gsap.from(heroMedia, {
          scale: 1.04,
          duration: 1.05,
          ease: 'power2.out',
          clearProps: 'transform',
        });

        mm.add('(min-width: 1024px)', function () {
          gsap.to(heroMedia, {
            yPercent: 5,
            ease: 'none',
            scrollTrigger: {
              trigger: heroSection,
              start: 'top top',
              end: 'bottom top',
              scrub: true,
            },
          });
        });
      }

      // Silky architectural curtain & gentle scale reveal on desktop/tablet frames
      const mediaContainers = document.querySelectorAll('[data-animate="media-reveal"]');
      mediaContainers.forEach(function (box) {
        gsap.fromTo(
          box,
          { clipPath: 'inset(6% 0% 0% 0% round 12px)' },
          {
            clipPath: 'inset(0% 0% 0% 0% round 12px)',
            duration: 0.8,
            ease: 'power3.out',
            clearProps: 'clipPath',
            scrollTrigger: {
              trigger: box,
              start: 'top 92%',
              end: 'max',
              once: true,
            },
          }
        );

        const img = box.querySelector('img');
        if (img) {
          gsap.from(img, {
            scale: 1.05,
            duration: 0.85,
            ease: 'power2.out',
            clearProps: 'transform',
            scrollTrigger: {
              trigger: box,
              start: 'top 92%',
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
        y: 14,
        opacity: 0,
        duration: 0.58,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: el,
          start: 'top 94%',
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
        y: 14,
        opacity: 0,
        duration: 0.52,
        stagger: 0.07,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: group,
          start: 'top 92%',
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

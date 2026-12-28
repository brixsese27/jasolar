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

    const heroItems = document.querySelectorAll('[data-animate="hero-item"]');
    if (heroItems.length > 0) {
      gsap.from(heroItems, {
        y: 12,
        duration: 0.55,
        stagger: 0.06,
        ease: 'power3.out',
        clearProps: 'transform',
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

    const revealEls = document.querySelectorAll('[data-animate="reveal"]');
    const foldLimit = window.innerHeight * 0.96;
    revealEls.forEach(function (el) {
      if (el.getBoundingClientRect().top < foldLimit) {
        return;
      }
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

    const staggerGroups = document.querySelectorAll('[data-animate="stagger-group"]');
    staggerGroups.forEach(function (group) {
      if (group.getBoundingClientRect().top < foldLimit) {
        return;
      }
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

    const careersCards = document.querySelectorAll('[data-animate="careers-card"]');
    if (careersCards.length > 0) {
      gsap.from(careersCards, {
        y: 16,
        duration: 0.48,
        stagger: 0.06,
        ease: 'power3.out',
        clearProps: 'transform',
        scrollTrigger: {
          trigger: careersCards[0],
          start: 'top 95%',
          end: 'max',
          once: true,
        },
      });
    }

    const careersStudio = document.querySelector('[data-careers-studio]');
    if (careersStudio) {
      gsap.from(careersStudio.children, {
        y: 16,
        duration: 0.5,
        stagger: 0.08,
        ease: 'power3.out',
        clearProps: 'transform',
        scrollTrigger: {
          trigger: careersStudio,
          start: 'top 94%',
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

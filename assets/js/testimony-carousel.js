const testimonySection = document.querySelector('.testimony-section');

if (testimonySection) {
  const viewport = testimonySection.querySelector('.tesitimony-viewport');
  const track = testimonySection.querySelector('.tesitimony-item-wrapper');
  const prevBtn = testimonySection.querySelector('.btn-left');
  const nextBtn = testimonySection.querySelector('.btn-right');

  if (viewport && track && prevBtn && nextBtn) {
    const originalSlides = Array.from(track.querySelectorAll('.tesitimony-item'));

    if (originalSlides.length > 1) {
      const transitionValue = window.getComputedStyle(track).transition;

      const firstClone = originalSlides[0].cloneNode(true);
      const lastClone = originalSlides[originalSlides.length - 1].cloneNode(true);

      track.insertBefore(lastClone, originalSlides[0]);
      track.appendChild(firstClone);

      let activeIndex = 1;
      let isTransitioning = false;

      const getGapPx = () => {
        const computed = window.getComputedStyle(track);
        return parseFloat(computed.columnGap || computed.gap || '0') || 0;
      };

      const getSlideStep = () => {
        const slideWidth = viewport.clientWidth;
        const gap = getGapPx();
        return slideWidth + gap;
      };

      const render = (animate = true) => {
        track.style.transition = animate ? transitionValue : 'none';
        const offset = activeIndex * getSlideStep();
        track.style.transform = `translateX(-${offset}px)`;

        if (!animate) {
          track.offsetHeight;
          track.style.transition = transitionValue;
        }
      };

      const slideBy = (delta) => {
        if (isTransitioning) {
          return;
        }

        isTransitioning = true;
        activeIndex += delta;
        render(true);
      };

      prevBtn.addEventListener('click', () => {
        slideBy(-1);
      });

      nextBtn.addEventListener('click', () => {
        slideBy(1);
      });

      track.addEventListener('transitionend', (event) => {
        if (event.propertyName !== 'transform') {
          return;
        }

        if (activeIndex === 0) {
          activeIndex = originalSlides.length;
          render(false);
        } else if (activeIndex === originalSlides.length + 1) {
          activeIndex = 1;
          render(false);
        }

        isTransitioning = false;
      });

      window.addEventListener('resize', () => render(false));
      render(false);
    }
  }
}

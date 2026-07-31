const track = document.getElementById('logoSliderTrack');
const shell = document.querySelector('.logo-slider-shell');

if (track && shell) {
  const tl = gsap.to(track, {
    xPercent: -50,
    duration: 50,
    repeat: -1,
    ease: 'none'
  });

  shell.addEventListener('mouseenter', () => tl.pause());
  shell.addEventListener('mouseleave', () => tl.play());
}

document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.getElementById('hamburger');

  if (!hamburger) return;

  const navMenu = document.getElementById('nav-menu');
  const mobileLinks = document.querySelectorAll('.mobile-link');
  const bars = hamburger.querySelectorAll('.bar');

  hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('hidden');

    bars[0].classList.toggle('rotate-45');
    bars[0].classList.toggle('translate-y-2');

    bars[1].classList.toggle('opacity-0');

    bars[2].classList.toggle('-rotate-45');
    bars[2].classList.toggle('-translate-y-2');
  });

  mobileLinks.forEach((link) => {
    link.addEventListener('click', () => {
      navMenu.classList.add('hidden');

      bars[0].classList.remove('rotate-45', 'translate-y-2');
      bars[1].classList.remove('opacity-0');
      bars[2].classList.remove('-rotate-45', '-translate-y-2');
    });
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.getElementById('hamburger');

  if (!hamburger) return;

  const navMenu = document.getElementById('nav-menu');
  const mobileLinks = document.querySelectorAll('.mobile-link');
  const bars = hamburger.querySelectorAll('.bar');

  hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('hidden');
    const isOpen = !navMenu.classList.contains('hidden');
    hamburger.setAttribute('aria-expanded', String(isOpen));

    bars[0].classList.toggle('rotate-45');
    bars[0].classList.toggle('translate-y-2');

    bars[1].classList.toggle('opacity-0');

    bars[2].classList.toggle('-rotate-45');
    bars[2].classList.toggle('-translate-y-2');
  });

  mobileLinks.forEach((link) => {
    link.addEventListener('click', () => {
      navMenu.classList.add('hidden');
      hamburger.setAttribute('aria-expanded', 'false');

      bars[0].classList.remove('rotate-45', 'translate-y-2');
      bars[1].classList.remove('opacity-0');
      bars[2].classList.remove('-rotate-45', '-translate-y-2');
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || navMenu.classList.contains('hidden')) return;

    navMenu.classList.add('hidden');
    hamburger.setAttribute('aria-expanded', 'false');
    hamburger.focus();
  });

  const noPermissionBack = document.getElementById('no-permission-back');

  if (noPermissionBack) {
    noPermissionBack.addEventListener('click', () => {
      if (window.history.length > 1) {
        window.history.back();
        return;
      }

      window.location.assign(noPermissionBack.dataset.fallbackUrl);
    });
  }
});

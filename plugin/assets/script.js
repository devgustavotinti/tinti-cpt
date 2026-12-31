(() => {
  // Mobile menu.
  const button = document.querySelector('.menu');
  const menu = document.getElementById('menu');
  const setMenu = (open) => {
    menu.classList.toggle('open', open);
    button.setAttribute('aria-expanded', String(open));
    button.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
  };
  button.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
  menu.addEventListener('click', (event) => { if (event.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.classList.contains('open')) { setMenu(false); button.focus(); }
  });

  // The floating button stays out of the way while the hero buttons are on screen.
  if ('IntersectionObserver' in window && document.querySelector('.hero')) {
    new IntersectionObserver(([entry]) => {
      document.querySelector('.float').classList.toggle('away', entry.intersectionRatio > 0.2);
    }, { threshold: [0, 0.2, 0.4] }).observe(document.querySelector('.hero'));
  }

  // Entrance motion. Content stays visible if this script never runs.
  if ('IntersectionObserver' in window) {
    document.documentElement.classList.add('js');
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('in');
        observer.unobserve(entry.target);
      });
    });
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
  }

  // Reviews.
  const quotes = document.querySelector('.quotes');
  document.querySelectorAll('.arrows button').forEach((arrow) => {
    arrow.addEventListener('click', () => {
      const step = quotes.firstElementChild.getBoundingClientRect().width + 24;
      quotes.scrollBy({ left: step * Number(arrow.dataset.dir), behavior: 'smooth' });
    });
  });

  // Gallery lightbox.
  const dialog = document.getElementById('lightbox');
  const image = dialog.querySelector('img');
  const caption = dialog.querySelector('figcaption');
  document.querySelectorAll('.shot').forEach((shot) => {
    shot.addEventListener('click', () => {
      image.src = shot.dataset.full;
      image.alt = shot.dataset.caption;
      caption.textContent = shot.dataset.caption;
      dialog.showModal();
    });
  });
  dialog.querySelector('button').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });

  // Same event shape the live site can forward to Google Tag Manager. No tags are loaded here.
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="https://wa.me/"]');
    if (!link) return;
    (window.dataLayer = window.dataLayer || []).push({ event: 'whatsapp_click', position: link.dataset.position || 'outro' });
  });
})();

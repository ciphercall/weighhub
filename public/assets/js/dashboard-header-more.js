(() => {
  const dropdown = document.querySelector('[data-dashboard-more]');
  if (!dropdown) return;

  const toggle = dropdown.querySelector('[data-dashboard-more-toggle]');
  const menu = dropdown.querySelector('[data-dashboard-more-menu]');
  document.body.append(menu);
  toggle.setAttribute('aria-controls', menu.id);

  function setOpen(open) {
    menu.hidden = !open;
    menu.classList.toggle('is-open', open);
    dropdown.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      const button = toggle.getBoundingClientRect();
      const menuWidth = menu.getBoundingClientRect().width;
      const menuHeight = menu.getBoundingClientRect().height;
      menu.style.left = `${Math.max(8, Math.min(button.left, window.innerWidth - menuWidth - 8))}px`;
      menu.style.top = `${Math.max(8, Math.min(button.bottom + 8, window.innerHeight - menuHeight - 8))}px`;
    }
  }

  toggle.addEventListener('click', () => setOpen(menu.hidden));
  document.addEventListener('pointerdown', event => {
    if (!dropdown.contains(event.target) && !menu.contains(event.target)) setOpen(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !menu.hidden) {
      setOpen(false);
      toggle.focus();
    }
  });
  menu.addEventListener('click', event => {
    if (event.target instanceof Element && event.target.closest('a')) setOpen(false);
  });
  window.addEventListener('resize', () => setOpen(false));
  window.addEventListener('scroll', () => setOpen(false), true);
})();

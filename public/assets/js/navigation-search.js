(() => {
  const dialog = document.querySelector('[data-navigation-search]');
  const trigger = document.querySelector('[data-navigation-search-trigger]');
  const input = dialog.querySelector('input');
  const empty = dialog.querySelector('.navigation-search-empty');
  const entries = Array.from(dialog.querySelectorAll('[role="option"]'));
  let matches = [];
  let selected = 0;

  function select(index) {
    selected = index;
    const result = matches[selected];
    for (const entry of entries) entry.setAttribute('aria-selected', String(entry === result));
    if (result) {
      input.setAttribute('aria-activedescendant', result.id);
      result.scrollIntoView({ block: 'nearest' });
    } else {
      input.removeAttribute('aria-activedescendant');
    }
  }

  function filter() {
    const terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
    matches = entries.filter(entry => {
      const label = entry.textContent.toLowerCase().replace(/\s+/g, ' ');
      entry.hidden = !terms.every(term => label.includes(term));
      return !entry.hidden;
    });
    empty.hidden = matches.length !== 0;
    select(0);
  }

  function openSearch() {
    if (dialog.open) return;
    if (trigger.closest('[inert]')) {
      document.querySelector('[data-dashboard-nav-close]')?.click();
    }
    input.value = '';
    dialog.showModal();
    filter();
    input.focus();
  }

  trigger.addEventListener('click', openSearch);
  input.addEventListener('input', filter);
  dialog.addEventListener('pointermove', event => {
    const index = matches.indexOf(event.target.closest('[role="option"]'));
    if (index >= 0 && index !== selected) select(index);
  });
  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => trigger.focus({ preventScroll: true }));

  dialog.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      event.stopPropagation();
      return;
    }
    if (event.target !== input || !matches.length) return;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      const step = event.key === 'ArrowDown' ? 1 : -1;
      select((selected + step + matches.length) % matches.length);
    } else if (event.key === 'Enter') {
      event.preventDefault();
      matches[selected].click();
    }
  });

  document.addEventListener('keydown', event => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      openSearch();
    }
  });
})();

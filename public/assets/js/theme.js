(() => {
  const root = document.documentElement;
  const storageKey = 'weighhub.theme';
  const themes = ['light-theme', 'dark-theme', 'semi-dark', 'minimal-theme'];
  let theme = 'light-theme';

  try {
    const saved = localStorage.getItem(storageKey);
    if (themes.includes(saved)) theme = saved;
  } catch {
    // The current page can still switch themes when storage is unavailable.
  }

  function applyTheme() {
    root.classList.remove(...themes);
    root.classList.add(theme);
    const dark = theme === 'dark-theme';
    root.dataset.bsTheme = dark ? 'dark' : 'light';

    for (const button of document.querySelectorAll('[data-theme-toggle]')) {
      button.setAttribute('aria-pressed', String(dark));
      button.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    }
  }

  function selectTheme(next) {
    theme = next;
    applyTheme();
    try {
      localStorage.setItem(storageKey, theme);
    } catch {
      // Keep the selected theme for the current page.
    }
  }

  applyTheme();
  document.addEventListener('DOMContentLoaded', applyTheme, { once: true });
  document.addEventListener('click', event => {
    if (event.target.closest('[data-theme-toggle]')) {
      selectTheme(theme === 'dark-theme' ? 'light-theme' : 'dark-theme');
    }
  });
  window.addEventListener('storage', event => {
    if (event.key === storageKey && themes.includes(event.newValue)) {
      theme = event.newValue;
      applyTheme();
    }
  });
})();

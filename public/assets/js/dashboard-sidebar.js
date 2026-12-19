const dashboardShell = document.querySelector('.dashboard-shell');
const dashboardSidebar = document.getElementById('dashboard-sidebar');
const navigationToggles = dashboardShell.querySelectorAll('[data-dashboard-nav-toggle]');
const navigationBackdrop = dashboardShell.querySelector('[data-dashboard-nav-close]');
const desktopNavigation = window.matchMedia('(min-width: 1200px)');
const closeToggle = dashboardSidebar.querySelector('[data-dashboard-nav-toggle]');
const mobileTrigger = dashboardShell.querySelector('.top-header [data-dashboard-nav-toggle]');
const inertElements = new Set();
const pinPreferenceKey = 'weighhub.sidebar.pinned';
let navigationTrigger;
let pinned = false;

try {
  pinned = localStorage.getItem(pinPreferenceKey) === 'true';
} catch {
  // Pinning still works for the current page if storage is unavailable.
}

function setNavigationOpen(open) {
  const mobileOpen = open && !desktopNavigation.matches;
  const showPin = desktopNavigation.matches && open;
  dashboardShell.classList.toggle('dashboard-nav-open', open);
  dashboardShell.classList.toggle('dashboard-nav-pinned', showPin && pinned);

  for (const toggle of navigationToggles) {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', desktopNavigation.matches
      ? (open ? 'Collapse navigation' : 'Expand navigation')
      : (open ? 'Close navigation' : 'Open navigation'));
  }
  const icon = closeToggle.querySelector('i');
  icon.classList.toggle('bi-layout-sidebar-inset', !open);
  icon.classList.toggle('bi-pin-angle', showPin && !pinned);
  icon.classList.toggle('bi-pin-angle-fill', showPin && pinned);
  icon.classList.toggle('bi-x-lg', mobileOpen);

  if (showPin) {
    const label = pinned ? 'Unpin sidebar' : 'Pin sidebar';
    closeToggle.setAttribute('aria-label', label);
    closeToggle.setAttribute('aria-pressed', String(pinned));
    closeToggle.title = label;
  } else {
    closeToggle.removeAttribute('aria-pressed');
    closeToggle.removeAttribute('title');
  }

  if (mobileOpen) {
    dashboardSidebar.setAttribute('role', 'dialog');
    dashboardSidebar.setAttribute('aria-modal', 'true');
    dashboardSidebar.setAttribute('aria-label', 'WeighHub navigation');
    for (const element of dashboardShell.children) {
      if (element === dashboardSidebar || element === navigationBackdrop || element.inert) continue;
      element.inert = true;
      inertElements.add(element);
    }
  } else {
    dashboardSidebar.removeAttribute('role');
    dashboardSidebar.removeAttribute('aria-modal');
    dashboardSidebar.removeAttribute('aria-label');
    for (const element of inertElements) element.inert = false;
    inertElements.clear();
  }
}

function closeNavigation() {
  setNavigationOpen(false);
  if (!desktopNavigation.matches) navigationTrigger?.focus();
}

for (const toggle of navigationToggles) {
  toggle.addEventListener('click', () => {
    if (dashboardShell.classList.contains('dashboard-nav-open')) {
      if (desktopNavigation.matches) {
        pinned = !pinned;
        try {
          localStorage.setItem(pinPreferenceKey, String(pinned));
        } catch {
          // The current page retains the preference in memory.
        }
        setNavigationOpen(pinned || dashboardSidebar.matches(':hover'));
        return;
      }
      closeNavigation();
      return;
    }

    navigationTrigger = toggle;
    setNavigationOpen(true);
    if (!desktopNavigation.matches) closeToggle.focus();
  });
}

navigationBackdrop.addEventListener('click', closeNavigation);

dashboardSidebar.addEventListener('pointerenter', event => {
  if (desktopNavigation.matches && event.pointerType === 'mouse') {
    setNavigationOpen(true);
  }
});

dashboardSidebar.addEventListener('pointerleave', event => {
  if (desktopNavigation.matches && !pinned && event.pointerType === 'mouse') {
    closeNavigation();
  }
});

document.addEventListener('keydown', event => {
  if (!dashboardShell.classList.contains('dashboard-nav-open')) return;
  if (event.key === 'Escape' && (!desktopNavigation.matches || (!pinned && dashboardSidebar.contains(event.target)))) {
    event.preventDefault();
    closeNavigation();
    return;
  }
  if (event.key !== 'Tab' || desktopNavigation.matches) return;

  const lastLink = dashboardSidebar.querySelector('.dashboard-nav a:last-child');
  if (event.shiftKey && document.activeElement === closeToggle) {
    event.preventDefault();
    lastLink.focus();
  } else if (!event.shiftKey && document.activeElement === lastLink) {
    event.preventDefault();
    closeToggle.focus();
  }
});
desktopNavigation.addEventListener('change', () => {
  const focusWasInNavigation = dashboardSidebar.contains(document.activeElement) || document.activeElement === mobileTrigger;
  setNavigationOpen(desktopNavigation.matches && pinned);
  if (focusWasInNavigation) (desktopNavigation.matches ? closeToggle : mobileTrigger).focus();
});
setNavigationOpen(desktopNavigation.matches && pinned);

(() => {
  const backToTop = document.querySelector('.back-to-top');
  if (!backToTop) return;

  function updateBackToTop() {
    backToTop.style.display = window.scrollY > 300 ? 'grid' : 'none';
  }

  window.addEventListener('scroll', updateBackToTop, { passive: true });
  backToTop.addEventListener('click', () => {
    window.scrollTo({
      top: 0,
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });
  });
  updateBackToTop();
})();

(() => {
  const clocks = document.querySelectorAll('[data-dashboard-live-clock]');
  const flipClocks = document.querySelectorAll('[data-dashboard-flip-clock]');
  if (!clocks.length && !flipClocks.length) return;

  const format = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Dhaka',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: true,
  });

  const update = () => {
    const now = new Date();
    const parts = Object.fromEntries(format.formatToParts(now).map(part => [part.type, part.value]));
    const value = format.format(now);
    clocks.forEach(clock => {
      clock.textContent = value;
      clock.dateTime = now.toISOString();
    });
    flipClocks.forEach(clock => {
      [['hour', parts.hour], ['minute', parts.minute], ['second', parts.second]].forEach(([unitName, nextValue]) => {
        const unit = clock.querySelector(`[data-clock-unit="${unitName}"]`);
        const top = unit?.querySelector('[data-clock-top]');
        const bottom = unit?.querySelector('[data-clock-bottom]');
        const back = unit?.querySelector('[data-clock-back]');
        const backBottom = unit?.querySelector('[data-clock-back-bottom]');
        if (!top || !bottom || !back || !backBottom) return;

        const previousValue = unit.dataset.value;
        if (previousValue === nextValue) return;
        if (previousValue) {
          back.dataset.value = previousValue;
          bottom.dataset.value = previousValue;
        }
        unit.dataset.value = nextValue;
        top.textContent = nextValue;
        backBottom.dataset.value = nextValue;
        unit.classList.remove('is-flipping');
        void unit.offsetWidth;
        unit.classList.add('is-flipping');
      });
      const period = clock.querySelector('[data-clock-period]');
      if (period) period.textContent = parts.dayPeriod || 'AM';
      clock.dateTime = now.toISOString();
      clock.setAttribute('aria-label', `Bangladesh time ${value}`);
    });
  };

  update();
  window.setInterval(update, 1000);
})();

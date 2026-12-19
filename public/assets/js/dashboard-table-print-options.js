(() => {
  const trigger = document.querySelector('[data-preview-table="weight-table"]');
  const modal = document.querySelector('[data-large-print-options]');
  if (!trigger || !modal) return;

  const form = modal.querySelector('[data-large-print-form]');
  const countLabel = modal.querySelector('[data-large-print-count]');
  const scope = modal.querySelector('[data-large-print-scope]');
  const rangeFields = modal.querySelector('[data-large-print-range]');
  const fromInput = modal.querySelector('[data-large-print-from]');
  const toInput = modal.querySelector('[data-large-print-to]');
  const size = modal.querySelector('[data-large-print-size]');
  const error = modal.querySelector('[data-large-print-error]');
  const searchInput = document.getElementById('transaction-search');
  let previousFocus;

  function totalRecords() {
    const value = document.querySelector('[data-transactions-total]')?.textContent || '0';
    return Number(value.replace(/[^\d]/g, '')) || 0;
  }

  function showOptions() {
    const total = totalRecords();
    countLabel.textContent = total.toLocaleString();
    fromInput.max = String(total);
    toInput.max = String(total);
    fromInput.value = '1';
    toInput.value = String(Math.min(total, 500));
    scope.value = 'current';
    rangeFields.hidden = true;
    error.textContent = '';
    previousFocus = document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    scope.focus();
  }

  function closeOptions() {
    modal.hidden = true;
    document.body.style.overflow = '';
    previousFocus?.focus?.();
  }

  trigger.addEventListener('click', event => {
    if (totalRecords() <= 500 || trigger.getAttribute('aria-expanded') === 'true') return;
    event.preventDefault();
    event.stopImmediatePropagation();
    showOptions();
  }, true);

  scope.addEventListener('change', () => {
    rangeFields.hidden = scope.value !== 'range';
    error.textContent = '';
    if (scope.value === 'range') fromInput.focus();
  });

  modal.addEventListener('click', event => {
    if (event.target.closest('[data-large-print-close]')) closeOptions();
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modal.hidden) closeOptions();
  });

  form.addEventListener('submit', event => {
    event.preventDefault();
    const total = totalRecords();
    const currentStart = Number(document.querySelector('[data-transactions-range]')?.dataset.firstRow) || 1;
    const visibleRows = document.querySelectorAll('#weight-table tbody tr[data-transaction-id]').length;
    let from;
    let to;
    let limit = Number(size.value);

    if (scope.value === 'current') {
      from = currentStart;
      to = from + visibleRows - 1;
      limit = Math.max(1, visibleRows);
    } else if (scope.value === 'range') {
      from = Number(fromInput.value);
      to = Number(toInput.value);
    } else {
      from = 1;
      to = total;
    }

    if (!Number.isInteger(from) || !Number.isInteger(to) || from < 1 || to < from || to > total) {
      error.textContent = `Choose a range between 1 and ${total.toLocaleString()}.`;
      return;
    }

    const search = searchInput?.value.trim() || '';
    const title = (trigger.dataset.reportTitle || 'Weight Transactions').replace(/\s+—\s+Current Page$/, '');
    closeOptions();
    trigger.focus();
    window.dispatchEvent(new CustomEvent('weighhub:print-large-batch', {
      detail: {
        title,
        filename: 'weight-transactions.pdf',
        search,
        from,
        to,
        limit,
      },
    }));
  });
})();

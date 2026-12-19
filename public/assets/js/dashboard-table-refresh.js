const button = document.querySelector('[data-refresh-transactions]');
const table = document.getElementById('weight-table');
const body = table.tBodies[0];
const preview = document.querySelector('[data-preview-table="weight-table"]');
const feedback = document.querySelector('.transactions-refresh-feedback');
const loader = feedback.querySelector('.transactions-refresh-loader');
const message = feedback.querySelector('[data-transactions-refresh-status]');
const range = document.querySelector('[data-transactions-range]');
const pagination = document.querySelector('[data-transactions-pagination]');
const numberFormat = new Intl.NumberFormat('en-US');

async function loadNewTransactions() {
  if (button.disabled) return;
  button.disabled = true;
  button.setAttribute('aria-busy', 'true');
  loader.hidden = false;
  message.textContent = 'Checking for new transactions…';
  table.setAttribute('aria-busy', 'true');

  try {
    const url = new URL(button.dataset.refreshUrl);
    url.searchParams.set('after_id', button.dataset.latestId);
    const seen = new Set(Array.from(body.querySelectorAll('[data-transaction-id]'), row => row.dataset.transactionId));
    const incoming = document.createDocumentFragment();
    const scratch = document.createElement('tbody');
    let page;
    let added = 0;

    do {
      const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) {
        throw new Error('Could not load new transactions');
      }

      page = await response.json();
      scratch.innerHTML = page.rows;
      for (const row of Array.from(scratch.querySelectorAll('[data-transaction-id]'))) {
        if (seen.has(row.dataset.transactionId)) continue;
        seen.add(row.dataset.transactionId);
        incoming.prepend(row);
        added++;
      }
      url.searchParams.set('after_id', page.cursor);
      url.searchParams.set('through_id', page.through);
    } while (page.has_more);

    if (added) {
      body.querySelector('[data-transactions-empty]')?.remove();
      body.prepend(incoming);
      const first = Number(range.dataset.firstRow);
      Array.from(body.rows).forEach((row, index) => { row.cells[0].textContent = first + index; });
      range.textContent = `${first}–${first + body.rows.length - 1}`;
      preview.disabled = false;
    }

    button.dataset.latestId = page.cursor;
    for (const total of document.querySelectorAll('[data-transactions-total]')) {
      total.textContent = numberFormat.format(page.total);
    }
    pagination.innerHTML = page.pagination;
    message.textContent = added ? `${added} new ${added === 1 ? 'transaction' : 'transactions'} added.` : '';
  } catch {
    message.textContent = 'Could not load new transactions. Try again.';
  } finally {
    button.disabled = false;
    button.removeAttribute('aria-busy');
    loader.hidden = true;
    table.removeAttribute('aria-busy');
  }
}

button.addEventListener('click', loadNewTransactions);

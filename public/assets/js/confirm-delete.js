(() => {
  const dialog = document.querySelector('[data-delete-dialog]');
  if (!dialog) return;

  const cancelButton = dialog.querySelector('[data-delete-cancel]');
  const confirmButton = dialog.querySelector('[data-delete-submit]');
  let pendingForm = null;
  let trigger = null;

  const closeDialog = () => {
    dialog.hidden = true;
    document.body.classList.remove('delete-dialog-open');
    pendingForm = null;
    if (trigger?.isConnected) trigger.focus();
    trigger = null;
  };

  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm-delete]');
    if (!form || form.dataset.confirmed === 'true') return;

    event.preventDefault();
    pendingForm = form;
    trigger = form.querySelector('[type="submit"]');
    dialog.hidden = false;
    document.body.classList.add('delete-dialog-open');
    confirmButton.focus();
  });

  cancelButton.addEventListener('click', closeDialog);
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) closeDialog();
  });

  confirmButton.addEventListener('click', () => {
    if (!pendingForm) return;
    const form = pendingForm;
    form.dataset.confirmed = 'true';
    dialog.hidden = true;
    document.body.classList.remove('delete-dialog-open');
    pendingForm = null;
    trigger = null;
    form.requestSubmit();
  });

  document.addEventListener('keydown', (event) => {
    if (!dialog.hidden && event.key === 'Escape') closeDialog();
  });
})();

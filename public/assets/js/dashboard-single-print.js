(() => {
  const tables = document.querySelectorAll('#weight-table, #weights-table');
  if (!tables.length) return;

  let printFrame;

  function open(url) {
    if (!url) return;

    printFrame?.remove();
    printFrame = document.createElement('iframe');
    printFrame.className = 'single-print-frame';
    printFrame.title = 'Transaction print document';
    printFrame.setAttribute('aria-hidden', 'true');
    printFrame.addEventListener('load', () => {
      window.setTimeout(() => {
        if (!printFrame?.contentWindow) return;
        printFrame.contentWindow.addEventListener('afterprint', () => {
          printFrame?.remove();
          printFrame = null;
        }, { once: true });
        printFrame.contentWindow.focus();
        printFrame.contentWindow.print();
      }, 200);
    }, { once: true });
    printFrame.src = url;
    document.body.append(printFrame);
  }

  for (const table of tables) {
    table.addEventListener('click', event => {
      const posLink = event.target.closest('a[data-single-pos-print]');
      if (posLink) {
        event.preventDefault();
        open(posLink.href);
        return;
      }
      const printLink = event.target.closest('a[data-single-print]');
      if (printLink) {
        event.preventDefault();
        open(printLink.href);
      }
    });
  }

})();

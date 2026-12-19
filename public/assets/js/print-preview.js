import { createPrintAnnotations } from './print-annotations.js';

const viewer = document.querySelector('[data-print-preview]');
const annotations = createPrintAnnotations(viewer);
const tableRegion = document.getElementById(viewer.dataset.tableRegion);
const tablePreviewButton = document.querySelector('[data-preview-table]');
const title = viewer.querySelector('h2');
const status = viewer.querySelector('[data-status]');
const paper = viewer.querySelector('[data-paper]');
const previewLoader = viewer.querySelector('[data-preview-loader]');
const previewLoaderLabel = viewer.querySelector('[data-preview-loader-label]');
const thumbnailPanel = viewer.querySelector('[data-thumbnail-panel]');
const thumbnails = viewer.querySelector('[data-thumbnails]');
const thumbnailCount = viewer.querySelector('[data-thumbnail-count]');
const pageInput = viewer.querySelector('[data-page-number]');
const pageCount = viewer.querySelector('[data-page-count]');
const zoomOutput = viewer.querySelector('[data-zoom]');
const orientation = viewer.querySelector('[data-orientation]');
const download = viewer.querySelector('[data-download]');
const columnPicker = viewer.querySelector('[data-column-picker]');
const columnList = viewer.querySelector('[data-column-list]');
const expandedDetails = viewer.querySelector('[data-expanded-details]');
const batchNavigation = viewer.querySelector('[data-batch-navigation]');
const batchPrevious = viewer.querySelector('[data-batch-previous]');
const batchNext = viewer.querySelector('[data-batch-next]');
const batchLabel = viewer.querySelector('[data-batch-label]');
const actions = Object.fromEntries(
  Array.from(viewer.querySelectorAll('[data-action]'), button => [button.dataset.action, button]),
);

let pdfLibrary;
let documentTask;
let request;
let preview;
let pdf;
let pdfUrl;
let observer;
let pageObserver;
let scrollFrame;
let navigationScroll;
let pageNumber = 1;
let zoom = 1;
let paintVersion = 0;
let printFrame;
let markedPdfUrl;
let exporting = false;
let columnSettings = [];
let reportTimer;
let previewTrigger;
let batchPlan;
let batchRequest;
let batchLoading = false;

function setPreviewLoading(message = '') {
  previewLoader.hidden = !message;
  status.classList.toggle('visually-hidden', Boolean(message));
  paper.setAttribute('aria-busy', String(Boolean(message)));
  if (message) previewLoaderLabel.textContent = message;
  status.textContent = message;
}

function refreshReport() {
  clearTimeout(reportTimer);
  clearDocument();
  setPreviewLoading('Updating PDF…');
  reportTimer = setTimeout(loadPreview, 200);
}

function checkbox(label, checked, onChange) {
  const wrapper = document.createElement('label');
  const input = document.createElement('input');
  input.type = 'checkbox';
  input.checked = checked;
  input.addEventListener('change', () => onChange(input.checked));
  wrapper.append(input, label);
  return wrapper;
}

function buildColumnPicker() {
  columnList.replaceChildren();
  expandedDetails.checked = false;
  expandedDetails.closest('label').hidden = !preview.report?.details?.some(detail => detail?.trim());
  columnPicker.open = false;
  columnPicker.hidden = !preview.report;
  if (!preview.report) return;

  columnSettings = preview.report.columns.map((label, index) => {
    const fields = preview.report.groups?.[index] ?? [];
    const settings = { enabled: true, fields: fields.map(() => true) };
    const option = document.createElement('div');
    option.className = 'print-preview-column-option';
    option.append(checkbox(label, true, checked => {
      settings.enabled = checked;
      if (checked && fields.length && !settings.fields.some(Boolean)) {
        settings.fields.fill(true);
        option.querySelectorAll('details input').forEach(input => { input.checked = true; });
      }
      refreshReport();
    }));

    if (fields.length) {
      const group = document.createElement('details');
      const summary = document.createElement('summary');
      summary.textContent = 'Choose fields';
      group.append(summary);
      function updateGroup() {
        settings.enabled = settings.fields.some(Boolean);
        option.querySelector('input').checked = settings.enabled;
        refreshReport();
      }

      for (const [label, checked] of [['Select all', true], ['Clear', false]]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', () => {
          settings.fields.fill(checked);
          group.querySelectorAll('input').forEach(input => { input.checked = checked; });
          updateGroup();
        });
        group.append(button);
      }

      fields.forEach((field, fieldIndex) => {
        group.append(checkbox(field, true, checked => {
          settings.fields[fieldIndex] = checked;
          updateGroup();
        }));
      });
      option.append(group);
    }
    columnList.append(option);
    return settings;
  });
}

function selectedReport() {
  const { title, notes, rows, columns, details } = preview.report;
  const selected = columns.map((_, index) => index).filter(index => columnSettings[index].enabled);
  return {
    title, notes, orientation: orientation.value,
    columns: selected.map(index => columns[index]),
    rows: rows.map(row => selected.map(index => {
      const value = row[index];
      return Array.isArray(value)
        ? value.filter((_, fieldIndex) => columnSettings[index].fields[fieldIndex]).filter(Boolean).join(' / ')
        : value;
    })),
    ...(expandedDetails.checked && details ? { details } : {}),
  };
}

function updateBatchNavigation() {
  if (!batchPlan) {
    batchNavigation.hidden = true;
    return;
  }

  const length = batchPlan.to - batchPlan.from + 1;
  const count = Math.ceil(length / batchPlan.limit);
  batchNavigation.hidden = count <= 1;
  if (batchNavigation.hidden) return;

  const start = batchPlan.start;
  const end = Math.min(batchPlan.to, start + batchPlan.limit - 1);
  const index = Math.floor((start - batchPlan.from) / batchPlan.limit) + 1;
  batchLabel.textContent = `Records ${start.toLocaleString()}–${end.toLocaleString()} of ${batchPlan.to.toLocaleString()} · Preview ${index} of ${count}`;
  batchPrevious.disabled = batchLoading || start <= batchPlan.from;
  batchNext.disabled = batchLoading || end >= batchPlan.to;
}

async function fetchBatch(plan, start) {
  batchRequest?.abort();
  const controller = new AbortController();
  batchRequest = controller;
  const url = new URL(viewer.dataset.batchUrl, window.location.href);
  url.searchParams.set('start', start);
  url.searchParams.set('limit', plan.limit);
  url.searchParams.set('end', plan.to);
  if (plan.search) url.searchParams.set('search', plan.search);
  for (const [key, value] of Object.entries(plan.filters || {})) {
    if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, value);
  }

  const response = await fetch(url, {
    signal: controller.signal,
    headers: { Accept: 'application/json' },
    cache: 'no-store',
  });
  if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) {
    throw new Error('Could not load this record batch.');
  }

  const payload = await response.json();
  if (typeof plan.transformData === 'function') {
    return plan.transformData(payload.data || [], payload);
  }
  const table = tableRegion.querySelector('table');
  const readCells = row => Array.from(row.cells)
    .filter(cell => !cell.hasAttribute('data-print-exclude'))
    .map(cell => cell.dataset.printFields
      ? JSON.parse(cell.dataset.printFields)
      : cell.textContent.trim().replace(/\s+/g, ' '));
  const scratch = document.createElement('tbody');
  scratch.innerHTML = payload.rows;
  const dataRows = Array.from(scratch.querySelectorAll('tr[data-transaction-id]'));
  const header = table.tHead.rows[0];

  return {
    title: plan.title,
    columns: readCells(header),
    rows: dataRows.map(readCells),
    groups: Object.fromEntries(Array.from(header.cells).flatMap((cell, index) =>
      cell.dataset.printGroup ? [[index, cell.dataset.printGroup.split('|')]] : [])),
    notes: plan.search ? [`Search: ${plan.search}`] : [],
  };
}

async function moveBatch(direction) {
  if (!batchPlan || batchLoading) return;
  const nextStart = batchPlan.start + direction * batchPlan.limit;
  if (nextStart < batchPlan.from || nextStart > batchPlan.to) return;

  batchLoading = true;
  updateBatchNavigation();
  setPreviewLoading('Loading transaction batch…');
  try {
    const report = await fetchBatch(batchPlan, nextStart);
    if (viewer.hidden || !preview?.batchPlan) return;
    batchPlan.start = nextStart;
    preview.report = report;
    orientation.hidden = false;
    updateBatchNavigation();
    refreshReport();
  } catch (error) {
    if (error.name !== 'AbortError') {
      setPreviewLoading();
      status.textContent = 'Could not load this batch. Please try again.';
    }
  } finally {
    batchLoading = false;
    updateBatchNavigation();
  }
}

function updateControls() {
  const count = pdf?.numPages ?? 0;
  pageInput.disabled = !count;
  pageInput.max = count || 1;
  pageInput.value = pageNumber;
  pageCount.textContent = `/ ${count}`;
  thumbnailCount.textContent = count;
  zoomOutput.textContent = `${Math.round(zoom * 100)}%`;
  actions.previous.disabled = !count || pageNumber <= 1;
  actions.next.disabled = !count || pageNumber >= count;
  actions['zoom-out'].disabled = !count || zoom <= .5;
  actions['zoom-in'].disabled = !count || zoom >= 2;
  actions.print.disabled = !pdfUrl || exporting;
}

function clearDocument() {
  paintVersion++;
  request?.abort();
  observer?.disconnect();
  pageObserver?.disconnect();
  cancelAnimationFrame(scrollFrame);
  scrollFrame = null;
  navigationScroll = undefined;
  documentTask?.destroy().catch(() => {});
  documentTask = null;
  pdf = null;
  annotations.setAvailable(false);
  annotations.clearLayers();
  printFrame?.remove();
  if (markedPdfUrl) URL.revokeObjectURL(markedPdfUrl);
  markedPdfUrl = null;
  if (pdfUrl) URL.revokeObjectURL(pdfUrl);
  pdfUrl = null;
  download.removeAttribute('href');
  paper.replaceChildren();
  thumbnails.replaceChildren();
  setPreviewLoading();
  updateControls();
}

async function renderPage(source, number, width, frameCheck, ratio = Math.min(window.devicePixelRatio || 1, 2)) {
  const page = await source.getPage(number);
  if (!frameCheck()) return;
  const base = page.getViewport({ scale: 1 });
  const viewport = page.getViewport({ scale: width * ratio / base.width });
  const canvas = document.createElement('canvas');
  canvas.width = Math.ceil(viewport.width);
  canvas.height = Math.ceil(viewport.height);
  canvas.style.width = `${width}px`;
  await page.render({ canvas, viewport }).promise;
  return canvas;
}

function setCurrentPage(number) {
  if (!pdf) return;
  pageNumber = Math.max(1, Math.min(pdf.numPages, number));
  annotations.selectPage(pageNumber);
  updateControls();
  thumbnails.querySelector('[aria-current="page"]')?.removeAttribute('aria-current');
  const currentThumbnail = thumbnails.children[pageNumber - 1];
  currentThumbnail?.setAttribute('aria-current', 'page');
  if (!thumbnailPanel.hidden && currentThumbnail) {
    const panel = thumbnails.getBoundingClientRect();
    const item = currentThumbnail.getBoundingClientRect();
    if (item.top < panel.top) thumbnails.scrollTop -= panel.top - item.top;
    if (item.bottom > panel.bottom) thumbnails.scrollTop += item.bottom - panel.bottom;
  }
}

function showPage(number) {
  setCurrentPage(number);
  const target = paper.children[pageNumber - 1];
  if (target) {
    paper.scrollTop = target.offsetTop - paper.firstElementChild.offsetTop;
    navigationScroll = paper.scrollTop;
  }
}

async function buildPages(source, initialPage) {
  const version = ++paintVersion;
  const current = () => version === paintVersion && source === pdf;
  pageObserver?.disconnect();
  annotations.setAvailable(false);
  annotations.clearLayers();
  const first = await source.getPage(1);
  if (!current()) return;
  const viewport = first.getViewport({ scale: 1 });
  const width = Math.max(220, Math.min(1250, paper.clientWidth - 40)) * zoom;
  const activeSlots = new Map();

  pageObserver = new IntersectionObserver(entries => {
    if (!current()) return;
    for (const { target, isIntersecting } of entries) {
      const number = Number(target.dataset.previewPage);
      if (!isIntersecting) {
        activeSlots.delete(target);
        annotations.unmount(number);
        target.replaceChildren();
        continue;
      }
      const token = {};
      activeSlots.set(target, token);
      const requested = () => current() && activeSlots.get(target) === token;
      renderPage(source, number, width, requested).then(canvas => {
        if (!canvas || !requested()) return;
        target.style.aspectRatio = `${canvas.width} / ${canvas.height}`;
        target.replaceChildren(annotations.mount(canvas, number, setCurrentPage));
        annotations.setAvailable(true);
        if (!previewLoader.hidden) setPreviewLoading();
      }).catch(() => {
        if (requested()) {
          if (!previewLoader.hidden && number === initialPage) setPreviewLoading();
          target.textContent = 'This PDF page could not be displayed.';
        }
      });
    }
  }, { root: paper, rootMargin: '300px 0px' });

  const slots = document.createDocumentFragment();
  for (let number = 1; number <= source.numPages; number++) {
    const slot = document.createElement('div');
    slot.className = 'print-preview-page-slot';
    slot.dataset.previewPage = number;
    slot.style.width = `${width}px`;
    slot.style.aspectRatio = `${viewport.width} / ${viewport.height}`;
    slots.append(slot);
  }
  paper.replaceChildren(slots);
  for (const slot of paper.children) pageObserver.observe(slot);
  showPage(initialPage);
}

paper.addEventListener('scroll', () => {
  if (scrollFrame) return;
  scrollFrame = requestAnimationFrame(() => {
    scrollFrame = null;
    const navigated = navigationScroll === paper.scrollTop;
    navigationScroll = undefined;
    if (navigated) return;
    const threshold = paper.getBoundingClientRect().top + Math.min(80, paper.clientHeight / 4);
    const visible = Array.from(paper.children).find(slot => slot.getBoundingClientRect().bottom > threshold);
    const atEnd = paper.scrollTop > 0 && paper.scrollTop + paper.clientHeight >= paper.scrollHeight - 1;
    const number = atEnd ? pdf?.numPages : Number(visible?.dataset.previewPage);
    if (number && number !== pageNumber) setCurrentPage(number);
  });
}, { passive: true });

function rebuildPages() {
  if (pdf) buildPages(pdf, pageNumber).catch(() => {
    status.textContent = 'The PDF pages could not be displayed.';
  });
}

function buildThumbnails(source) {
  observer = new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting || pdf !== source) continue;
      observer.unobserve(target);
      renderPage(source, Number(target.dataset.page), 112, () => pdf === source, 3)
        .then(canvas => { if (canvas && pdf === source) target.firstElementChild.replaceChildren(canvas); })
        .catch(() => {});
    }
  }, { root: thumbnails });

  for (let number = 1; number <= source.numPages; number++) {
    const button = document.createElement('button');
    button.type = 'button';
    button.dataset.page = number;
    const image = document.createElement('span');
    image.className = 'print-preview-thumbnail';
    image.setAttribute('aria-hidden', 'true');
    const label = document.createElement('span');
    label.className = 'print-preview-thumbnail-label';
    label.textContent = `Page ${number}`;
    button.append(image, label);
    button.addEventListener('click', () => showPage(number));
    thumbnails.append(button);
    observer.observe(button);
  }
}

async function loadPreview() {
  pageNumber = 1;
  clearDocument();
  const controller = new AbortController();
  request = controller;
  setPreviewLoading('Preparing PDF…');
  orientation.disabled = true;
  const current = () => !controller.signal.aborted;
  let validationMessage;

  try {
    const options = { signal: controller.signal, headers: { Accept: 'application/pdf' } };
    if (preview.report) {
      const report = selectedReport();
      if (!report.columns.length) {
        validationMessage = 'Select at least one column to preview the report.';
        throw new Error(validationMessage);
      }
      options.method = 'POST';
      options.headers['Content-Type'] = 'application/json';
      options.headers['X-CSRF-TOKEN'] = viewer.dataset.csrf;
      options.body = JSON.stringify(report);
    }
    annotations.setDocument(options.body || preview.url);

    const response = await fetch(preview.url || viewer.dataset.reportUrl, options);
    if (response.status === 422) {
      validationMessage = (await response.json()).message;
    } else if (response.status >= 500) {
      validationMessage = 'PDF rendering failed on the server. Close the preview and try a smaller batch.';
    }
    if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) {
      throw new Error('PDF request failed');
    }

    const blob = await response.blob();
    if (!current()) return;
    pdfUrl = URL.createObjectURL(blob);
    download.href = pdfUrl;
    download.download = preview.filename;
    updateControls();

    pdfLibrary ??= import('../vendor/pdfjs/pdf.min.mjs');
    const { getDocument, GlobalWorkerOptions } = await pdfLibrary;
    if (!current()) return;
    GlobalWorkerOptions.workerSrc = new URL('../vendor/pdfjs/pdf.worker.min.mjs', import.meta.url).href;
    documentTask = getDocument({ url: pdfUrl });
    const loaded = await documentTask.promise;
    if (!current()) return;
    pdf = loaded;
    buildThumbnails(loaded);
    await buildPages(loaded, 1);
  } catch {
    if (current()) {
      setPreviewLoading();
      status.textContent = validationMessage || (pdfUrl
        ? 'Preview could not load. You can still download or print the PDF.'
        : 'The PDF could not be prepared. Close the preview and try again.');
    }
  } finally {
    if (current()) orientation.disabled = false;
  }
}

function openPreview(source) {
  clearTimeout(reportTimer);
  annotations.reset();
  preview = source;
  batchPlan = source.batchPlan || null;
  zoom = 1;
  title.textContent = source.title;
  orientation.value = 'landscape';
  orientation.hidden = !source.report;
  buildColumnPicker();
  updateBatchNavigation();
  if (viewer.hidden) previewTrigger = document.activeElement;
  tableRegion.hidden = true;
  viewer.hidden = false;
  if (tablePreviewButton) {
    tablePreviewButton.textContent = 'Close Print';
    tablePreviewButton.setAttribute('aria-expanded', 'true');
  }
  (actions.close || tablePreviewButton || actions.previous || viewer.querySelector('button'))?.focus();
  if (source.report || source.url) {
    loadPreview();
  } else {
    setPreviewLoading('Loading transaction batch…');
  }
}

window.addEventListener('weighhub:print-report', event => {
  const report = event.detail;
  openPreview({ title: report.title, filename: report.filename || 'report.pdf', report });
});

window.addEventListener('weighhub:print-large-batch', async event => {
  const plan = { ...event.detail, start: event.detail.from };
  batchLoading = true;
  openPreview({ title: plan.title, filename: plan.filename, batchPlan: plan });
  try {
    const report = await fetchBatch(plan, plan.start);
    if (viewer.hidden || preview?.batchPlan !== plan) return;
    preview.report = report;
    orientation.hidden = false;
    buildColumnPicker();
    updateBatchNavigation();
    loadPreview();
  } catch (error) {
    if (error.name !== 'AbortError' && preview?.batchPlan === plan) {
      setPreviewLoading();
      status.textContent = 'Could not load the first batch. Close the preview and try again.';
    }
  } finally {
    batchLoading = false;
    updateBatchNavigation();
  }
});

for (const trigger of document.querySelectorAll('[data-preview-table]')) {
  trigger.addEventListener('click', () => {
    if (!viewer.hidden) {
      closePreview();
      return;
    }
    const table = document.getElementById(trigger.dataset.previewTable);
    const readCells = row => Array.from(row.cells)
      .filter(cell => !cell.hasAttribute('data-print-exclude'))
      .map(cell => cell.dataset.printFields
        ? JSON.parse(cell.dataset.printFields)
        : cell.textContent.trim().replace(/\s+/g, ' '));
    const dataRows = Array.from(table.tBodies[0].rows).filter(row => !row.hasAttribute('data-print-exclude'));
    const report = {
      title: trigger.dataset.reportTitle,
      columns: readCells(table.tHead.rows[0]),
      rows: dataRows.map(readCells),
      groups: Object.fromEntries(Array.from(table.tHead.rows[0].cells).flatMap((cell, index) =>
        cell.dataset.printGroup ? [[index, cell.dataset.printGroup.split('|')]] : [])),
      notes: trigger.dataset.reportSearch ? [`Search: ${trigger.dataset.reportSearch}`] : [],
    };
    openPreview({ title: report.title, filename: 'weight-transactions.pdf', report });
  });
}

document.addEventListener('click', event => {
  if (columnPicker.open && !columnPicker.contains(event.target)) {
    columnPicker.open = false;
  }
  const link = event.target.closest('a[data-preview-pdf]');
  if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  openPreview({ title: 'A4 Invoice', filename: 'invoice.pdf', url: link.href });
});

actions.thumbnails.addEventListener('click', () => {
  thumbnailPanel.hidden = !thumbnailPanel.hidden;
  actions.thumbnails.setAttribute('aria-expanded', String(!thumbnailPanel.hidden));
  rebuildPages();
});
batchPrevious.addEventListener('click', () => moveBatch(-1));
batchNext.addEventListener('click', () => moveBatch(1));
actions.previous.addEventListener('click', () => showPage(pageNumber - 1));
actions.next.addEventListener('click', () => showPage(pageNumber + 1));
pageInput.addEventListener('change', () => showPage(Number(pageInput.value) || 1));
actions['zoom-out'].addEventListener('click', () => { zoom = Math.max(.5, zoom - .25); rebuildPages(); });
actions['zoom-in'].addEventListener('click', () => { zoom = Math.min(2, zoom + .25); rebuildPages(); });
orientation.addEventListener('change', refreshReport);
expandedDetails.addEventListener('change', refreshReport);
function printPdf(url) {
  printFrame?.remove();
  const frame = document.createElement('iframe');
  printFrame = frame;
  frame.title = 'PDF print document';
  frame.style.cssText = 'position:fixed;width:1px;height:1px;opacity:0;pointer-events:none';
  frame.addEventListener('load', () => {
    frame.contentWindow.focus();
    frame.contentWindow.print();
  }, { once: true });
  frame.src = url;
  viewer.append(frame);
}

async function outputPdf(print) {
  if (!pdfUrl || exporting) return;
  if (!annotations.hasMarks()) {
    if (print) printPdf(pdfUrl);
    return;
  }

  const source = pdfUrl;
  exporting = true;
  updateControls();
  status.textContent = 'Preparing marked PDF…';
  try {
    const blob = await annotations.export(source);
    if (source !== pdfUrl) return;
    if (markedPdfUrl) URL.revokeObjectURL(markedPdfUrl);
    markedPdfUrl = URL.createObjectURL(blob);

    if (print) {
      printPdf(markedPdfUrl);
    } else {
      const link = document.createElement('a');
      link.href = markedPdfUrl;
      link.download = download.download;
      viewer.append(link);
      link.click();
      link.remove();
    }
    status.textContent = '';
  } catch {
    if (source === pdfUrl) status.textContent = 'The marked PDF could not be prepared. Try again.';
  } finally {
    exporting = false;
    updateControls();
  }
}

actions.print.addEventListener('click', () => outputPdf(true));
download.addEventListener('click', event => {
  if (!annotations.hasMarks()) return;
  event.preventDefault();
  outputPdf(false);
});
function closePreview() {
  clearTimeout(reportTimer);
  batchRequest?.abort();
  batchPlan = null;
  batchLoading = false;
  updateBatchNavigation();
  clearDocument();
  annotations.reset();
  viewer.hidden = true;
  tableRegion.hidden = false;
  if (tablePreviewButton) {
    tablePreviewButton.textContent = 'Print Preview';
    tablePreviewButton.setAttribute('aria-expanded', 'false');
  }
  previewTrigger?.focus();
}

actions.close?.addEventListener('click', closePreview);
window.addEventListener('weighhub:close-print-preview', closePreview);
viewer.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return;
  event.stopPropagation();
  if (columnPicker.open) {
    columnPicker.open = false;
    columnPicker.querySelector('summary').focus();
  } else {
    closePreview();
  }
});

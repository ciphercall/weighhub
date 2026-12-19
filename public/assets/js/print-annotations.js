function monochrome(color) {
  const red = parseInt(color.slice(1, 3), 16);
  const green = parseInt(color.slice(3, 5), 16);
  const blue = parseInt(color.slice(5, 7), 16);
  const gray = Math.round(red * .2126 + green * .7152 + blue * .0722);
  return `rgb(${gray}, ${gray}, ${gray})`;
}

function drawMark(context, mark, grayscale) {
  const width = context.canvas.width;
  const height = context.canvas.height;
  const thickness = mark.width * width / 1000;
  const [first, ...rest] = mark.points;
  const color = grayscale ? monochrome(mark.color) : mark.color;

  context.save();
  context.globalCompositeOperation = mark.tool === 'eraser' ? 'destination-out' : 'source-over';
  context.globalAlpha = mark.tool === 'highlighter' ? .28 : 1;
  context.strokeStyle = color;
  context.fillStyle = color;
  context.lineWidth = thickness;
  context.lineCap = 'round';
  context.lineJoin = 'round';
  context.beginPath();

  if (mark.tool === 'rectangle') {
    const last = rest.at(-1) ?? first;
    context.strokeRect(first.x * width, first.y * height, (last.x - first.x) * width, (last.y - first.y) * height);
  } else if (rest.length) {
    context.moveTo(first.x * width, first.y * height);
    for (const point of rest) context.lineTo(point.x * width, point.y * height);
    context.stroke();
  } else {
    context.arc(first.x * width, first.y * height, thickness / 2, 0, Math.PI * 2);
    context.fill();
  }
  context.restore();
}

function paint(canvas, marks, gesture, grayscale = false) {
  const context = canvas.getContext('2d');
  context.clearRect(0, 0, canvas.width, canvas.height);
  for (const mark of marks) drawMark(context, mark, grayscale);
  if (gesture) drawMark(context, gesture, grayscale);
}

function makeOverlay(width, height, rotation, marks) {
  const turned = rotation === 90 || rotation === 270;
  const canvas = document.createElement('canvas');
  canvas.width = 1600;
  canvas.height = Math.max(1, Math.round(1600 * (turned ? width / height : height / width)));
  paint(canvas, marks, null, true);
  if (!rotation) return canvas;

  const unrotated = document.createElement('canvas');
  unrotated.width = turned ? canvas.height : canvas.width;
  unrotated.height = turned ? canvas.width : canvas.height;
  const context = unrotated.getContext('2d');
  context.translate(unrotated.width / 2, unrotated.height / 2);
  context.rotate(-rotation * Math.PI / 180);
  context.drawImage(canvas, -canvas.width / 2, -canvas.height / 2);
  return unrotated;
}

export function createPrintAnnotations(viewer) {
  const toggle = viewer.querySelector('[data-annotation-toggle]');
  const toolbar = viewer.querySelector('#print-preview-annotation');
  const color = toolbar.querySelector('[data-draw-color]');
  const size = toolbar.querySelector('[data-draw-size]');
  const sizeLabel = toolbar.querySelector('[data-draw-size-value]');
  const tools = Array.from(toolbar.querySelectorAll('[data-draw-tool]'));
  const buttons = Object.fromEntries(Array.from(toolbar.querySelectorAll('[data-draw-action]'),
    button => [button.dataset.drawAction, button]));
  const documents = new Map();
  const layers = new Map();
  let pages = new Map();
  let pageNumber = 1;
  let gesture;
  let mode = 'pen';
  let enabled = false;
  let available = false;

  function history(number = pageNumber) {
    if (!pages.has(number)) pages.set(number, { entries: [[]], cursor: 0 });
    return pages.get(number);
  }

  function updateButtons() {
    const { entries, cursor } = history();
    buttons.undo.disabled = !available || cursor === 0;
    buttons.redo.disabled = !available || cursor === entries.length - 1;
    buttons.clear.disabled = !available || !entries[cursor].length;
  }

  function repaint(number = pageNumber) {
    const layer = layers.get(number);
    const { entries, cursor } = history(number);
    if (layer) paint(layer, entries[cursor], gesture?.number === number ? gesture.mark : null);
    updateButtons();
  }

  function commit(marks, number = pageNumber) {
    const state = history(number);
    state.entries.splice(state.cursor + 1, Infinity, marks);
    state.cursor++;
    repaint(number);
  }

  function setEnabled(value) {
    enabled = value;
    toolbar.hidden = !value;
    toggle.setAttribute('aria-expanded', String(value));
    for (const layer of layers.values()) layer.classList.toggle('is-active', value);
    if (!value) {
      const number = gesture?.number;
      gesture = null;
      if (number) repaint(number);
    }
  }

  function setAvailable(value) {
    available = value;
    toggle.disabled = !value;
    for (const tool of tools) tool.disabled = !value;
    updateButtons();
  }

  function mount(canvas, number, onInteract = () => {}) {
    const wrapper = document.createElement('div');
    wrapper.className = 'print-preview-page';
    const overlay = document.createElement('canvas');
    layers.set(number, overlay);
    overlay.className = 'print-preview-drawing';
    overlay.width = canvas.width;
    overlay.height = canvas.height;
    overlay.classList.toggle('is-active', enabled);
    overlay.setAttribute('aria-label', 'PDF drawing layer');
    wrapper.append(canvas, overlay);

    function point(event) {
      const bounds = overlay.getBoundingClientRect();
      return {
        x: Math.max(0, Math.min(1, (event.clientX - bounds.left) / bounds.width)),
        y: Math.max(0, Math.min(1, (event.clientY - bounds.top) / bounds.height)),
      };
    }

    overlay.addEventListener('pointerdown', event => {
      if (!enabled || !available || !event.isPrimary || event.button > 0) return;
      event.preventDefault();
      overlay.setPointerCapture(event.pointerId);
      onInteract(number);
      const scale = { pen: 1, highlighter: 3, rectangle: 1, eraser: 5 };
      gesture = {
        number,
        pointer: event.pointerId,
        mark: { tool: mode, color: color.value, width: Number(size.value) * scale[mode], points: [point(event)] },
      };
      repaint(number);
    });
    overlay.addEventListener('pointermove', event => {
      if (gesture?.number !== number || gesture.pointer !== event.pointerId) return;
      const next = point(event);
      if (gesture.mark.tool === 'rectangle') gesture.mark.points[1] = next;
      else gesture.mark.points.push(next);
      repaint(number);
    });
    overlay.addEventListener('pointerup', event => {
      if (gesture?.number !== number || gesture.pointer !== event.pointerId) return;
      const { mark } = gesture;
      gesture = null;
      if (mark.tool === 'rectangle') {
        const end = point(event);
        if (mark.points[0].x === end.x || mark.points[0].y === end.y) {
          repaint(number);
          return;
        }
        mark.points[1] = end;
      }
      const { entries, cursor } = history(number);
      commit([...entries[cursor], mark], number);
    });
    function cancel(event) {
      if (gesture?.number !== number || gesture.pointer !== event.pointerId) return;
      gesture = null;
      repaint(number);
    }
    overlay.addEventListener('pointercancel', cancel);
    overlay.addEventListener('lostpointercapture', cancel);
    repaint(number);
    return wrapper;
  }

  toggle.addEventListener('click', () => setEnabled(!enabled));
  buttons.done.addEventListener('click', () => {
    setEnabled(false);
    toggle.focus();
  });
  size.addEventListener('input', () => { sizeLabel.value = size.value; });
  for (const tool of tools) {
    tool.addEventListener('click', () => {
      mode = tool.dataset.drawTool;
      for (const candidate of tools) candidate.setAttribute('aria-pressed', String(candidate === tool));
    });
  }
  buttons.undo.addEventListener('click', () => { history().cursor--; repaint(); });
  buttons.redo.addEventListener('click', () => { history().cursor++; repaint(); });
  buttons.clear.addEventListener('click', () => commit([]));

  function visibleMarks() {
    return Array.from(pages, ([number, { entries, cursor }]) => [number, entries[cursor]])
      .filter(([, marks]) => marks.some(mark => mark.tool !== 'eraser'));
  }

  return {
    setAvailable,
    mount,
    selectPage(number) {
      pageNumber = number;
      updateButtons();
    },
    unmount(number) {
      layers.delete(number);
      if (gesture?.number === number) gesture = null;
    },
    clearLayers() {
      layers.clear();
      gesture = null;
    },
    setDocument(key) {
      if (!documents.has(key)) documents.set(key, new Map());
      pages = documents.get(key);
    },
    reset() {
      setEnabled(false);
      setAvailable(false);
      layers.clear();
      documents.clear();
      pages = new Map();
    },
    hasMarks: () => visibleMarks().length > 0,
    async export(url) {
      const marksByPage = visibleMarks();
      const [{ PDFDocument }, response] = await Promise.all([
        import('../vendor/pdf-lib/pdf-lib.min.mjs'),
        fetch(url),
      ]);
      const documentCopy = await PDFDocument.load(await response.arrayBuffer());
      for (const [number, marks] of marksByPage) {
        const page = documentCopy.getPage(number - 1);
        const bounds = page.getCropBox();
        const rotation = (page.getRotation().angle % 360 + 360) % 360;
        const canvas = makeOverlay(bounds.width, bounds.height, rotation, marks);
        const image = await documentCopy.embedPng(canvas.toDataURL('image/png'));
        page.drawImage(image, bounds);
      }
      return new Blob([await documentCopy.save()], { type: 'application/pdf' });
    },
  };
}

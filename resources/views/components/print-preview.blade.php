<section class="print-preview" id="print-preview" data-print-preview data-table-region="{{ $tableRegion }}" data-report-url="{{ route('print.report') }}" data-batch-url="{{ $batchUrl ?? '' }}"
  data-csrf="{{ csrf_token() }}" aria-labelledby="print-preview-title" hidden>
  <header class="print-preview-toolbar">
    <button class="print-preview-icon print-preview-page-toggle" type="button" data-action="thumbnails"
      aria-label="Toggle page thumbnails" title="Toggle page thumbnails" aria-controls="print-preview-pages" aria-expanded="true">
      <i class="bi bi-list" aria-hidden="true"></i>
    </button>
    <h2 id="print-preview-title">Print Preview</h2>
    <button type="button" data-action="previous" aria-label="Previous page">‹</button>
    <input type="number" min="1" value="1" aria-label="Page number" data-page-number>
    <span data-page-count>/ 0</span>
    <button type="button" data-action="next" aria-label="Next page">›</button>
    <button type="button" data-action="zoom-out" aria-label="Zoom out">−</button>
    <output data-zoom>100%</output>
    <button type="button" data-action="zoom-in" aria-label="Zoom in">+</button>
    <button class="print-preview-icon" type="button" data-annotation-toggle aria-controls="print-preview-annotation"
      aria-label="Annotate PDF" title="Annotate PDF" aria-expanded="false" disabled>
      <i class="bi bi-pencil" aria-hidden="true"></i>
    </button>
    <select aria-label="Page orientation" data-orientation>
      <option value="landscape">Landscape</option>
      <option value="portrait">Portrait</option>
    </select>
    <a class="print-preview-icon" data-download download aria-label="Download PDF" title="Download PDF">
      <i class="bi bi-download" aria-hidden="true"></i>
    </a>
    <button class="print-preview-icon" type="button" data-action="print" aria-label="Print PDF" title="Print PDF">
      <i class="bi bi-printer" aria-hidden="true"></i>
    </button>
    <details class="print-preview-columns" data-column-picker hidden>
      <summary aria-label="Choose print columns" title="Choose print columns">⋮</summary>
      <div class="print-preview-column-panel">
        <strong>Print columns</strong>
        <p>Choose columns and fields for preview and print.</p>
        <div data-column-list></div>
        <label class="print-preview-detail-option" hidden>
          <input type="checkbox" data-expanded-details> Include expanded details
        </label>
      </div>
    </details>
    @if ($closeInToolbar ?? true)
      <button type="button" data-action="close">Close Print</button>
    @endif
  </header>
  <div class="print-preview-batch-bar" data-batch-navigation hidden>
    <button type="button" data-batch-previous disabled aria-label="Previous record batch"><i class="bi bi-chevron-left" aria-hidden="true"></i> Previous</button>
    <span data-batch-label></span>
    <button type="button" data-batch-next disabled aria-label="Next record batch">Next <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
  </div>
  <div class="print-preview-annotation-toolbar" id="print-preview-annotation" hidden>
    <div role="group" aria-label="Drawing tools">
      <button type="button" data-draw-tool="pen" aria-pressed="true"><i class="bi bi-pen" aria-hidden="true"></i> Pen</button>
      <button type="button" data-draw-tool="highlighter" aria-pressed="false"><i class="bi bi-brush" aria-hidden="true"></i> Highlighter</button>
      <button type="button" data-draw-tool="rectangle" aria-pressed="false"><i class="bi bi-square" aria-hidden="true"></i> Rectangle</button>
      <button type="button" data-draw-tool="eraser" aria-pressed="false"><i class="bi bi-eraser" aria-hidden="true"></i> Eraser</button>
    </div>
    <label>Color
      <input type="color" data-draw-color value="#dc2626">
    </label>
    <label>Thickness <input type="range" data-draw-size min="1" max="12" value="3"></label>
    <output data-draw-size-value>3</output>
    <button type="button" data-draw-action="undo">Undo</button>
    <button type="button" data-draw-action="redo">Redo</button>
    <button type="button" data-draw-action="clear">Clear page</button>
    <button type="button" data-draw-action="done">Done</button>
    <small>Marks are included when you download or print.</small>
  </div>
  <p class="print-preview-status" data-status role="status"></p>
  <div class="print-preview-content">
    <aside class="print-preview-page-panel" id="print-preview-pages" data-thumbnail-panel>
      <div class="print-preview-page-panel-heading">
        <span>Pages</span>
        <span data-thumbnail-count>0</span>
      </div>
      <nav aria-label="PDF pages" data-thumbnails></nav>
    </aside>
    <div class="print-preview-document">
      <div class="print-preview-loader" data-preview-loader aria-hidden="true" hidden>
        @include('components.wave-loader')
        <span data-preview-loader-label>Preparing PDF…</span>
      </div>
      <div class="print-preview-paper" data-paper role="region" aria-label="PDF page preview" tabindex="0"></div>
    </div>
  </div>
</section>
<script type="module" src="{{ asset('assets/js/print-preview.js') }}"></script>

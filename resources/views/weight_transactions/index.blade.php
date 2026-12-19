@extends('layouts.dashboard')
@section('title','Weight Transactions')
@section('skip-dashboard-initializers', '1')

@section('content')
<main class="page-content wt-content">
  <section class="wt-page" aria-labelledby="wt-page-title">
    <header class="wt-hero">
      <div>
        <p>WeighHub</p>
        <h1 id="wt-page-title">Weight Transactions</h1>
        <span>Filter, review and print scale records</span>
      </div>
      <div class="wt-total"><strong data-weight-total>0</strong><span>matching records</span></div>
    </header>


{{-- Filters --}}
<div class="card mb-3 wt-filter-card">
  <div class="card-body">
    <div class="row g-2">
      <div class="col-md-3 wt-global-search">
        <label class="form-label">Global Search</label>
        <input id="f_search" type="text" class="form-control" placeholder="Txn/Vehicle/Customer/Vendor/Material/Sector/User">
      </div>
      <div class="col-md-2">
        <label class="form-label">From</label>
        <input id="f_from" type="date" class="form-control">
      </div>

      <div class="col-md-2">
        <label class="form-label">To</label>
        <input id="f_to" type="date" class="form-control">
      </div>

      <div class="col-md-2">
        <label class="form-label">Weight Type</label>
        <select id="f_weight_type" class="form-select s2">
          <option value="">All</option>
          <option value="Sales">Sales</option>
          <option value="Purchase">Purchase</option>
          <option value="Weighing Service">Weighing Service</option>
        </select>
      </div>

      <div class="col-md-1">
        <label class="form-label">Transfer</label>
        <select id="f_transfer_type" class="form-select s2">
          <option value="">All</option>
          <option value="In">In</option>
          <option value="Out">Out</option>
        </select>
      </div>

      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select id="f_status" class="form-select s2">
          <option value="">All</option>
          <option value="active">Active</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>

      <div class="col-md-2">
        <label class="form-label">Vehicle No</label>
        <input id="f_vehicle_no" type="text" class="form-control" placeholder="e.g. DHA-23-4456">
      </div>

      {{-- NEW: Customer --}}
      <div class="col-md-2">
        <label class="form-label">Customer</label>
        <select id="f_customer_id" class="form-select s2">
          <option value="">All</option>
        </select>
      </div>
    <div class="col-md-2">
        <label class="form-label">Vendor</label>
        <select id="f_vendor_id" class="form-select s2">
          <option value="">All</option>
        </select>
      </div>
      {{-- NEW: Material --}}
      <div class="col-md-2">
        <label class="form-label">Material</label>
        <select id="f_material_id" class="form-select s2">
          <option value="">All</option>
        </select>
      </div>

      {{-- NEW: Sector --}}
      <div class="col-md-2">
        <label class="form-label">Sector</label>
        <select id="f_sector_id" class="form-select s2">
          <option value="">All</option>
        </select>
      </div>

      {{-- NEW: User --}}
      <div class="col-md-2">
        <label class="form-label">User</label>
        <select id="f_user_id" class="form-select s2">
          <option value="">All</option>
        </select>
      </div>

        <div class="col-12 d-flex align-items-center gap-2 wt-filter-actions">
            <button id="btnApply" class="btn" type="button"><i class="bi bi-search me-1" aria-hidden="true"></i>Search</button>
            <button id="btnReset" class="btn" type="button">Reset</button>

            <button id="btnPrintTransactions" class="btn wt-print-button" type="button" aria-controls="print-preview" aria-expanded="false">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>Print Preview
            </button>

            <button id="btnRefreshTransactions" class="btn wt-refresh-button" type="button" aria-label="Refresh transactions" title="Refresh transactions">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
        </div>
    </div>
  </div>
</div>

  {{-- Table --}}
<div class="card wt-table-card" id="weight-transactions-table-region" data-print-table-region>
  <div class="card-body">
    <table id="weights-table" class="table table-striped table-bordered table-sm w-100 nowrap">
      <thead>
        <tr>
          <th>#ID</th>
          <th class="wt-print-exclude" data-print-exclude>Print</th>
          <th class="photos-col" data-print-exclude>Photos</th>
          <th>Date</th>

          <th>Customer / Vendor</th>
          <th>Challan No</th>
          <th>W-Type</th>
          <th>Vehicle</th>
          <th>Material / Product</th>

          <th>Gross</th>
          <th>Tare</th>
          <th>D QTY</th>
          <th>Net</th>
          <th>Price</th>
          <th>Sector</th>
          <th>User</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
    <div class="wt-refresh-feedback" data-weight-refresh-feedback role="status" aria-live="polite" hidden>
      @include('components.wave-loader', ['class' => 'wt-refresh-loader', 'hidden' => true])
      <span class="visually-hidden" data-weight-refresh-status></span>
    </div>
  </div>
</div>

@include('components.print-preview', [
  'tableRegion' => 'weight-transactions-table-region',
  'batchUrl' => route('weight_transactions.print_data'),
  'closeInToolbar' => false,
])
<section class="large-print-options" data-large-print-options hidden role="dialog" aria-modal="true" aria-labelledby="wt-large-print-title">
  <button class="large-print-backdrop" type="button" data-large-print-close aria-label="Close print options"></button>
  <div class="large-print-panel">
    <header>
      <div class="large-print-icon"><i class="bi bi-printer" aria-hidden="true"></i></div>
      <div><p>Large dataset</p><h2 id="wt-large-print-title">Print transactions</h2></div>
      <button class="large-print-close" type="button" data-large-print-close aria-label="Close">&times;</button>
    </header>
    <p class="large-print-count"><strong data-large-print-count>0</strong> matching transactions</p>
    <form data-large-print-form>
      <label for="wt-large-print-scope">What do you want to print?</label>
      <select id="wt-large-print-scope" data-large-print-scope>
        <option value="current">Current page</option>
        <option value="range">Record range</option>
        <option value="all">All matching records</option>
      </select>
      <div class="large-print-range" data-large-print-range hidden>
        <label>From record<input type="number" data-large-print-from min="1" value="1" inputmode="numeric"></label>
        <label>To record<input type="number" data-large-print-to min="1" value="500" inputmode="numeric"></label>
      </div>
      <label for="wt-large-print-size">Records per preview</label>
      <select id="wt-large-print-size" data-large-print-size>
        <option value="500">500 records</option>
        <option value="1000">1,000 records</option>
        <option value="2000">2,000 records</option>
      </select>
      <p class="large-print-help">Large print jobs are divided into batches. Move between batches from the preview toolbar.</p>
      <p class="large-print-error" data-large-print-error role="alert"></p>
      <footer>
        <button type="button" data-large-print-close>Cancel</button>
        <button type="submit" data-large-print-start><i class="bi bi-eye" aria-hidden="true"></i> Open Preview</button>
      </footer>
    </form>
  </div>
</section>
  </section>
</main>

{{-- Photo Modal --}}
{{-- Photo Modal (zoomable) --}}
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Transaction Photos</h5>
        <div class="d-flex align-items-center gap-1">
          <button type="button" class="btn btn-sm btn-outline-secondary" id="zoomOutBtn" title="Zoom out (−)">−</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="zoomInBtn"  title="Zoom in (+)">+</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="zoomResetBtn" title="Reset">Reset</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="fullToggleBtn" title="Fullscreen">⛶</button>
          <button type="button" class="btn-close ms-1" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0">
        <div id="photoCarousel" class="carousel slide" data-bs-ride="false">
          <div class="carousel-inner" id="photoCarouselInner"></div>
          <button class="carousel-control-prev" type="button" data-bs-target="#photoCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
            <span class="visually-hidden">Prev</span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#photoCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
            <span class="visually-hidden">Next</span>
          </button>
        </div>
      </div>
      <div class="modal-footer py-2">
        <small class="text-muted">Tip: mouse wheel or +/− to zoom, drag to move, double-click to toggle zoom.</small>
      </div>
    </div>
  </div>
</div>

@endsection

@push('styles')
<link href="{{ asset('assets/css/print-preview.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/weight-transactions.css') }}" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
  /* compact table */
  #weights-table { font-size:12px; width:100% !important; }
  #weights-table thead th, #weights-table tbody td{
    padding:4px 6px !important;
    vertical-align:middle;
    white-space:normal !important;     /* allow wrapping */
    word-break:break-word;
    box-sizing:border-box;
  }

  /* numbers right, net bold */
  #weights-table .num{ text-align:right; }
  #weights-table .col-net{ font-weight:700; }

  /* photos column */
  th.photos-col, td.photos-col{ width:120px !important; }
  td.photos-col{ white-space:nowrap !important; }

  /* thumbnails */
  .thumb-wrap{ display:flex; align-items:center; gap:4px; }
  .thumb-xxs{ width:42px; height:32px; object-fit:cover; border-radius:4px; border:1px solid #e5e7eb; }
  .thumb-box{ position:relative; display:inline-block; }
  .thumb-tag{ position:absolute; bottom:2px; left:2px; font-size:10px; padding:1px 4px; line-height:1; background:rgba(0,0,0,.65); color:#fff; border-radius:3px; }
  .thumb-more{ font-size:10px; padding:1px 6px; border-radius:10px; background:#eef2ff; color:#3730a3; margin-left:4px; }

  /* give combined columns some min room (desktop) */
  @media (min-width: 992px){
    #weights-table th:nth-child(5), #weights-table td:nth-child(5){ min-width:160px; } /* Customer/Vendor */
    #weights-table th:nth-child(15), #weights-table td:nth-child(15){ min-width:140px; } /* Sector */
    #weights-table th:nth-child(8), #weights-table td:nth-child(8){ min-width:150px; } /* Vehicle */
    #weights-table th:nth-child(9), #weights-table td:nth-child(9){ min-width:160px; } /* Material/Product */
  }

  /* zoom viewer (unchanged from yours) */
  .zoom-container{ width:100%; height:78vh; overflow:hidden; background:#000; display:flex; align-items:center; justify-content:center; user-select:none; touch-action:none; }
  .zoom-img{ max-width:none; max-height:none; will-change:transform; transition:transform .05s linear; }
  .dragging{ cursor:grabbing !important; }
  .zoom-container:not(.dragging){ cursor:grab; }
  /* Select2 height bootstrap input-এর সাথে match */
.select2-container .select2-selection--single {
  height: 38px !important;
  padding-top: 4px;
}
.select2-container--bootstrap-5 .select2-selection {
  min-height: 38px !important;
}
.select2-container--open {
  z-index: 9999; /* modal/table overlap fix */
}

</style>


@endpush

@push('scripts')
<script src="{{ asset('assets/js/dashboard-single-print.js') }}"></script>
<script src="{{ asset('assets/js/dashboard-table-ui.js') }}"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
  function fmt2(n){return Number(n||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})}
//   function netKG(g,t,real){const R=Number(real||0);return (R&&R>0)?R.toFixed(2):(Number(g||0)-Number(t||0)).toFixed(2)}
function netKG(g, t) {
  return (Number(g || 0) - Number(t || 0)).toFixed(2);
}
  function fmtDate(v){const d=new Date(v);if(isNaN(d))return v||'';return [String(d.getDate()).padStart(2,'0'),String(d.getMonth()+1).padStart(2,'0'),d.getFullYear()].join('-')}
  function pickGrossTareAll(photos){
    const out={gross:null,tare:null,rest:[]}; if(!Array.isArray(photos)) return out;
    for(const p of photos){const m=String(p.mode||'').toLowerCase();
      if(!out.gross && m==='gross'){out.gross=p;continue;}
      if(!out.tare  && m==='tare'){out.tare=p;continue;}
      out.rest.push(p);}
    return out;
  }

  // ✅ missing ছিল
  function bindOptions(selector, rows){
    const $el = $(selector);
    const currentVal = $el.val() ?? '';
    $el.empty().append(new Option('All', ''));

    const seen = new Set();
    (rows || []).forEach(r => {
      const id = String(r.id ?? '').trim();
      const text = String(r.text ?? '').trim();
      if (!id || !text) return;
      const key = id + '|' + text.toLowerCase();
      if (seen.has(key)) return;
      seen.add(key);
      $el.append(new Option(text, id, false, false));
    });

    $el.val(currentVal);
  }

  // ✅ searchable select2
  function initSearchableDropdowns(){
    $('.s2').each(function(){
      const $el = $(this);
      if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
      }
      $el.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'All',
        allowClear: true,
        dropdownAutoWidth: true,
        matcher: function(params, data) {
          const term = $.trim((params.term || '').toLowerCase());
          if (term === '') return data;
          const text = (data.text || '').toLowerCase();
          return text.includes(term) ? data : null;
        }
      });
    });
  }

  async function loadFilterOptions(){
    const url = "{{ route('weight_transactions.filter_options') }}";

    const res = await fetch(url, {
      method: 'GET',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    });

    if (!res.ok) {
      const t = await res.text();
      console.error('filter-options failed:', res.status, t);
      throw new Error(`filter-options failed: ${res.status}`);
    }

    const j = await res.json();
    console.log('filter-options response:', j);

    bindOptions('#f_customer_id', j.customers);
   bindOptions('#f_vendor_id', j.vendors || []);
    bindOptions('#f_material_id', j.materials);
    bindOptions('#f_sector_id',   j.sectors);
    bindOptions('#f_user_id',     j.users);

    // ✅ options bind হওয়ার পরে init
    initSearchableDropdowns();
  }

  const a4RouteTpl  = "{{ route('print.invoice', ':id') }}";
  const posRouteTpl = "{{ route('print.pos', ':id') }}";

  $(async function(){
    try {
      await loadFilterOptions();
    } catch (e) {
      console.error(e);
    }

    const table = $('#weights-table').DataTable({
      processing:true,
      serverSide:true,
      searching:false,
      deferRender:true,
      autoWidth:false,
      responsive:{ details:{ type:'column', target:'tr' } },
      order:[[3,'desc']],
      pageLength:25,
      lengthMenu:[[10,25,50,100],[10,25,50,100]],
      dom:"<'wt-dt-top'l<'wt-dt-refresh'>>rt<'wt-dt-bottom'ip>",
      ajax:{
        url:"{{ route('weight_transactions.datatable') }}",
        data:d=>{
          d.search_text   = $('#f_search').val();
          d.from_date     = $('#f_from').val();
          d.to_date       = $('#f_to').val();
          d.weight_type   = $('#f_weight_type').val();
          d.transfer_type = $('#f_transfer_type').val();
          d.status        = $('#f_status').val();
          d.vehicle_no    = $('#f_vehicle_no').val();

          d.customer_id   = $('#f_customer_id').val();
          d.vendor_id   = $('#f_vendor_id').val();
          d.material_id   = $('#f_material_id').val();
          d.sector_id     = $('#f_sector_id').val();
          d.user_id       = $('#f_user_id').val();
          appliedWeightFilters = Object.fromEntries(['search_text','from_date','to_date','weight_type','transfer_type','status','vehicle_no','customer_id','vendor_id','material_id','sector_id','user_id'].map(key => [key, d[key] || '']));
          appliedWeightFilters.order_index = d.order?.[0]?.column ?? 3;
          appliedWeightFilters.order_dir = d.order?.[0]?.dir ?? 'desc';
        },
        dataSrc:'data'
      },
      columns:[
        {data:'id'},
        {data:null, orderable:false, searchable:false, render:r=>{
          const a4Url=a4RouteTpl.replace(':id',r.id), posUrl=posRouteTpl.replace(':id',r.id);
          return `<div class="btn-group" role="group">
            <a href="${a4Url}" data-single-print class="btn btn-success btn-xxs" aria-label="A4 PDF" title="A4 PDF"><i class="bi bi-file-earmark-pdf"></i></a>
            <a href="${posUrl}" data-single-pos-print class="btn btn-primary btn-xxs" aria-label="POS Print" title="POS Print"><i class="bi bi-printer"></i></a>
          </div>`;
        }},
        {data:null, orderable:false, searchable:false, className:'photos-col', render:r=>{
          const photos = Array.isArray(r.photos)?r.photos:[];
          const {gross,tare,rest}=pickGrossTareAll(photos);
          const payload = JSON.stringify(photos).replace(/"/g,'&quot;');
          const g = gross? `<span class="thumb-box" title="Gross"><img src="${gross.url}" class="thumb-xxs" loading="lazy"><span class="thumb-tag">G</span></span>`:'';
          const t = tare ? `<span class="thumb-box" title="Tare"><img src="${tare.url}" class="thumb-xxs" loading="lazy"><span class="thumb-tag">T</span></span>`:'';
          const more = rest.length? `<span class="thumb-more">+${rest.length}</span>`:'';
          return `<div class="d-flex align-items-center">
            <div class="thumb-wrap open-photos" data-photos="${payload}" style="cursor:pointer">${g}${t}${more}</div>
            <button class="btn btn-outline-${photos.length?'primary':'secondary'} btn-xxs ms-1 view-photos" data-photos="${payload}" title="${photos.length?'View photos':'No photos'}">
              <i class="bi bi-images"></i>
            </button>
          </div>`;
        }},
        {data:'created_at', render:v=>fmtDate(v)},
        {data:null, render:r=>`<div><div>${r.customer_name||'N/A'}</div><div class="text-muted small">${r.vendor_name||'—'}</div></div>`},
        {data:'transaction_id', defaultContent:'N/A'},
        {data:'weight_type', defaultContent:'N/A'},
        {data:null, render:r=>{
          const vt=r.vehicle_type||'N/A', vn=r.vehicle_no||'N/A';
          const typeKey=String(vt).toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')||'other';
          return `<div><span class="badge vehicle-type-badge me-1" data-vehicle-type="${typeKey}">${vt}</span><strong>${vn}</strong></div>`;
        }},
        {data:null, render:r=>`<div><div>${r.material||'N/A'}</div><div class="text-muted small">${r.productType||'—'}</div></div>`},
        // {data:'gross_weight', className:'num', render:v=>fmt2(v)},
        // {data:'tare_weight', className:'num', render:v=>fmt2(v)},
        // {data:'deduction', className:'num', render:v=>fmt2(v)},
        // {data:null, className:'num col-net', render:r=>fmt2(netKG(r.gross_weight,r.tare_weight,r.real_net))},
        // {data:'sector_name', defaultContent:'N/A'},
        {data:'gross_weight', className:'num', render:v=>fmt2(v)},
        {data:'tare_weight', className:'num', render:v=>fmt2(v)},
        {data:'deduction', className:'num', render:v=>fmt2(v)},

        // Net = Gross - Tare only
        {
        data:null,
        className:'num col-net',
        render:r=>fmt2(netKG(r.gross_weight, r.tare_weight))
        },

        // Price separate column
        {
        data:null,
        className:'num',
        render:r=>fmt2(r.price ?? r.unit_price ?? 0)
        },

        {data:'sector_name', defaultContent:'N/A'},
        {data:'username', defaultContent:'N/A'},
        {data:'status', render:v=>{
          const s=String(v||'').toLowerCase();
          const cls = s==='completed'?'bg-success': s==='cancelled'?'bg-danger': s==='active'?'bg-info':'bg-secondary';
          return `<span class="badge ${cls} badge-upper">${v||'N/A'}</span>`;
        }}
      ]


    });
    const refreshSlot = document.querySelector('.wt-dt-refresh');
    const refreshFeedback = document.querySelector('[data-weight-refresh-feedback]');
    const refreshLoader = refreshFeedback.querySelector('.wt-refresh-loader');
    refreshSlot?.before(refreshFeedback);
    refreshSlot?.append(document.getElementById('btnRefreshTransactions'));
    table.on('preXhr.dt', () => {
      refreshFeedback.hidden = false;
      refreshLoader.hidden = false;
      refreshFeedback.querySelector('[data-weight-refresh-status]').textContent = 'Loading transactions';
      document.getElementById('weights-table').setAttribute('aria-busy', 'true');
    });
    table.on('xhr.dt', () => {
      refreshLoader.hidden = true;
      refreshFeedback.hidden = true;
      refreshFeedback.querySelector('[data-weight-refresh-status]').textContent = '';
      document.getElementById('weights-table').removeAttribute('aria-busy');
    });
    table.on('error.dt', () => {
      refreshLoader.hidden = true;
      refreshFeedback.hidden = true;
      refreshFeedback.querySelector('[data-weight-refresh-status]').textContent = '';
      document.getElementById('weights-table').removeAttribute('aria-busy');
    });
    document.getElementById('weights-table').addEventListener('error', event => {
      if (event.target.matches('img.thumb-xxs')) event.target.closest('.thumb-box')?.remove();
    }, true);
    const previewViewer = document.getElementById('print-preview');
    const previewButton = document.getElementById('btnPrintTransactions');
    new MutationObserver(() => {
      const isOpen = !previewViewer.hidden;
      previewButton.innerHTML = isOpen
        ? '<i class="bi bi-x-circle-fill me-1" aria-hidden="true"></i>Close Print'
        : '<i class="bi bi-printer me-1" aria-hidden="true"></i>Print Preview';
      previewButton.setAttribute('aria-expanded', String(isOpen));
    }).observe(previewViewer, { attributes: true, attributeFilter: ['hidden'] });

    $('#weights-table').on('xhr.dt', function (_event, _settings, json) {
      if (json) $('[data-weight-total]').text(Number(json.recordsFiltered || 0).toLocaleString());
    });

    $('#btnRefreshTransactions').on('click', function () {
      const button = this;
      if (button.disabled) return;
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      button.querySelector('i').classList.add('wt-spin');
      table.ajax.reload(() => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.querySelector('i').classList.remove('wt-spin');
      }, false);
    });

    $('#btnPrintTransactions').on('click', function (event) {
      event.preventDefault();
      event.stopImmediatePropagation();
      if (!document.getElementById('print-preview').hidden) {
        window.dispatchEvent(new Event('weighhub:close-print-preview'));
        return;
      }
      const total = table.page.info().recordsDisplay;
      if (total > 500) {
        showWeightPrintOptions(table, this);
        return;
      }
      previewTransactionReport(table.rows({ page: 'current' }).data().toArray(), 'Weight Transactions', table.page.info().start + 1);
    });
    $('#btnApply').on('click', ()=> table.ajax.reload());

    $('#btnReset').on('click', ()=>{
      $('#f_search,#f_vehicle_no,#f_from,#f_to').val('');
      $('#f_weight_type,#f_transfer_type,#f_status').val('');
      $('#f_customer_id,#f_vendor_id,#f_material_id,#f_sector_id,#f_user_id').val('').trigger('change');
      table.ajax.reload();
    });

    // Enter press → apply
    $('#f_search,#f_vehicle_no').on('keypress', function(e){
      if (e.which === 13) table.ajax.reload();
    });

    window.weightTransactionsTable = table;
  });


  ////////////////////////////////////////////////////
function fmt2(n) {
  return Number(n || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

// function calcNet(row) {
//   const gross = Number(row.gross_weight || 0);
//   const tare  = Number(row.tare_weight || 0);
//   const real  = Number(row.real_net || 0);
//   return real > 0 ? real : (gross - tare);
// }
function calcNet(row) {
  const gross = Number(row.gross_weight || 0);
  const tare  = Number(row.tare_weight || 0);
  return gross - tare;
}
let appliedWeightFilters = {};

function getFilterSummary(filters = null) {
  const selected = (selector, key) => filters
    ? (filters[key] ? $(`${selector} option[value="${filters[key]}"]`).text() : 'All')
    : ($(selector + ' option:selected').text() || 'All');
  return {
    search_text: filters ? (filters.search_text || 'All') : ($('#f_search').val() || 'All'),
    from_date: filters ? (filters.from_date || 'All') : ($('#f_from').val() || 'All'),
    to_date: filters ? (filters.to_date || 'All') : ($('#f_to').val() || 'All'),
    weight_type: filters ? selected('#f_weight_type', 'weight_type') : ($('#f_weight_type').val() || 'All'),
    transfer_type: filters ? selected('#f_transfer_type', 'transfer_type') : ($('#f_transfer_type').val() || 'All'),
    status: filters ? selected('#f_status', 'status') : ($('#f_status').val() || 'All'),
    vehicle_no: filters ? (filters.vehicle_no || 'All') : ($('#f_vehicle_no').val() || 'All'),
    customer_id: filters ? selected('#f_customer_id', 'customer_id') : ($('#f_customer_id option:selected').text() || 'All'),
    vendor_id: filters ? selected('#f_vendor_id', 'vendor_id') : ($('#f_vendor_id option:selected').text() || 'All'),
    material_id: filters ? selected('#f_material_id', 'material_id') : ($('#f_material_id option:selected').text() || 'All'),
    sector_id: filters ? selected('#f_sector_id', 'sector_id') : ($('#f_sector_id option:selected').text() || 'All'),
    user_id: filters ? selected('#f_user_id', 'user_id') : ($('#f_user_id option:selected').text() || 'All')
  };
}

function buildTransactionReport(rows, title, start = 1, filters = null) {
  const columns = [
    'SL', 'ID', 'Date', 'Customer / Vendor', 'Challan No', 'Weight Type', 'Transfer',
    'Vehicle', 'Material / Product', 'Gross', 'Tare', 'Deduction', 'Net', 'Price',
    'Sector', 'User', 'Status'
  ];
  const groups = {
    3: ['Customer', 'Vendor'],
    7: ['Vehicle number', 'Vehicle type'],
    8: ['Material', 'Product type']
  };
  const totals = { Gross: 0, Tare: 0, Deduction: 0, Net: 0, Amount: 0 };
  const reportRows = rows.map((row, index) => {
    const gross = Number(row.gross_weight || 0);
    const tare = Number(row.tare_weight || 0);
    const deduction = Number(row.deduction || 0);
    const net = calcNet(row);
    totals.Gross += gross;
    totals.Tare += tare;
    totals.Deduction += deduction;
    totals.Net += net;
    totals.Amount += Number(row.amount || 0);

    return [
      start + index, row.id,
      row.created_at ? new Date(row.created_at).toLocaleDateString('en-GB') : '',
      [row.customer_name, row.vendor_name],
      row.transaction_id, row.weight_type, row.transfer_type,
      [row.vehicle_no, row.vehicle_type],
      [row.material, row.productType],
      fmt2(gross), fmt2(tare), fmt2(deduction), fmt2(net), fmt2(row.price ?? row.unit_price),
      row.sector_name, row.username, row.status
    ].map(value => Array.isArray(value) ? value.map(field => String(field ?? '')) : String(value ?? ''));
  });
  const filterNotes = Object.entries(getFilterSummary(filters))
    .filter(([, value]) => value !== 'All')
    .map(([key, value]) => `${key.replaceAll('_', ' ')}: ${value}`);
  const notes = [
    ...filterNotes,
    Object.entries(totals).map(([key, value]) => `${key}: ${fmt2(value)}`).join(' · ')
  ];
  return {
    title,
    columns,
    groups,
    rows: reportRows,
    notes,
    filename: 'weight-transactions.pdf',
  };
}

function previewTransactionReport(rows, title, start = 1, filters = null) {
  window.dispatchEvent(new CustomEvent('weighhub:print-report', {
    detail: buildTransactionReport(rows, title, start, filters)
  }));
}

function showWeightPrintOptions(table, trigger) {
  const modal = document.querySelector('[data-large-print-options]');
  const info = table.page.info();
  modal.querySelector('[data-large-print-count]').textContent = Number(info.recordsDisplay).toLocaleString();
  const currentFrom = Math.max(1, info.start + 1);
  const currentTo = Math.max(1, info.end);
  modal.querySelector('[data-large-print-from]').value = currentFrom;
  modal.querySelector('[data-large-print-to]').value = currentTo;
  modal.dataset.total = info.recordsDisplay;
  modal.dataset.currentFrom = currentFrom;
  modal.dataset.currentTo = currentTo;
  modal.dataset.triggerId = trigger.id;
  modal.querySelector('[data-large-print-error]').textContent = '';
  modal.hidden = false;
  modal.querySelector('[data-large-print-scope]').focus();
}

function closeWeightPrintOptions() {
  const modal = document.querySelector('[data-large-print-options]');
  if (modal.hidden) return;
  modal.hidden = true;
  document.getElementById(modal.dataset.triggerId || 'btnPrintTransactions')?.focus();
}

document.addEventListener('change', event => {
  if (!event.target.matches('[data-large-print-scope]')) return;
  document.querySelector('[data-large-print-range]').hidden = event.target.value !== 'range';
});
document.addEventListener('click', event => {
  if (event.target.closest('[data-large-print-close]')) closeWeightPrintOptions();
});
document.addEventListener('keydown', event => {
  const modal = document.querySelector('[data-large-print-options]');
  if (event.key === 'Escape' && modal && !modal.hidden) closeWeightPrintOptions();
});
document.querySelector('[data-large-print-form]').addEventListener('submit', event => {
  event.preventDefault();
  const modal = document.querySelector('[data-large-print-options]');
  const scope = modal.querySelector('[data-large-print-scope]').value;
  const total = Number(modal.dataset.total || 0);
  const currentFrom = Number(modal.dataset.currentFrom || 1);
  const currentTo = Number(modal.dataset.currentTo || currentFrom);
  const from = scope === 'all' ? 1 : scope === 'current' ? currentFrom : Number(modal.querySelector('[data-large-print-from]').value);
  const to = scope === 'all' ? total : scope === 'current' ? currentTo : Number(modal.querySelector('[data-large-print-to]').value);
  const error = modal.querySelector('[data-large-print-error]');
  if (!Number.isInteger(from) || !Number.isInteger(to) || from < 1 || to < from || to > total) {
    error.textContent = `Enter a range from 1 to ${total.toLocaleString()}.`;
    return;
  }
  const limit = Number(modal.querySelector('[data-large-print-size]').value);
  modal.hidden = true;
  window.dispatchEvent(new CustomEvent('weighhub:print-large-batch', { detail: {
    title: 'Weight Transactions', filename: 'weight-transactions.pdf', from, to, limit,
    filters: { ...appliedWeightFilters },
    transformData: (rows, payload) => buildTransactionReport(rows, 'Weight Transactions', payload.start || from, appliedWeightFilters),
  }}));
});

$(function () {
  // existing DataTable init এর পরে এই table variable use হবে
});

</script>

<!-- Photo modal opener (zoom-enabled) — keep just this one -->
<script>
  let Z = { scale:1, x:0, y:0, container:null, img:null };
  function applyZoom(){ if(!Z.img) return; Z.img.style.transform=`translate(${Z.x}px, ${Z.y}px) scale(${Z.scale})`; }
  function resetZoom(){ Z.scale=1; Z.x=0; Z.y=0; applyZoom(); }
  function bindZoomEvents(c){
    let isDown=false,sx=0,sy=0,tx=0,ty=0;
    c.addEventListener('mousedown',e=>{isDown=true;c.classList.add('dragging');sx=e.clientX;sy=e.clientY;tx=Z.x;ty=Z.y;});
    window.addEventListener('mouseup',()=>{isDown=false;c.classList.remove('dragging');});
    window.addEventListener('mousemove',e=>{ if(!isDown) return; Z.x=tx+(e.clientX-sx); Z.y=ty+(e.clientY-sy); applyZoom(); });
    c.addEventListener('wheel',e=>{e.preventDefault(); const d=-Math.sign(e.deltaY)*0.15; Z.scale=Math.min(6,Math.max(1,Z.scale+d)); applyZoom(); },{passive:false});
    c.addEventListener('dblclick',()=>{ Z.scale = (Z.scale>1.2)?1:2.5; Z.x=0; Z.y=0; applyZoom(); });
  }
  function buildCarouselSlides(list){
    const $inner = $('#photoCarouselInner').empty();
    list.forEach((p,i)=>$inner.append(
      `<div class="carousel-item ${i===0?'active':''}">
        <div class="zoom-container"><img src="${p.url}" class="zoom-img" alt="photo ${i+1}"></div>
        ${p.mode?`<div class="carousel-caption d-none d-md-block"><span class="badge bg-dark">${String(p.mode).toUpperCase()}</span></div>`:''}
      </div>`
    ));
    document.querySelectorAll('#photoCarouselInner .zoom-container').forEach(bindZoomEvents);
    const s=document.querySelector('#photoCarouselInner .carousel-item.active');
    if(s){ Z.container=s.querySelector('.zoom-container'); Z.img=s.querySelector('.zoom-img'); resetZoom(); }
  }
  const photoModalEl=document.getElementById('photoModal');
  const photoModal=bootstrap.Modal.getOrCreateInstance(photoModalEl,{backdrop:true,keyboard:true,focus:true});
  $(document).on('click','.view-photos, .open-photos, .thumb-xxs',function(e){
    e.preventDefault();
    const payload=$(this).attr('data-photos')||$(this).closest('[data-photos]').attr('data-photos');
    let arr; try{arr=JSON.parse(payload||'[]')}catch{arr=[]}
    if(!arr.length) arr=[{url:'https://picsum.photos/id/1011/1600/900'}];
    buildCarouselSlides(arr); photoModal.show();
  });
  photoModalEl.addEventListener('hidden.bs.modal',()=>{
    $('#photoCarouselInner').empty(); Z={scale:1,x:0,y:0,container:null,img:null};
  });
  document.addEventListener('click',e=>{
    if (e.target.id==='zoomInBtn'){ Z.scale=Math.min(6,Z.scale+0.25); applyZoom(); }
    if (e.target.id==='zoomOutBtn'){ Z.scale=Math.max(1,Z.scale-0.25); applyZoom(); }
    if (e.target.id==='zoomResetBtn'){ resetZoom(); }
    if (e.target.id==='fullToggleBtn'){ document.querySelector('#photoModal .modal-dialog').classList.toggle('modal-fullscreen'); }
  });
</script>



@endpush

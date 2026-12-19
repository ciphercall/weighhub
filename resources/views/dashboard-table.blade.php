<!doctype html>
<html lang="en" class="light-theme">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{ asset('assets/images/weighhub-icon.png') }}" type="image/png" sizes="96x96">
  <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/bootstrap-extended.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css">
  <link href="{{ asset('assets/css/pace.min.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/dark-theme.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/light-theme.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/semi-dark.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/header-colors.css') }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/dashboard-table.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/dashboard-sidebar.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/print-preview.css') }}" rel="stylesheet">
  @include('components.theme-head')
  <title>Weight Transactions Table</title>
</head>
<body>
  <div class="wrapper dashboard-shell">
    @include('components.dashboard-header')
    @include('components.dashboard-sidebar')
    <main class="page-content transactions-content">
      <section class="transactions-page" aria-labelledby="transactions-title">
        <header class="transactions-heading">
          <div>
            <p class="transactions-brand">WeighHub</p>
            <h1 id="transactions-title">Weight Transactions</h1>
          </div>
          <p class="transactions-total"><strong data-transactions-total>{{ number_format($transactions->total()) }}</strong> transactions</p>
        </header>

        <div class="transactions-card">
          <form method="GET" action="{{ route('dashboard-table') }}" class="transactions-toolbar">
            <input type="hidden" name="per_page" value="{{ $transactions->perPage() }}">
            <div class="transactions-search">
              <label class="visually-hidden" for="transaction-search">Search transactions</label>
              <i class="bi bi-search" aria-hidden="true"></i>
              <input id="transaction-search" type="text" name="search" value="{{ $search ?? '' }}"
                placeholder="Transaction ID, vehicle, customer or vendor">
            </div>
            <button type="submit">Search</button>
            <div class="transactions-refresh-feedback" role="status" aria-live="polite">
              @include('components.wave-loader', ['class' => 'transactions-refresh-loader', 'hidden' => true])
              <span data-transactions-refresh-status></span>
            </div>
            <div class="transactions-toolbar-actions">
              <button class="transactions-preview-button" type="button" data-preview-table="weight-table"
                data-report-title="Weight Transactions — Current Page" data-report-search="{{ $search ?? '' }}"
                aria-controls="print-preview" aria-expanded="false"
                @disabled($transactions->isEmpty())>Print Preview</button>
              <button class="transactions-refresh-button" type="button" data-refresh-transactions
                data-latest-id="{{ $latestId }}" data-refresh-url="{{ route('dashboard-table', [
                  'search' => $search,
                  'per_page' => $transactions->perPage(),
                  'page' => $transactions->currentPage(),
                ]) }}" aria-controls="weight-table" aria-label="Load new transactions" title="Load new transactions">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
              </button>
            </div>
          </form>

          <div id="weight-table-region" data-print-table-region>
            <div class="transactions-scroll" role="region" aria-label="Weight transactions table" tabindex="0">
              <table class="transactions-table" id="weight-table">
                <thead>
                  <tr>
                    <th scope="col">#</th>
                    <th scope="col">Transaction ID</th>
                    <th scope="col">Vehicle No</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Vendor</th>
                    <th scope="col" data-print-group="Net|Gross|Tare">Net Weight (kg)</th>
                    <th scope="col" class="transactions-number">Price</th>
                    <th scope="col" class="transactions-number">Total Amount</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                    <th scope="col" class="transactions-print" data-print-exclude>Print</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($transactions as $key => $transaction)
                    @include('partials.dashboard-table-row', ['number' => $transactions->firstItem() + $key])
                  @empty
                    <tr data-print-exclude data-transactions-empty>
                      <td colspan="11" class="transactions-empty">No transactions found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="transactions-pagination">
              <div class="transactions-page-settings">
                <form method="GET" action="{{ route('dashboard-table') }}" class="transactions-page-size">
                  @if (isset($search) && $search !== '')
                    <input type="hidden" name="search" value="{{ $search }}">
                  @endif
                  <label for="transactions-per-page">Rows per page</label>
                  <select id="transactions-per-page" name="per_page" onchange="this.form.requestSubmit()">
                    @foreach ($pageSizes as $size)
                      <option value="{{ $size }}" @selected($size === $transactions->perPage())>{{ $size }}</option>
                    @endforeach
                  </select>
                </form>
                <p>Showing <span data-transactions-range data-first-row="{{ ($transactions->currentPage() - 1) * $transactions->perPage() + 1 }}">{{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }}</span> of <span data-transactions-total>{{ number_format($transactions->total()) }}</span></p>
              </div>
              <div data-transactions-pagination>
                @if ($transactions->hasPages())
                  {{ $transactions->onEachSide(1)->links() }}
                @endif
              </div>
            </div>
          </div>
          @include('components.print-preview', [
            'tableRegion' => 'weight-table-region',
            'closeInToolbar' => false,
            'batchUrl' => route('dashboard-table.print-data'),
          ])
        </div>
        <section class="large-print-options" data-large-print-options hidden role="dialog" aria-modal="true" aria-labelledby="large-print-title">
          <button class="large-print-backdrop" type="button" data-large-print-close aria-label="Close print options"></button>
          <div class="large-print-panel">
            <header>
              <div class="large-print-icon"><i class="bi bi-printer" aria-hidden="true"></i></div>
              <div><p>Large dataset</p><h2 id="large-print-title">Print transactions</h2></div>
              <button class="large-print-close" type="button" data-large-print-close aria-label="Close">&times;</button>
            </header>
            <p class="large-print-count"><strong data-large-print-count>0</strong> matching transactions</p>
            <form data-large-print-form>
              <label for="large-print-scope">What do you want to print?</label>
              <select id="large-print-scope" data-large-print-scope>
                <option value="current">Current page</option>
                <option value="range">Record range</option>
                <option value="all">All matching records</option>
              </select>
              <div class="large-print-range" data-large-print-range hidden>
                <label>From record<input type="number" data-large-print-from min="1" value="1" inputmode="numeric"></label>
                <label>To record<input type="number" data-large-print-to min="1" value="500" inputmode="numeric"></label>
              </div>
              <label for="large-print-size">Records per preview</label>
              <select id="large-print-size" data-large-print-size>
                <option value="500">500 records</option>
                <option value="1000">1,000 records</option>
                <option value="2000">2,000 records</option>
              </select>
              <p class="large-print-help">Large print jobs are divided into batches. You can move between batches in the preview.</p>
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
    @include('components.dashboard-footer')
  </div>
  <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('assets/js/pace.min.js') }}"></script>
  <script src="{{ asset('assets/js/dashboard-table-ui.js') }}"></script>
  <script src="{{ asset('assets/js/dashboard-sidebar.js') }}"></script>
  <script type="module" src="{{ asset('assets/js/dashboard-table-refresh.js') }}"></script>
  <script src="{{ asset('assets/js/dashboard-single-print.js') }}"></script>
  <script src="{{ asset('assets/js/dashboard-table-print-options.js') }}"></script>
</body>
</html>

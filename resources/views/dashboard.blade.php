@extends('layouts.dashboard')

@section('title', 'Scale Dashboard')
@section('skip-dashboard-initializers', '1')

@section('content')
<main class="page-content scale-dashboard">
  <form class="scale-date-filter" method="GET" action="{{ route('dashboard') }}" aria-label="Filter dashboard by date">
    <div class="scale-date-filter-heading">
      <span class="scale-date-filter-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
      <div><strong>Choose date range</strong><small>Filter dashboard charts and transaction totals</small></div>
    </div>
    <div class="scale-date-range" role="group" aria-label="Date range">
      <label class="scale-date-input"><span>From</span><input type="date" name="from" value="{{ request('from', $fromDate) }}" required></label>
      <span class="scale-date-range-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
      <label class="scale-date-input"><span>To</span><input type="date" name="to" value="{{ request('to', $toDate) }}" required></label>
    </div>
    <div class="scale-date-actions">
      <button type="submit" class="scale-date-apply"><i class="bi bi-funnel" aria-hidden="true"></i> Apply</button>
      <a href="{{ route('dashboard') }}" class="scale-date-reset">Reset</a>
    </div>
    @if($errors->has('from') || $errors->has('to'))
      <p class="scale-date-error" role="alert">{{ $errors->first('from') ?: $errors->first('to') }}</p>
    @endif
  </form>

  <section class="scale-dashboard-stats" aria-label="Selected date range overview">
    <article class="scale-stat-card">
      <span class="scale-stat-icon scale-stat-icon-teal"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i></span>
      <div><p>Transactions in range</p><strong>{{ number_format($transactionCount) }}</strong><small>{{ $chartPeriod }}</small></div>
    </article>
    <article class="scale-stat-card">
      <span class="scale-stat-icon scale-stat-icon-blue"><i class="bi bi-speedometer2" aria-hidden="true"></i></span>
      <div><p>Net weight in range</p><strong>{{ number_format($netWeight, 2) }} <em>kg</em></strong><small>{{ $chartPeriod }}</small></div>
    </article>
    <article class="scale-stat-card">
      <span class="scale-stat-icon scale-stat-icon-violet"><i class="bi bi-people" aria-hidden="true"></i></span>
      <div><p>Customers</p><strong>{{ number_format($customerCount) }}</strong><small>Active directory records</small></div>
    </article>
    <article class="scale-stat-card">
      <span class="scale-stat-icon scale-stat-icon-amber"><i class="bi bi-truck" aria-hidden="true"></i></span>
      <div><p>Vendors</p><strong>{{ number_format($vendorCount) }}</strong><small>Active directory records</small></div>
    </article>
  </section>

  <section class="scale-dashboard-charts" aria-label="Weighing analytics">
    <article class="scale-panel scale-panel-trend">
      <header class="scale-panel-header">
        <div><h2>Monthly weighing activity</h2><p>Transactions and net weight · {{ $chartPeriod }}</p></div>
        <span class="scale-panel-mark"><i class="bi bi-graph-up" aria-hidden="true"></i></span>
      </header>
      <div id="weighing-trend-chart" class="scale-chart" aria-label="Monthly weighing activity chart"></div>
    </article>
    <article class="scale-panel">
      <header class="scale-panel-header">
        <div><h2>Transaction status</h2><p>{{ $chartPeriod }}</p></div>
        <span class="scale-panel-mark"><i class="bi bi-pie-chart" aria-hidden="true"></i></span>
      </header>
      <div id="weighing-status-chart" class="scale-chart scale-chart-donut" aria-label="Transaction status chart"></div>
    </article>
    <article class="scale-panel scale-panel-materials">
      <header class="scale-panel-header">
        <div><h2>Top materials</h2><p>Most weighed materials · {{ $chartPeriod }}</p></div>
        <span class="scale-panel-mark"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
      </header>
      <div id="weighing-material-chart" class="scale-chart" aria-label="Top materials chart"></div>
    </article>
  </section>

  <section class="scale-panel scale-recent-panel">
    <header class="scale-panel-header">
      <div><h2>Transactions in range</h2><p>{{ $chartPeriod }}</p></div>
      <a href="{{ route('dashboard-table') }}">All transactions <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </header>
    <div class="table-responsive">
      <table class="table scale-recent-table mb-0">
        <thead><tr><th>Transaction</th><th>Vehicle</th><th>Customer / Vendor</th><th>Material</th><th>Net weight</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          @forelse($recentTransactions as $transaction)
            @php($statusClass = strtolower((string) $transaction->status))
            <tr>
              <td class="scale-txn-id">{{ $transaction->transaction_id ?: $transaction->id }}</td>
              <td>{{ $transaction->vehicle_no ?: '—' }}</td>
              <td>{{ $transaction->customer_name ?: ($transaction->vendor_name ?: '—') }}</td>
              <td>{{ $transaction->material ?: '—' }}</td>
              <td class="scale-weight-cell">{{ number_format((float) $transaction->real_net, 2) }} kg</td>
              <td><span class="scale-status-badge scale-status-{{ preg_replace('/[^a-z0-9_-]/', '', $statusClass) }}">{{ $transaction->status ?: 'Unknown' }}</span></td>
              <td>{{ $transaction->created_at ? \Illuminate\Support\Carbon::parse($transaction->created_at)->format('d M Y, H:i') : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="scale-empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>No weighing transactions found.</span></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/scale-dashboard.css') }}?v={{ filemtime(public_path('assets/css/scale-dashboard.css')) }}">
@endpush

@push('scripts')
<script src="{{ asset('assets/plugins/apexcharts-bundle/js/apexcharts.min.js') }}"></script>
<script>
window.scaleDashboardData = {
  months: @json($monthLabels),
  transactions: @json($monthlyTransactions),
  netWeight: @json($monthlyNetWeight),
  statuses: @json($statusLabels),
  statusCounts: @json($statusCounts),
  materials: @json($materialLabels),
  materialCounts: @json($materialCounts)
};
</script>
<script src="{{ asset('assets/js/scale-dashboard.js') }}?v={{ filemtime(public_path('assets/js/scale-dashboard.js')) }}"></script>
@endpush

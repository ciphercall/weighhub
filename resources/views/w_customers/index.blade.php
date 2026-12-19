@extends('layouts.dashboard')
@section('title', 'Customers')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page" aria-labelledby="customers-title">
    <header class="vendors-hero">
      <div class="vendors-heading">
        <p>Master data</p>
        <h1 id="customers-title">Customers</h1>
        <span>Browse and manage your customer directory</span>
      </div>
      <div class="vendors-hero-actions">
        <div class="vendors-total"><strong>{{ number_format($customers->total()) }}</strong><span>customers</span></div>
        <a href="{{ route('w_customers.create') }}" class="vendors-create-button">
          <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add Customer</span>
        </a>
      </div>
    </header>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendors-card" aria-label="Customer list">
      <form method="GET" action="{{ route('w_customers.index') }}" class="vendors-toolbar">
        <label class="vendors-search" for="customer-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input id="customer-search" type="search" name="s" value="{{ request('s') }}"
                 placeholder="Search by customer name, ID or phone" autocomplete="off">
        </label>
        <button type="submit" class="vendors-search-button"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
        @if(request()->filled('s'))
          <a href="{{ route('w_customers.index') }}" class="vendors-reset-button">Reset</a>
        @endif
      </form>

      <div class="vendors-table-scroll" role="region" aria-label="Customers table" tabindex="0">
        <table class="vendors-table">
          <thead>
            <tr>
              <th scope="col" class="vendors-number">#</th>
              <th scope="col">Customer ID</th>
              <th scope="col">Old Customer ID</th>
              <th scope="col">Customer Name</th>
              <th scope="col">Name (Bangla)</th>
              <th scope="col">Phone</th>
              <th scope="col">Address</th>
              <th scope="col" class="vendors-actions-heading">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($customers as $i => $customer)
              <tr>
                <td class="vendors-number">{{ $customers->firstItem() + $i }}</td>
                <td><span class="vendor-id">{{ $customer->cId ?: '—' }}</span></td>
                <td class="vendors-muted">{{ $customer->oldcId ?: '—' }}</td>
                <td class="vendor-name">{{ $customer->cName ?: '—' }}</td>
                <td>{{ $customer->cNameBangla ?: '—' }}</td>
                <td class="vendor-phone">{{ $customer->phone ?: '—' }}</td>
                <td class="vendors-long-text" title="{{ $customer->address }}">{{ $customer->address ? Str::limit($customer->address, 48) : '—' }}</td>
                <td>
                  <div class="vendor-row-actions">
                    <a href="{{ route('w_customers.show', $customer->id) }}" class="vendor-action vendor-action-view" aria-label="View customer" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                    <a href="{{ route('w_customers.edit', $customer->id) }}" class="vendor-action vendor-action-edit" aria-label="Edit customer" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <form action="{{ route('w_customers.destroy', $customer->id) }}" method="POST" data-confirm-delete>
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="vendor-action vendor-action-delete" aria-label="Delete customer" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="vendors-empty">
                  <span class="vendors-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                  <strong>{{ request()->filled('s') ? 'No matching customers' : 'No customers yet' }}</strong>
                  <span>{{ request()->filled('s') ? 'Try another search term.' : 'Add a customer to start building your directory.' }}</span>
                  @if(!request()->filled('s'))
                    <a href="{{ route('w_customers.create') }}" class="vendors-empty-link">Add first customer</a>
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <footer class="vendors-pagination customers-pagination">
        <div class="customers-page-settings">
          <form method="GET" action="{{ route('w_customers.index') }}" class="customers-page-size">
            @if(request()->filled('s'))
              <input type="hidden" name="s" value="{{ request('s') }}">
            @endif
            <label for="customers-per-page">Rows per page</label>
            <select id="customers-per-page" name="per_page" onchange="this.form.requestSubmit()">
              @foreach($pageSizes as $size)
                <option value="{{ $size }}" @selected($size === $customers->perPage())>{{ $size }}</option>
              @endforeach
            </select>
          </form>
          <p>Showing <strong>{{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }}</strong> of <strong>{{ number_format($customers->total()) }}</strong></p>
        </div>
        <div class="customers-page-links">
          @if($customers->hasPages())
            {{ $customers->onEachSide(1)->links('pagination::bootstrap-5') }}
          @else
            <nav aria-label="Customer pagination">
              <ul class="pagination">
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">‹</span></li>
                <li class="page-item active" aria-current="page"><span class="page-link">1</span></li>
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">›</span></li>
              </ul>
            </nav>
          @endif
        </div>
      </footer>
    </section>
  </section>
</main>
@include('components.confirm-delete-dialog')
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/confirm-delete.css') }}?v={{ filemtime(public_path('assets/css/confirm-delete.css')) }}">
@endpush

@push('scripts')
<script src="{{ asset('assets/js/confirm-delete.js') }}?v={{ filemtime(public_path('assets/js/confirm-delete.js')) }}"></script>
@endpush

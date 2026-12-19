@extends('layouts.dashboard')
@section('title', 'Vendors')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page" aria-labelledby="vendors-title">
    <header class="vendors-hero">
      <div class="vendors-heading">
        <p>Master data</p>
        <h1 id="vendors-title">Vendors</h1>
        <span>Browse and manage your vendor directory</span>
      </div>
      <div class="vendors-hero-actions">
        <div class="vendors-total"><strong>{{ number_format($vendors->total()) }}</strong><span>vendors</span></div>
        <a href="{{ route('w_vendors.create') }}" class="vendors-create-button">
          <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add Vendor</span>
        </a>
      </div>
    </header>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendors-card" aria-label="Vendor list">
      <form method="GET" action="{{ route('w_vendors.index') }}" class="vendors-toolbar">
        <label class="vendors-search" for="vendor-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input id="vendor-search" type="search" name="s" value="{{ request('s') }}"
                 placeholder="Search by vendor name, ID or phone" autocomplete="off">
        </label>
        <button type="submit" class="vendors-search-button"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
        @if(request()->filled('s'))
          <a href="{{ route('w_vendors.index') }}" class="vendors-reset-button">Reset</a>
        @endif
        <div class="vendors-toolbar-meta">
          <span>Showing <strong>{{ $vendors->firstItem() ?? 0 }}–{{ $vendors->lastItem() ?? 0 }}</strong> of <strong>{{ number_format($vendors->total()) }}</strong></span>
        </div>
      </form>

      <div class="vendors-table-scroll" role="region" aria-label="Vendors table" tabindex="0">
        <table class="vendors-table">
          <thead>
            <tr>
              <th scope="col" class="vendors-number">#</th>
              <th scope="col">Vendor ID</th>
              <th scope="col">Old Vendor ID</th>
              <th scope="col">Vendor Name</th>
              <th scope="col">Name (Bangla)</th>
              <th scope="col">Phone</th>
              <th scope="col">Address</th>
              <th scope="col">Note</th>
              <th scope="col" class="vendors-actions-heading">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($vendors as $i => $vendor)
              <tr>
                <td class="vendors-number">{{ $vendors->firstItem() + $i }}</td>
                <td><span class="vendor-id">{{ $vendor->vId ?: '—' }}</span></td>
                <td class="vendors-muted">{{ $vendor->oldvId ?: '—' }}</td>
                <td class="vendor-name">{{ $vendor->vName ?: '—' }}</td>
                <td>{{ $vendor->vNamebangla ?: '—' }}</td>
                <td class="vendor-phone">{{ $vendor->phone ?: '—' }}</td>
                <td class="vendors-long-text" title="{{ $vendor->address }}">{{ $vendor->address ? Str::limit($vendor->address, 42) : '—' }}</td>
                <td class="vendors-long-text vendors-muted" title="{{ $vendor->note }}">{{ $vendor->note ? Str::limit($vendor->note, 36) : '—' }}</td>
                <td>
                  <div class="vendor-row-actions">
                    <a href="{{ route('w_vendors.show', $vendor->id) }}" class="vendor-action vendor-action-view" aria-label="View vendor" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                    <a href="{{ route('w_vendors.edit', $vendor->id) }}" class="vendor-action vendor-action-edit" aria-label="Edit vendor" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <form action="{{ route('w_vendors.destroy', $vendor->id) }}" method="POST" data-confirm-delete>
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="vendor-action vendor-action-delete" aria-label="Delete vendor" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="vendors-empty">
                  <span class="vendors-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                  <strong>{{ request()->filled('s') ? 'No matching vendors' : 'No vendors yet' }}</strong>
                  <span>{{ request()->filled('s') ? 'Try another search term.' : 'Add a vendor to start building your directory.' }}</span>
                  @if(!request()->filled('s'))
                    <a href="{{ route('w_vendors.create') }}" class="vendors-empty-link">Add first vendor</a>
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($vendors->hasPages())
        <footer class="vendors-pagination">{{ $vendors->links('pagination::bootstrap-5') }}</footer>
      @endif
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

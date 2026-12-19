@extends('layouts.dashboard')
@section('title', 'Materials')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page" aria-labelledby="materials-title">
    <header class="vendors-hero">
      <div class="vendors-heading">
        <p>Master data</p>
        <h1 id="materials-title">Materials</h1>
        <span>Browse and manage your materials directory</span>
      </div>
      <div class="vendors-hero-actions">
        <div class="vendors-total"><strong>{{ number_format($materials->total()) }}</strong><span>materials</span></div>
        <a href="{{ route('w_materials.create') }}" class="vendors-create-button">
          <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add Material</span>
        </a>
      </div>
    </header>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendors-card" aria-label="Material list">
      <form method="GET" action="{{ route('w_materials.index') }}" class="vendors-toolbar">
        <label class="vendors-search" for="material-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input id="material-search" type="search" name="s" value="{{ request('s') }}"
                 placeholder="Search by material name, ID or category" autocomplete="off">
        </label>
        <button type="submit" class="vendors-search-button"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
        @if(request()->filled('s'))
          <a href="{{ route('w_materials.index') }}" class="vendors-reset-button">Reset</a>
        @endif
      </form>

      <div class="vendors-table-scroll" role="region" aria-label="Materials table" tabindex="0">
        <table class="vendors-table">
          <thead>
            <tr>
              <th scope="col" class="vendors-number">#</th>
              <th scope="col">Material ID</th>
              <th scope="col">Old Material ID</th>
              <th scope="col">Material Name</th>
              <th scope="col">Name (Bangla)</th>
              <th scope="col">Category</th>
              <th scope="col">Note</th>
              <th scope="col" class="vendors-actions-heading">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($materials as $i => $material)
              <tr>
                <td class="vendors-number">{{ $materials->firstItem() + $i }}</td>
                <td><span class="vendor-id">{{ $material->mId ?: '—' }}</span></td>
                <td class="vendors-muted">{{ $material->oldmId ?: '—' }}</td>
                <td class="vendor-name">{{ $material->mName ?: '—' }}</td>
                <td>{{ $material->mNameBangla ?: '—' }}</td>
                <td>{{ $material->categoryType ?: '—' }}</td>
                <td class="vendors-long-text vendors-muted" title="{{ $material->note }}">{{ $material->note ? Str::limit($material->note, 42) : '—' }}</td>
                <td>
                  <div class="vendor-row-actions">
                    <a href="{{ route('w_materials.show', $material->id) }}" class="vendor-action vendor-action-view" aria-label="View material" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                    <a href="{{ route('w_materials.edit', $material->id) }}" class="vendor-action vendor-action-edit" aria-label="Edit material" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <form action="{{ route('w_materials.destroy', $material->id) }}" method="POST" data-confirm-delete>
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="vendor-action vendor-action-delete" aria-label="Delete material" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="vendors-empty">
                  <span class="vendors-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                  <strong>{{ request()->filled('s') ? 'No matching materials' : 'No materials yet' }}</strong>
                  <span>{{ request()->filled('s') ? 'Try another search term.' : 'Add a material to start building your directory.' }}</span>
                  @if(!request()->filled('s'))
                    <a href="{{ route('w_materials.create') }}" class="vendors-empty-link">Add first material</a>
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <footer class="vendors-pagination customers-pagination">
        <div class="customers-page-settings">
          <form method="GET" action="{{ route('w_materials.index') }}" class="customers-page-size">
            @if(request()->filled('s'))
              <input type="hidden" name="s" value="{{ request('s') }}">
            @endif
            <label for="materials-per-page">Rows per page</label>
            <select id="materials-per-page" name="per_page" onchange="this.form.requestSubmit()">
              @foreach($pageSizes as $size)
                <option value="{{ $size }}" @selected($size === $materials->perPage())>{{ $size }}</option>
              @endforeach
            </select>
          </form>
          <p>Showing <strong>{{ $materials->firstItem() ?? 0 }}–{{ $materials->lastItem() ?? 0 }}</strong> of <strong>{{ number_format($materials->total()) }}</strong></p>
        </div>
        <div class="customers-page-links">
          @if($materials->hasPages())
            {{ $materials->onEachSide(1)->links('pagination::bootstrap-5') }}
          @else
            <nav aria-label="Material pagination">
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

@extends('layouts.dashboard')
@section('title', 'Edit Vendor')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page" aria-labelledby="vendor-form-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_vendors.index') }}"><i class="bi bi-truck" aria-hidden="true"></i> Vendors</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Edit vendor</span>
    </nav>

    <form action="{{ route('w_vendors.update', $vendor->id) }}" method="POST" class="vendor-form-card">
      @method('PUT')
      <div class="vendor-form-intro">
        <div class="vendor-form-intro-icon"><i class="bi bi-building" aria-hidden="true"></i></div>
        <div>
          <h2 id="vendor-form-title">Vendor information</h2>
          <p>Editing vendor #{{ $vendor->id }} · {{ $vendor->vName }}</p>
        </div>
        <div class="vendor-form-intro-actions">
          <a href="{{ route('w_vendors.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to vendors</a>
          <span class="vendor-required-note"><b>*</b> Required field</span>
        </div>
      </div>
      <div class="vendor-form-body">
        @include('w_vendors._form', ['vendor' => $vendor])
      </div>
      <footer class="vendor-form-actions">
        <a href="{{ route('w_vendors.index') }}" class="vendor-cancel-button">Cancel</a>
        <button type="submit" class="vendor-save-button"><i class="bi bi-check2" aria-hidden="true"></i> Update Vendor</button>
      </footer>
    </form>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

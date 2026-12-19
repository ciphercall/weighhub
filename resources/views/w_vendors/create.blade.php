@extends('layouts.dashboard')
@section('title', 'Create Vendor')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page" aria-labelledby="vendor-form-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_vendors.index') }}"><i class="bi bi-truck" aria-hidden="true"></i> Vendors</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Add vendor</span>
    </nav>

    <form action="{{ route('w_vendors.store') }}" method="POST" class="vendor-form-card">
      <div class="vendor-form-intro">
        <div class="vendor-form-intro-icon"><i class="bi bi-building" aria-hidden="true"></i></div>
        <div>
          <h2>Vendor information</h2>
          <p>Add contact and identification details below.</p>
        </div>
        <div class="vendor-form-intro-actions">
          <a href="{{ route('w_vendors.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to vendors</a>
          <span class="vendor-required-note"><b>*</b> Required field</span>
        </div>
      </div>
      <div class="vendor-form-body">
        @include('w_vendors._form', ['vendor' => null])
      </div>
      <footer class="vendor-form-actions">
        <a href="{{ route('w_vendors.index') }}" class="vendor-cancel-button">Cancel</a>
        <button type="submit" class="vendor-save-button"><i class="bi bi-check2" aria-hidden="true"></i> Save Vendor</button>
      </footer>
    </form>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

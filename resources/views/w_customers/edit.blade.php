@extends('layouts.dashboard')
@section('title', 'Edit Customer')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page" aria-labelledby="customer-form-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_customers.index') }}"><i class="bi bi-people" aria-hidden="true"></i> Customers</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Edit customer</span>
    </nav>

    <form action="{{ route('w_customers.update', $customer->id) }}" method="POST" class="vendor-form-card">
      @method('PUT')
      <div class="vendor-form-intro">
        <div class="vendor-form-intro-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
        <div>
          <h2 id="customer-form-title">Customer information</h2>
          <p>Editing customer #{{ $customer->id }} · {{ $customer->cName }}</p>
        </div>
        <div class="vendor-form-intro-actions">
          <a href="{{ route('w_customers.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to customers</a>
          <span class="vendor-required-note"><b>*</b> Required field</span>
        </div>
      </div>
      <div class="vendor-form-body">
        @include('w_customers._form', ['customer' => $customer])
      </div>
      <footer class="vendor-form-actions">
        <a href="{{ route('w_customers.index') }}" class="vendor-cancel-button">Cancel</a>
        <button type="submit" class="vendor-save-button"><i class="bi bi-check2" aria-hidden="true"></i> Update Customer</button>
      </footer>
    </form>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

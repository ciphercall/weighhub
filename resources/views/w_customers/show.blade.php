@extends('layouts.dashboard')
@section('title', 'Customer Details')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page vendor-details-page" aria-labelledby="customer-details-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_customers.index') }}"><i class="bi bi-people" aria-hidden="true"></i> Customers</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Customer details</span>
    </nav>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendor-details-card">
      <header class="vendor-details-header">
        <div class="vendor-form-intro-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
        <div class="vendor-details-heading">
          <p>Master data · Customers</p>
          <h1 id="customer-details-title">{{ $customer->cName }}</h1>
          <span>Customer record <strong>#{{ $customer->id }}</strong></span>
        </div>
        <div class="vendor-details-actions">
          <a href="{{ route('w_customers.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to customers</a>
          <a href="{{ route('w_customers.edit', $customer->id) }}" class="vendor-save-button"><i class="bi bi-pencil" aria-hidden="true"></i> Edit customer</a>
        </div>
      </header>

      <dl class="vendor-details-grid">
        <div class="vendor-detail-item"><dt>Customer ID</dt><dd>{{ $customer->cId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Old customer ID</dt><dd>{{ $customer->oldcId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name</dt><dd>{{ $customer->cName ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name (Bangla)</dt><dd>{{ $customer->cNameBangla ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Phone</dt><dd>{{ $customer->phone ?: '—' }}</dd></div>
        <div class="vendor-detail-item vendor-detail-wide"><dt>Address</dt><dd>{{ $customer->address ?: '—' }}</dd></div>
        <div class="vendor-detail-item vendor-detail-wide"><dt>Note</dt><dd>{{ $customer->note ?: '—' }}</dd></div>
      </dl>
    </section>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

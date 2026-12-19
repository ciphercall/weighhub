@extends('layouts.dashboard')
@section('title', 'Vendor Details')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page vendor-details-page" aria-labelledby="vendor-details-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_vendors.index') }}"><i class="bi bi-truck" aria-hidden="true"></i> Vendors</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Vendor details</span>
    </nav>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendor-details-card">
      <header class="vendor-details-header">
        <div class="vendor-form-intro-icon"><i class="bi bi-building" aria-hidden="true"></i></div>
        <div class="vendor-details-heading">
          <p>Master data · Vendors</p>
          <h1 id="vendor-details-title">{{ $vendor->vName }}</h1>
          <span>Vendor record <strong>#{{ $vendor->id }}</strong></span>
        </div>
        <div class="vendor-details-actions">
          <a href="{{ route('w_vendors.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to vendors</a>
          <a href="{{ route('w_vendors.edit', $vendor->id) }}" class="vendor-save-button"><i class="bi bi-pencil" aria-hidden="true"></i> Edit vendor</a>
        </div>
      </header>

      <dl class="vendor-details-grid">
        <div class="vendor-detail-item"><dt>Vendor ID</dt><dd>{{ $vendor->vId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Old vendor ID</dt><dd>{{ $vendor->oldvId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name</dt><dd>{{ $vendor->vName ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name (Bangla)</dt><dd>{{ $vendor->vNamebangla ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Phone</dt><dd>{{ $vendor->phone ?: '—' }}</dd></div>
        <div class="vendor-detail-item vendor-detail-wide"><dt>Address</dt><dd>{{ $vendor->address ?: '—' }}</dd></div>
        <div class="vendor-detail-item vendor-detail-wide"><dt>Note</dt><dd>{{ $vendor->note ?: '—' }}</dd></div>
      </dl>
    </section>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

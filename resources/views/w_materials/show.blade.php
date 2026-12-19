@extends('layouts.dashboard')
@section('title', 'Material Details')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page vendor-details-page" aria-labelledby="material-details-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_materials.index') }}"><i class="bi bi-box-seam" aria-hidden="true"></i> Materials</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Material details</span>
    </nav>

    @if(session('success'))
      <div class="alert alert-success vendors-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="vendor-details-card">
      <header class="vendor-details-header">
        <div class="vendor-form-intro-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
        <div class="vendor-details-heading">
          <p>Master data · Materials</p>
          <h1 id="material-details-title">{{ $material->mName }}</h1>
          <span>Material record <strong>#{{ $material->id }}</strong></span>
        </div>
        <div class="vendor-details-actions">
          <a href="{{ route('w_materials.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to materials</a>
          <a href="{{ route('w_materials.edit', $material->id) }}" class="vendor-save-button"><i class="bi bi-pencil" aria-hidden="true"></i> Edit material</a>
        </div>
      </header>

      <dl class="vendor-details-grid">
        <div class="vendor-detail-item"><dt>Material ID</dt><dd>{{ $material->mId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Old material ID</dt><dd>{{ $material->oldmId ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name</dt><dd>{{ $material->mName ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Name (Bangla)</dt><dd>{{ $material->mNameBangla ?: '—' }}</dd></div>
        <div class="vendor-detail-item"><dt>Category</dt><dd>{{ $material->categoryType ?: '—' }}</dd></div>
        <div class="vendor-detail-item vendor-detail-wide"><dt>Note</dt><dd>{{ $material->note ?: '—' }}</dd></div>
      </dl>
    </section>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

@extends('layouts.dashboard')
@section('title', 'Edit Material')

@section('content')
<main class="page-content vendor-content">
  <section class="vendors-page vendor-form-page" aria-labelledby="material-form-title">
    <nav class="vendors-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('w_materials.index') }}"><i class="bi bi-box-seam" aria-hidden="true"></i> Materials</a>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
      <span>Edit material</span>
    </nav>

    <form action="{{ route('w_materials.update', $material->id) }}" method="POST" class="vendor-form-card">
      @method('PUT')
      <div class="vendor-form-intro">
        <div class="vendor-form-intro-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
        <div>
          <h2 id="material-form-title">Material information</h2>
          <p>Editing material #{{ $material->id }} · {{ $material->mName }}</p>
        </div>
        <div class="vendor-form-intro-actions">
          <a href="{{ route('w_materials.index') }}" class="vendor-back-button"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to materials</a>
          <span class="vendor-required-note"><b>*</b> Required field</span>
        </div>
      </div>
      <div class="vendor-form-body">
        @include('w_materials._form', ['material' => $material])
      </div>
      <footer class="vendor-form-actions">
        <a href="{{ route('w_materials.index') }}" class="vendor-cancel-button">Cancel</a>
        <button type="submit" class="vendor-save-button"><i class="bi bi-check2" aria-hidden="true"></i> Update Material</button>
      </footer>
    </form>
  </section>
</main>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/w-vendors.css') }}?v={{ filemtime(public_path('assets/css/w-vendors.css')) }}">
@endpush

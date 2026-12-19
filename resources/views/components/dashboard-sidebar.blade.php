    <aside class="dashboard-sidebar" id="dashboard-sidebar">
      <div class="dashboard-sidebar-header">
        <span class="dashboard-sidebar-brand">
          <img class="dashboard-sidebar-mark" src="{{ asset('assets/images/weighhub-icon.png') }}" width="40" height="40" alt="">
          <span class="dashboard-sidebar-wordmark"><strong>WeighHub</strong></span>
        </span>
        <button class="dashboard-nav-toggle" type="button" data-dashboard-nav-toggle
          aria-label="Expand navigation" aria-controls="dashboard-sidebar" aria-expanded="false">
          <img class="dashboard-sidebar-toggle-logo" src="{{ asset('assets/images/weighhub-icon.png') }}"
            width="36" height="36" alt="">
          <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
        </button>
      </div>
      <nav class="dashboard-nav" aria-label="Dashboard navigation">
        @include('components.dashboard-nav-links')
      </nav>
    </aside>
    <div class="dashboard-nav-backdrop" data-dashboard-nav-close aria-hidden="true"></div>

{{-- Dashboard header extracted from index.html --}}
<header class="top-header">
  <nav class="navbar navbar-expand" aria-label="Dashboard header">
      <button class="dashboard-nav-toggle d-xl-none" type="button" data-dashboard-nav-toggle
        aria-label="Open navigation" aria-controls="dashboard-sidebar" aria-expanded="false">
        <i class="bi bi-list" aria-hidden="true"></i>
      </button>
    <div class="top-navbar d-none d-xl-block">
      <div class="dashboard-header-links" role="group" aria-label="Dashboard pages">
        @include('components.dashboard-nav-links', ['headerLinkMode' => 'primary'])
        <div class="dropdown dashboard-header-more" data-dashboard-more>
          <button class="dashboard-header-more-toggle @if (request()->routeIs('weight_transactions.*', 'w_vendors.*', 'w_customers.*', 'w_materials.*')) is-active @endif" type="button" data-dashboard-more-toggle aria-expanded="false" aria-haspopup="true">
            <i class="bi bi-three-dots" aria-hidden="true"></i><span>More</span><i class="bi bi-chevron-down dashboard-header-more-chevron" aria-hidden="true"></i>
          </button>
          <div class="dropdown-menu dashboard-header-more-menu" id="dashboard-header-more-menu" data-dashboard-more-menu hidden>
            @include('components.dashboard-nav-links', ['headerLinkMode' => 'more'])
          </div>
        </div>
      </div>
    </div>
    <button class="dashboard-search-trigger" type="button" data-navigation-search-trigger
      aria-label="Search navigation" aria-haspopup="dialog" aria-controls="navigation-search" aria-keyshortcuts="Control+K Meta+K">
      <i class="bi bi-search" aria-hidden="true"></i>
      <span>Search navigation…</span>
      <kbd aria-hidden="true">Ctrl K</kbd>
    </button>
    @include('components.dashboard-live-clock', ['clockClass' => 'dashboard-header-live-clock'])
    <div class="dashboard-header-account">
      @include('components.theme-toggle')
      <div class="dashboard-header-session">
        <div class="dashboard-header-profile">
          <i class="bi bi-person-circle" aria-hidden="true"></i>
          <strong>{{ session('user')['name'] ?? 'User' }}</strong>
        </div>
        <a href="{{ route('logout') }}" class="dashboard-header-logout">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span>Logout</span>
        </a>
      </div>
    </div>
    {{-- User menu and notifications omitted for brevity --}}
  </nav>
  @include('components.navigation-search')
</header>
<script src="{{ asset('assets/js/dashboard-header-more.js') }}?v={{ filemtime(public_path('assets/js/dashboard-header-more.js')) }}" defer></script>
<script src="{{ asset('assets/js/dashboard-live-clock.js') }}?v={{ filemtime(public_path('assets/js/dashboard-live-clock.js')) }}" defer></script>

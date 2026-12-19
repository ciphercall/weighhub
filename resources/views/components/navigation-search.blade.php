<dialog class="navigation-search" id="navigation-search" aria-label="Search navigation" data-navigation-search>
  <div class="navigation-search-field">
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="navigation-search-results"
      aria-label="Search pages and navigation" placeholder="Search pages and navigation…" autocomplete="off" autofocus>
    <form method="dialog"><button type="submit" aria-label="Close search"><kbd>Esc</kbd></button></form>
  </div>
  <div class="navigation-search-results" id="navigation-search-results" role="listbox" aria-label="Pages">
    @include('components.dashboard-nav-links', ['searchResults' => true])
  </div>
  <p class="navigation-search-empty" role="status" hidden>No matching pages.</p>
  <div class="navigation-search-hints" aria-hidden="true">
    <span>↑ ↓ Navigate</span>
    <span>Enter to open</span>
  </div>
</dialog>
<script src="{{ asset('assets/js/navigation-search.js') }}" defer></script>

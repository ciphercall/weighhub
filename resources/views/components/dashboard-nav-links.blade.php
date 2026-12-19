@foreach ([
  ['dashboard', 'dashboard', 'speedometer2', 'Scale Dashboard', 'Weighing'],
  ['dashboard-table', 'dashboard-table', 'table', 'Weight Table', 'Weighing'],
  ['weight_transactions.index', 'weight_transactions.*', 'list-check', 'Weight Transactions', 'Weighing'],
  ['w_vendors.index', 'w_vendors.*', 'truck', 'Vendors', 'Master data'],
  ['w_customers.index', 'w_customers.*', 'people', 'Customers', 'Master data'],
  ['w_materials.index', 'w_materials.*', 'box-seam', 'Materials', 'Master data'],
] as [$navigationRoute, $activeRoute, $icon, $label, $group])
  @if (!isset($headerLinkMode) || ($headerLinkMode === 'primary' && $loop->index < 2) || ($headerLinkMode === 'more' && $loop->index >= 2))
  <a class="dashboard-nav-link" href="{{ route($navigationRoute) }}" aria-label="{{ $label }}"
    @if (!empty($searchResults)) id="navigation-search-{{ $loop->index }}" role="option" aria-selected="false" tabindex="-1" @endif
    @if (request()->routeIs($activeRoute)) aria-current="page" @endif>
    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    <span aria-hidden="true">
      {{ $label }}
      @if (!empty($searchResults)) <small>{{ $group }}</small> @endif
      @if (($headerLinkMode ?? null) === 'more') <small class="dashboard-more-group">{{ $group }}</small> @endif
    </span>
    @if (!empty($searchResults)) <i class="bi bi-arrow-right navigation-search-arrow" aria-hidden="true"></i> @endif
  </a>
  @endif
@endforeach

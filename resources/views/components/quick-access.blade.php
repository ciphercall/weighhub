@php
    $quickTiles = [
        ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bi-speedometer2', 'tone' => 'qa-tone-blue', 'current' => request()->routeIs('dashboard')],
        ['label' => 'Weight Table', 'url' => route('dashboard-table'), 'icon' => 'bi-table', 'tone' => 'qa-tone-indigo', 'current' => request()->routeIs('dashboard-table*')],
        ['label' => 'Transactions', 'url' => route('weight_transactions.index'), 'icon' => 'bi-list-ul', 'tone' => 'qa-tone-teal', 'current' => request()->routeIs('weight_transactions.index', 'weight_transactions.show')],
        ['label' => 'New Weighing', 'url' => route('weight_transactions.create'), 'icon' => 'bi-plus-circle', 'tone' => 'qa-tone-green', 'current' => request()->routeIs('weight_transactions.create')],
        ['label' => 'Customers', 'url' => route('w_customers.index'), 'icon' => 'bi-people', 'tone' => 'qa-tone-sky', 'current' => request()->routeIs('w_customers.*')],
        ['label' => 'Vendors', 'url' => route('w_vendors.index'), 'icon' => 'bi-truck', 'tone' => 'qa-tone-rose', 'current' => request()->routeIs('w_vendors.*')],
        ['label' => 'Materials', 'url' => route('w_materials.index'), 'icon' => 'bi-box', 'tone' => 'qa-tone-violet', 'current' => request()->routeIs('w_materials.*')],
        ['label' => 'Pending', 'url' => route('weight_transactions.index', ['status' => 'Unfinished']), 'icon' => 'bi-hourglass-split', 'tone' => 'qa-tone-amber', 'current' => false],
        ['label' => 'Search', 'url' => '#', 'icon' => 'bi-search', 'tone' => 'qa-tone-slate', 'current' => false, 'search' => true],
    ];
@endphp

<div class="quick-access" data-quick-access
    data-options-url="{{ route('weight_transactions.filter_options') }}"
    data-search-url="{{ route('weight_transactions.quick_search') }}">
    <button type="button" class="qa-launcher" data-qa-open aria-haspopup="dialog" aria-controls="quick-access-panel" aria-expanded="false">
        <i class="bi bi-lightning-charge" aria-hidden="true"></i>
        <span>Quick Access</span>
    </button>

    <div class="qa-overlay" data-qa-overlay aria-hidden="true"></div>

    <aside id="quick-access-panel" class="qa-panel" role="dialog" aria-modal="true" aria-labelledby="qa-title" aria-hidden="true">
        <header class="qa-head">
            <div>
                <h2 id="qa-title">Quick Access</h2>
                <p>Jump to a weighbridge task</p>
            </div>
            <button type="button" class="qa-close" data-qa-close aria-label="Close quick access">
                <i class="bi bi-x" aria-hidden="true"></i>
            </button>
        </header>

        <nav class="qa-grid" aria-label="Quick access shortcuts">
            @foreach ($quickTiles as $tile)
                @if (!empty($tile['search']))
                    <button type="button" class="qa-tile {{ $tile['tone'] }}" data-qa-focus-search>
                        <i class="bi {{ $tile['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $tile['label'] }}</span>
                    </button>
                @else
                    <a class="qa-tile {{ $tile['tone'] }} @if (!empty($tile['current'])) is-current @endif" href="{{ $tile['url'] }}">
                        <i class="bi {{ $tile['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $tile['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        <section class="qa-search" aria-labelledby="qa-search-title">
            <div class="qa-search-head">
                <h3 id="qa-search-title">Weight Search</h3>
                <span class="qa-search-hint">Transactions</span>
            </div>
            <div class="qa-search-controls">
                <label class="qa-field">
                    <span class="qa-sr-only">Customer</span>
                    <select data-qa-customer>
                        <option value="">All Customers</option>
                    </select>
                </label>
                <label class="qa-field">
                    <span class="qa-sr-only">Material</span>
                    <select data-qa-material>
                        <option value="">All Materials</option>
                    </select>
                </label>
                <label class="qa-field qa-field-search">
                    <span class="qa-sr-only">Search transactions</span>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" data-qa-input placeholder="Transaction ID, vehicle, customer, material…" autocomplete="off" spellcheck="false">
                    <span class="qa-spinner" data-qa-spinner hidden aria-hidden="true"></span>
                </label>
            </div>
            <div class="qa-results" data-qa-results aria-live="polite">
                <p class="qa-empty" data-qa-empty>Choose a customer or material, or start typing to search.</p>
            </div>
        </section>
    </aside>
</div>
<script src="{{ asset('assets/js/quick-access.js') }}?v={{ filemtime(public_path('assets/js/quick-access.js')) }}" defer></script>

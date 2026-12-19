# Quick Access drawer

The dashboard header layout includes a right-side **Quick Access** drawer
(`resources/views/components/quick-access.blade.php`) inspired by the Supply
Chain dashboard's Quick Access panel. It provides a tile grid for common
weighbridge tasks and a Weight Search panel for finding transactions.

## Anatomy

- **Launcher** - fixed vertical tab on the right edge (`Quick Access`), opens
  the drawer. `data-qa-open`.
- **Overlay** - click-away backdrop; closes the drawer.
- **Panel** - fixed right drawer, 560 px wide (full width below 640 px), with a
  close button, `role="dialog"`, `aria-modal="true"` and focus trapping.
- **Tiles** - six-column grid (`grid-template-columns: repeat(6, 1fr)`), three
  columns on mobile. Each tile has a gradient tone class (`qa-tone-*`), a
  Bootstrap icon and a label; the current route gets `is-current`.
- **Weight Search** - customer select, material select and search input. The
  selects are populated from `GET /weight-transactions/filter-options` on first
  open. Search calls `GET /weight-transactions/quick-search` after a 350 ms
  debounce (or immediately on select change) and renders up to 8 transaction
  results linking to the transaction show page.

## Files

| File | Purpose |
| --- | --- |
| `resources/views/components/quick-access.blade.php` | Drawer markup, tile list, search panel |
| `public/assets/css/quick-access.css` | Drawer, tile grid, search panel and dark-theme styles |
| `public/assets/js/quick-access.js` | Open/close, options loading, debounced search, result rendering |
| `resources/views/layouts/dashboard.blade.php` | Loads the CSS and includes the component |
| `routes/web.php` | `weight_transactions.quick_search` route inside `web.jwt` |
| `app/Http/Controllers/WeightTransactionController.php` | `quickSearch()` JSON endpoint |

## Quick search endpoint

`GET /weight-transactions/quick-search` (session required via `web.jwt`)

Query parameters are the same filters used by the transactions datatable:

| Parameter | Behavior |
| --- | --- |
| `search_text` | Case-insensitive match on transaction ID, vehicle number, customer, vendor, material, sector or operator |
| `customer_id` | Restricts to the selected customer's name |
| `material_id` | Restricts to the selected material's name |

The endpoint reuses `transactionQuery()` so sector ACL filtering applies. It
returns the newest 8 matching rows as:

```json
{
  "data": [
    {
      "id": 123,
      "transaction_id": "WT-2026-0001",
      "customer": "Customer name",
      "vendor": null,
      "material": "Paddy",
      "net": 1250.5,
      "status": "Finished",
      "created_at": "2026-12-17 09:30",
      "url": "http://localhost/weight_transactions/123"
    }
  ]
}
```

## Adding or removing a tile

Edit the `$quickTiles` array at the top of
`resources/views/components/quick-access.blade.php`. Each entry takes:

- `label` - tile caption
- `url` - `route(...)` target (or `#` for the Search tile)
- `icon` - Bootstrap Icons class (for example `bi-people`)
- `tone` - one of the `qa-tone-*` gradients in `quick-access.css`
- `current` - optional boolean or `request()->routeIs(...)` expression
- `search` - optional flag; renders a button that focuses the search input

Available gradient tones: `qa-tone-blue`, `qa-tone-indigo`, `qa-tone-teal`,
`qa-tone-green`, `qa-tone-sky`, `qa-tone-rose`, `qa-tone-violet`,
`qa-tone-amber`, `qa-tone-slate`.

## Accessibility and responsive behavior

- Launcher has `aria-expanded` and `aria-controls`; panel uses
  `role="dialog"`, `aria-modal` and `aria-labelledby`.
- `Escape` closes the drawer; focus returns to the launcher.
- `Tab`/`Shift+Tab` cycle inside the open panel.
- Body scroll is locked while open (`body.qa-open`).
- Result rows are built with DOM `textContent`, so transaction data is never
  injected as HTML.
- `prefers-reduced-motion` disables drawer/tile transitions.

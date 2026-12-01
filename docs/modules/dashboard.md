# Module: Dashboard        Status: ✅ done (3/3) — Phase 7
Paths: `app/Modules/Dashboard/` · Tables: none (reads others)

## Functions
| Function | File | Status |
|---|---|---|
| read model for the screen | `Services/DashboardService.php` | ✅ |
| one route, one view, every role | `Http/Controllers/Web/DashboardController.php` | ✅ |
| sale tiles, in ₹ | `app/Core/Support/Money.php` | ✅ |

## Notes
Owns no table and no repository: every number comes from another module's
**service contract** via a `…ForUser` method, so scope is clamped where the
rule lives and a tile matches the screen it links to.

One template serves admin and telecaller. The service asks each module's
**policy** (`viewAny`) which cards the viewer may have, so there is no role
test in the controller or the Blade — a telecaller gets clients, calls,
conversion and messages; an admin also gets attendance and visits. A card
nobody may see costs no queries. (Sibling *models* are named only as the
subject of a Gate check, never read from.)

Sale tiles read `sales_amount` off the same `summaryForUser` call as the
counts: boxes × the cost quoted on the day over `visit_products` /
`call_log_products`, custom lines in. `Money` groups rupees the Indian way —
`short()` on the tile, exact on the sub-line.

Each tile carries its accent (`colour`) from the service, so the palette is
decided once and a telecaller's shorter list cannot reshuffle it; the
gradients are `.stat-tile.tile-*` in `ui-brand.md`.

Charts are ApexCharts 3.46.0, committed under
`public/assets/js/chart/apex-chart/`. Cuba's `chart-custom.js` beside it is
demo data on demo element ids and is deliberately not loaded. Donut colours
come from `CallStatus::badge()`, so a slice matches that status' badge on
the call report.

`?days` takes 7, 30 or 90, else 30; the range is zero-filled, so a quiet week
reads as zeros rather than closing up.

## Next
No mobile summary endpoint: neither app asks for one — the MR app opens on
check-in, the telecaller app on its queue.

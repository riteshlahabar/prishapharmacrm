# Module: Regions      Status: 🚫 retired (code intact, unused) — 2026-12-01
Paths: `app/Modules/Regions/` · Tables: `regions`, `telecaller_region`

## Why it is here at all
Region was **commented out, not deleted**: admin decided it is not required,
and every telecaller now sees every client. The module, its routes, its two
tables and the `users.region_id` / `persons.region_id` columns are all still
in place, so the decision is reversible in one pass.

## What changed
| Surface | Now |
|---|---|
| Panel menu | Regions master + Region report hidden (`sidebar.blade.php`) |
| Client / user / visit / call / attendance screens | region column, filter and badge commented out |
| Telecaller scope | **gone** — `region_scope` no longer passed anywhere |
| API | `region`, `region_id`, `regions` keys dropped from four resources |
| Reports | "Region rollup" out of `ReportDefinition`; region columns commented |
| `users.region_ids` | form no longer posts it, `UserService` no longer assigns |

## Restoring it
Search `region retired` — every site is a comment next to the live code. The
clamp hangs off four methods: `PersonService::paginateForUser`,
`VisitService::clampToTerritory`, `AttendanceService::clampToTerritory`,
`PersonPolicy::view` (plus `VisitPolicy::covers`). The repositories still
carry the `region_scope` clause, commented, so un-commenting the callers is
enough. 37 tests are `markTestSkipped` with the same note.

## Notes kept from when it was live
Deleting a region in use was refused (`RegionInUse`); `code` is stored
uppercase, upper-cased in `prepareForValidation` so `unique` tests the stored
string. Both FKs onto `regions` are `nullOnDelete`.

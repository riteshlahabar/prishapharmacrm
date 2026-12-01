# 2026-12-01 — Region retired (commented out, not deleted)

Admin decided region is not required. **Commented out**, not deleted, so it is
reversible in one pass: the module, its routes, the `regions` +
`telecaller_region` tables and both FK columns are untouched. Search
`region retired`.

## The one behaviour decision
Region was the telecaller's scoping key. With it gone **every telecaller sees
every client** (admin's choice). Ownership still narrows "My Clients"
(`assigned_telecaller_id` / `assigned_mr_id`) — that is the only clamp left.

## Backend
- `region_scope` no longer passed: `PersonService::paginateForUser`,
  `countForUser`, `activeCountsByMrForUser`, both `clampToTerritory`s,
  `CallLogService::countsByRegionForUser`. The repository clauses survive,
  commented, so un-commenting the callers restores the clamp.
- `PersonPolicy::view` and `VisitPolicy::covers` return true.
- `createForApp` no longer derives a region from the MR; `attributes()` no
  longer writes `region_id`.
- `UserService` no longer calls `RegionAssignmentService::assign`, so existing
  rows are not wiped on the next save.
- `recipientsFor` returns every active MR; `StoreCallLogRequest` and
  `SendMessageRequest` dropped their `whereIn('region_id', …)`.

Surfaces, reports and tests: `2026-12-region-retired-ii.md`.

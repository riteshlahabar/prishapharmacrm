# Module: Visits        Status: ✅ done (9/9) — Phases 3, 6, 15, 16
Paths: `app/Modules/Visits/` · Tables: `visits`, `visit_products`

## Functions
| Function | File | Status |
|---|---|---|
| migration + model | `Database/Migrations/`, `Models/Visit.php` |✅|
| save visit + geo | `Services/VisitService.php::createFor` |✅|
| validation (out ≥ in) | `Http/Requests/StoreVisitRequest.php` |✅|
| admin report + detail | `Http/Controllers/Web/VisitController.php` |✅|
| app endpoints | `Http/Controllers/Api/VisitController.php` |✅|
| policy (scope, amend) | `Policies/VisitPolicy.php` |✅|
| trend, per-rep counts | `Repositories/EloquentVisitRepository.php` |✅|
| product lines, custom | `Services/VisitProductLines.php` |✅|
| shopfront photo | `Services/VisitPhotoStore.php` |✅|
| address from lat/lng | `Services/VisitAddressResolver.php` |✅|

## Notes
MR fills: person, purpose (`VisitPurpose`), in/out time, maybe a photo. The
app sends lat/lng; the backend adds `location_fetched_at` and keeps
`created_at` as the receive time, so a late entry shows as one. `mr_id`
comes from the token, never the payload.

Product lines are priced via the **Products contract**, so the cost is
snapshotted, not joined. Posting replaces the set. A line may instead be a
rep-typed one-off (name + amount) — `visit-custom-lines.md`.

Scoping lives in the service: , ,
. Out of scope reads **404**, not 403 — that would confirm it
exists. The rule is in , so panel and API cannot drift.

## Photo · map — `visit-photos.md`
Private disk via `VisitPhotoController`, same scope; the detail page draws a
keyless OSM frame.

## Address — `visit-address.md`
Lat/lng resolved by OSM Nominatim (keyless) into `location_address`, shown
above the raw reading on both detail screens. `visits:backfill-addresses`
fills old rows.

**Panel delete retired** (2026-12-01): both buttons and the `destroy` route
are commented out, `visits.delete` still seeded. A filed visit records where
a rep stood; the rep amends their own entry in the app.

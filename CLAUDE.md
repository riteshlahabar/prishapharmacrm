# Prisha Pharma CRM — Agent Memory

Keep this file **under 100 lines**. Rotate old log lines into
`docs/history/YYYY-MM.md`. Verify with `bash docs/check-docs.sh`.

## Start here
`docs/index.md` is the router: need → doc → code path. Read it before
searching the codebase. Phases live in `docs/roadmap.md`.

## Stack & conventions
- Laravel 13.43 · PHP 8.3 · MySQL (MariaDB 10.11 in-container for dev)
- Cuba admin theme, committed at `public/assets` (144 MB, tracked)
- Auth: session for the panel, Sanctum bearer tokens for the two Flutter apps
- Roles: `spatie/laravel-permission` 8.5 — `admin`, `mr`, `telecaller`
  (`mr` is app-only; `admin` + `telecaller` reach the panel)
- Modular monolith: `app/Modules/<Name>/`, registered in `config/modules.php`
- Shared base classes in `app/Core/` (repository, API envelope, module provider)
- Full rules in `docs/conventions.md`. Follow SOLID: controller → service →
  repository, contracts type-hinted, no queries outside repositories.

## Project scope (one line)
Admin adds clients (doctor/hospital/medical, types editable), products, MRs
and telecallers. MR app: check-in/out presence + visit entry, both geo-stamped.
Telecaller app: the whole client list, call status + notes, and messages to an
MR — in-app, **no Firebase**. Telecallers also get scoped panel access.

## Current phase
**All phases 0–14 ✅** — backend, panel, both apps, hardening, reports,
branding, clients from the apps, products. Gate before a commit:
`bash tests/smoke/phase8-suite.sh`.

## Session log
Phases 0–6 (foundation through the mobile API v1 contract) are rotated out —
  see `docs/history/2026-11.md` for the index and one file per phase. Admin
  login is `ADMIN_*`; `users:set-admin` resets it. The API contract itself is
  `docs/api/v1-common.md`.
`2026-11-22`…`11-24` Phases 7–15 are all rotated out, one file each under
  `history/2026-11-phase*.md`: dashboards and both apps (`{7,9,10}`),
  hardening + reports (`{8,11}`), branding and the editable ClientTypes
  master (`12`), clients from an app + products (`{13,14}`), the visit
  photo and its keyless map (`15`, contract `docs/visit-photos.md`). The
  `RoleSeeder` top-up and two UI fixes: `history/2026-11-fixes.md`.
`2026-11-25` Edit Client from an app: `PATCH /api/v1/persons/{id}`, clamped
  on **ownership** (`updateForApp` — anyone else's client is a 404). My
  Clients in the MR app grew an edit button and a map button that hands the
  address to the phone (`url_launcher`). `api/v1-clients{,-lists}.md`.
`2026-12-01` Region **retired** — commented out, not deleted; every telecaller
  now sees every client. Rotated out: `history/2026-12-region-retired.md`.
`2026-12-01` Add Client takes a **standard address**: `address`, `area`,
  `landmark`, `city`, `state`, `pincode` (`digits:6`, indexed), all
  nullable. Defined once in `Requests/Concerns/BuildsAddress` for the panel
  and both apps; `Person::fullAddress()` joins them, API adds
  `full_address`. List filters + searches on them. `docs/client-address.md`.

`2026-12-01` **Import / export** .csv/.xlsx/.xls (adds
  `phpoffice/phpspreadsheet`): clients + products both ways, call report out
  only. Mechanics in `app/Core/Support/Sheet/`; per module a `*SheetColumns`
  list drives export, import **and** template. Exports reuse the list's
  `*ForUser` clamp; imports upsert on mobile / name, reporting per row. Five
  new permissions — **re-run the Access seeders**. `docs/import-export.md`.

`2026-12-01` **Visit address**: lat/long reverse geocoded by **keyless OSM
  Nominatim** (`app/Core/Support/Geo/`) into `visits.location_address`,
  shown above the raw reading in panel + MR app. `->afterResponse()`, not
  queued (no worker); bulk `visits:backfill-addresses`. **Panel delete
  retired** — buttons and `destroy` route commented out. `visit-address.md`.

## Next step
Before release: neither app has run on real hardware (this container has
no device, emulator or web platform — `analyze` + tests are the ceiling),
and both keep their token in `SharedPreferences` — see each README. Region is
retired (see the log), so the old name-only leak in the module report filter
pickers is moot; both apps still carry region wording in a few labels.

## Open items
- ProKit (Medilab) lives in the MR app repo under `design/`, excluded from
  analysis. Its card shapes survive in both apps; its palette was replaced
  by Prisha's in Phase 12, and its nb_utils + MobX code never came.
- Cuba needs no upload: its CSS was always complete. Markup in `ui-cuba.md`,
  assets in `ui-assets.md`, our layer in `ui-brand.md`.
- Both apps' icons and splash art are generated from the two source images;
  regenerate by hand if the artwork ever changes.
- Panel admin comes from `ADMIN_EMAIL` / `ADMIN_PASSWORD`; `.env.example`
  holds weak dev defaults so local setup is one command. **Change them
  before anything is internet-reachable**; reset an existing admin with
  `php artisan users:set-admin <email>` (the seeder will not).
- cPanel MySQL deliberately **not** connected: ephemeral container IP, port
  3306 blocked, production data at risk. Dev runs on in-container MariaDB.
- `AGENTS.md` still holds the Laravel Boost stub. Boost was **not**
  installed: `boost:install` would overwrite this file. Ask first.
- A converted `customers` table arrives with every row typed `doctor`:
  re-type hospitals and medical stores by hand after deploy. The product
  catalogue starts empty, so add products before a rep opens a visit form.

## Working rules
- Dev branch: `claude/happy-ramanujan-zthjt1` (all three repos). Never push
  elsewhere without asking. No PR unless asked.
- A commit touching a module updates that module's status table in
  `docs/modules/<name>.md` **and** adds one line to the session log above.
- Each `docs/**` file ≤ 2 KB; split rather than grow.

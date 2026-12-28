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
`2026-11-25`…`12-01` Rotated out: Edit Client from an app + the standard
  client address (`history/2026-12-clients.md`), and **Region retired** —
  commented out, not deleted (`history/2026-12-region-retired.md`).

`2026-12-01` **Import / export** .csv/.xlsx/.xls — rotated out to
  `history/2026-12-import-export.md`; mechanics in `docs/import-export.md`.
`2026-12-01` Rotated out: the keyless OSM visit address with panel delete
  retired, custom visit product lines, and the two Sale tiles with
  `Support/Money.php` — `history/2026-12-visits-sales.md`; contracts
  `visit-{address,custom-lines}.md`.

`2026-12-08` **Client mobile optional, still unique**: nullable column plus a
  real unique index (NULLs never collide; blank stores NULL, never `''`).
  Panel form, both app requests and the import all dropped `required`; an
  import row with no mobile has no upsert key, so it is added on every
  import. `modules/persons.md`, `import-export.md`.

`2026-12-10` **Clients**: panel bulk delete + per-page 20–500; the telecaller
  app's call queue is now **own clients only** (it showed all). `persons.md`.
`2026-12-18` **Up to 5 mobiles per client**, add-only import (`client-mobiles.md`);
  **offline client lists**, `/persons/sync-state` (`api/v1-clients-lists.md`).
`2026-12-28` **Daily activity report** (`daily-activity.md`); **custom items on calls** (`visit-custom-lines.md`).
`2026-12-28` **Bulk assign**: ticked clients to an MR and/or a telecaller (`client-bulk.md`). Client filters in two rows.
`2026-12-28` **Total Visits / Calls** on a person's day; **30 Days No Visit** report: filters, Assign, rows per page (`no-visit-report.md`).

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

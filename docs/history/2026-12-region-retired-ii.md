# 2026-12-01 — Region retired (ii): surfaces, reports, tests

Part one, and the behaviour decision: `2026-12-region-retired.md`.

## API — four resources lost a key
`AuthUserResource` (`region_id`, `regions`), `PersonResource` (`region`),
`AssigneeResource` (`regions`), `RecipientResource` (`region`). Both apps
decode these null-safely, so nothing breaks — they just show "No region
assigned". The apps were **not** otherwise touched.

## Panel and reports
Sidebar lost the Regions master and the Region report. Region column, filter,
badge and form field commented out of clients, users, visits, calls,
attendance, dashboard and the report filter bar; colspans adjusted.
"Region rollup" is out of `ReportDefinition` (five reports now), as are the
region columns on the rep, telecaller and coverage reports and the register
CSV. `ReportService::regionRollup` remains but is unreachable.

## Tests
37 skipped with the restore note — clamp assertions now wrong by design. Fixed
instead of skipped: `ReportDefinitionTest` (six → five), both report slug
providers, the rep CSV headings, `TokenLifecycleTest`, `AssigneePickerApiTest`.

After: 505 tests, 448 pass, 37 skip, 20 fail — all 20 pre-existing and
unrelated (the `client_types` default seed is not landing).

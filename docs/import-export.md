# Import / Export

Clients and products go **in and out**; the call report **out only** — a call
is the record of a conversation, not a row to paste in.

Formats: **.csv, .xlsx, .xls** (`phpoffice/phpspreadsheet`).

| Screen | Export | Import |
|---|---|---|
| `/clients` | `persons.export` | `persons.import` |
| `/products` | `products.export` | `products.import` |
| `/calls` | `calls.export` | — |

Five new permissions: re-run `PermissionSeeder` then `RoleSeeder` after
deploy. Admin re-syncs to the full catalogue; no `*.export` / `*.import` is
a telecaller default — a file leaves the panel's audit trail.

## Rules
- **The file is the screen.** An export posts the list's own filters and goes
  through the same `*ForUser` clamp, so it cannot hold a row the viewer was
  not shown. Filters are read once per module (`Support/*Filters`).
- **Upsert key**: clients by **mobile**, products by **name** — both unique,
  so re-importing corrects instead of duplicating. A client's mobile is
  optional, and no mobile is no key: that row is added every import.
- **A file states a row**: a blank cell, or a column left out, clears it.
- A bad row fails **alone**, with its line number and the field message the
  form would give. Unchanged rows report as "unchanged".
- An exported file re-imports: unknown headings ("Added On") are ignored,
  headings match by name in any order, `—` reads back as blank.
- Assignees are **e-mails**, role-checked; a type is its **slug**.
- Caps 8 MB / 5,000 rows. Dates dd-mm-yyyy. CSV streams, Excel is built
  whole — a very large export wants CSV.

## Code
`app/Core/Support/Sheet/`: `SheetWriter` (dispatch + filename), `CsvStream`,
`SpreadsheetFile`, `SheetReader` over a `RowSource` per format, `RowImporter`,
`ImportReport`, `Cell` (injection guard). Uploads: `ImportFileRequest`.

Per module: `Support/*SheetColumns` (one list drives export, import and
template), `*SheetExporter` + `*SheetImporter` behind own contracts, a
`*SheetController`. Views: `partials/{import-card,export-menu}`.

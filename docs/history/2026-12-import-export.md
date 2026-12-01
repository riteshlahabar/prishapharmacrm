# 2026-12-01 — Import / export

Rotated out of the CLAUDE.md session log.

`.csv` / `.xlsx` / `.xls`, adding `phpoffice/phpspreadsheet`: clients and
products both ways, the call report out only.

Mechanics live in `app/Core/Support/Sheet/`. Per module a `*SheetColumns`
list drives export, import **and** the blank template, so the three cannot
drift apart. Exports reuse that list's `*ForUser` clamp, so a file holds
exactly what the screen behind it held. Imports upsert on mobile (clients)
or name (products) and report per row rather than failing the whole file.

Five new permissions arrived with it — **re-run the Access seeders** on an
existing database.

Full doc: `docs/import-export.md`.

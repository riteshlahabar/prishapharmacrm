# Module: Persons       Status: ✅ 8/8 — P2, API P4, policy P8
Paths: `app/Modules/Persons/` · Table: `persons`

**The panel calls them clients**; the module, model, table and API still say
person. Routes are `clients.*`; the permissions stay `persons.*`.

## Functions
| Function | File | Status |
|---|---|---|
| admin CRUD at `/clients` | `Http/Controllers/Web/PersonController` | ✅ |
| policy | `Policies/PersonPolicy.php` | ✅ |
| assign MR + telecaller | `Services/PersonService.php` | ✅ |
| filters | `Repositories/EloquentPersonRepository.php` | ✅ |
| API list, both apps | `Http/Controllers/Api/PersonController` | ✅ |
| app add + edit | `Services/PersonService.php` | ✅ |
| standard address | `Requests/Concerns/BuildsAddress` | ✅ |
| import + export, 3 formats | `import-export.md` | ✅ |

## Notes
Columns: `schema.md`. `type` holds a `client_types.slug`, a master the panel
edits (`modules/client-types.md`); `clientType()` gives the label and badge
(eager loaded in lists), and its `has_specialization` keeps the column.

`paginateForUser()` is unscoped — region is retired, so everyone sees the
whole master. Assignee validation checks the target's **role**.

The six address lines, all optional, live once in `Concerns/BuildsAddress`:
**`client-address.md`**.

The P2 migration *renames* `customers`: rows survive, and converted ones
arrive as `type=doctor` to re-type.

`/api/v1/persons` reuses `paginateForUser`, active only, and adds
`last_call` via the **Calls contract** (`api/v1-telecaller.md`). `show` and
`edit` go through `findForUser`; denial reads as 404.

`createForApp` and `updateForApp` are the apps' only writes; both clamp on
**ownership** — anyone else's client is a 404 (`api/v1-clients.md`).

`mobile` is **optional but unique**: a unique index on a nullable column, so
NULLs never collide and blank stores NULL. Files upsert on it — no mobile, no
key, so that row is added; the export obeys the list filters —
`import-export.md`.

## Next
Done. Apps add and correct their own clients.

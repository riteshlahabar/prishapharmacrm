# Module: Persons       Status: ✅ 8/8 — P2, API P4, policy P8
Paths: `app/Modules/Persons/` · Tables: `persons` (was `customers`)

**The panel calls them clients**; the module, model, table and API still say
person. Routes are `clients.*`; the permissions stay `persons.*`.

## Functions
| Function | File | Status |
|---|---|---|
| migration (renames `customers`) | `Database/Migrations/` | ✅ |
| admin CRUD at `/clients` | `Http/Controllers/Web/PersonController` | ✅ |
| policy | `Policies/PersonPolicy.php` | ✅ |
| assign MR + telecaller | `Services/PersonService.php` | ✅ |
| filters | `Repositories/EloquentPersonRepository.php` | ✅ |
| API list, both apps | `Http/Controllers/Api/PersonController` | ✅ |
| app add + edit | `Services/PersonService.php` | ✅ |
| standard address | `Requests/Concerns/BuildsAddress` | ✅ |
| import + export, 3 formats | `import-export.md` | ✅ |

## Notes
Columns: `schema.md`. `type` holds a `client_types.slug`, a master the
panel edits (`modules/client-types.md`). The `clientType()`
relation gives the label and badge; list queries eager load it. Its
`has_specialization` flag decides whether the column is kept.

`paginateForUser()` is unscoped — region is retired, so everyone sees the
whole master. Assignee validation checks the target's **role**.

The six address lines, all optional, are defined once in
`Concerns/BuildsAddress`: **`client-address.md`**.

The P2 migration *renames* `customers`, so a deployment keeps its rows;
converted rows arrive as `type=doctor` and need re-typing.

`/api/v1/persons` reuses `paginateForUser`, active only, and adds
`last_call` via the **Calls contract** (`api/v1-telecaller.md`). `show` and
`edit` go through `findForUser`; denial reads as 404.

`createForApp` and `updateForApp` are the apps' only writes; both clamp on
**ownership** — anyone else's client is a 404 (`api/v1-clients.md`).

Files upsert on **mobile**; the export obeys the list filters —
`import-export.md`.

## Next
Done. Apps add and correct their own clients.

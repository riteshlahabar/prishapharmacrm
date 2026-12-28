# 30 Days No Visit report        Status: ✅ done

`/reports/30-days-no-visit?search=&assigned_mr_id=&assigned_telecaller_id=&sort=` — clients with **no MR visit and no
telecaller call** in the last 30 days, by anyone. Never contacted counts too.

Client, type, mobile, city, Last Visit, Last Call (dd/mm/yyyy or "Never").

## Rules
- Last activity 30 calendar days ago or less: not listed. 31 or more: listed.
- **Active clients only**. Search, MR and telecaller filter as on the client
  list, by the client's assignee and not by who visited or called.
- Who sees which client is `PersonService::paginateForUser` / `streamForUser`,
  the client list's own scope (today: the whole master, for a telecaller too).
- Last Call is by anyone, so a telecaller may see the date a colleague rang,
  never the call. Clamped to their own it would say "Never" and be wrong.
- Sort: text A to Z with blanks last, dates "Never" first and then oldest;
  by name when none or unknown.
- 25, 50, 100, 200 or 500 rows a page (`per_page`); anything else is 25.

## Assign
Ticked clients to an MR and/or a telecaller: the client list's modal, scripts,
route and `persons.update` (`client-bulk.md`). An assigned client stays listed.

## Downloads
`…/export?format=csv|xlsx|xls`, same filters and sort, every row, needs `reports.export`.

## Code
- `Reports/`: `NoVisitController`, `NoVisitRequest`, `Services/NoVisit*`,
  `Views/no-visit.blade.php`. Routes sit before `{report}`.
- `Persons/Repositories/IdleClients.php`: the SQL behind the `idle_since`
  filter. `NOT EXISTS` on `visits` and `call_logs`, off their
  `(person_id, date)` indexes; 20,000 clients with 200,000 visits and
  200,000 calls: about 0.2 s a page on MariaDB 10.4.

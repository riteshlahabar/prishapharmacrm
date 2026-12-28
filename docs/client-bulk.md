# Client bulk actions        Status: ✅

Panel `/clients`. The ticked rows of one page, at most 500 per request;
"select all" is this page only. Both return to the same filters, page and
size, and skip ids no longer on record.

| Action | Route | Permission | Service |
|---|---|---|---|
| Delete Selected | `DELETE /clients/bulk` | `persons.delete` | `PersonBulkDeleter` |
| Assign | `PATCH /clients/bulk-assign` | `persons.update` | `PersonBulkAssigner` |

The checkboxes show for either permission, each button for its own.

## Assign
- A modal with MR and Telecaller, active users of that role only.
- **Blank = do not change**, never unassign: only the chosen columns are
  written. Neither chosen is an error on the MR field.
- One update in one transaction, through the Eloquent builder so
  `updated_at` moves. `Person` has no model events; if it ever gains one, a
  bulk update will not fire it.
- `/persons/sync-state` moves for the new **and** the old assignee, so both
  phones fetch their list again.
- Rows are counted before the write: MySQL does not count a row whose values
  stay the same.

## Delete Selected
Row by row: a client with visits or calls is kept and named, the rest go.

## In the view (`Persons/Resources/Views/partials/`)
- `selection-script`: select-all, and the count on every `.js-needs-clients`
  button.
- The checkboxes belong to the **delete** form (`form=""`). Assign has its own
  form in the modal and its script copies the ticked ids in on submit; its
  button is `type="button"`, so it can never submit the delete.
- Assign's errors use the `bulkAssign` bag: they show in the modal, which
  opens again with the same clients ticked.

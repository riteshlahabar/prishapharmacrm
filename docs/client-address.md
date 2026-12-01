# Client address        Status: ✅ done (2026-12-01)

The standard Indian postal shape on a client, in postal order:

| Column | Type | Rule |
|---|---|---|
| `address` | text | shop/flat, building, street |
| `area` | 150 | locality, colony, sector |
| `landmark` | 150 | "opposite Ruby Hall" |
| `city` | 120 | |
| `state` | 100 | free text, suggestion list only |
| `pincode` | 10 | `digits:6`, stored as **text** |

**Every line is nullable.** A client may be a name and a mobile only — an
app adds one standing in a corridor — and a required pincode would have made
every row converted from `customers` unsaveable. `address` and `city` already
existed; what changed is `address`' meaning, from the whole address to the
first line. Old rows keep that line and carry nulls in the four new columns.

`pincode` is text so a leading zero survives, and indexed — "who else is in
411001" is a list filter and part of the search box.

`state` is free text with a `datalist` of states and UTs
(`Persons\Support\IndianStates`), **not** a `Rule::in` and not a master:
both apps have a plain text field, so a rep's typo must still save rather
than 422 from a phone they cannot fix.

## One definition, three writers
`Persons\Http\Requests\Concerns\BuildsAddress` holds the rules, the pincode
message and the trimmed payload. The panel's `StorePersonRequest` and both
app requests use it; the PATCH one calls `addressRules(partial: true)` so an
absent key means unchanged. A seventh line is one edit there.

`Person::fullAddress()` joins the six, blanks skipped — the only place that
decides the order and the separator. The panel's "Show on map" button and
the API's `full_address` both read it.

## Wire format
`PersonResource` publishes all six keys plus `full_address`. `address` stays
the **first line**, which is what both Flutter apps already read, so a build
that predates the other keys still shows an address. Panel form fields live
in `Persons/Resources/Views/partials/address.blade.php`.

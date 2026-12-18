# Client mobiles        Up to 5 per client

`persons.mobile` is the **primary**, its rules unchanged (optional, unique).
Up to 4 more live in `person_mobiles`. Rules: `Support/MobileNumbers`,
`Concerns/ValidatesMobiles`, `Services/PersonMobileService`.

- One number, one client, in **either** column; each error is on its number.
- Extras but no primary: the first extra becomes the primary.
- Spaces and `-` are ignored when comparing a client's own numbers.
- Changing only the extras still moves `persons.updated_at`.

## API
`other_mobiles`: a list of strings, on `/persons` rows and on the `person` of
a call. On POST and PATCH it is optional, at most 4. **Absent = unchanged**
(older apps), `null` or `[]` = remove all. Errors: `other_mobiles.<index>`.

## Import
Columns `Mobile` … `Mobile 5`. The **name** finds the client (trimmed, spaces
collapsed, case ignored, nothing fuzzier). An existing client is never
changed except to gain numbers.

| Row | Result |
|---|---|
| new name | created |
| known name, new number(s) | only those added (first fills an empty primary) |
| known name, nothing new or no number | duplicate, skipped |
| would pass 5 | reported, none added |
| number held by a client of another name | reported |
| name shared by several, none holds the number | reported |

A shared name **plus** a number one of them holds identifies that client.
Rows of one file are checked against each other too (`ClientNumberIndex`,
read once per import).

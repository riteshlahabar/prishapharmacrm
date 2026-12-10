# Rotated: clients from an app, and their address

`2026-11-25` **Edit Client from an app**: `PATCH /api/v1/persons/{id}`,
clamped on **ownership** (`updateForApp` — anyone else's client is a 404).
My Clients in the MR app grew an edit button and a map button that hands the
address to the phone (`url_launcher`). Contract:
`docs/api/v1-clients.md` and `docs/api/v1-clients-lists.md`.

`2026-12-01` **Add Client takes a standard address**: `address`, `area`,
`landmark`, `city`, `state`, `pincode` (`digits:6`, indexed), all nullable.
Defined once in `Requests/Concerns/BuildsAddress` for the panel and both
apps; `Person::fullAddress()` joins them, and the API adds `full_address`.
The client list filters and searches on them. Detail: `docs/client-address.md`.

`2026-12-08` **Telecaller filter on All Clients**: the dropdown the filter bar
was missing. Controller, repository and export already read
`assigned_telecaller_id` — view only. `modules/persons.md`.

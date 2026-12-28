# Custom product lines (visits and calls)

Both apps take an order the catalogue does not hold yet as a **custom
line**: a name and an amount, quantity optional (blank = 1 box).

## Storage — one table, not two
`visit_products` and `call_log_products` each carry both kinds:

| Column | Catalogue line | Custom line |
|---|---|---|
| `product_id` | the product | **null** |
| `custom_name` | null | what was typed |
| `box_qty` | required | the qty, or 1 |
| `unit_cost` | snapshot of the product's cost | the amount entered |

`box_qty × unit_cost` is still the line total, so totals, tiles and reports
needed no new arithmetic. Rolling a migration back deletes custom lines.

The `(parent, product_id)` unique index stays: nulls are ignored there, so
custom lines may be many while a product is one per entry. `products()`
orders by `id`, or a null `product_id` could come back first.

## Payload
```json
"products": [
  {"product_id": 7, "box_qty": 2},
  {"name": "Sample kit", "amount": "40", "box_qty": 3}
]
```
A row must be one or the other. The rules live once, in
`app/Core/Http/Requests/Concerns/BuildsProductLines`, used by all four
requests.

`Products/Services/ProductLineBuilder` sorts the rows, for both modules
through its contract: catalogue ones are priced by `priceLines`, custom ones
carry their own amount. Two custom rows named alike stay two lines.

## Older telecaller apps
One from before custom items cannot show such a line, so its edit posts a
list without it. `PATCH /call-logs/{id}` therefore **keeps** custom lines
unless the body has `custom_lines: true` (the current app sends it with
`products`) or a custom row.

## Reading it back
Both resources add `is_custom`; `product_id` is null there. The panel
partial, the daily report and both apps badge the line **Custom**; exports
write `(custom)`.

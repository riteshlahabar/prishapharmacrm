# Visit custom product lines

The MR app's visit form takes an order the catalogue does not hold yet as a
**custom line**: a name and an amount, quantity optional (blank = 1 box).

## Storage — one table, not two
`visit_products` carries both kinds:

| Column | Catalogue line | Custom line |
|---|---|---|
| `product_id` | the product | **null** |
| `custom_name` | null | what the rep typed |
| `box_qty` | required | the qty, or 1 |
| `unit_cost` | snapshot of the product's cost | the amount entered |

`box_qty × unit_cost` is still the line total, so the visit total, the panel
table and the app's chip all needed no new arithmetic. Migration:
`2026_12_01_180000_add_custom_lines_to_visit_products_table`.

The `(visit_id, product_id)` unique index stays: MySQL ignores nulls there,
so a visit may hold many custom lines while a product is still one per visit.
`Visit::products()` now orders by `id` — a null `product_id` would otherwise
be handed back first by an engine reading that index.

## Payload
```json
"products": [
  {"product_id": 7, "box_qty": 2},
  {"name": "Zincovit syrup", "amount": "85.50"},
  {"name": "Sample kit", "amount": "40", "box_qty": 3}
]
```
A row must be one or the other: `required_without` across `product_id` and
`name`, `amount` `required_with` `name`. Rules live once, in
`Requests/Concerns/BuildsProductLines`, used by store **and** update.

## Where the split happens
`Services/VisitProductLines` sorts the posted rows: catalogue ones go to
`ProductServiceInterface::priceLines` (that module still owns pricing), custom
ones carry their own amount. A custom line is not a product, so the catalogue
is never taught about names that are not in it.

## Reading it back
Two custom rows named alike stay two lines — merging invents a qty.

`VisitResource` adds `is_custom` per line; `product_id` is null there.
The panel partial and the app's visit detail both badge the
line **Custom**. The call log shares that partial and is unaffected — its
lines always carry a `product_id`.

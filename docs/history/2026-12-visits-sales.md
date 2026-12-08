# 2026-12-01 — Visit address · custom lines · Sale tiles

Rotated out of the CLAUDE.md session log.

**Visit address.** lat/long reverse geocoded by **keyless OSM Nominatim**
(`app/Core/Support/Geo/`) into `visits.location_address`, shown above the raw
reading in the panel and the MR app. `->afterResponse()`, not queued (there is
no worker); bulk fill with `visits:backfill-addresses`. **Panel delete
retired** in the same pass — buttons and the `destroy` route commented out,
not deleted. Contract: `visit-address.md`.

**Custom visit product lines.** The MR app's visit form can add an order that
is not in the catalogue — name + amount, qty optional.
`visit_products.product_id` is nullable, with `custom_name` beside it;
`Services/VisitProductLines` splits the posted rows (catalogue through the
Products contract, custom on their own amount) and the rules live once in
`Requests/Concerns/BuildsProductLines`. The API adds `is_custom`; panel and
app badge it **Custom**. Contract: `visit-custom-lines.md`.

**MR Sale + Telecaller Sale tiles.** `summary()` on both repositories gained
`sales_amount` (boxes × quoted cost, custom lines included); the two tiles are
gated like Visits / Calls, and rupees render through
`app/Core/Support/Money.php` (Indian grouping, `short()` for the tile). The
dashboard's tiles sit 4 to a wide row.

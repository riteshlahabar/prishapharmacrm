# Visit address (reverse geocoding)

The MR app never picks a location: it reads the phone's GPS when the visit
form opens (`LocationService`) and posts lat/lng. The panel printed the two
decimals; it now prints the address behind them.

## Where it comes from
**OSM Nominatim**, not Google: no API key, no billing, nothing secret in
config — as with the map frame. The trade is accuracy: OSM often knows the
road and area but not the shop, and indoor GPS is ±20–100 m. Their policy is
enforced in code — a `User-Agent` naming us, one request a second, replies
cached 90 days.

## When it runs
- **New visit** — `createFor` dispatches `ResolveVisitAddress`
  `->afterResponse()`. Deliberately **not** queued: no worker runs, so
  `ShouldQueue` would mean the address never appears. The phone is answered
  first, so a visit opened a second after filing still shows coordinates;
  the list's next refresh carries the address.
- **Panel detail page** — `show()` calls `resolve()` as a catch-up: one
  view, one call, only while the address is unknown.
- **Old rows** — `php artisan visits:backfill-addresses --limit=50`.

## Columns
`location_address` (string 255), `location_address_fetched_at`. The stamp
separates *never looked up* (null) from *asked, nothing there* (stamped,
address null) — what stops every view retrying an unmapped point.
`locationLabel()` falls back to coordinates, so nothing is blank.

## Code
Geocoder + line shaping in `Core/Support/Geo/`; when to look up in
`Visits/Services/VisitAddressResolver`; `Visits/Jobs/ResolveVisitAddress`;
`Visits/Console/BackfillVisitAddressesCommand`.

Bound in `AppServiceProvider`, not a module: attendance stamps the same two
columns. Swapping to Google is that one binding.

## Switches
`config/services.php` → `nominatim`. `NOMINATIM_ENABLED=false` falls back to
coordinates; also `_ENDPOINT`, `_USER_AGENT`, `_TIMEOUT`, `_CACHE_DAYS`.
Off in `phpunit.xml` — no test calls out. `VisitResource` adds
`location_address` (null until resolved) and `location_label`.

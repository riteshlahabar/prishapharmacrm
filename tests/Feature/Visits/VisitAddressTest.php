<?php

namespace Tests\Feature\Visits;

use App\Core\Support\Geo\AddressFormatter;
use App\Core\Support\Geo\Contracts\ReverseGeocoderInterface;
use App\Core\Support\Geo\NominatimReverseGeocoder;
use App\Modules\Persons\Models\Person;
use App\Modules\Visits\Models\Visit;
use App\Modules\Visits\Services\Contracts\VisitAddressResolverInterface;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Coordinates turned into an address (docs/visit-address.md).
 *
 * Nothing here reaches openstreetmap.org: `NOMINATIM_ENABLED=false` in
 * phpunit.xml, and each test supplies its own geocoder or fakes the HTTP
 * client. A suite that called out would be slow, flaky and against OSM's
 * usage policy.
 */
class VisitAddressTest extends TestCase
{
    /** A geocoder that answers without a network, for the resolver's tests. */
    private function fakeGeocoder(?string $answer): void
    {
        $this->app->instance(
            ReverseGeocoderInterface::class,
            new class($answer) implements ReverseGeocoderInterface
            {
                public function __construct(private readonly ?string $answer) {}

                public function lookup(float $latitude, float $longitude): ?string
                {
                    return $this->answer;
                }
            }
        );
    }

    private function resolver(): VisitAddressResolverInterface
    {
        return $this->app->make(VisitAddressResolverInterface::class);
    }

    private function visit(): Visit
    {
        return Visit::factory()->forPerson(Person::factory()->create())->create();
    }

    public function test_it_stores_the_address_for_a_geotagged_visit(): void
    {
        $this->fakeGeocoder('MG Road, Andheri West, Mumbai, Maharashtra, 400058');

        $resolved = $this->resolver()->resolve($this->visit());

        $this->assertSame(
            'MG Road, Andheri West, Mumbai, Maharashtra, 400058',
            $resolved->location_address,
        );
        $this->assertNotNull($resolved->location_address_fetched_at);
    }

    /** No coordinates, no lookup — and nothing written, not even the stamp. */
    public function test_it_leaves_a_visit_with_no_coordinates_alone(): void
    {
        $this->fakeGeocoder('Somewhere');

        $visit = Visit::factory()
            ->forPerson(Person::factory()->create())
            ->withoutGeo()
            ->create();

        $resolved = $this->resolver()->resolve($visit);

        $this->assertNull($resolved->location_address);
        $this->assertNull($resolved->location_address_fetched_at);
    }

    /**
     * The point of the stamp: an unmapped field is asked about once. Without
     * it, every page view of that visit would spend a second on OSM.
     */
    public function test_an_empty_answer_is_recorded_so_it_is_not_asked_twice(): void
    {
        $this->fakeGeocoder(null);

        $resolved = $this->resolver()->resolve($this->visit());

        $this->assertNull($resolved->location_address);
        $this->assertNotNull($resolved->location_address_fetched_at);
        $this->assertFalse($resolved->needsAddressLookup());
    }

    public function test_a_visit_that_already_has_an_address_is_not_looked_up_again(): void
    {
        $this->fakeGeocoder('A different answer');

        $visit = Visit::factory()
            ->forPerson(Person::factory()->create())
            ->withAddress('Kept as it was')
            ->create();

        $this->assertSame('Kept as it was', $this->resolver()->resolve($visit)->location_address);
    }

    /** `force` is how a re-run picks up coverage OSM has since added. */
    public function test_force_overrides_an_earlier_empty_answer(): void
    {
        $this->fakeGeocoder('Now mapped, Pune, Maharashtra');

        $visit = Visit::factory()
            ->forPerson(Person::factory()->create())
            ->addressNotFound()
            ->create();

        $this->assertSame(
            'Now mapped, Pune, Maharashtra',
            $this->resolver()->resolve($visit, force: true)->location_address,
        );
    }

    /** A flaky network must not blank an address we already had. */
    public function test_a_failed_forced_lookup_keeps_the_existing_address(): void
    {
        $this->fakeGeocoder(null);

        $visit = Visit::factory()
            ->forPerson(Person::factory()->create())
            ->withAddress('Still true')
            ->create();

        $this->assertSame(
            'Still true',
            $this->resolver()->resolve($visit, force: true)->location_address,
        );
    }

    public function test_the_backfill_command_fills_older_visits(): void
    {
        $this->fakeGeocoder('Backfilled Road, Nashik, Maharashtra');

        Visit::factory()->count(3)->forPerson(Person::factory()->create())->create();

        $this->artisan('visits:backfill-addresses', ['--limit' => 10])
            ->assertSuccessful();

        $this->assertSame(3, Visit::whereNotNull('location_address')->count());
    }

    public function test_the_panel_shows_the_address_above_the_coordinates(): void
    {
        $visit = Visit::factory()
            ->forPerson(Person::factory()->create())
            ->withAddress('Shivaji Chowk, Nagpur, Maharashtra, 440001')
            ->create();

        $this->actingAs($this->admin())->get("/visits/{$visit->id}")
            ->assertOk()
            ->assertSee('Shivaji Chowk, Nagpur, Maharashtra, 440001')
            // The reading itself is still on the page: the address is a
            // convenience on top of it, never a replacement.
            ->assertSee('19.0760000, 72.8777000');
    }

    /**
     * The one test that exercises the real geocoder — with a faked HTTP
     * client, so the request shape and the parsing are both covered and
     * openstreetmap.org is never touched.
     */
    public function test_nominatim_is_asked_correctly_and_its_reply_is_shortened(): void
    {
        Http::fake([
            '*' => Http::response([
                'display_name' => 'Krishna Medical, 12, MG Road, Andheri West, Mumbai, Mumbai Suburban, Maharashtra, 400058, India',
                'address' => [
                    'shop' => 'Krishna Medical',
                    'house_number' => '12',
                    'road' => 'MG Road',
                    'suburb' => 'Andheri West',
                    'city' => 'Mumbai',
                    'state_district' => 'Mumbai',
                    'state' => 'Maharashtra',
                    'postcode' => '400058',
                    'country' => 'India',
                ],
            ]),
        ]);

        $address = $this->liveGeocoder(enabled: true)->lookup(19.076, 72.8777);

        // The district repeat and the country are gone; the rest reads in
        // the order a person gives directions in.
        $this->assertSame(
            'Krishna Medical, 12, MG Road, Andheri West, Mumbai, Maharashtra, 400058',
            $address,
        );

        Http::assertSent(fn ($request) => str_contains($request->url(), 'lat=19.076')
            && str_contains($request->url(), 'addressdetails=1')
            && $request->hasHeader('User-Agent', 'PrishaPharmaCRM/test'));
    }

    public function test_a_disabled_geocoder_never_calls_out(): void
    {
        Http::fake();

        $this->assertNull($this->liveGeocoder(enabled: false)->lookup(19.076, 72.8777));

        Http::assertNothingSent();
    }

    /** A 500 from OSM is a null address, never an exception up the stack. */
    public function test_a_refused_lookup_comes_back_null(): void
    {
        Http::fake(['*' => Http::response('nope', 500)]);

        $this->assertNull($this->liveGeocoder(enabled: true)->lookup(19.076, 72.8777));
    }

    private function liveGeocoder(bool $enabled): NominatimReverseGeocoder
    {
        return new NominatimReverseGeocoder(
            endpoint: 'https://nominatim.openstreetmap.org/reverse',
            userAgent: 'PrishaPharmaCRM/test',
            enabled: $enabled,
        );
    }

    /** A lone postcode is not an address — it would read as a working lookup. */
    public function test_a_single_fragment_is_not_treated_as_an_address(): void
    {
        $this->assertNull(AddressFormatter::fromNominatim(['address' => ['postcode' => '400058']]));
    }

    public function test_the_display_name_is_the_fallback_when_nothing_is_structured(): void
    {
        $this->assertSame(
            'Somewhere in Gujarat',
            AddressFormatter::fromNominatim(['display_name' => 'Somewhere in Gujarat']),
        );
    }

    public function test_a_long_address_is_trimmed_to_the_column(): void
    {
        $line = AddressFormatter::fromNominatim(['display_name' => str_repeat('a', 400)]);

        $this->assertLessThanOrEqual(255, mb_strlen((string) $line));
    }
}

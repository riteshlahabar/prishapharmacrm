<?php

namespace Tests\Feature\Persons;

use App\Modules\ClientTypes\Models\ClientType;
use App\Modules\Persons\Models\Person;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

/**
 * The standard address on a client: `address`, `area`, `landmark`, `city`,
 * `state`, `pincode` — the Indian postal shape, written from the panel and
 * from both apps (docs/schema.md, docs/api/v1-clients.md).
 *
 * Every line is optional on purpose, so what is worth asserting is: all six
 * survive a round trip, the pincode is held to six digits, `full_address`
 * joins them in postal order, a partial app edit touches only the line it
 * sent, and the list can be narrowed by pincode.
 *
 * The type master ships empty, so a test that posts a client makes the one
 * type it names rather than assuming a seeded `doctor`.
 */
class ClientAddressTest extends TestCase
{
    private function doctorType(): ClientType
    {
        return ClientType::factory()->create([
            'slug' => 'doctor',
            'label' => 'Doctor',
            'has_specialization' => true,
        ]);
    }

    /** @return array<string, string|null> The six lines, as a form posts them. */
    private function address(array $overrides = []): array
    {
        return [
            'address' => '12 Clinic Road',
            'area' => 'Shivajinagar',
            'landmark' => 'Opposite Ruby Hall Clinic',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411005',
            ...$overrides,
        ];
    }

    /**
     * The form renders — the address partial and the `state` suggestion list
     * the controller hands it. Without this a missing `$stateOptions` would
     * only surface in a browser.
     */
    public function test_the_form_renders_every_address_field(): void
    {
        $this->doctorType();

        $page = $this->actingAs($this->admin())->get('/clients/create')->assertOk();

        foreach (['address', 'area', 'landmark', 'city', 'state', 'pincode'] as $field) {
            $page->assertSee('name="'.$field.'"', false);
        }

        $page->assertSee('id="state-options"', false)->assertSee('Maharashtra');
    }

    /** Editing shows what is on the row, line by line. */
    public function test_the_edit_form_and_the_detail_view_show_the_saved_lines(): void
    {
        $this->doctorType();
        $client = Person::factory()->create($this->address());

        $this->actingAs($this->admin())->get("/clients/{$client->id}/edit")
            ->assertOk()
            ->assertSee('Shivajinagar', false)
            ->assertSee('411005', false);

        $this->actingAs($this->admin())->get("/clients/{$client->id}")
            ->assertOk()
            ->assertSee('Opposite Ruby Hall Clinic')
            ->assertSee('Show on map');
    }

    public function test_the_panel_saves_all_six_address_lines(): void
    {
        $this->doctorType();

        $this->actingAs($this->admin())->post('/clients', [
            'name' => 'Dr Anjali Rao',
            'type' => 'doctor',
            'mobile' => '9876543210',
            'is_active' => '1',
            ...$this->address(),
        ])->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('persons', ['name' => 'Dr Anjali Rao'] + $this->address());
    }

    /** An empty line is a null column, not an empty string. */
    public function test_an_omitted_address_line_is_stored_as_null(): void
    {
        $this->doctorType();

        $this->actingAs($this->admin())->post('/clients', [
            'name' => 'Dr Anjali Rao',
            'type' => 'doctor',
            'mobile' => '9876543210',
            'city' => 'Pune',
            'landmark' => '',
        ])->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('persons', [
            'mobile' => '9876543210',
            'city' => 'Pune',
            'area' => null,
            'landmark' => null,
            'state' => null,
            'pincode' => null,
        ]);
    }

    public function test_a_pincode_that_is_not_six_digits_is_refused(): void
    {
        $this->doctorType();

        $this->actingAs($this->admin())->post('/clients', [
            'name' => 'Dr Anjali Rao',
            'type' => 'doctor',
            'mobile' => '9876543210',
            'pincode' => '4110',
        ])->assertSessionHasErrors('pincode');

        $this->assertDatabaseMissing('persons', ['mobile' => '9876543210']);
    }

    /**
     * The joined form, in postal order, blanks skipped — what a map app is
     * handed, so the order is part of the contract.
     */
    public function test_full_address_joins_the_lines_in_postal_order(): void
    {
        $person = Person::factory()->create($this->address(['landmark' => null]));

        $this->assertSame(
            '12 Clinic Road, Shivajinagar, Pune, Maharashtra, 411005',
            $person->fullAddress(),
        );
    }

    /** A client with no address at all is allowed, and joins to null. */
    public function test_full_address_is_null_when_no_line_is_filled(): void
    {
        $person = Person::factory()->create([
            'address' => null, 'area' => null, 'landmark' => null,
            'city' => null, 'state' => null, 'pincode' => null,
        ]);

        $this->assertNull($person->fullAddress());
    }

    public function test_an_app_adds_a_client_with_the_whole_address(): void
    {
        $this->doctorType();
        $mr = $this->mr();

        $this->actingAsApp($mr)
            ->postJson('/api/v1/persons', [
                'name' => 'Dr Asha Kulkarni',
                'type' => 'doctor',
                'mobile' => '9876543211',
                ...$this->address(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.area', 'Shivajinagar')
            ->assertJsonPath('data.landmark', 'Opposite Ruby Hall Clinic')
            ->assertJsonPath('data.state', 'Maharashtra')
            ->assertJsonPath('data.pincode', '411005')
            ->assertJsonPath(
                'data.full_address',
                '12 Clinic Road, Shivajinagar, Opposite Ruby Hall Clinic, Pune, Maharashtra, 411005',
            );

        $this->assertDatabaseHas('persons', ['mobile' => '9876543211'] + $this->address());
    }

    /**
     * A PATCH is partial: correcting the pincode leaves the other five lines
     * where they are, which is the whole reason the app may send one key.
     */
    public function test_an_app_edit_of_one_line_leaves_the_rest_of_the_address_alone(): void
    {
        $this->doctorType();
        $mr = $this->mr();
        $client = Person::factory()->assignedToMr($mr)->create($this->address());

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['pincode' => '411001'])
            ->assertOk()
            ->assertJsonPath('data.pincode', '411001')
            ->assertJsonPath('data.area', 'Shivajinagar');

        $this->assertDatabaseHas(
            'persons',
            ['id' => $client->id] + $this->address(['pincode' => '411001']),
        );
    }

    public function test_an_app_pincode_must_also_be_six_digits(): void
    {
        $mr = $this->mr();
        $client = Person::factory()->assignedToMr($mr)->create($this->address());

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['pincode' => 'abc123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('pincode');
    }

    public function test_the_client_list_narrows_to_one_pincode(): void
    {
        Person::factory()->count(2)->create(['pincode' => '411001']);
        Person::factory()->create(['pincode' => '400001']);

        $this->actingAs($this->admin())->get('/clients?pincode=411001')
            ->assertOk()
            ->assertViewHas('clients', fn (LengthAwarePaginator $p) => $p->total() === 2);
    }

    /** The search box reaches the *named* address parts, not the prose ones. */
    public function test_the_search_box_matches_an_area_a_state_and_a_pincode(): void
    {
        Person::factory()->create($this->address());
        Person::factory()->create($this->address([
            'area' => 'Andheri East', 'city' => 'Mumbai', 'pincode' => '400069',
        ]));

        $admin = $this->admin();

        foreach (['Shivajinagar' => 1, 'Maharashtra' => 2, '400069' => 1] as $term => $expected) {
            $this->actingAs($admin)->get('/clients?search='.(string) $term)
                ->assertOk()
                ->assertViewHas(
                    'clients',
                    fn (LengthAwarePaginator $p) => $p->total() === $expected,
                );
        }
    }
}

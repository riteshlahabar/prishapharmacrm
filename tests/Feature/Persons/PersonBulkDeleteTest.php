<?php

namespace Tests\Feature\Persons;

use App\Modules\Persons\Models\Person;
use App\Modules\Visits\Models\Visit;
use Tests\TestCase;

/**
 * Delete Selected on the client list: the ticked rows go, a client with
 * history stays (and is named), and the permission is the single delete's.
 */
class PersonBulkDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();
    }

    public function test_an_admin_deletes_the_selected_clients_only(): void
    {
        [$a, $b, $kept] = Person::factory()->count(3)->create()->all();

        $this->actingAs($this->admin())
            ->from('/clients?status=active')
            ->delete('/clients/bulk', ['ids' => [$a->id, $b->id]])
            ->assertRedirect('/clients?status=active')
            ->assertSessionHas('success', '2 client(s) deleted.');

        $this->assertDatabaseMissing('persons', ['id' => $a->id]);
        $this->assertDatabaseMissing('persons', ['id' => $b->id]);
        $this->assertDatabaseHas('persons', ['id' => $kept->id]);
    }

    public function test_a_client_with_visits_is_kept_and_named_while_the_rest_go(): void
    {
        $free = Person::factory()->create();
        $busy = Person::factory()->create(['name' => 'Dr Has Visits']);
        Visit::factory()->forPerson($busy)->create();

        $this->actingAs($this->admin())
            ->delete('/clients/bulk', ['ids' => [$free->id, $busy->id]])
            ->assertSessionHas('success', '1 client(s) deleted.')
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'Dr Has Visits'));

        $this->assertDatabaseMissing('persons', ['id' => $free->id]);
        $this->assertDatabaseHas('persons', ['id' => $busy->id]);
    }

    public function test_nothing_ticked_is_a_field_error(): void
    {
        $this->actingAs($this->admin())
            ->from('/clients')
            ->delete('/clients/bulk', [])
            ->assertRedirect('/clients')
            ->assertSessionHasErrors(['ids' => 'Tick at least one client to delete.']);
    }

    public function test_a_non_numeric_id_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from('/clients')
            ->delete('/clients/bulk', ['ids' => ['1 OR 1=1']])
            ->assertSessionHasErrors('ids.0');
    }

    public function test_a_telecaller_cannot_bulk_delete_by_default(): void
    {
        $person = Person::factory()->create();

        $this->actingAs($this->telecaller())
            ->delete('/clients/bulk', ['ids' => [$person->id]])
            ->assertForbidden();

        $this->assertDatabaseHas('persons', ['id' => $person->id]);
    }

    public function test_the_list_shows_the_checkboxes_and_the_button_to_an_admin_only(): void
    {
        Person::factory()->create();

        $this->actingAs($this->admin())->get('/clients')
            ->assertOk()
            ->assertSee('select-all-clients', false)
            ->assertSee('Delete Selected');

        $this->actingAs($this->telecaller())->get('/clients')
            ->assertOk()
            ->assertDontSee('select-all-clients', false)
            ->assertDontSee('Delete Selected');
    }
}

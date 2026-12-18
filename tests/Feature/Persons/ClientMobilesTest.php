<?php

namespace Tests\Feature\Persons;

use App\Modules\Calls\Models\CallLog;
use App\Modules\Persons\Models\Person;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Up to five numbers per client: `mobile`, the primary, and `other_mobiles`.
 *
 * The rules worth guarding: an app that predates the field never disturbs the
 * extras, one number belongs to one client whichever column it sits in, and
 * every number is as searchable as the primary.
 */
class ClientMobilesTest extends TestCase
{
    private const EXTRAS = ['9000000002', '9000000003', '9000000004', '9000000005'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();
    }

    public function test_a_client_is_created_with_five_numbers(): void
    {
        $this->actingAsApp($this->mr())
            ->postJson('/api/v1/persons', $this->body(['other_mobiles' => self::EXTRAS]))
            ->assertCreated()
            ->assertJsonPath('data.mobile', '9000000001')
            ->assertJsonPath('data.other_mobiles', self::EXTRAS);
    }

    public function test_a_sixth_number_is_refused(): void
    {
        $this->actingAsApp($this->mr())
            ->postJson('/api/v1/persons', $this->body(['other_mobiles' => [...self::EXTRAS, '9000000006']]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.other_mobiles.0', 'A client can have at most 5 mobile numbers.');

        $this->assertDatabaseCount('persons', 0);
    }

    public function test_each_number_gets_its_own_message(): void
    {
        $response = $this->actingAsApp($this->mr())
            ->postJson('/api/v1/persons', $this->body([
                // Good, malformed, the primary again (spelt differently).
                'other_mobiles' => ['9000000002', 'abc', '90000 00001'],
            ]))
            ->assertUnprocessable();

        $errors = $response->json('errors');
        $this->assertArrayNotHasKey('other_mobiles.0', $errors);
        $this->assertStringContainsString('digits, spaces', $errors['other_mobiles.1'][0]);
        $this->assertStringContainsString('already entered', $errors['other_mobiles.2'][0]);
    }

    public function test_one_number_belongs_to_one_client_in_either_column(): void
    {
        $this->client(['mobile' => '9000000001'], ['9000000002']);

        $send = fn (array $body) => $this->actingAsApp($this->mr())
            ->postJson('/api/v1/persons', $this->body($body))
            ->assertUnprocessable();

        // Somebody's extra as my primary, their primary as my extra, and
        // their extra as my extra.
        $send(['mobile' => '9000000002'])->assertJsonPath('errors.reason', 'validation')
            ->assertJsonStructure(['errors' => ['mobile']]);
        $this->assertArrayHasKey('other_mobiles.0', $send(['mobile' => null, 'other_mobiles' => ['9000000001']])->json('errors'));
        $this->assertArrayHasKey('other_mobiles.0', $send(['mobile' => null, 'other_mobiles' => ['9000000002']])->json('errors'));
    }

    public function test_an_older_app_that_omits_the_key_leaves_the_extras_alone(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id], ['9000000002']);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['name' => 'Renamed', 'mobile' => '9000000009'])
            ->assertOk()
            ->assertJsonPath('data.mobile', '9000000009')
            ->assertJsonPath('data.other_mobiles', ['9000000002']);
    }

    public function test_the_primary_may_not_repeat_a_stored_extra(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id], ['9000000002']);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['mobile' => '9000000002'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['mobile']]);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['other_mobiles' => ['9000000001']])
            ->assertUnprocessable();

        // Sent together, the two may trade places.
        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['mobile' => '9000000002', 'other_mobiles' => ['9000000001']])
            ->assertOk()
            ->assertJsonPath('data.other_mobiles', ['9000000001']);
    }

    public function test_extras_are_removed_one_by_one_and_all_at_once(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id], ['9000000002', '9000000003']);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['other_mobiles' => ['9000000003']])
            ->assertOk()
            ->assertJsonPath('data.other_mobiles', ['9000000003']);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['other_mobiles' => []])
            ->assertOk()
            ->assertJsonPath('data.other_mobiles', []);

        $this->assertDatabaseCount('person_mobiles', 0);
    }

    public function test_the_first_extra_becomes_the_primary_when_there_is_none(): void
    {
        $this->actingAsApp($this->mr())
            ->postJson('/api/v1/persons', $this->body(['mobile' => null, 'other_mobiles' => ['9000000002', '9000000003']]))
            ->assertCreated()
            ->assertJsonPath('data.mobile', '9000000002')
            ->assertJsonPath('data.other_mobiles', ['9000000003']);
    }

    public function test_a_client_without_a_number_is_still_editable(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => null, 'assigned_mr_id' => $mr->id]);

        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['mobile' => '', 'other_mobiles' => [], 'city' => 'Nashik'])
            ->assertOk()
            ->assertJsonPath('data.mobile', null)
            ->assertJsonPath('data.city', 'Nashik');
    }

    public function test_someone_elses_client_is_missing_and_untouched(): void
    {
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $this->mr()->id], ['9000000002']);

        $this->actingAsApp($this->mr())
            ->patchJson("/api/v1/persons/{$client->id}", ['other_mobiles' => ['9000000008']])
            ->assertNotFound();

        $this->assertSame(['9000000002'], $client->fresh()->otherNumbers());
    }

    public function test_an_extra_number_is_searchable_in_the_app_and_the_panel(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id], ['9111111111']);
        $this->client(['mobile' => '9000000007', 'assigned_mr_id' => $mr->id]);

        $this->actingAsApp($mr)->getJson('/api/v1/persons?search=91111')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $client->id)
            ->assertJsonPath('data.0.other_mobiles', ['9111111111']);

        $this->actingAs($this->admin(), 'web')->get('/clients?search=91111')
            ->assertOk()
            ->assertViewHas('clients', fn ($page) => $page->total() === 1)
            ->assertSee('9111111111');
    }

    public function test_a_call_carries_its_clients_extras_without_a_query_per_row(): void
    {
        $telecaller = $this->telecaller();
        $token = $this->appTokenFor($telecaller);
        $log = fn (string $primary, string $extra) => CallLog::factory()->create([
            'telecaller_id' => $telecaller->id,
            'person_id' => $this->client(['mobile' => $primary], [$extra])->id,
            'follow_up_at' => now()->subHour(),
            'follow_up_done_at' => null,
        ]);
        $log('9000000001', '9000000002');

        $counts = [];
        foreach (['/api/v1/call-logs', '/api/v1/call-logs/follow-ups'] as $path) {
            $this->queriesFor($token, $path);
            $counts[$path] = $this->queriesFor($token, $path);
            $this->actingAsApp($token)->getJson($path)
                ->assertJsonPath('data.0.person.mobile', '9000000001')
                ->assertJsonPath('data.0.person.other_mobiles', ['9000000002']);
        }

        $log('9000000003', '9000000004');
        $log('9000000005', '9000000006');

        foreach ($counts as $path => $count) {
            $this->assertSame($count, $this->queriesFor($token, $path), $path);
        }
    }

    private function queriesFor(string $token, string $path): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAsApp($token)->getJson($path)->assertOk();

        return count(DB::getQueryLog());
    }

    public function test_the_list_costs_the_same_however_many_clients_it_holds(): void
    {
        $mr = $this->mr();
        $token = $this->appTokenFor($mr);
        $queries = fn (): int => $this->queriesFor($token, '/api/v1/persons');

        $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id], ['9000000002']);
        $queries(); // the first request warms up what later ones reuse
        $one = $queries();

        $this->client(['mobile' => '9000000003', 'assigned_mr_id' => $mr->id], ['9000000004']);
        $this->client(['mobile' => '9000000005', 'assigned_mr_id' => $mr->id], ['9000000006']);

        $this->assertSame($one, $queries());
    }

    public function test_the_panel_form_saves_shows_and_clears_the_extras(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/clients', $this->body([
            'other_mobiles' => ['9000000002', '', '9000000003'],
        ]))->assertSessionHasNoErrors();

        $client = Person::sole();
        $this->assertSame(['9000000002', '9000000003'], $client->otherNumbers());

        $this->actingAs($admin)->get("/clients/{$client->id}/edit")
            ->assertOk()
            ->assertSee('name="other_mobiles[1]" value="9000000003"', false)
            ->assertSee('Add another number');
        $this->actingAs($admin)->get("/clients/{$client->id}")->assertSee('9000000001, 9000000002, 9000000003');

        // What the browser posts once every box is removed: the hidden input.
        $this->actingAs($admin)->put("/clients/{$client->id}", $this->body(['other_mobiles' => '']))
            ->assertSessionHasNoErrors();
        $this->assertSame([], $client->fresh()->otherNumbers());
    }

    public function test_the_panel_form_shows_the_message_on_the_number_at_fault(): void
    {
        $this->actingAs($this->admin())
            ->from('/clients/create')
            ->followingRedirects()
            ->post('/clients', $this->body(['other_mobiles' => ['9000000002', 'abc']]))
            ->assertOk()
            ->assertSee('name="other_mobiles[1]" value="abc"', false)
            ->assertSee('The mobile number may contain digits, spaces, + and - only.');
    }

    public function test_changing_only_the_extras_still_marks_the_client_as_updated(): void
    {
        $mr = $this->mr();
        $client = $this->client(['mobile' => '9000000001', 'assigned_mr_id' => $mr->id]);

        $this->travel(5)->minutes();
        $this->actingAsApp($mr)
            ->patchJson("/api/v1/persons/{$client->id}", ['other_mobiles' => ['9000000002']])
            ->assertOk();

        $this->assertTrue($client->fresh()->updated_at->greaterThan($client->updated_at));
    }

    public function test_deleting_a_client_frees_its_numbers(): void
    {
        $client = $this->client(['mobile' => '9000000001'], ['9000000002']);

        $this->actingAs($this->admin())->delete("/clients/{$client->id}");

        $this->assertDatabaseCount('person_mobiles', 0);
    }

    /** @param  list<string>  $extras */
    private function client(array $attributes, array $extras = []): Person
    {
        $client = Person::factory()->create($attributes);
        $client->otherMobiles()->createMany(array_map(fn (string $m) => ['mobile' => $m], $extras));

        return $client->load('otherMobiles');
    }

    private function body(array $overrides = []): array
    {
        return ['name' => 'Dr Asha', 'type' => 'doctor', 'mobile' => '9000000001', ...$overrides];
    }
}

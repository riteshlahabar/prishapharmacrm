<?php

namespace Tests\Feature\Persons;

use App\Modules\Calls\Enums\CallStatus;
use App\Modules\Calls\Models\CallLog;
use App\Modules\ClientTypes\Models\ClientType;
use App\Modules\Persons\Models\Person;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * `GET /api/v1/persons/sync-state` — the version an app compares before it
 * fetches its client list again.
 *
 * The clock is frozen for every test, so each change below lands in the same
 * second as the one before it: a version built on `updated_at` would miss
 * them all.
 */
class PersonSyncStateApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();
        $this->freezeSecond();
    }

    private function version(User $user): string
    {
        return $this->actingAsApp($user)->getJson('/api/v1/persons/sync-state')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'message', 'data' => ['version']])
            ->json('data.version');
    }

    /** Runs the change and says whether the user's version moved. */
    private function assertMoves(User $user, callable $change): void
    {
        $before = $this->version($user);
        $change();

        $this->assertNotSame($before, $this->version($user));
    }

    private function assertStays(User $user, callable $change): void
    {
        $before = $this->version($user);
        $change();

        $this->assertSame($before, $this->version($user));
    }

    private function clientOf(User $telecaller, array $attributes = []): Person
    {
        return Person::factory()->assignedToTelecaller($telecaller)->create($attributes);
    }

    public function test_it_needs_a_token(): void
    {
        $this->asGuestApp()->getJson('/api/v1/persons/sync-state')->assertUnauthorized();
    }

    public function test_a_token_with_another_ability_is_refused(): void
    {
        $this->actingAsAppWithAbility($this->admin(), UserRole::Admin)
            ->getJson('/api/v1/persons/sync-state')
            ->assertForbidden();
    }

    public function test_it_stays_the_same_when_nothing_changed(): void
    {
        $telecaller = $this->telecaller();
        $client = $this->clientOf($telecaller);
        $client->otherMobiles()->create(['mobile' => '9000000001']);
        CallLog::factory()->forTelecaller($telecaller)->forPerson($client)->create();

        $this->assertStays($telecaller, fn () => null);
        // Nor does the clock alone move it.
        $this->assertStays($telecaller, fn () => $this->travel(10)->minutes());
    }

    public function test_an_empty_list_has_a_version_too(): void
    {
        $telecaller = $this->telecaller();

        $this->assertStays($telecaller, fn () => null);
        $this->assertMoves($telecaller, fn () => $this->clientOf($telecaller));
    }

    public function test_it_moves_on_add_edit_and_delete(): void
    {
        $mr = $this->mr();
        $kept = Person::factory()->assignedToMr($mr)->create();

        $this->assertMoves($mr, function () use ($mr, &$added) {
            $added = Person::factory()->assignedToMr($mr)->create();
        });
        $this->assertMoves($mr, fn () => $kept->update(['name' => 'Dr First']));
        // A second edit inside the same second.
        $this->assertMoves($mr, fn () => $kept->update(['name' => 'Dr Second']));
        $this->assertMoves($mr, fn () => $added->delete());
    }

    /** One out, one in, in one second: the count and the newest stamp agree. */
    public function test_it_moves_when_one_client_replaces_another(): void
    {
        $mr = $this->mr();
        $old = Person::factory()->assignedToMr($mr)->create();

        $this->assertMoves($mr, function () use ($mr, $old) {
            $old->delete();
            Person::factory()->assignedToMr($mr)->create();
        });
    }

    public function test_it_moves_on_reassignment_in_and_out(): void
    {
        [$from, $to] = [$this->telecaller(), $this->telecaller()];
        $client = $this->clientOf($from);
        $toBefore = $this->version($to);

        $this->assertMoves($from, fn () => $client->update(['assigned_telecaller_id' => $to->id]));
        $this->assertNotSame($toBefore, $this->version($to));
    }

    public function test_it_moves_on_deactivate_and_activate(): void
    {
        $telecaller = $this->telecaller();
        $client = $this->clientOf($telecaller);

        $this->assertMoves($telecaller, fn () => $client->update(['is_active' => false]));
        $this->assertMoves($telecaller, fn () => $client->update(['is_active' => true]));
    }

    public function test_it_moves_when_an_extra_number_changes(): void
    {
        $telecaller = $this->telecaller();
        $client = $this->clientOf($telecaller);

        $this->assertMoves($telecaller, fn () => $client->otherMobiles()->create(['mobile' => '9000000001']));
        $this->assertMoves($telecaller, fn () => DB::table('person_mobiles')->update(['mobile' => '9000000002']));
        $this->assertMoves($telecaller, fn () => $client->otherMobiles()->delete());
    }

    public function test_it_moves_when_the_type_label_changes(): void
    {
        $telecaller = $this->telecaller();
        $this->clientOf($telecaller, ['type' => 'doctor']);

        $this->assertMoves($telecaller, fn () => ClientType::query()
            ->where('slug', 'doctor')->update(['label' => 'Physician']));
        // A label no client of this rep carries is not their news.
        $this->assertStays($telecaller, fn () => ClientType::query()
            ->where('slug', 'hospital')->update(['label' => 'Clinic']));
    }

    public function test_it_moves_when_an_assignee_is_renamed(): void
    {
        $mr = $this->mr();
        $telecaller = $this->telecaller();
        Person::factory()->assignedToMr($mr)->assignedToTelecaller($telecaller)->create();

        $this->assertMoves($telecaller, fn () => $mr->update(['name' => 'Asha Renamed']));
        $this->assertMoves($mr, fn () => $telecaller->update(['name' => 'Ravi Renamed']));
    }

    public function test_it_moves_for_a_telecaller_when_the_last_call_changes(): void
    {
        $telecaller = $this->telecaller();
        $client = $this->clientOf($telecaller);

        $this->assertMoves($telecaller, function () use ($telecaller, $client, &$call) {
            $call = CallLog::factory()->forTelecaller($telecaller)->forPerson($client)
                ->callback(now()->addHour()->toDateTimeString())->create();
        });
        $this->assertMoves($telecaller, fn () => $call->update(['notes' => 'Corrected.']));
        // The call-back falls due: the row's badge changes, no row is written.
        $this->assertMoves($telecaller, fn () => $this->travel(2)->hours());
        $this->assertMoves($telecaller, fn () => $call->update(['follow_up_done_at' => now()]));
        $this->assertMoves($telecaller, fn () => CallLog::factory()->forTelecaller($telecaller)
            ->forPerson($client)->status(CallStatus::Converted)->create());
    }

    public function test_calls_do_not_move_an_mr_or_another_telecaller(): void
    {
        $mr = $this->mr();
        [$telecaller, $other] = [$this->telecaller(), $this->telecaller()];
        $client = Person::factory()->assignedToMr($mr)->assignedToTelecaller($telecaller)->create();

        // The row never carries a call to an MR, or someone else's call.
        $this->assertStays($mr, fn () => CallLog::factory()
            ->forTelecaller($telecaller)->forPerson($client)->create());
        $this->assertStays($telecaller, fn () => CallLog::factory()
            ->forTelecaller($other)->forPerson($client)->create());
    }

    public function test_another_reps_clients_do_not_move_it(): void
    {
        [$mine, $theirs] = [$this->telecaller(), $this->telecaller()];
        $this->clientOf($mine);

        $this->assertStays($mine, function () use ($theirs, &$client) {
            $client = $this->clientOf($theirs);
        });
        $this->assertStays($mine, fn () => $client->update(['name' => 'Someone else']));
        $this->assertStays($mine, fn () => $client->otherMobiles()->create(['mobile' => '9000000009']));
        $this->assertStays($mine, fn () => $client->delete());
        $this->assertStays($mine, fn () => Person::factory()->create());
    }

    /** Whose list it is comes from the token; the query string is ignored. */
    public function test_a_request_cannot_ask_about_another_rep(): void
    {
        [$mine, $theirs] = [$this->telecaller(), $this->telecaller()];
        $this->clientOf($theirs);

        $version = $this->actingAsApp($mine)
            ->getJson('/api/v1/persons/sync-state?user_id='.$theirs->id.'&assigned_telecaller_id='.$theirs->id)
            ->json('data.version');

        $this->assertSame($this->version($mine), $version);
    }

    public function test_the_query_count_does_not_grow_with_the_list(): void
    {
        $telecaller = $this->telecaller();
        Person::factory()->count(40)->assignedToTelecaller($telecaller)->create();
        $this->actingAsApp($telecaller);

        $queries = 0;
        DB::listen(function ($query) use (&$queries) {
            $queries += preg_match('/from "(persons|person_mobiles|call_logs|client_types)"/', $query->sql);
        });
        $this->getJson('/api/v1/persons/sync-state')->assertOk();

        $this->assertSame(4, $queries);
    }
}

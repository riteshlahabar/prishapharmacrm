<?php

namespace Tests\Feature\Persons;

use App\Modules\Persons\Models\Person;
use App\Modules\Users\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Assign on the client list has to reach the apps' offline client lists. */
class PersonBulkAssignSyncTest extends TestCase
{
    private User $oldMr;

    private User $oldTelecaller;

    private User $newMr;

    private User $newTelecaller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();

        $this->oldMr = $this->mr();
        $this->oldTelecaller = $this->telecaller();
        $this->newMr = $this->mr();
        $this->newTelecaller = $this->telecaller();
    }

    private function client(): Person
    {
        return Person::factory()->create([
            'assigned_mr_id' => $this->oldMr->id,
            'assigned_telecaller_id' => $this->oldTelecaller->id,
        ]);
    }

    private function assign(array $data): TestResponse
    {
        return $this->actingAs($this->admin())->from('/clients')->patch('/clients/bulk-assign', $data);
    }

    /**
     * Both apps fetch their offline list again only when `version` moves, so
     * the rep who lost the client has to see it move as well.
     */
    public function test_the_sync_state_moves_for_the_new_and_the_old_assignees(): void
    {
        $this->freezeSecond();
        $client = $this->client();
        $bystander = $this->mr();
        Person::factory()->create(['assigned_mr_id' => $bystander->id]);

        $everyone = [$this->oldMr, $this->newMr, $this->oldTelecaller, $this->newTelecaller];
        $before = array_map($this->version(...), $everyone);
        $untouched = $this->version($bystander);

        $this->flushHeaders()->assign([
            'ids' => [$client->id],
            'assigned_mr_id' => $this->newMr->id,
            'assigned_telecaller_id' => $this->newTelecaller->id,
        ])->assertSessionHas('success');

        foreach ($everyone as $i => $user) {
            $this->assertNotSame($before[$i], $this->version($user));
        }
        $this->assertSame($untouched, $this->version($bystander));
    }

    public function test_a_new_mr_reaches_the_unchanged_telecallers_phone_too(): void
    {
        $this->freezeSecond();
        $client = $this->client();
        $before = $this->version($this->oldTelecaller);

        $this->flushHeaders()->assign(['ids' => [$client->id], 'assigned_mr_id' => $this->newMr->id]);

        $this->assertNotSame($before, $this->version($this->oldTelecaller));
    }

    public function test_updated_at_moves_as_on_a_single_edit(): void
    {
        [$client, $unticked] = [$this->client(), $this->client()];
        $before = $client->updated_at;
        $this->travel(5)->minutes();

        $this->assign(['ids' => [$client->id], 'assigned_mr_id' => $this->newMr->id]);

        $this->assertTrue($client->refresh()->updated_at->greaterThan($before));
        $this->assertEquals($before, $unticked->refresh()->updated_at);
    }

    private function version(User $user): string
    {
        return $this->actingAsApp($user)->getJson('/api/v1/persons/sync-state')->assertOk()->json('data.version');
    }
}

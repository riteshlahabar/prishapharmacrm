<?php

namespace Tests\Feature\Persons;

use App\Modules\Persons\Http\Requests\BulkAssignPersonRequest;
use App\Modules\Persons\Models\Person;
use App\Modules\Users\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Assign on the client list: the ticked rows go to the chosen MR, telecaller
 * or both, a blank side is left alone, and the permission is the edit form's.
 */
class PersonBulkAssignTest extends TestCase
{
    private const URL = '/clients/bulk-assign';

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

    private function assign(array $data, ?User $as = null, string $from = '/clients'): TestResponse
    {
        return $this->actingAs($as ?? $this->admin())->from($from)->patch(self::URL, $data);
    }

    private function assertAssignees(Person $client, ?User $mr, ?User $telecaller): void
    {
        $client->refresh();

        $this->assertSame($mr?->id, $client->assigned_mr_id);
        $this->assertSame($telecaller?->id, $client->assigned_telecaller_id);
    }

    private function assertRefused(TestResponse $response, string $field, ?string $message = null): void
    {
        $response->assertRedirect('/clients')->assertSessionMissing('success')->assertSessionHasErrorsIn(
            BulkAssignPersonRequest::ERROR_BAG,
            $message === null ? [$field] : [$field => $message],
        );
    }

    public function test_only_an_mr_leaves_the_telecaller_alone(): void
    {
        [$a, $b, $unticked] = [$this->client(), $this->client(), $this->client()];

        $this->assign(['ids' => [$a->id, $b->id], 'assigned_mr_id' => $this->newMr->id, 'assigned_telecaller_id' => ''])
            ->assertRedirect('/clients')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 clients assigned.');

        $this->assertAssignees($a, $this->newMr, $this->oldTelecaller);
        $this->assertAssignees($b, $this->newMr, $this->oldTelecaller);
        $this->assertAssignees($unticked, $this->oldMr, $this->oldTelecaller);
    }

    public function test_only_a_telecaller_leaves_the_mr_alone(): void
    {
        $client = $this->client();

        $this->assign(['ids' => [$client->id], 'assigned_mr_id' => '', 'assigned_telecaller_id' => $this->newTelecaller->id])
            ->assertSessionHas('success', '1 client assigned.');

        $this->assertAssignees($client, $this->oldMr, $this->newTelecaller);
    }

    public function test_both_change_when_both_are_chosen(): void
    {
        $client = $this->client();
        $unassigned = Person::factory()->create();

        $this->assign([
            'ids' => [$client->id, $unassigned->id],
            'assigned_mr_id' => $this->newMr->id,
            'assigned_telecaller_id' => $this->newTelecaller->id,
        ])->assertSessionHas('success', '2 clients assigned.');

        $this->assertAssignees($client, $this->newMr, $this->newTelecaller);
        $this->assertAssignees($unassigned, $this->newMr, $this->newTelecaller);
    }

    public function test_nothing_but_the_assignees_can_be_written(): void
    {
        $client = $this->client();
        $name = $client->name;

        $this->assign([
            'ids' => [$client->id], 'assigned_mr_id' => $this->newMr->id, 'name' => 'Changed', 'is_active' => 0,
        ])->assertSessionHas('success');

        $client->refresh();
        $this->assertSame($name, $client->name);
        $this->assertTrue($client->is_active);
    }

    public function test_choosing_neither_is_an_error_on_the_field(): void
    {
        $client = $this->client();

        $this->assertRefused(
            $this->assign(['ids' => [$client->id], 'assigned_mr_id' => '', 'assigned_telecaller_id' => '']),
            'assigned_mr_id',
            'Choose an MR or a telecaller.',
        );

        $this->assertAssignees($client, $this->oldMr, $this->oldTelecaller);
    }

    public function test_no_clients_ticked_is_refused(): void
    {
        $this->assertRefused(
            $this->assign(['assigned_mr_id' => $this->newMr->id]),
            'ids',
            'Tick at least one client to assign.',
        );
    }

    public function test_the_cap_is_five_hundred_clients(): void
    {
        $client = $this->client();

        $this->assertRefused(
            $this->assign(['ids' => range($client->id, $client->id + 500), 'assigned_mr_id' => $this->newMr->id]),
            'ids',
            'Assign at most 500 clients at a time.',
        );
        $this->assertAssignees($client, $this->oldMr, $this->oldTelecaller);

        $this->assign(['ids' => range($client->id, $client->id + 499), 'assigned_mr_id' => $this->newMr->id])
            ->assertSessionHas('success', '1 client assigned.');
    }

    public function test_a_non_numeric_id_is_refused(): void
    {
        $this->assertRefused(
            $this->assign(['ids' => ['1 OR 1=1'], 'assigned_mr_id' => $this->newMr->id]),
            'ids.0',
        );
    }

    public function test_a_user_of_the_wrong_role_is_refused(): void
    {
        $client = $this->client();

        $this->assertRefused(
            $this->assign(['ids' => [$client->id], 'assigned_mr_id' => $this->newTelecaller->id]),
            'assigned_mr_id',
            'The selected user is not an active MR.',
        );
        $this->assertRefused(
            // The good side must not be saved without the bad one.
            $this->assign([
                'ids' => [$client->id],
                'assigned_mr_id' => $this->newMr->id,
                'assigned_telecaller_id' => $this->newMr->id,
            ]),
            'assigned_telecaller_id',
            'The selected telecaller is not an active telecaller.',
        );

        $this->assertAssignees($client, $this->oldMr, $this->oldTelecaller);
    }

    public function test_an_inactive_user_is_refused_and_not_offered(): void
    {
        $client = $this->client();
        $mr = $this->mr(null, ['is_active' => false, 'name' => 'Gone Rep']);
        $telecaller = $this->telecaller([], ['is_active' => false, 'name' => 'Gone Caller']);

        $this->assertRefused($this->assign(['ids' => [$client->id], 'assigned_mr_id' => $mr->id]), 'assigned_mr_id');
        $this->assertRefused(
            $this->assign(['ids' => [$client->id], 'assigned_telecaller_id' => $telecaller->id]),
            'assigned_telecaller_id',
        );

        $this->assertAssignees($client, $this->oldMr, $this->oldTelecaller);
        $this->get('/clients')->assertDontSee('Gone Rep')->assertDontSee('Gone Caller');
    }

    public function test_ids_no_longer_on_record_are_skipped(): void
    {
        $client = $this->client();

        $this->assign(['ids' => [$client->id, $client->id + 999], 'assigned_mr_id' => $this->newMr->id])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '1 client assigned.');

        $this->assertAssignees($client, $this->newMr, $this->oldTelecaller);
    }

    /** A client that already had this MR counts as assigned, on MySQL too. */
    public function test_a_client_already_with_the_assignee_is_counted(): void
    {
        $this->freezeSecond();
        $client = $this->client();

        $this->assign(['ids' => [$client->id], 'assigned_mr_id' => $this->oldMr->id])
            ->assertSessionHas('success', '1 client assigned.');
    }

    public function test_it_needs_the_edit_permission(): void
    {
        $client = $this->client();
        $data = ['ids' => [$client->id], 'assigned_mr_id' => $this->newMr->id];

        $this->patch(self::URL, $data)->assertRedirect('/login');
        // Deleting is a different right.
        $this->assign($data, $this->grant($this->telecaller(), 'persons.delete'))->assertForbidden();
        $this->assertAssignees($client, $this->oldMr, $this->oldTelecaller);

        $this->assign($data, $this->grant($this->telecaller(), 'persons.update'))->assertSessionHas('success');
        $this->assertAssignees($client, $this->newMr, $this->oldTelecaller);
    }

    public function test_the_list_shows_each_button_by_its_own_permission(): void
    {
        $this->client();
        $list = fn (User $user) => $this->actingAs($user)->get('/clients')->assertOk();

        $list($this->admin())->assertSee('bulk-assign-btn', false)->assertSee('bulk-assign-modal', false)
            ->assertSee('bulk-delete-btn', false)->assertSee('select-all-clients', false);

        $list($this->telecaller())->assertDontSee('bulk-assign', false)
            ->assertDontSee('select-all-clients', false);

        $list($this->grant($this->telecaller(), 'persons.delete'))->assertDontSee('bulk-assign', false)
            ->assertSee('bulk-delete-btn', false)->assertSee('select-all-clients', false);

        $list($this->grant($this->telecaller(), 'persons.update'))->assertSee('bulk-assign-btn', false)
            ->assertDontSee('Delete Selected')->assertSee('js-client-check', false);
    }

    public function test_save_returns_to_the_same_filters_page_and_size(): void
    {
        $client = $this->client();
        $from = '/clients?search=a&status=active&per_page=50&page=2';

        $this->assign(['ids' => [$client->id], 'assigned_mr_id' => $this->newMr->id], from: $from)
            ->assertRedirect($from);
        $this->assign(['ids' => [$client->id]], from: $from)->assertRedirect($from);
    }

    public function test_a_refusal_reopens_the_modal_with_the_clients_still_ticked(): void
    {
        [$ticked, $unticked] = [$this->client(), $this->client()];
        $open = 'getOrCreateInstance(modal).show()';

        $this->actingAs($this->admin())->get('/clients')->assertDontSee($open, false);

        $html = $this->followingRedirects()
            ->assign(['ids' => [(string) $ticked->id], 'assigned_telecaller_id' => $this->newMr->id])
            ->assertOk()
            ->assertSee($open, false)
            ->assertSee('The selected telecaller is not an active telecaller.')
            // In the modal only, not in the page's alert as well.
            ->assertDontSee('Please fix the following:')
            ->getContent();

        $this->assertMatchesRegularExpression($this->tickedBox($ticked), $html);
        $this->assertDoesNotMatchRegularExpression($this->tickedBox($unticked), $html);
    }

    private function tickedBox(Person $client): string
    {
        return '/<input[^>]*name="ids\[\]"[^>]*value="'.$client->id.'"[^>]*\schecked>/';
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

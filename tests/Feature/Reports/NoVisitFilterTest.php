<?php

namespace Tests\Feature\Reports;

use App\Modules\Persons\Models\Person;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The client list's filters and Assign button, on the 30 Days No Visit report. */
class NoVisitFilterTest extends TestCase
{
    private const URL = '/reports/30-days-no-visit';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-31 18:00', 'Asia/Kolkata'));
        $this->seedClientTypes();
    }

    // ---------------------------------------------------------------- filters

    public function test_the_mr_telecaller_and_search_filters_narrow_the_list(): void
    {
        [$mr, $telecaller] = [$this->mr(), $this->telecaller()];
        $this->client('Alpha', ['assigned_mr_id' => $mr->id, 'city' => 'Pune']);
        $this->client('Bravo', ['assigned_telecaller_id' => $telecaller->id, 'city' => 'Pune', 'mobile' => '9000000042']);
        $this->client('Charlie', ['assigned_mr_id' => $mr->id, 'assigned_telecaller_id' => $telecaller->id, 'city' => 'Nashik']);
        // A filter narrows the report; it never brings a contacted or inactive client in.
        Visit::factory()->onDate('2026-12-30')
            ->forPerson($this->client('Busy', ['assigned_mr_id' => $mr->id, 'city' => 'Pune']))->create();
        $this->client('Closed', ['assigned_mr_id' => $mr->id, 'is_active' => false]);

        $this->assertSame(['Alpha', 'Charlie'], $this->names("?assigned_mr_id={$mr->id}"));
        $this->assertSame(['Bravo', 'Charlie'], $this->names("?assigned_telecaller_id={$telecaller->id}"));
        $this->assertSame(['Charlie'], $this->names("?assigned_mr_id={$mr->id}&assigned_telecaller_id={$telecaller->id}"));
        $this->assertSame(['Alpha', 'Bravo'], $this->names('?search=pune'));
        $this->assertSame(['Bravo'], $this->names('?search=9000000042'));
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $this->names('?search=&assigned_mr_id=&assigned_telecaller_id='));
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $this->names('?status=inactive&idle_since=2030-01-01'));
        $this->report('?search=nobody')->assertSee('No clients match these filters.');
    }

    public function test_the_filters_survive_sorting_paging_and_the_download(): void
    {
        $mr = $this->mr();
        Person::factory()->count(21)->create(['assigned_mr_id' => $mr->id, 'city' => 'Pune']);
        $this->client('Someone else', ['city' => 'Pune']);
        $filters = ['search' => 'Pune', 'assigned_mr_id' => $mr->id];
        $query = '?'.http_build_query($filters);

        $page = $this->report($query.'&sort=city')
            ->assertSee(route('reports.no-visit', $filters + ['sort' => 'name']))
            ->assertSee('<option value="'.$mr->id.'" selected>', false)
            ->assertSee('<input type="hidden" name="sort" value="city">', false)
            ->assertSee(route('reports.no-visit.export', $filters + ['sort' => 'city', 'format' => 'csv']));
        $this->assertStringContainsString("assigned_mr_id={$mr->id}", $page->viewData('rows')->url(2));

        $file = $this->actingAs($this->admin())->get(self::URL.'/export'.$query)->assertOk()->streamedContent();
        $this->assertCount(22, explode("\n", trim($file)), 'the heading and the 21 matching clients');
    }

    public function test_the_rows_per_page_are_chosen_from_the_list(): void
    {
        Person::factory()->count(60)->create(['city' => 'Pune']);
        $shown = fn (string $query) => count($this->report($query)->viewData('rows')->items());

        $this->assertSame([25, 50, 60], [$shown(''), $shown('?per_page=50'), $shown('?per_page=500')]);

        foreach (['20', '100000', '-5', 'abc'] as $size) {
            $this->assertSame(25, $shown("?per_page={$size}"), "per_page={$size}");
        }

        $this->report()->assertSee('id="per-page"', false)
            ->assertSeeInOrder(array_map(fn (int $size) => 'value="'.$size.'"', [25, 50, 100, 200, 500]), false);

        // Kept by the pager, a sort and a filter.
        $page = $this->report('?search=Pune&per_page=50');
        $this->assertStringContainsString('per_page=50', $page->viewData('rows')->url(2));
        $page->assertSee(route('reports.no-visit', ['search' => 'Pune', 'sort' => 'city', 'per_page' => 50]))
            ->assertSee('<input type="hidden" name="per_page" value="50">', false);
    }

    // ----------------------------------------------------------------- assign

    public function test_assign_returns_to_the_same_filtered_report(): void
    {
        [$old, $new, $telecaller] = [$this->mr(), $this->mr(), $this->telecaller()];
        $client = $this->client('Alpha', ['assigned_mr_id' => $old->id, 'assigned_telecaller_id' => $telecaller->id]);
        $from = self::URL.'?search=Alpha&sort=city';

        $this->report('?search=Alpha&sort=city')
            ->assertSee('id="bulk-assign-btn"', false)->assertSee('id="select-all-clients"', false)
            ->assertSee(route('clients.bulk-assign'))->assertSee('value="'.$client->id.'"', false);

        $this->from($from)->patch(route('clients.bulk-assign'), ['ids' => [$client->id], 'assigned_mr_id' => $new->id])
            ->assertRedirect($from)->assertSessionHas('success', '1 client assigned.');

        $client->refresh();
        $this->assertSame([$new->id, $telecaller->id], [$client->assigned_mr_id, $client->assigned_telecaller_id]);
        $this->get($from)->assertSee('1 client assigned.');
    }

    public function test_a_refused_assign_comes_back_with_its_message_and_ticks(): void
    {
        $client = $this->client('Alpha');
        $this->client('Bravo');

        $page = $this->actingAs($this->admin())->from(self::URL)->followingRedirects()
            ->patch(route('clients.bulk-assign'), ['ids' => [$client->id]])
            ->assertOk()->assertSee('Choose an MR or a telecaller.');

        $this->assertMatchesRegularExpression('/value="'.$client->id.'"\s+aria-label="Select Alpha" checked/', $page->getContent());
        $this->assertDoesNotMatchRegularExpression('/aria-label="Select Bravo" checked/', $page->getContent());
    }

    public function test_assign_is_hidden_without_the_permission(): void
    {
        $this->client('Alpha');

        $this->actingAs($this->revoke($this->telecaller(), 'persons.update'))->get(self::URL)->assertOk()
            ->assertSee('Alpha')->assertDontSee('bulk-assign', false)->assertDontSee('js-client-check', false);
    }

    // ----------------------------------------------------------------- helpers

    private function report(string $query = ''): TestResponse
    {
        return $this->actingAs($this->admin())->get(self::URL.$query)->assertOk();
    }

    /** @return list<string> */
    private function names(string $query): array
    {
        return array_column($this->report($query)->viewData('rows')->items(), 'name');
    }

    private function client(string $name, array $attributes = []): Person
    {
        return Person::factory()->create(['name' => $name] + $attributes);
    }
}

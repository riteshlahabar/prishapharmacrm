<?php

namespace Tests\Feature\Reports;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Persons\Models\Person;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Active clients with neither a visit nor a call, by anyone, in 30 days. */
class NoVisitReportTest extends TestCase
{
    private const URL = '/reports/30-days-no-visit';

    protected function setUp(): void
    {
        parent::setUp();

        // Late in the day: a cutoff off the clock would get the 30th day wrong.
        $this->travelTo(Carbon::parse('2026-12-31 18:00', 'Asia/Kolkata'));
        $this->seedClientTypes();
    }

    // -------------------------------------------------------- who is listed

    public function test_thirty_days_ago_is_not_listed_and_thirty_one_is(): void
    {
        $this->visited('Visit 30', '2026-12-01');
        $this->visited('Visit 31', '2026-11-30');
        $this->called('Call 30', '2026-12-01 00:00:00');
        $this->called('Call 31', '2026-11-30 23:59:59');

        $this->assertSame(['Call 31', 'Visit 31'], $this->names());
    }

    public function test_either_a_visit_or_a_call_keeps_a_client_off_the_list(): void
    {
        $this->called('Old visit, new call', '2026-12-30 11:00', $this->visited('Old visit, new call', '2026-10-01'));
        $this->visited('Old call, new visit', '2026-12-30', $this->called('Old call, new visit', '2026-10-01 11:00'));
        $this->visited('Visit only', '2026-12-30');
        $this->called('Call only', '2026-12-30 11:00');
        $both = $this->called('Both old', '2026-09-15 11:00', $this->visited('Both old', '2026-10-01'));
        // A later entry for an earlier day must not become the "last" visit.
        $this->visited('Both old', '2026-08-01', $both);

        $rows = $this->rows();

        $this->assertSame(['Both old'], array_column($rows, 'name'));
        $this->assertSame(['01/10/2026', '15/09/2026'], [$rows[0]['last_visit'], $rows[0]['last_call']]);
    }

    public function test_a_client_never_contacted_is_listed_as_never(): void
    {
        $client = $this->client('New Clinic', ['type' => 'hospital', 'mobile' => '09876543210', 'city' => 'Nashik']);

        $this->assertSame([[
            'id' => $client->id, 'name' => 'New Clinic', 'type' => 'Hospital', 'mobile' => '09876543210',
            'city' => 'Nashik', 'last_visit' => 'Never', 'last_call' => 'Never',
        ]], $this->rows());

        $this->report()->assertSeeInOrder(['New Clinic', 'Hospital', '09876543210', 'Nashik', 'Never', 'Never'])
            ->assertSee(route('clients.show', $client->id));
    }

    public function test_an_inactive_client_is_left_out(): void
    {
        $this->client('Closed Clinic', ['is_active' => false]);

        $this->assertSame([], $this->names());
        $this->report()->assertSee('Every active client was visited or called in the last 30 days.');
    }

    // --------------------------------------------------------- sort and pages

    public function test_every_heading_sorts(): void
    {
        $a = $this->client('Alpha', ['type' => 'medical', 'mobile' => '9000000003', 'city' => null]);
        $b = $this->client('Bravo', ['type' => 'hospital', 'mobile' => null, 'city' => 'Pune']);
        $c = $this->client('Charlie', ['type' => 'doctor', 'mobile' => '9000000001', 'city' => 'Agra']);
        $this->visited('', '2026-10-05', $a);
        $this->visited('', '2026-09-05', $b);
        $this->called('', '2026-08-05 10:00', $a);
        $this->called('', '2026-10-05 10:00', $c);

        $expected = [
            'name' => ['Alpha', 'Bravo', 'Charlie'],
            // Doctor, Hospital, Medical Store: by the label shown.
            'type' => ['Charlie', 'Bravo', 'Alpha'],
            'mobile' => ['Charlie', 'Alpha', 'Bravo'],
            'city' => ['Charlie', 'Bravo', 'Alpha'],
            'last_visit' => ['Charlie', 'Bravo', 'Alpha'],
            'last_call' => ['Bravo', 'Alpha', 'Charlie'],
        ];

        $page = $this->report();

        foreach ($expected as $key => $names) {
            $this->assertSame($names, $this->names("?sort={$key}"), "sorted by {$key}");
            $page->assertSee(route('reports.no-visit', ['sort' => $key]));
        }
    }

    public function test_the_list_pages_without_losing_or_repeating_a_client(): void
    {
        Person::factory()->count(25)->create(['name' => 'Same Name']);

        $first = $this->report('?sort=last_visit')->viewData('rows');
        $second = $this->report('?sort=last_visit&page=2')->viewData('rows');

        $this->assertSame([25, 20, 5], [$first->total(), count($first->items()), count($second->items())]);
        $this->assertCount(25, array_unique([...array_column($first->items(), 'id'), ...array_column($second->items(), 'id')]));
        $this->assertStringContainsString('sort=last_visit', $first->url(2));
    }

    public function test_the_page_costs_the_same_queries_however_many_clients_there_are(): void
    {
        $admin = $this->admin();
        $this->client('One');

        $count = function () use ($admin): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($admin)->get(self::URL)->assertOk();

            return count(DB::getQueryLog());
        };

        $count();
        $before = $count();
        Visit::factory()->onDate('2026-10-01')->count(10)->create();

        $this->assertSame($before, $count());
    }

    // --------------------------------------------------------------- downloads

    /** @return array<string, array{SheetFormat}> */
    public static function formats(): array
    {
        return ['csv' => [SheetFormat::Csv], 'xlsx' => [SheetFormat::Xlsx], 'xls' => [SheetFormat::Xls]];
    }

    #[DataProvider('formats')]
    public function test_the_download_carries_every_row_in_the_order_on_screen(SheetFormat $format): void
    {
        $this->visited('', '2026-10-01', $this->client('=cmd|calc', ['type' => 'doctor', 'mobile' => '09876543210', 'city' => null]));
        Person::factory()->count(24)->create();
        $this->visited('Busy Clinic', '2026-12-30');
        $response = $this->actingAs($this->admin())->get(self::URL."/export?sort=last_visit&format={$format->value}")
            ->assertOk()->assertDownload("prisha_30-days-no-visit_31-12-2026.{$format->value}");
        $rows = $this->cells($response, $format);

        $this->assertCount(26, $rows, 'the heading and all 25 clients, not one page');
        $this->assertSame(['Client', 'Type', 'Mobile', 'City', 'Last Visit', 'Last Call'], $rows[0]);
        $this->assertSame(["'=cmd|calc", 'Doctor', '09876543210', '—', '01/10/2026', 'Never'], $rows[25]);
    }

    // ------------------------------------------------------------ who sees it

    public function test_a_telecaller_sees_the_clients_their_client_list_shows(): void
    {
        $telecaller = $this->telecaller();
        $this->client('Mine', ['assigned_telecaller_id' => $telecaller->id]);
        $this->client('Shared');
        // Another telecaller's call counts: the client was contacted.
        $this->called('Called by a colleague', '2026-12-30 10:00');

        $list = $this->actingAs($telecaller)->get(route('clients.index'))->assertOk()->viewData('clients');
        $rows = $this->actingAs($telecaller)->get(self::URL)->assertOk()->viewData('rows');

        $this->assertSame(['Mine', 'Shared'], array_column($rows->items(), 'name'));
        $this->assertEmpty(array_diff(array_column($rows->items(), 'id'), collect($list->items())->pluck('id')->all()));
    }

    public function test_the_name_is_a_link_only_for_a_viewer_who_may_open_clients(): void
    {
        $client = $this->client('City Clinic');

        $this->actingAs($this->revoke($this->telecaller(), 'persons.view'))->get(self::URL)
            ->assertOk()->assertSee('City Clinic')->assertDontSee(route('clients.show', $client->id));
    }

    public function test_viewing_and_downloading_each_need_their_permission(): void
    {
        $this->get(self::URL)->assertRedirect('/login');
        $this->get(self::URL.'/export')->assertRedirect('/login');

        $telecaller = $this->telecaller();
        $this->actingAs($telecaller)->get(self::URL)->assertOk()->assertDontSee(self::URL.'/export');
        $this->actingAs($telecaller)->get(self::URL.'/export')->assertForbidden();
        $this->actingAs($this->mr())->get(self::URL)->assertForbidden();

        $granted = $this->grant($telecaller, 'reports.export');
        $this->actingAs($granted)->get(self::URL)->assertSee(self::URL.'/export?format=xlsx');
        $this->actingAs($granted)->get(self::URL.'/export')->assertOk();

        $this->actingAs($this->revoke($granted, 'reports.view'))->get(self::URL)->assertForbidden();
    }

    // --------------------------------------------------------------- bad input

    public function test_an_unknown_sort_or_format_falls_back(): void
    {
        $this->client('Bravo');
        $this->client('Alpha');

        $this->assertSame(['Alpha', 'Bravo'], $this->names('?sort='.urlencode('name desc; drop table persons')));
        $this->actingAs($this->admin())->get(self::URL.'/export?format=exe')
            ->assertDownload('prisha_30-days-no-visit_31-12-2026.csv');
    }

    public function test_a_list_where_text_belongs_returns_to_the_clean_report(): void
    {
        $admin = $this->admin();

        foreach ([
            '?sort[]=name' => 'sort', '/export?format[]=csv' => 'format', '?search[]=x' => 'search',
            '?assigned_mr_id=abc' => 'assigned_mr_id', '?assigned_telecaller_id[]=1' => 'assigned_telecaller_id',
        ] as $query => $field) {
            $this->actingAs($admin)->from(self::URL.$query)->get(self::URL.$query)
                ->assertRedirect(self::URL)->assertSessionHasErrors($field);
        }
    }

    public function test_names_are_escaped(): void
    {
        $this->client('<script>alert(1)</script>', ['city' => '<b>Pune</b>']);

        $this->report()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>Pune</b>', false);
    }

    public function test_the_reports_page_and_the_sidebar_link_to_it(): void
    {
        $page = $this->actingAs($this->admin())->get('/reports')->assertOk();
        // Its card (Open, CSV) and the sidebar's submenu entry.
        $this->assertSame(2, substr_count($page->getContent(), 'href="'.route('reports.no-visit').'"'));
        $page->assertSee(route('reports.no-visit.export'));
    }

    // ----------------------------------------------------------------- helpers

    private function report(string $query = ''): TestResponse
    {
        return $this->actingAs($this->admin())->get(self::URL.$query)->assertOk();
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $query = ''): array
    {
        return $this->report($query)->viewData('rows')->items();
    }

    /** @return list<string> */
    private function names(string $query = ''): array
    {
        return array_column($this->rows($query), 'name');
    }

    private function client(string $name, array $attributes = []): Person
    {
        return Person::factory()->create(['name' => $name] + $attributes);
    }

    private function visited(string $name, string $date, ?Person $client = null): Person
    {
        $client ??= $this->client($name);
        Visit::factory()->forPerson($client)->onDate($date)->create();

        return $client;
    }

    private function called(string $name, string $at, ?Person $client = null): Person
    {
        $client ??= $this->client($name);
        CallLog::factory()->forPerson($client)->create(['called_at' => $at]);

        return $client;
    }

    /** @return list<list<mixed>> */
    private function cells(TestResponse $response, SheetFormat $format): array
    {
        if ($format === SheetFormat::Csv) {
            $lines = explode("\n", trim(substr($response->streamedContent(), 3)));

            return array_map(fn (string $line) => str_getcsv($line), $lines);
        }

        return IOFactory::createReader($format->phpSpreadsheetType())
            ->load($response->baseResponse->getFile()->getPathname())
            ->getActiveSheet()
            ->toArray(null, false, false);
    }
}

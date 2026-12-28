<?php

namespace Tests\Feature\Reports;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Messages\Models\Message;
use App\Modules\Persons\Models\Person;
use App\Modules\Users\Models\User;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Total Visits" and "Total Calls" on one person's day: how often this MR or
 * telecaller has been to, or rung, that client up to and including the day.
 */
class DailyActivityTotalsTest extends TestCase
{
    private const DAY = '2026-12-18';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::DAY.' 15:00', 'Asia/Kolkata'));
    }

    public function test_an_mrs_visits_to_a_client_are_counted_up_to_the_day_viewed(): void
    {
        $mr = $this->mr();
        $client = Person::factory()->create();
        $this->visits($mr, $client, 6, '2026-12-01');
        $this->visits($mr, $client, 1, self::DAY);

        // None of these belong in the figure.
        $this->visits($this->mr(), $client, 4, '2026-12-01');
        $this->visits($mr, Person::factory()->create(), 3, '2026-12-01');

        $this->day($mr)->assertOk()->assertSee('Total Visits');
        $this->assertSame([$client->id => 7], $this->day($mr)->viewData('day')['visits_to_date']);

        // An earlier day does not know about the later visit.
        $this->assertSame([$client->id => 6], array_intersect_key(
            $this->day($mr, '2026-12-01')->viewData('day')['visits_to_date'], [$client->id => 0],
        ));
    }

    public function test_two_visits_to_one_client_on_a_day_both_show_the_same_total(): void
    {
        $mr = $this->mr();
        $client = Person::factory()->create(['name' => 'City Clinic']);
        $this->visits($mr, $client, 9, '2026-12-10');
        $this->visits($mr, $client, 2, self::DAY);

        $html = $this->day($mr)->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, '<td class="text-end">11</td>'));
    }

    public function test_a_telecallers_calls_to_a_client_are_counted_up_to_the_day_viewed(): void
    {
        $telecaller = $this->telecaller();
        $client = Person::factory()->create();
        $this->calls($telecaller, $client, 6, '2026-12-01 10:00');
        $this->calls($telecaller, $client, 1, self::DAY.' 23:59:59');
        $this->calls($this->telecaller(), $client, 4, '2026-12-01 10:00');
        $this->calls($telecaller, $client, 5, '2026-12-19 00:00:00');

        $response = $this->day($telecaller)->assertOk()->assertSee('Total Calls')->assertDontSee('Total Visits');

        $this->assertSame([$client->id => 7], $response->viewData('day')['calls_to_date']);
        $this->assertStringContainsString('<td class="text-end">7</td>', $response->getContent());

        // The telecaller's own view of the day says the same.
        $this->assertSame([$client->id => 7], $this->day($telecaller, self::DAY, $telecaller)->viewData('day')['calls_to_date']);
    }

    public function test_the_totals_cost_one_query_however_many_clients_there_are(): void
    {
        $mr = $this->mr();
        $telecaller = $this->telecaller();
        $admin = $this->admin();
        Visit::factory()->forMr($mr)->create();
        CallLog::factory()->forTelecaller($telecaller)->create();

        $count = function (User $person) use ($admin): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->day($person, self::DAY, $admin)->assertOk();

            return count(DB::getQueryLog());
        };

        $count($mr);
        $before = [$count($mr), $count($telecaller)];

        Visit::factory()->forMr($mr)->count(8)->create();
        CallLog::factory()->forTelecaller($telecaller)->count(8)->create();

        $this->assertSame($before, [$count($mr), $count($telecaller)]);
    }

    public function test_the_list_and_an_empty_day_are_unchanged(): void
    {
        $this->actingAs($this->admin())->get('/reports/daily-activity')
            ->assertDontSee('Total Visits')->assertDontSee('Total Calls');

        $this->day($this->mr())->assertSee('colspan="9"', false)->assertSee('No visits on this day.');
        $this->day($this->telecaller())->assertSee('colspan="9"', false)->assertSee('No calls on this day.');
    }

    /** @return array<string, array{SheetFormat}> */
    public static function excelFormats(): array
    {
        return ['xlsx' => [SheetFormat::Xlsx], 'xls' => [SheetFormat::Xls]];
    }

    #[DataProvider('excelFormats')]
    public function test_the_total_lands_in_excel_as_a_number_and_only_on_its_own_lines(SheetFormat $format): void
    {
        $mr = $this->mr();
        $telecaller = $this->telecaller();
        $client = Person::factory()->create();
        Attendance::factory()->forMr($mr)->create();
        $this->visits($mr, $client, 7, self::DAY);
        $this->calls($telecaller, $client, 3, self::DAY.' 10:00');
        Message::factory()->from($telecaller)->to($mr)->create();

        // Check in, the seven visits, check out.
        $this->assertSame(['Total Visits', '—', ...array_fill(0, 7, 7), '—'], $this->column($mr, $format, 6));
        // Three calls, then the message.
        $this->assertSame(['Total Calls', 3, 3, 3, '—'], $this->column($telecaller, $format, 5));
    }

    // ----------------------------------------------------------------- helpers

    private function day(User $person, string $date = self::DAY, ?User $viewer = null): TestResponse
    {
        return $this->actingAs($viewer ?? $this->admin())
            ->get("/reports/daily-activity?user_id={$person->id}&date={$date}");
    }

    private function visits(User $mr, Person $client, int $count, string $date): void
    {
        Visit::factory()->forMr($mr)->forPerson($client)->onDate($date)->count($count)->create();
    }

    private function calls(User $telecaller, Person $client, int $count, string $at): void
    {
        CallLog::factory()->forTelecaller($telecaller)->forPerson($client)->count($count)->create(['called_at' => $at]);
    }

    /** @return list<mixed> one column of the download, heading first, with the cells' own types */
    private function column(User $person, SheetFormat $format, int $index): array
    {
        $response = $this->actingAs($this->admin())->get(
            "/reports/daily-activity/export?user_id={$person->id}&date=".self::DAY."&format={$format->value}",
        )->assertOk();

        $rows = IOFactory::createReader($format->phpSpreadsheetType())
            ->load($response->baseResponse->getFile()->getPathname())
            ->getActiveSheet()
            ->toArray(null, false, false);

        // .xls stores every number as a float.
        return array_map(fn ($cell) => is_float($cell) ? (int) $cell : $cell, array_column($rows, $index));
    }
}

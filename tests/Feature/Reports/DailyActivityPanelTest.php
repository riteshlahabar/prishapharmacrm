<?php

namespace Tests\Feature\Reports;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Calls\Enums\CallStatus;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Messages\Models\Message;
use App\Modules\Persons\Models\Person;
use App\Modules\Products\Models\Product;
use App\Modules\Users\Models\User;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The daily activity report on screen: everyone's totals for a day, one
 * person's whole day, and who may open whose.
 */
class DailyActivityPanelTest extends TestCase
{
    private const URL = '/reports/daily-activity';

    protected function setUp(): void
    {
        parent::setUp();

        // A Friday afternoon in India.
        $this->travelTo(Carbon::parse('2026-12-18 15:00', 'Asia/Kolkata'));
    }

    // ------------------------------------------------------ everyone's totals

    public function test_the_list_shows_every_mr_and_telecaller_with_todays_totals(): void
    {
        $mr = $this->mr(null, ['name' => 'Asha Rep']);
        $telecaller = $this->telecaller([], ['name' => 'Priya Caller']);
        $idle = $this->mr(null, ['name' => 'Idle Rep']);
        $client = Person::factory()->create();

        $visit = Visit::factory()->forMr($mr)->forPerson($client)->create();
        Visit::factory()->forMr($mr)->forPerson($client)->create();
        Visit::factory()->forMr($mr)->daysAgo(1)->create();
        $this->sell($visit, 3, '100.50');

        $call = CallLog::factory()->forTelecaller($telecaller)->converted()->create();
        CallLog::factory()->forTelecaller($telecaller)->create();
        CallLog::factory()->forTelecaller($telecaller)->calledDaysAgo(1)->create();
        $this->sell($call, 2, '250.25');

        $response = $this->actingAs($this->admin())->get(self::URL)
            ->assertOk()
            ->assertSee('18/12/2026')
            ->assertSee('₹301.50')
            ->assertSee('₹500.50')
            ->assertSee(e(route('reports.daily-activity', ['user_id' => $mr->id, 'date' => '2026-12-18'])), false);

        $rows = collect($response->viewData('rows')->items())->keyBy('id');

        $this->assertCount(3, $rows, 'an admin account is not a person on this report');
        $this->assertSame(
            ['MR', 2, null, 1, null, 301.5],
            [$rows[$mr->id]['role'], $rows[$mr->id]['visits'], $rows[$mr->id]['calls'],
                $rows[$mr->id]['clients'], $rows[$mr->id]['converted'], $rows[$mr->id]['sale']],
        );
        $this->assertSame(
            ['Telecaller', null, 2, 2, 1, 500.5],
            [$rows[$telecaller->id]['role'], $rows[$telecaller->id]['visits'], $rows[$telecaller->id]['calls'],
                $rows[$telecaller->id]['clients'], $rows[$telecaller->id]['converted'], $rows[$telecaller->id]['sale']],
        );
        $this->assertSame(0, $rows[$idle->id]['visits'], 'a rep who did nothing is still listed');
    }

    public function test_the_list_sorts_by_a_column_and_pages(): void
    {
        User::factory()->mr()->count(20)->create();
        $busy = $this->mr(null, ['name' => 'Zed Busy']);
        Visit::factory()->forMr($busy)->count(3)->create();
        $this->telecaller();

        $admin = $this->admin();

        $first = $this->actingAs($admin)->get(self::URL.'?sort=visits')->assertOk()->viewData('rows');

        $this->assertSame($busy->id, $first->items()[0]['id']);
        $this->assertSame(22, $first->total());
        $this->assertCount(20, $first->items());

        $second = $this->actingAs($admin)->get(self::URL.'?sort=visits&page=2')->assertOk()->viewData('rows');

        $this->assertCount(2, $second->items());
        $this->assertNull($second->items()[1]['visits'], 'a telecaller has no visits figure, so sorts last');
    }

    public function test_the_list_costs_the_same_queries_however_many_people_there_are(): void
    {
        $admin = $this->admin();
        Visit::factory()->create();
        CallLog::factory()->create();

        $count = function () use ($admin): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($admin)->get(self::URL)->assertOk();

            return count(DB::getQueryLog());
        };

        $count();
        $before = $count();

        Visit::factory()->count(5)->create();
        CallLog::factory()->count(5)->create();

        $this->assertSame($before, $count());
    }

    // ------------------------------------------------------------ an MR's day

    public function test_an_mrs_day_shows_the_shift_and_every_visit_in_time_order(): void
    {
        $mr = $this->mr(null, ['name' => 'Asha Rep']);

        Attendance::factory()->forMr($mr)->create();

        // Entered out of order, and one with no clock at all.
        $late = $this->logVisit($mr, 'Late Clinic', ['in_time' => '16:00', 'out_time' => '16:30']);
        $this->logVisit($mr, 'Untimed Clinic', ['in_time' => null, 'out_time' => null]);
        $early = $this->logVisit($mr, 'Early Clinic', ['in_time' => '09:45', 'out_time' => '10:15', 'notes' => 'Wants samples']);
        $this->logVisit($mr, 'Yesterday Clinic', ['visit_date' => '2026-12-17']);
        $this->logVisit($this->mr(), 'Colleague Clinic');

        $early->update(['location_address' => 'MG Road, Andheri West, Mumbai', 'photo_path' => 'visit-photos/2026/12/a.jpg']);
        $this->sell($early, 2, '150.00');
        $early->products()->create(['product_id' => null, 'custom_name' => 'Herbal Tonic', 'box_qty' => 1, 'unit_cost' => '99.50']);
        $this->sell($late, 1, '1000.00');

        $this->day($this->admin(), $mr)
            ->assertOk()
            ->assertSeeInOrder(['Early Clinic', 'Late Clinic', 'Untimed Clinic'])
            ->assertSee(['9:30 AM', '6:15 PM', '8h 45m'])
            ->assertSee(['9:45 AM – 10:15 AM', 'Wants samples', 'Product detailing'])
            ->assertSee(['MG Road, Andheri West, Mumbai', 'maps/search/?api=1&query=19.0760000,72.8777000'], false)
            ->assertSee(['Herbal Tonic × 1', 'Custom', '₹399.50', '₹1,399.50'])
            ->assertSee(route('visits.photo', $early->id))
            ->assertDontSee('visit-photos/2026/12/a.jpg')
            ->assertDontSee('Yesterday Clinic')
            ->assertDontSee('Colleague Clinic');
    }

    public function test_a_shift_with_no_check_out_says_so(): void
    {
        $mr = $this->mr();
        $admin = $this->admin();

        $this->day($admin, $mr)->assertSee('No check-in on this day.')->assertSee('No visits on this day.');

        Attendance::factory()->forMr($mr)->openShift()->create();
        Attendance::factory()->forMr($mr)->daysAgo(1)->openShift()->create();

        $this->day($admin, $mr)->assertSee('Still on duty');
        $this->day($admin, $mr, '2026-12-17')->assertSee('Not checked out');
    }

    // ----------------------------------------------------- a telecaller's day

    public function test_a_telecallers_day_shows_calls_in_time_order_and_messages_sent(): void
    {
        $telecaller = $this->telecaller([], ['name' => 'Priya Caller']);
        $mr = $this->mr(null, ['name' => 'Asha Rep']);

        $this->logCall($telecaller, 'Afternoon Clinic', '14:20', ['status' => CallStatus::Callback, 'follow_up_at' => '2026-12-21 11:00']);
        $morning = $this->logCall($telecaller, 'Morning Clinic', '09:05', ['status' => CallStatus::Converted, 'notes' => 'Ordered on the phone']);
        $this->logCall($this->telecaller(), 'Colleague Clinic', '10:00');
        $this->sell($morning, 4, '75.00');

        Message::factory()->from($telecaller)->to($mr)->create(['subject' => 'Please visit', 'body' => 'They want a demo', 'created_at' => '2026-12-18 14:30']);
        Message::factory()->from($telecaller)->to($mr)->create(['subject' => 'Old news', 'created_at' => '2026-12-17 14:30']);

        $this->day($this->admin(), $telecaller)
            ->assertOk()
            ->assertSeeInOrder(['First call', '9:05 AM', 'Last call', '2:20 PM'])
            ->assertSeeInOrder(['Morning Clinic', 'Afternoon Clinic'])
            ->assertSee([$morning->person->mobile, 'Ordered on the phone', 'Converted', 'Call back', '21/12/2026 11:00 AM', '₹300.00'])
            ->assertSee(['Please visit', 'They want a demo', 'Asha Rep'])
            ->assertDontSee('Check in')
            ->assertDontSee('Old news')
            ->assertDontSee('Colleague Clinic');
    }

    public function test_a_busy_day_is_shown_whole(): void
    {
        $telecaller = $this->telecaller();
        CallLog::factory()->forTelecaller($telecaller)->count(120)->create();

        $this->assertCount(120, $this->day($this->admin(), $telecaller)->viewData('day')['calls']);
    }

    // ------------------------------------------------------- the Indian day

    public function test_a_call_around_midnight_lands_on_its_own_indian_day(): void
    {
        $telecaller = $this->telecaller();
        $admin = $this->admin();

        $this->travelTo(Carbon::parse('2026-12-17 23:58', 'Asia/Kolkata'));
        CallLog::factory()->forTelecaller($telecaller)->create(['person_id' => Person::factory()->create(['name' => 'Before Midnight'])->id]);

        // 00:05 in India is still the 17th in UTC.
        $this->travelTo(Carbon::parse('2026-12-18 00:05', 'Asia/Kolkata'));
        CallLog::factory()->forTelecaller($telecaller)->create(['person_id' => Person::factory()->create(['name' => 'After Midnight'])->id]);

        $this->day($admin, $telecaller, '2026-12-17')->assertSee('Before Midnight')->assertDontSee('After Midnight');

        // And "today", with no date given, has already moved on.
        $this->actingAs($admin)->get(self::URL.'?user_id='.$telecaller->id)
            ->assertSee(['18/12/2026', 'After Midnight', '12:05 AM'])
            ->assertDontSee('Before Midnight');
    }

    // ------------------------------------------------------------ who sees whom

    public function test_a_telecaller_sees_only_their_own_day(): void
    {
        $telecaller = $this->telecaller([], ['name' => 'Priya Caller']);
        $colleague = $this->telecaller([], ['name' => 'Vikram Caller']);
        $mr = $this->mr(null, ['name' => 'Asha Rep']);

        $list = $this->actingAs($telecaller)->get(self::URL)
            ->assertOk()->assertDontSee('Vikram Caller')->assertDontSee('Asha Rep');

        $this->assertSame([$telecaller->id], array_column($list->viewData('rows')->items(), 'id'));

        $this->day($telecaller, $telecaller)->assertOk();
        $this->day($telecaller, $colleague)->assertNotFound();
        $this->day($telecaller, $mr)->assertNotFound();
    }

    public function test_a_person_who_is_not_on_the_list_is_not_found(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(self::URL.'?user_id=999999')->assertNotFound();
        $this->day($admin, $admin)->assertNotFound();
        $this->day($admin, $this->mr(null, ['is_active' => false]))->assertNotFound();
    }

    public function test_a_guest_and_a_viewer_without_the_permission_are_refused(): void
    {
        $this->get(self::URL)->assertRedirect('/login');

        $this->actingAs($this->revoke($this->telecaller(), 'reports.view'))->get(self::URL)->assertForbidden();
        $this->actingAs($this->mr())->get(self::URL)->assertForbidden();
    }

    // --------------------------------------------------------------- bad input

    /** @return array<string, array{string, string, string}> */
    public static function badInput(): array
    {
        return [
            'not a date' => ['date=yesterday', 'date', 'Choose a valid date.'],
            'an impossible date' => ['date=2026-02-31', 'date', 'Choose a valid date.'],
            'a date as a list' => ['date[]=2026-12-18', 'date', 'Choose a valid date.'],
            'a future date' => ['date=2026-12-19', 'date', 'The date cannot be in the future.'],
            'a person that is not an id' => ['user_id=1%20or%201=1', 'user_id', 'Choose an MR or telecaller from the list.'],
            'a negative id' => ['user_id=-1', 'user_id', 'Choose an MR or telecaller from the list.'],
        ];
    }

    #[DataProvider('badInput')]
    public function test_bad_input_returns_to_the_report_with_a_message_on_the_field(string $query, string $field, string $message): void
    {
        $admin = $this->admin();
        $bad = self::URL.'?'.$query;

        // The browser's previous page is the bad URL itself: no redirect loop.
        $this->actingAs($admin)->from($bad)->get($bad)
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors([$field => $message]);

        $this->actingAs($admin)->from($bad)->followingRedirects()->get($bad)
            ->assertOk()->assertSee($message)->assertSee('is-invalid');
    }

    public function test_notes_and_names_are_escaped(): void
    {
        $mr = $this->mr(null, ['name' => '<b>Rep</b>']);
        $this->logVisit($mr, '<script>alert(1)</script>', ['notes' => '<img src=x onerror=alert(2)>']);
        $admin = $this->admin();

        $this->day($admin, $mr)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<b>Rep</b>', false);
        $this->actingAs($admin)->get(self::URL)->assertDontSee('<b>Rep</b>', false);
    }

    public function test_the_reports_page_and_the_sidebar_link_to_it(): void
    {
        $this->actingAs($this->admin())->get('/reports')
            ->assertSee(['Daily activity', 'Daily Activity', route('reports.daily-activity')]);
    }

    // ----------------------------------------------------------------- helpers

    private function day(User $viewer, User $person, ?string $date = null)
    {
        return $this->actingAs($viewer)->get(self::URL.'?'.http_build_query(array_filter([
            'user_id' => $person->id, 'date' => $date,
        ])));
    }

    private function logVisit(User $mr, string $client, array $attributes = []): Visit
    {
        return Visit::factory()->forMr($mr)->create($attributes + [
            'person_id' => Person::factory()->create(['name' => $client])->id,
        ]);
    }

    private function logCall(User $telecaller, string $client, string $time, array $attributes = []): CallLog
    {
        return CallLog::factory()->forTelecaller($telecaller)->create($attributes + [
            'called_at' => "2026-12-18 {$time}",
            'person_id' => Person::factory()->create(['name' => $client])->id,
        ]);
    }

    private function sell(Visit|CallLog $record, int $boxes, string $cost): void
    {
        $record->products()->create([
            'product_id' => Product::factory()->create()->id, 'box_qty' => $boxes, 'unit_cost' => $cost,
        ]);
    }
}

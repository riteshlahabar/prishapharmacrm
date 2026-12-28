<?php

namespace Tests\Feature\Reports;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Messages\Models\Message;
use App\Modules\Persons\Models\Person;
use App\Modules\Products\Models\Product;
use App\Modules\Users\Models\User;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The daily activity downloads, opened and read back cell by cell in each of
 * the three formats.
 */
class DailyActivityExportTest extends TestCase
{
    private const URL = '/reports/daily-activity/export';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-18 15:00', 'Asia/Kolkata'));
    }

    /** @return array<string, array{SheetFormat}> */
    public static function formats(): array
    {
        return ['csv' => [SheetFormat::Csv], 'xlsx' => [SheetFormat::Xlsx], 'xls' => [SheetFormat::Xls]];
    }

    #[DataProvider('formats')]
    public function test_the_list_downloads_with_every_persons_totals(SheetFormat $format): void
    {
        $mr = $this->mr(null, ['name' => 'Asha Rep']);
        $this->mr(null, ['name' => 'Idle Rep']);
        $visit = Visit::factory()->forMr($mr)->create();
        $this->sell($visit, 3, '100.50');
        CallLog::factory()->forTelecaller($this->telecaller([], ['name' => 'Priya Caller']))->converted()->create();

        $response = $this->export($this->admin(), $format)
            ->assertDownload("prisha_daily-activity_18-12-2026_to_18-12-2026.{$format->value}");

        $this->assertEquals([
            ['Name', 'Role', 'Visits', 'Calls', 'Clients', 'Converted', 'Sale'],
            ['Asha Rep', 'MR', '1', '—', '1', '—', '301.50'],
            // A zero is written as a zero, not left blank.
            ['Idle Rep', 'MR', '0', '—', '0', '—', '0.00'],
            ['Priya Caller', 'Telecaller', '—', '1', '1', '1', '0.00'],
        ], $this->rows($response, $format));
    }

    #[DataProvider('formats')]
    public function test_an_mrs_day_downloads_as_the_day_ran(SheetFormat $format): void
    {
        $mr = $this->mr(null, ['name' => 'Asha Rep']);
        Attendance::factory()->forMr($mr)->create();
        $visit = Visit::factory()->forMr($mr)->withAddress('MG Road, Mumbai')->withPhoto()->create([
            'person_id' => Person::factory()->create(['name' => 'City Clinic'])->id,
            'notes' => '=cmd|calc',
        ]);
        $this->sell($visit, 2, '150.00', 'Paracetamol 500mg');
        $visit->products()->create(['product_id' => null, 'custom_name' => 'Herbal Tonic', 'box_qty' => 1, 'unit_cost' => '99.50']);

        $response = $this->export($this->admin(), $format, $mr)
            ->assertDownload("prisha_daily-activity-asha-rep_18-12-2026_to_18-12-2026.{$format->value}");

        $map = 'https://www.google.com/maps/search/?api=1&query=';

        $this->assertEquals([
            ['Date', 'MR', 'Activity', 'In Time', 'Out Time', 'Client', 'Total Visits', 'Place', 'Map', 'Purpose', 'Products', 'Amount', 'Notes', 'Photo'],
            ['18/12/2026', 'Asha Rep', 'Check in', '9:30 AM', '—', '—', '—', '19.0760000, 72.8777000', $map.'19.0760000,72.8777000', '—', '—', '—', '—', '—'],
            ['18/12/2026', 'Asha Rep', 'Visit', '10:30 AM', '11:15 AM', 'City Clinic', '1', 'MG Road, Mumbai', $map.'19.0760000,72.8777000', 'Product detailing',
                'Paracetamol 500mg × 2; Herbal Tonic × 1 (custom)', '399.50', "'=cmd|calc", route('visits.photo', $visit->id)],
            ['18/12/2026', 'Asha Rep', 'Check out (worked 8h 45m)', '—', '6:15 PM', '—', '—', '19.0800000, 72.8800000', $map.'19.0800000,72.8800000', '—', '—', '—', '—', '—'],
        ], $this->rows($response, $format));
    }

    #[DataProvider('formats')]
    public function test_a_telecallers_day_downloads_with_calls_then_messages(SheetFormat $format): void
    {
        $telecaller = $this->telecaller([], ['name' => 'Priya Caller']);
        $client = Person::factory()->create(['name' => 'City Clinic', 'mobile' => '09876543210']);

        CallLog::factory()->forTelecaller($telecaller)->forPerson($client)->callback('2026-12-21 11:00')->create(['called_at' => '2026-12-18 14:20', 'notes' => '100200']);
        $sold = CallLog::factory()->forTelecaller($telecaller)->forPerson($client)->converted()->create(['called_at' => '2026-12-18 09:05', 'notes' => 'Ordered']);
        $this->sell($sold, 4, '75.00', 'Paracetamol 500mg');
        Message::factory()->from($telecaller)->to($this->mr(null, ['name' => 'Asha Rep']))->about($client)
            ->create(['subject' => 'Please visit', 'body' => 'They want a demo', 'created_at' => '2026-12-18 14:30']);

        $response = $this->export($this->admin(), $format, $telecaller);

        $this->assertEquals([
            ['Date', 'Telecaller', 'Activity', 'Time', 'Client', 'Total Calls', 'Number', 'Status', 'Call Back On', 'Products', 'Amount', 'Notes', 'Sent To'],
            ['18/12/2026', 'Priya Caller', 'Call', '9:05 AM', 'City Clinic', '2', '09876543210', 'Converted', '—', 'Paracetamol 500mg × 4', '300.00', 'Ordered', '—'],
            ['18/12/2026', 'Priya Caller', 'Call', '2:20 PM', 'City Clinic', '2', '09876543210', 'Call back', '21/12/2026 11:00 AM', '—', '—', '100200', '—'],
            ['18/12/2026', 'Priya Caller', 'Message', '2:30 PM', 'City Clinic', '—', '—', '—', '—', '—', '—', 'Please visit: They want a demo', 'Asha Rep'],
        ], $this->rows($response, $format));
    }

    public function test_the_list_download_is_not_cut_to_one_page(): void
    {
        User::factory()->mr()->count(25)->create();

        $this->assertCount(26, $this->rows($this->export($this->admin(), SheetFormat::Csv), SheetFormat::Csv));
    }

    public function test_downloading_needs_its_own_permission_and_keeps_the_clamp(): void
    {
        $this->get(self::URL)->assertRedirect('/login');

        $telecaller = $this->telecaller([], ['name' => 'Priya Caller']);
        $colleague = $this->telecaller([], ['name' => 'Vikram Caller']);

        $this->actingAs($telecaller)->get(self::URL)->assertForbidden();

        $granted = $this->grant($telecaller, 'reports.export');

        $body = $this->export($granted, SheetFormat::Csv)->assertOk()->streamedContent();
        $this->assertStringContainsString('Priya Caller', $body);
        $this->assertStringNotContainsString('Vikram Caller', $body);

        $this->export($granted, SheetFormat::Csv, $granted)->assertOk();
        $this->export($granted, SheetFormat::Csv, $colleague)->assertNotFound();
        $this->export($granted, SheetFormat::Csv, $this->mr())->assertNotFound();
    }

    public function test_bad_input_does_not_download(): void
    {
        $this->actingAs($this->admin())->get(self::URL.'?date=nonsense&format=xlsx')
            ->assertRedirect('/reports/daily-activity')
            ->assertSessionHasErrors('date');
    }

    private function export(User $viewer, SheetFormat $format, ?User $person = null): TestResponse
    {
        return $this->actingAs($viewer)->get(self::URL.'?'.http_build_query(array_filter([
            'user_id' => $person?->id, 'date' => '2026-12-18', 'format' => $format->value,
        ])));
    }

    /** @return list<list<mixed>> every cell, as a reader of the file gets it */
    private function rows(TestResponse $response, SheetFormat $format): array
    {
        $response->assertOk();

        if ($format === SheetFormat::Csv) {
            $lines = explode("\n", trim(substr($response->streamedContent(), 3)));

            return array_map(fn (string $line) => str_getcsv($line), $lines);
        }

        return IOFactory::createReader($format->phpSpreadsheetType())
            ->load($response->baseResponse->getFile()->getPathname())
            ->getActiveSheet()
            ->toArray(null, false, false);
    }

    private function sell(Visit|CallLog $record, int $boxes, string $cost, ?string $name = null): void
    {
        $product = Product::factory()->create($name === null ? [] : ['name' => $name]);

        $record->products()->create(['product_id' => $product->id, 'box_qty' => $boxes, 'unit_cost' => $cost]);
    }
}

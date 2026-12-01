<?php

namespace Tests\Feature\Calls;

use App\Modules\Calls\Enums\CallStatus;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Persons\Models\Person;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The call report's export.
 *
 * The rule worth guarding is the clamp: the file is built from the same
 * `*ForUser` call as the screen, so a telecaller downloads their own calls
 * and nobody else's — the Phase 8 attendance bug in a file instead of a page.
 */
class CallSheetTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function formats(): array
    {
        return [
            'csv' => ['csv', 'text/csv; charset=UTF-8'],
            'xlsx' => ['xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'xls' => ['xls', 'application/vnd.ms-excel'],
        ];
    }

    #[DataProvider('formats')]
    public function test_the_call_report_downloads_in_every_format(string $format, string $contentType): void
    {
        CallLog::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get("/calls/export?format={$format}")
            ->assertOk()
            ->assertHeader('content-type', $contentType);
    }

    public function test_the_headings_are_the_reports_columns_plus_the_ones_the_table_has_no_room_for(): void
    {
        $body = $this->actingAs($this->admin())->get('/calls/export')->streamedContent();
        $heading = strtok(ltrim($body, "\xEF\xBB\xBF"), "\n");

        foreach (['Called On', 'Telecaller', 'Client', 'Client Mobile', 'Outcome', 'Products Discussed', 'Notes'] as $label) {
            $this->assertStringContainsString($label, $heading);
        }
    }

    public function test_a_telecaller_downloads_only_their_own_calls(): void
    {
        $mine = $this->telecaller();
        $theirs = $this->telecaller();

        CallLog::factory()->create([
            'telecaller_id' => $mine->id,
            'person_id' => Person::factory()->create(['name' => 'My Client'])->id,
        ]);
        CallLog::factory()->create([
            'telecaller_id' => $theirs->id,
            'person_id' => Person::factory()->create(['name' => 'Their Client'])->id,
        ]);

        $body = $this->actingAs($this->grant($mine, 'calls.export'))
            ->get('/calls/export')
            ->streamedContent();

        $this->assertStringContainsString('My Client', $body);
        $this->assertStringNotContainsString('Their Client', $body);
    }

    public function test_the_export_carries_the_reports_filters_and_names_the_period(): void
    {
        CallLog::factory()->create([
            'called_at' => Carbon::parse('2026-11-10 10:00'),
            'status' => CallStatus::Converted,
            'person_id' => Person::factory()->create(['name' => 'In Period'])->id,
        ]);
        CallLog::factory()->create([
            'called_at' => Carbon::parse('2026-10-01 10:00'),
            'status' => CallStatus::Converted,
            'person_id' => Person::factory()->create(['name' => 'Out Of Period'])->id,
        ]);

        $response = $this->actingAs($this->admin())
            ->get('/calls/export?date_from=2026-11-01&date_to=2026-11-30');

        $response->assertDownload('prisha_calls_01-11-2026_to_30-11-2026.csv');

        $body = $response->streamedContent();

        $this->assertStringContainsString('In Period', $body);
        $this->assertStringNotContainsString('Out Of Period', $body);
    }

    public function test_the_notes_are_written_whole_unlike_the_screens_cell(): void
    {
        $note = str_repeat('Discussed the new price list at length. ', 5);

        CallLog::factory()->create(['notes' => $note]);

        $body = $this->actingAs($this->admin())->get('/calls/export')->streamedContent();

        $this->assertStringContainsString(trim($note), $body);
    }

    public function test_the_file_opens_with_a_utf8_bom_so_excel_reads_names_correctly(): void
    {
        $body = $this->actingAs($this->admin())->get('/calls/export')->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
    }

    public function test_exporting_needs_its_own_permission_on_top_of_view(): void
    {
        $telecaller = $this->telecaller();

        $this->actingAs($telecaller)->get('/calls')->assertOk();
        $this->actingAs($telecaller)->get('/calls/export')->assertForbidden();

        $this->actingAs($this->grant($telecaller, 'calls.export'))->get('/calls/export')->assertOk();
    }

    public function test_the_export_route_is_not_read_as_a_call_id(): void
    {
        $this->actingAs($this->admin())->get('/calls/export')->assertOk();
    }
}

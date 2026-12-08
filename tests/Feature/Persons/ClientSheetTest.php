<?php

namespace Tests\Feature\Persons;

use App\Modules\ClientTypes\Models\ClientType;
use App\Modules\Persons\Models\Person;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Clients in and out of the panel as .csv, .xlsx and .xls.
 *
 * The rules worth guarding: the file is the rows the **filters** show, a row
 * is matched on **mobile** so a re-import corrects instead of duplicating, a
 * row *without* a mobile is simply added (the column is optional), and a bad
 * row fails on its own with its line number while the rest of the file still
 * lands.
 */
class ClientSheetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        ClientType::factory()->create(['slug' => 'doctor', 'label' => 'Doctor', 'is_active' => true]);
    }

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
    public function test_the_client_book_downloads_in_every_format(string $format, string $contentType): void
    {
        Person::factory()->count(3)->create(['type' => 'doctor']);

        $this->actingAs($this->grant($this->admin(), 'persons.export'))
            ->get("/clients/export?format={$format}")
            ->assertOk()
            ->assertHeader('content-type', $contentType);
    }

    #[DataProvider('formats')]
    public function test_the_template_downloads_in_every_format(string $format): void
    {
        $this->actingAs($this->admin())
            ->get("/clients/import/template?format={$format}")
            ->assertOk()
            ->assertDownload();
    }

    public function test_the_export_carries_the_lists_filters_and_not_the_whole_table(): void
    {
        Person::factory()->create(['name' => 'Kept Clinic', 'type' => 'doctor', 'city' => 'Nashik']);
        Person::factory()->create(['name' => 'Filtered Out', 'type' => 'doctor', 'city' => 'Pune']);

        $body = $this->actingAs($this->admin())
            ->get('/clients/export?search=Nashik')
            ->streamedContent();

        $this->assertStringContainsString('Kept Clinic', $body);
        $this->assertStringNotContainsString('Filtered Out', $body);
    }

    public function test_the_import_screen_lists_the_columns_and_stars_the_compulsory_ones(): void
    {
        $this->actingAs($this->admin())->get('/clients/import')
            ->assertOk()
            ->assertSee('Import clients')
            // The column reference: an admin must be able to build a file
            // without downloading the template first.
            ->assertSee('Assigned MR (email)')
            ->assertSee('assigned_telecaller')
            // Compulsory columns are starred, as on every form in the panel.
            ->assertSee('Type<span class="txt-danger">*</span>', false)
            // The mobile is not one of them: a client may have no number.
            ->assertDontSee('Mobile<span class="txt-danger">*</span>', false);
    }

    public function test_a_csv_adds_new_clients(): void
    {
        $this->actingAs($this->admin())
            ->post('/clients/import', ['file' => $this->csv([
                ['Name *', 'Type *', 'Mobile *', 'Email', 'City', 'Pincode', 'Status (active/inactive)'],
                ['Dr. Imported', 'doctor', '9876500001', 'IMPORTED@Example.com', 'Nashik', '422005', 'active'],
            ])])
            ->assertRedirect(route('clients.import.form'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('persons', [
            'name' => 'Dr. Imported',
            'mobile' => '9876500001',
            'email' => 'imported@example.com',
            'pincode' => '422005',
            'is_active' => true,
        ]);
    }

    public function test_a_row_whose_mobile_is_on_record_updates_that_client(): void
    {
        $client = Person::factory()->create([
            'name' => 'Old Name', 'type' => 'doctor', 'mobile' => '9876500002', 'city' => 'Pune',
        ]);

        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile', 'City'],
            ['New Name', 'doctor', '9876500002', 'Nashik'],
        ])]);

        $this->assertDatabaseHas('persons', ['id' => $client->id, 'name' => 'New Name', 'city' => 'Nashik']);
        $this->assertSame(1, Person::where('mobile', '9876500002')->count(), 'a re-import must not duplicate');
    }

    public function test_re_importing_an_unchanged_file_reports_nothing_changed(): void
    {
        // Exported and imported back untouched. The file *states* a client,
        // so every column it carries has to match — a row that leaves a
        // column out is clearing it, and that is an update.
        Person::factory()->create([
            'name' => 'Same', 'type' => 'doctor', 'mobile' => '9876500003',
            'email' => null, 'address' => null, 'area' => null, 'landmark' => null,
            'city' => null, 'state' => null, 'pincode' => null, 'specialization' => null,
            'assigned_mr_id' => null, 'assigned_telecaller_id' => null, 'is_active' => true,
        ]);

        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile'],
            ['Same', 'doctor', '9876500003'],
        ])]);

        $report = session('import_report');

        $this->assertSame(1, $report['counts']['skipped']);
        $this->assertSame(0, $report['counts']['updated']);
    }

    public function test_a_bad_row_fails_with_its_line_number_while_the_rest_import(): void
    {
        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile', 'Pincode'],
            ['Good One', 'doctor', '9876500004', '422005'],
            ['Bad Pincode', 'doctor', '9876500005', '42'],
            ['', 'doctor', '9876500006', '422005'],
        ])])->assertSessionHas('error');

        $report = session('import_report');

        $this->assertSame(1, $report['counts']['created']);
        $this->assertSame(2, $report['failed']);
        // Line 3 is the pincode row: the heading was line 1.
        $this->assertSame(3, $report['failures'][0]['line']);
        $this->assertStringContainsString('6 digits', $report['failures'][0]['message']);
        $this->assertStringContainsString('Name', $report['failures'][1]['message']);

        $this->assertDatabaseHas('persons', ['mobile' => '9876500004']);
        $this->assertDatabaseMissing('persons', ['mobile' => '9876500005']);
    }

    public function test_an_unknown_client_type_is_refused_with_the_master_named(): void
    {
        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile'],
            ['Wrong Type', 'dentist', '9876500007'],
        ])]);

        $this->assertStringContainsString('client type', session('import_report')['failures'][0]['message']);
        $this->assertDatabaseMissing('persons', ['mobile' => '9876500007']);
    }

    public function test_an_assignee_who_is_not_an_active_rep_fails_that_row(): void
    {
        $telecaller = $this->telecaller();

        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile', 'Assigned MR (email)'],
            ['Mis-assigned', 'doctor', '9876500008', $telecaller->email],
        ])]);

        $this->assertStringContainsString(
            'No active MR',
            session('import_report')['failures'][0]['message'],
        );
        $this->assertDatabaseMissing('persons', ['mobile' => '9876500008']);
    }

    public function test_an_assignee_email_resolves_to_the_rep(): void
    {
        $mr = $this->mr();

        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'Mobile', 'Assigned MR (email)'],
            ['Assigned Well', 'doctor', '9876500009', strtoupper($mr->email)],
        ])]);

        $this->assertDatabaseHas('persons', ['mobile' => '9876500009', 'assigned_mr_id' => $mr->id]);
    }

    public function test_a_file_missing_a_compulsory_column_is_refused_once(): void
    {
        // Name and Type are the compulsory pair; the mobile is not one of
        // them, so the column that has to be missing here is Type.
        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Mobile'],
            ['No Type', '9876500011'],
        ])])->assertSessionHas('error');

        $report = session('import_report');

        $this->assertNotNull($report['fatal']);
        $this->assertStringContainsString('Type', $report['fatal']);
        $this->assertSame(0, $report['counts']['created']);
    }

    public function test_a_file_without_the_mobile_column_imports(): void
    {
        $this->actingAs($this->admin())->post('/clients/import', ['file' => $this->csv([
            ['Name', 'Type', 'City'],
            ['Dr. No Number', 'doctor', 'Nashik'],
        ])])->assertSessionHas('success');

        $this->assertDatabaseHas('persons', [
            'name' => 'Dr. No Number',
            // NULL, not '': two numberless clients must both fit under the
            // unique index.
            'mobile' => null,
            'city' => 'Nashik',
        ]);
    }

    public function test_a_blank_mobile_cell_is_stored_as_null_and_never_matched(): void
    {
        $file = fn () => $this->csv([
            ['Name', 'Type', 'Mobile'],
            ['First Nameless', 'doctor', ''],
            ['Second Nameless', 'doctor', ''],
        ]);

        $this->actingAs($this->admin())->post('/clients/import', ['file' => $file()]);

        $this->assertSame(2, session('import_report')['counts']['created']);
        $this->assertSame(2, Person::whereNull('mobile')->count());

        // Importing the same file again cannot correct a row it has no key
        // for, so it adds both clients a second time — the behaviour the
        // import screen warns about rather than a silent surprise.
        $this->actingAs($this->admin())->post('/clients/import', ['file' => $file()]);

        $this->assertSame(2, session('import_report')['counts']['created']);
        $this->assertSame(4, Person::whereNull('mobile')->count());
    }

    public function test_an_exported_file_imports_straight_back(): void
    {
        Person::factory()->create(['name' => 'Round Trip', 'type' => 'doctor', 'mobile' => '9876500010']);

        $exported = $this->actingAs($this->admin())->get('/clients/export')->streamedContent();

        Person::query()->delete();

        $this->actingAs($this->admin())->post('/clients/import', [
            'file' => UploadedFile::fake()->createWithContent('clients.csv', $exported),
        ]);

        $this->assertDatabaseHas('persons', ['name' => 'Round Trip', 'mobile' => '9876500010']);
    }

    public function test_a_non_spreadsheet_upload_is_refused_by_the_field(): void
    {
        $this->actingAs($this->admin())
            ->from('/clients/import')
            ->post('/clients/import', ['file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('file');
    }

    public function test_export_and_import_need_their_own_permissions(): void
    {
        $telecaller = $this->telecaller();

        $this->actingAs($telecaller)->get('/clients/export')->assertForbidden();
        $this->actingAs($telecaller)->get('/clients/import')->assertForbidden();
        $this->actingAs($telecaller)->post('/clients/import')->assertForbidden();

        $this->actingAs($this->grant($telecaller, 'persons.export'))->get('/clients/export')->assertOk();
    }

    /** @param  array<int, array<int, string>>  $rows */
    private function csv(array $rows): UploadedFile
    {
        $body = '';

        foreach ($rows as $row) {
            $body .= implode(',', array_map(fn (string $cell) => '"'.str_replace('"', '""', $cell).'"', $row))."\n";
        }

        return UploadedFile::fake()->createWithContent('clients.csv', $body);
    }
}

<?php

namespace Tests\Feature\Persons;

use App\Modules\Persons\Models\Person;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What an import does with a client already on record: skip it, or add the
 * numbers it did not have, and never anything else. A row that could mean
 * more than one thing is reported, not guessed at.
 */
class ClientImportDuplicatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();
    }

    public function test_a_known_name_and_number_is_skipped_whichever_number_it_is(): void
    {
        $this->client('Dr Asha Rao', '9000000001', ['9000000002']);

        // Case and stray spaces in the name do not make it another client.
        $this->import([['  dr  ASHA rao ', '9000000001'], ['Dr Asha Rao', '9000000002'], ['Dr Asha Rao', '90000-00001']]);

        $this->assertOutcome(created: 0, numbers: 0, skipped: 3, problems: 0);
        $this->assertSame(1, Person::count());
    }

    public function test_a_title_is_part_of_the_name(): void
    {
        $this->client('Dr Asha Rao', '9000000001');

        $this->import([['Asha Rao', '9000000002']]);

        $this->assertOutcome(created: 1, numbers: 0, skipped: 0, problems: 0);
    }

    public function test_only_the_new_numbers_are_added_and_nothing_else_changes(): void
    {
        $client = $this->client('Dr Asha Rao', '9000000001', ['9000000002'], [
            'type' => 'doctor', 'city' => 'Pune', 'email' => 'asha@example.com', 'specialization' => 'ENT',
            'assigned_mr_id' => $this->mr()->id, 'assigned_telecaller_id' => $this->telecaller()->id, 'is_active' => false,
        ]);
        // `updated_at` moves, so that the apps notice the new numbers.
        $before = $client->fresh()->makeHidden('updated_at')->attributesToArray();

        $this->import(
            [['Dr Asha Rao', '9000000002', '9000000003', '9000000004', 'hospital', 'Nashik', 'new@example.com', 'active']],
            ['Name', 'Mobile', 'Mobile 2', 'Mobile 3', 'Type', 'City', 'Email', 'Status'],
        );

        $this->assertOutcome(created: 0, numbers: 2, skipped: 0, problems: 0);
        $this->assertSame($before, $client->fresh()->makeHidden('updated_at')->attributesToArray());
        $this->assertSame(['9000000002', '9000000003', '9000000004'], $client->fresh()->otherNumbers());
    }

    public function test_the_first_new_number_fills_an_empty_primary(): void
    {
        $client = $this->client('Dr Asha Rao', null);

        $this->import([['Dr Asha Rao', '9000000001', '9000000002']], ['Name', 'Mobile', 'Mobile 2']);

        $this->assertSame(['9000000001', '9000000002'], $client->fresh()->allNumbers());
    }

    public function test_none_are_added_when_they_would_pass_five(): void
    {
        $client = $this->client('Dr Asha Rao', '9000000001', ['9000000002', '9000000003', '9000000004']);

        $this->import([['Dr Asha Rao', '9000000005', '9000000006']], ['Name', 'Mobile', 'Mobile 2']);

        $this->assertProblem('limit of 5');
        $this->assertCount(4, $client->fresh()->allNumbers());
    }

    public function test_a_known_name_without_a_number_is_skipped(): void
    {
        $this->client('Dr Asha Rao', '9000000001');

        $this->import([['Dr Asha Rao', '']]);

        $this->assertOutcome(created: 0, numbers: 0, skipped: 1, problems: 0);
    }

    public function test_an_unknown_name_is_created_with_all_its_numbers(): void
    {
        $this->import(
            [['Dr New', '9000000001', '9000000002', '9000000003', '9000000004', '9000000005']],
            ['Name', 'Mobile', 'Mobile 2', 'Mobile 3', 'Mobile 4', 'Mobile 5'],
        );

        $this->assertOutcome(created: 1, numbers: 0, skipped: 0, problems: 0);
        $this->assertCount(5, Person::sole()->allNumbers());
    }

    /** Open case (a). */
    public function test_a_new_name_with_someone_elses_number_is_reported(): void
    {
        $this->client('Dr Asha Rao', '9000000001', ['9000000002']);

        $this->import([['Dr Other', '9000000002']]);

        $this->assertProblem('already belongs to another client, "Dr Asha Rao"');
        $this->assertSame(1, Person::count());
    }

    /** Open case (b). */
    public function test_a_shared_name_is_reported_unless_one_of_them_has_the_number(): void
    {
        $this->client('Dr Asha Rao', '9000000001');
        $second = $this->client('Dr Asha Rao', '9000000002');

        $this->import([['Dr Asha Rao', '9000000003']]);
        $this->assertProblem('2 clients are named');
        $this->assertDatabaseCount('person_mobiles', 0);

        $this->import([['Dr Asha Rao', '9000000002']]);
        $this->assertOutcome(created: 0, numbers: 0, skipped: 1, problems: 0);

        // Name and one number together say which client it is.
        $this->import([['Dr Asha Rao', '9000000002', '9000000003']], ['Name', 'Mobile', 'Mobile 2']);
        $this->assertOutcome(created: 0, numbers: 1, skipped: 0, problems: 0);
        $this->assertSame(['9000000003'], $second->fresh()->otherNumbers());
    }

    /** Open case (c): the free number beside it is not added either. */
    public function test_a_number_held_by_a_different_client_is_reported_for_a_known_name(): void
    {
        $asha = $this->client('Dr Asha Rao', '9000000001');
        $this->client('Dr Other', '9000000002');

        $this->import([['Dr Asha Rao', '9000000003', '9000000002']], ['Name', 'Mobile', 'Mobile 2']);

        $this->assertProblem('already belongs to another client, "Dr Other"');
        $this->assertSame(['9000000001'], $asha->fresh()->allNumbers());
    }

    public function test_rows_in_one_file_are_checked_against_each_other(): void
    {
        $this->import([
            ['Dr New', '9000000001'],
            ['Dr New', '9000000001'],
            ['dr new', '9000000002'],
            ['Dr Newer', '9000000001'],
        ]);

        $this->assertOutcome(created: 1, numbers: 1, skipped: 1, problems: 1);
        $this->assertSame(5, session('import_report')['failures'][0]['line']);
        $this->assertSame(['9000000001', '9000000002'], Person::sole()->allNumbers());
    }

    public function test_the_same_file_twice_changes_nothing_the_second_time(): void
    {
        $rows = [['Dr One', '9000000001'], ['Dr Two', '9000000002'], ['Dr One', '9000000003'], ['Dr None', '']];

        $this->import($rows);
        $this->assertOutcome(created: 3, numbers: 1, skipped: 0, problems: 0);
        $before = [DB::table('persons')->get()->all(), DB::table('person_mobiles')->get()->all()];

        $this->import($rows);
        $this->assertOutcome(created: 0, numbers: 0, skipped: 4, problems: 0);
        $this->assertEquals($before, [DB::table('persons')->get()->all(), DB::table('person_mobiles')->get()->all()]);
    }

    public function test_the_result_screen_shows_the_four_counts_and_the_reason(): void
    {
        $this->client('Dr Asha Rao', '9000000001');

        $this->import([['Dr Other', '9000000001']]);

        $this->get('/clients/import')->assertOk()
            ->assertSeeInOrder(['Created', 'Numbers added', 'Duplicates skipped', 'Rows with problems'])
            ->assertSee('already belongs to another client');
    }

    public function test_duplicate_rows_cost_no_queries_of_their_own(): void
    {
        $rows = array_map(fn (int $i) => ["Dr {$i}", '90000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)], range(1, 30));
        $this->import($rows);

        $count = function (array $rows): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->import($rows);

            return count(DB::getQueryLog());
        };

        $count([$rows[0]]);
        $this->assertSame($count([$rows[0]]), $count($rows));
    }

    /** @return array<string, array{string}> */
    public static function formats(): array
    {
        return ['csv' => ['csv'], 'xlsx' => ['xlsx'], 'xls' => ['xls']];
    }

    #[DataProvider('formats')]
    public function test_the_template_imports_with_its_extra_numbers(string $format): void
    {
        $this->upload($this->download("/clients/import/template?format={$format}"), $format);

        $this->assertOutcome(created: 3, numbers: 0, skipped: 0, problems: 0);
        $this->assertSame(
            [1, 3, 5],
            Person::query()->orderBy('id')->get()->map(fn (Person $p) => count($p->allNumbers()))->all(),
        );
        $this->assertDatabaseHas('person_mobiles', ['mobile' => '9000000025']);
    }

    #[DataProvider('formats')]
    public function test_an_export_re_imports_as_nothing_but_duplicates(string $format): void
    {
        $this->client('Dr Asha Rao', '+91 90000 00001', ['09000000002', '9000000003']);

        $file = $this->download("/clients/export?format={$format}");

        $this->upload($file, $format);
        $this->assertOutcome(created: 0, numbers: 0, skipped: 1, problems: 0);

        Person::query()->delete();
        $this->upload($file, $format);
        $this->assertSame(['+91 90000 00001', '09000000002', '9000000003'], Person::sole()->allNumbers());
    }

    public function test_excel_keeps_the_template_mobiles_as_text(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        file_put_contents($path, $this->download('/clients/import/template?format=xlsx'));
        $book = IOFactory::createReader('Xlsx')->load($path);
        $sheet = $book->getSheet(0);

        foreach (['C2', 'D3', 'G4'] as $cell) {
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell($cell)->getDataType());
        }
        // Below the samples too, where the admin types their own.
        $column = $book->getCellXfByIndex($sheet->getColumnDimension('C')->getXfIndex());
        $this->assertSame('@', $column->getNumberFormat()->getFormatCode());
        unlink($path);
    }

    private function client(string $name, ?string $mobile, array $extras = [], array $attributes = []): Person
    {
        $client = Person::factory()->create(['name' => $name, 'mobile' => $mobile, ...$attributes]);
        $client->otherMobiles()->createMany(array_map(fn (string $m) => ['mobile' => $m], $extras));

        return $client;
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  list<string>  $headings  a Type column is added when absent
     */
    private function import(array $rows, array $headings = ['Name', 'Mobile']): void
    {
        if (! in_array('Type', $headings, true)) {
            $headings[] = 'Type';
            $rows = array_map(fn (array $row) => [...$row, 'doctor'], $rows);
        }

        $this->upload(implode("\n", array_map(fn (array $row) => implode(',', $row), [$headings, ...$rows])), 'csv');
    }

    private function upload(string $body, string $format): void
    {
        $this->actingAs($this->admin())->post('/clients/import', [
            'file' => UploadedFile::fake()->createWithContent("clients.{$format}", $body),
        ])->assertSessionHasNoErrors();
    }

    private function download(string $url): string
    {
        $response = $this->actingAs($this->admin())->get($url)->assertOk();

        return str_contains($url, 'csv')
            ? $response->streamedContent()
            : (string) file_get_contents($response->baseResponse->getFile()->getPathname());
    }

    private function assertOutcome(int $created, int $numbers, int $skipped, int $problems): void
    {
        $report = session('import_report');

        $this->assertSame(
            [$created, $numbers, $skipped, $problems],
            array_column($report['stats'], 'value'),
            json_encode($report['failures']),
        );
    }

    private function assertProblem(string $reason): void
    {
        $this->assertOutcome(created: 0, numbers: 0, skipped: 0, problems: 1);
        $this->assertStringContainsString($reason, session('import_report')['failures'][0]['message']);
    }
}

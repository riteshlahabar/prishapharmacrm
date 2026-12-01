<?php

namespace Tests\Feature\Products;

use App\Modules\Products\Models\Product;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The catalogue in and out of the panel as .csv, .xlsx and .xls.
 *
 * The rule worth guarding is that a row is matched on **name**, which is what
 * makes export → edit in Excel → import a re-pricing tool rather than a way
 * to end up with the catalogue twice.
 */
class ProductSheetTest extends TestCase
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
    public function test_the_catalogue_downloads_in_every_format(string $format, string $contentType): void
    {
        Product::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get("/products/export?format={$format}")
            ->assertOk()
            ->assertHeader('content-type', $contentType);
    }

    #[DataProvider('formats')]
    public function test_the_template_downloads_in_every_format(string $format): void
    {
        $this->actingAs($this->admin())
            ->get("/products/import/template?format={$format}")
            ->assertOk()
            ->assertDownload();
    }

    public function test_the_export_carries_the_lists_filters(): void
    {
        Product::factory()->create(['name' => 'Kept Tablet', 'is_active' => true]);
        Product::factory()->create(['name' => 'Retired Tablet', 'is_active' => false]);

        $body = $this->actingAs($this->admin())
            ->get('/products/export?status=active')
            ->streamedContent();

        $this->assertStringContainsString('Kept Tablet', $body);
        $this->assertStringNotContainsString('Retired Tablet', $body);
    }

    public function test_the_import_screen_lists_the_columns_and_the_last_result(): void
    {
        $this->actingAs($this->admin())->get('/products/import')
            ->assertOk()
            ->assertSee('Import products')
            ->assertSee('Cost Per Box')
            ->assertSee('Cost Per Box<span class="txt-danger">*</span>', false);

        // After a run the report comes back with it, failures and all.
        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty', 'Cost Per Box'],
            ['Negative', '-1', '5'],
        ])]);

        $this->actingAs($this->admin())->get('/products/import')
            ->assertOk()
            ->assertSee('Last import')
            ->assertSee('Stock cannot be negative.');
    }

    public function test_a_csv_adds_products(): void
    {
        $this->actingAs($this->admin())
            ->post('/products/import', ['file' => $this->csv([
                ['Name *', 'Box Qty *', 'Cost Per Box *', 'Status (active/inactive)'],
                ['Paracetamol 500mg', '240', '119.50', 'active'],
                ['Amoxicillin 250mg', '60', '340', 'inactive'],
            ])])
            ->assertRedirect(route('products.import.form'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'Paracetamol 500mg', 'box_qty' => 240, 'cost' => '119.50', 'is_active' => true,
        ]);
        $this->assertDatabaseHas('products', [
            'name' => 'Amoxicillin 250mg', 'box_qty' => 60, 'cost' => '340.00', 'is_active' => false,
        ]);
    }

    public function test_a_row_whose_name_is_in_the_catalogue_re_prices_it(): void
    {
        $product = Product::factory()->create(['name' => 'Paracetamol 500mg', 'cost' => '100.00', 'box_qty' => 10]);

        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty', 'Cost Per Box'],
            ['Paracetamol 500mg', '240', '119.50'],
        ])]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'cost' => '119.50', 'box_qty' => 240]);
        $this->assertSame(1, Product::where('name', 'Paracetamol 500mg')->count());
    }

    public function test_a_price_typed_the_way_a_spreadsheet_writes_it_is_accepted(): void
    {
        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty', 'Cost Per Box'],
            ['Imported Syrup', '1,200', '₹1,250.75'],
        ])]);

        $this->assertDatabaseHas('products', [
            'name' => 'Imported Syrup', 'box_qty' => 1200, 'cost' => '1250.75',
        ]);
    }

    public function test_re_importing_an_unchanged_catalogue_changes_nothing(): void
    {
        Product::factory()->create(['name' => 'Steady', 'box_qty' => 5, 'cost' => '10.00', 'is_active' => true]);

        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty', 'Cost Per Box', 'Status (active/inactive)'],
            ['Steady', '5', '10.00', 'active'],
        ])]);

        $this->assertSame(1, session('import_report')['counts']['skipped']);
    }

    public function test_a_negative_or_unparseable_row_fails_with_its_line_number(): void
    {
        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty', 'Cost Per Box'],
            ['Good', '5', '10'],
            ['Negative Stock', '-5', '10'],
            ['No Cost', '5', 'free'],
        ])])->assertSessionHas('error');

        $report = session('import_report');

        $this->assertSame(1, $report['counts']['created']);
        $this->assertSame(2, $report['failed']);
        $this->assertSame(3, $report['failures'][0]['line']);
        $this->assertStringContainsString('negative', $report['failures'][0]['message']);
        $this->assertStringContainsString('number', $report['failures'][1]['message']);
    }

    public function test_a_file_missing_a_compulsory_column_is_refused_once(): void
    {
        $this->actingAs($this->admin())->post('/products/import', ['file' => $this->csv([
            ['Name', 'Box Qty'],
            ['No Cost Column', '5'],
        ])])->assertSessionHas('error');

        $this->assertStringContainsString('Cost', session('import_report')['fatal']);
        $this->assertDatabaseMissing('products', ['name' => 'No Cost Column']);
    }

    public function test_an_exported_catalogue_imports_straight_back(): void
    {
        Product::factory()->create(['name' => 'Round Trip Tonic', 'box_qty' => 7, 'cost' => '88.25']);

        $exported = $this->actingAs($this->admin())->get('/products/export')->streamedContent();

        Product::query()->delete();

        $this->actingAs($this->admin())->post('/products/import', [
            'file' => UploadedFile::fake()->createWithContent('products.csv', $exported),
        ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Round Trip Tonic', 'box_qty' => 7, 'cost' => '88.25',
        ]);
    }

    public function test_export_and_import_need_their_own_permissions(): void
    {
        $telecaller = $this->grant($this->telecaller(), 'products.view');

        $this->actingAs($telecaller)->get('/products/export')->assertForbidden();
        $this->actingAs($telecaller)->get('/products/import')->assertForbidden();

        $this->actingAs($this->grant($telecaller, 'products.export'))->get('/products/export')->assertOk();
    }

    /** @param  array<int, array<int, string>>  $rows */
    private function csv(array $rows): UploadedFile
    {
        $body = '';

        foreach ($rows as $row) {
            $body .= implode(',', array_map(fn (string $cell) => '"'.str_replace('"', '""', $cell).'"', $row))."\n";
        }

        return UploadedFile::fake()->createWithContent('products.csv', $body);
    }
}

<?php

namespace Tests\Feature\Calls;

use App\Modules\Calls\Models\CallLog;
use App\Modules\Calls\Services\Contracts\CallLogServiceInterface;
use App\Modules\Persons\Models\Person;
use App\Modules\Products\Models\Product;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/**
 * Custom items on a call: a name and an amount the telecaller typed because
 * the product is not in the catalogue (docs/visit-custom-lines.md).
 */
class CallCustomLineTest extends TestCase
{
    private User $telecaller;

    private Person $person;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telecaller = $this->telecaller();
        $this->person = Person::factory()->create();
        $this->product = Product::factory()->create(['name' => 'Cetirizine 10mg', 'cost' => '120.50']);
    }

    private function log(array $products): TestResponse
    {
        return $this->actingAsApp($this->telecaller)->postJson('/api/v1/call-logs', [
            'person_id' => $this->person->id,
            'status' => 'converted',
            'products' => $products,
        ]);
    }

    private function amend(CallLog $call, array $body): TestResponse
    {
        return $this->actingAsApp($this->telecaller)->patchJson('/api/v1/call-logs/'.$call->id, $body);
    }

    /** One catalogue line of 241.00 and one custom line of 60.00. */
    private function mixedCall(): CallLog
    {
        $call = CallLog::factory()->for($this->telecaller, 'telecaller')->for($this->person, 'person')
            ->create(['called_at' => now()]);

        $call->products()->create(['product_id' => $this->product->id, 'box_qty' => 2, 'unit_cost' => '120.50']);
        $call->products()->create(['custom_name' => 'Courier charge', 'box_qty' => 1, 'unit_cost' => '60.00']);

        return $call;
    }

    public function test_a_custom_item_needs_only_a_name_and_an_amount(): void
    {
        $this->log([
            ['name' => 'Zincovit syrup', 'amount' => '85.5'],
            ['name' => 'Sample kit', 'amount' => 40, 'box_qty' => 3],
        ])
            ->assertCreated()
            ->assertJsonPath('data.products.0.is_custom', true)
            ->assertJsonPath('data.products.0.product_id', null)
            ->assertJsonPath('data.products.0.name', 'Zincovit syrup')
            ->assertJsonPath('data.products.0.box_qty', 1)
            ->assertJsonPath('data.products.0.line_total', '85.50')
            ->assertJsonPath('data.products.1.line_total', '120.00');
    }

    public function test_catalogue_and_custom_lines_share_one_call(): void
    {
        $this->log([
            ['name' => 'Courier charge', 'amount' => '60'],
            ['product_id' => $this->product->id, 'box_qty' => 2],
        ])
            ->assertCreated()
            ->assertJsonPath('data.products.0.is_custom', false)
            ->assertJsonPath('data.products.0.line_total', '241.00')
            ->assertJsonPath('data.products.1.name', 'Courier charge');

        $this->actingAsApp($this->telecaller)->getJson('/api/v1/call-logs')
            ->assertOk()
            ->assertJsonPath('data.0.products.1.is_custom', true);
    }

    #[DataProvider('badRows')]
    public function test_a_bad_row_is_refused_on_its_own_field(array $row, string $field, string $message): void
    {
        $this->log([$row])
            ->assertStatus(422)
            ->assertJsonPath('errors', fn (array $errors) => ($errors['products.0.'.$field][0] ?? null) === $message);

        $this->assertSame(0, CallLog::count());
    }

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function badRows(): array
    {
        return [
            'no name' => [['amount' => 5], 'name', 'Give the item a name, or choose a product.'],
            'no amount' => [['name' => 'Kit'], 'amount', 'Enter the amount for that item.'],
            'zero' => [['name' => 'Kit', 'amount' => 0], 'amount', 'An amount must be more than zero.'],
            'negative' => [['name' => 'Kit', 'amount' => -5], 'amount', 'An amount must be more than zero.'],
            'words' => [['name' => 'Kit', 'amount' => 'ten'], 'amount', 'An amount must be a number.'],
            'too large' => [['name' => 'Kit', 'amount' => 100000000], 'amount', 'An amount cannot be more than ₹99,999,999.'],
            'no boxes' => [['name' => 'Kit', 'amount' => 5, 'box_qty' => 0], 'box_qty', 'A product line needs at least one box.'],
        ];
    }

    public function test_an_amendment_replaces_and_clears_custom_lines(): void
    {
        $call = $this->mixedCall();

        $this->amend($call, ['custom_lines' => true, 'products' => [['name' => 'Courier', 'amount' => 75]]])
            ->assertOk()
            ->assertJsonCount(1, 'data.products')
            ->assertJsonPath('data.products.0.line_total', '75.00');

        $this->amend($call, ['custom_lines' => true, 'products' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.products');
    }

    public function test_an_amendment_without_products_keeps_every_line(): void
    {
        $this->amend($this->mixedCall(), ['notes' => 'Rang again.'])
            ->assertOk()
            ->assertJsonCount(2, 'data.products');
    }

    /** An app from before custom items cannot show one, so cannot remove one. */
    public function test_an_older_app_does_not_lose_the_custom_line(): void
    {
        $call = $this->mixedCall();

        $this->amend($call, ['products' => [['product_id' => $this->product->id, 'box_qty' => 5]]])
            ->assertOk()
            ->assertJsonCount(2, 'data.products');

        $this->assertDatabaseHas('call_log_products', ['call_log_id' => $call->id, 'box_qty' => 5]);
        $this->assertDatabaseHas('call_log_products', ['call_log_id' => $call->id, 'custom_name' => 'Courier charge']);
    }

    public function test_another_telecallers_call_is_a_404(): void
    {
        $call = $this->mixedCall();

        $this->actingAsApp($this->telecaller())
            ->patchJson('/api/v1/call-logs/'.$call->id, ['products' => [['name' => 'Kit', 'amount' => 5]]])
            ->assertNotFound();

        $this->assertSame(2, $call->products()->count());
    }

    public function test_the_typed_amount_counts_in_the_telecaller_sale(): void
    {
        $this->mixedCall();
        $calls = app(CallLogServiceInterface::class);
        $admin = $this->admin();

        $this->assertSame(301.0, $calls->summaryForUser($admin)['sales_amount']);
        $this->assertSame([$this->telecaller->id => 301.0], $calls->salesByTelecallerForUser($admin));
    }

    public function test_the_panel_the_report_and_the_exports_show_the_custom_line(): void
    {
        $call = $this->mixedCall();
        $call->products()->create(['custom_name' => '<b>=1+1</b>', 'box_qty' => 1, 'unit_cost' => '1.00']);
        $day = '/reports/daily-activity?user_id='.$this->telecaller->id;

        $this->actingAs($this->admin());

        foreach (['/calls/'.$call->id, $day] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('Courier charge')
                ->assertSee('Custom')
                ->assertDontSee('<b>=1+1</b>', false);
        }

        $day = '/reports/daily-activity/export?format=csv&user_id='.$this->telecaller->id;

        foreach (['/calls/export?format=csv', $day] as $file) {
            $response = $this->get($file)->assertOk();
            $csv = $response->baseResponse instanceof StreamedResponse
                || $response->baseResponse instanceof BinaryFileResponse
                    ? $response->streamedContent()
                    : $response->getContent();

            $this->assertStringContainsString('Courier charge × 1 (custom)', $csv);
        }
    }

    /** Custom lines go on the way down; the catalogue ones stay both ways. */
    public function test_the_migration_keeps_catalogue_lines_both_ways(): void
    {
        $call = $this->mixedCall();
        $migration = require app_path('Modules/Calls/Database/Migrations/2026_12_28_100000_add_custom_lines_to_call_log_products_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('call_log_products', 'custom_name'));
        $this->assertSame([$this->product->id], DB::table('call_log_products')->pluck('product_id')->all());

        $migration->up();
        $this->assertSame(1, $call->products()->count());
        $this->assertSame('Cetirizine 10mg', $call->products()->first()->productName());
    }
}

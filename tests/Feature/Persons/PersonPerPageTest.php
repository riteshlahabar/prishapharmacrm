<?php

namespace Tests\Feature\Persons;

use App\Modules\Persons\Models\Person;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

/** The "Show N per page" dropdown under the client list. */
class PersonPerPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedClientTypes();
        Person::factory()->count(60)->create();
    }

    public function test_the_list_shows_20_by_default_with_the_dropdown(): void
    {
        $this->actingAs($this->admin())->get('/clients')
            ->assertOk()
            ->assertViewHas('clients', fn (LengthAwarePaginator $p) => $p->perPage() === 20 && $p->count() === 20)
            ->assertSee('name="per_page"', false)
            ->assertSee('<option value="500"', false);
    }

    public function test_an_allowed_size_is_used(): void
    {
        $this->actingAs($this->admin())->get('/clients?per_page=50')
            ->assertOk()
            ->assertViewHas('clients', fn (LengthAwarePaginator $p) => $p->perPage() === 50 && $p->count() === 50);
    }

    public function test_a_size_off_the_list_falls_back_to_20(): void
    {
        foreach (['100000', '7', 'abc', '-1'] as $size) {
            $this->actingAs($this->admin())->get("/clients?per_page={$size}")
                ->assertOk()
                ->assertViewHas('clients', fn (LengthAwarePaginator $p) => $p->perPage() === 20);
        }
    }

    public function test_the_size_and_filters_carry_into_the_page_links(): void
    {
        $this->actingAs($this->admin())->get('/clients?per_page=50&status=active')
            ->assertOk()
            ->assertSee('per_page=50', false)
            ->assertSee('<input type="hidden" name="status" value="active">', false);
    }
}

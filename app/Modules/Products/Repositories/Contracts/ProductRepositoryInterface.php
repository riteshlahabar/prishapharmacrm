<?php

namespace App\Modules\Products\Repositories\Contracts;

use App\Core\Contracts\RepositoryInterface;
use App\Modules\Products\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface ProductRepositoryInterface extends RepositoryInterface
{
    /**
     * Every matching row, lazily — the export's query. The same filters as
     * the list, no page size, and a constant memory footprint
     * (`App\Core\Support\Sheet`).
     *
     * @return LazyCollection<int, Product>
     */
    public function streamMatching(array $filters = []): LazyCollection;

    /**
     * One product by name, which is unique — how the import decides whether
     * a row is a new product or an update to one already in the catalogue.
     */
    public function findByName(string $name): ?Product;

    /** Active products, by name — what both apps and every picker show. */
    public function activeOptions(): Collection;

    /** @param  array<int, int>  $ids */
    public function findManyById(array $ids): Collection;

    /** How many visit and call lines name this product. */
    public function usageCount(int $productId): int;
}

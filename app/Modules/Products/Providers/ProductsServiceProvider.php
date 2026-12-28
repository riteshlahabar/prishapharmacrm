<?php

namespace App\Modules\Products\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\Products\Repositories\EloquentProductRepository;
use App\Modules\Products\Services\Contracts\ProductLineBuilderInterface;
use App\Modules\Products\Services\Contracts\ProductServiceInterface;
use App\Modules\Products\Services\Contracts\ProductSheetExporterInterface;
use App\Modules\Products\Services\Contracts\ProductSheetImporterInterface;
use App\Modules\Products\Services\ProductLineBuilder;
use App\Modules\Products\Services\ProductService;
use App\Modules\Products\Services\ProductSheetExporter;
use App\Modules\Products\Services\ProductSheetImporter;

class ProductsServiceProvider extends ModuleServiceProvider
{
    protected function name(): string
    {
        return 'Products';
    }

    /**
     * Contract => implementation; see docs/modules/products.md.
     */
    protected function bindings(): array
    {
        return [
            ProductRepositoryInterface::class => EloquentProductRepository::class,
            ProductServiceInterface::class => ProductService::class,
            ProductLineBuilderInterface::class => ProductLineBuilder::class,
            // Import and export are their own contracts, not more methods on
            // ProductService: Visits and Calls depend on that one to price a
            // line and must not inherit a dependency on file writing
            // (docs/import-export.md).
            ProductSheetExporterInterface::class => ProductSheetExporter::class,
            ProductSheetImporterInterface::class => ProductSheetImporter::class,
        ];
    }
}

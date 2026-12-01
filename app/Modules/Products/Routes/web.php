<?php

use App\Modules\Products\Http\Controllers\Web\ProductController;
use App\Modules\Products\Http\Controllers\Web\ProductSheetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Products module — panel routes
|--------------------------------------------------------------------------
| No `show`: a product is four fields, and the edit form shows all of them.
|
| Export and import are their own permissions, declared before the resource
| so `products/export` cannot be read as a product id. A file leaves the
| panel and an import re-prices the whole catalogue in one go — neither is
| implied by being able to read the list or add one product
| (docs/import-export.md).
*/

Route::middleware('auth')->group(function () {
    Route::get('products/export', [ProductSheetController::class, 'export'])
        ->middleware('permission:products.export')->name('products.export');

    Route::get('products/import', [ProductSheetController::class, 'form'])
        ->middleware('permission:products.import')->name('products.import.form');

    Route::get('products/import/template', [ProductSheetController::class, 'template'])
        ->middleware('permission:products.import')->name('products.import.template');

    Route::post('products/import', [ProductSheetController::class, 'import'])
        ->middleware('permission:products.import')->name('products.import');

    Route::resource('products', ProductController::class)
        ->except('show')
        ->middlewareFor('index', 'permission:products.view')
        ->middlewareFor(['create', 'store'], 'permission:products.create')
        ->middlewareFor(['edit', 'update'], 'permission:products.update')
        ->middlewareFor('destroy', 'permission:products.delete');

    Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])
        ->middleware('permission:products.update')
        ->name('products.toggle');
});

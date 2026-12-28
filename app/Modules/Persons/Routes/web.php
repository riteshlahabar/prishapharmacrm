<?php

use App\Modules\Persons\Http\Controllers\Web\ClientSheetController;
use App\Modules\Persons\Http\Controllers\Web\PersonController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Persons module — panel routes
|--------------------------------------------------------------------------
| The panel calls them clients, so the URLs and route names do too; the
| module, the model, the table and the mobile API still say person
| (docs/modules/persons.md). `parameters()` keeps the route parameter named
| {person}, which is what the controller methods and StorePersonRequest's
| unique-ignore read.
|
| The permission names are unchanged: `persons.*` rows already exist in every
| deployment's database, and renaming them would need a data migration for no
| user-visible gain.
|
| A telecaller granted persons.view reaches the list, but PersonService
| shows every client: region, which used to clamp it, is retired.
*/

Route::middleware('auth')->group(function () {
    /*
     * Before the resource: `clients/{person}` would otherwise swallow
     * `clients/export` and `clients/import` as ids.
     *
     * Export and import are separate permissions from view and create. A
     * file leaves the panel and its audit trail behind, and an import writes
     * hundreds of rows at once — neither is implied by being able to read the
     * list or add one client (docs/import-export.md).
     */
    Route::get('clients/export', [ClientSheetController::class, 'export'])
        ->middleware('permission:persons.export')->name('clients.export');

    Route::get('clients/import', [ClientSheetController::class, 'form'])
        ->middleware('permission:persons.import')->name('clients.import.form');

    Route::get('clients/import/template', [ClientSheetController::class, 'template'])
        ->middleware('permission:persons.import')->name('clients.import.template');

    Route::post('clients/import', [ClientSheetController::class, 'import'])
        ->middleware('permission:persons.import')->name('clients.import');

    // Delete Selected: the same permission as deleting one client.
    Route::delete('clients/bulk', [PersonController::class, 'bulkDestroy'])
        ->middleware('permission:persons.delete')->name('clients.bulk-destroy');

    // Assign: the same permission as assigning on one client's edit form.
    Route::patch('clients/bulk-assign', [PersonController::class, 'bulkAssign'])
        ->middleware('permission:persons.update')->name('clients.bulk-assign');

    Route::resource('clients', PersonController::class)
        ->parameters(['clients' => 'person'])
        ->middlewareFor(['index', 'show'], 'permission:persons.view')
        ->middlewareFor(['create', 'store'], 'permission:persons.create')
        ->middlewareFor(['edit', 'update'], 'permission:persons.update')
        ->middlewareFor('destroy', 'permission:persons.delete');

    Route::patch('clients/{person}/toggle', [PersonController::class, 'toggle'])
        ->middleware('permission:persons.update')
        ->name('clients.toggle');
});

<?php

use App\Modules\Calls\Http\Controllers\Web\CallLogController;
use App\Modules\Calls\Http\Controllers\Web\CallSheetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Calls module — panel routes
|--------------------------------------------------------------------------
| No create or edit: calls are logged by the telecaller app. Delete exists
| for clearing a mistaken entry.
*/

Route::middleware('auth')->group(function () {
    Route::get('calls', [CallLogController::class, 'index'])
        ->middleware('permission:calls.view')->name('calls.index');

    /*
     * Before `calls/{callLog}`, or the literal segment is read as an id.
     *
     * `calls.export` on top of `calls.view`: the report is clamped to the
     * viewer's own calls either way, but a file leaves the panel and the
     * audit trail behind it — the same rule as reports.export.
     */
    Route::get('calls/export', [CallSheetController::class, 'export'])
        ->middleware('permission:calls.export')->name('calls.export');

    Route::get('calls/{callLog}', [CallLogController::class, 'show'])
        ->middleware('permission:calls.view')->name('calls.show');

    Route::delete('calls/{callLog}', [CallLogController::class, 'destroy'])
        ->middleware('permission:calls.delete')->name('calls.destroy');
});

<?php

use App\Modules\Visits\Http\Controllers\Web\VisitController;
use App\Modules\Visits\Http\Controllers\Web\VisitPhotoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Visits module — panel routes
|--------------------------------------------------------------------------
| Read only: visits are filed by the MR app, amended there by the rep who
| filed them, and never created or deleted from the panel.
*/

Route::middleware('auth')->group(function () {
    Route::get('visits', [VisitController::class, 'index'])
        ->middleware('permission:visits.view')->name('visits.index');

    Route::get('visits/{visit}', [VisitController::class, 'show'])
        ->middleware('permission:visits.view')->name('visits.show');

    // The shopfront photo. Behind the same permission as the visit page, and
    // scoped to the same territory by the controller — the file itself sits
    // on a private disk with no public URL.
    Route::get('visits/{visit}/photo', VisitPhotoController::class)
        ->middleware('permission:visits.view')->name('visits.photo');

    // Retired 2026-12-01 with the panel's two delete buttons. Commented out
    // rather than deleted, the way region was: the permission is still
    // seeded, so restoring this line and VisitController::destroy brings the
    // whole thing back. Left in place it would be a live DELETE endpoint
    // with nothing in the UI pointing at it.
    // Route::delete('visits/{visit}', [VisitController::class, 'destroy'])
    //     ->middleware('permission:visits.delete')->name('visits.destroy');
});

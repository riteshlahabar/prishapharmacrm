<?php

use App\Modules\Reports\Http\Controllers\Web\DailyActivityController;
use App\Modules\Reports\Http\Controllers\Web\NoVisitController;
use App\Modules\Reports\Http\Controllers\Web\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reports module — panel routes
|--------------------------------------------------------------------------
| `reports.view` reaches the screens; downloading needs `reports.export` on
| top, because a CSV leaves the panel and the audit trail behind it. Both are
| in PermissionCatalog::grantable(), and every report is clamped to the
| viewer's territory inside ReportService.
|
| `export` is declared before `{report}` so the literal segment is not
| swallowed by the parameter, and `daily-activity` before both: it is one
| person's day rather than a period, so it has its own controller, as has
| `30-days-no-visit`. The catalogue still links both as `reports.show` /
| `reports.export` — same URL.
*/

Route::middleware('auth')->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')->name('index');

    Route::get('daily-activity', [DailyActivityController::class, 'show'])
        ->middleware('permission:reports.view')->name('daily-activity');

    Route::get('daily-activity/export', [DailyActivityController::class, 'export'])
        ->middleware('permission:reports.export')->name('daily-activity.export');

    Route::get('30-days-no-visit', [NoVisitController::class, 'show'])
        ->middleware('permission:reports.view')->name('no-visit');

    Route::get('30-days-no-visit/export', [NoVisitController::class, 'export'])
        ->middleware('permission:reports.export')->name('no-visit.export');

    Route::get('{report}/export', [ReportController::class, 'export'])
        ->middleware('permission:reports.export')->name('export');

    Route::get('{report}', [ReportController::class, 'show'])
        ->middleware('permission:reports.view')->name('show');
});

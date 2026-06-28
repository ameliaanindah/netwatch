<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SwitchController;
use App\Http\Controllers\LocationsController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ViewerMonitoringController;
use App\Http\Controllers\SwitchLogController;
use App\Http\Controllers\MonitoringExportController;
use App\Http\Controllers\LogExportController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route('login'));

Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout',[AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        /*
        |----------------------------------------------------------------------
        | PASSWORD
        |----------------------------------------------------------------------
        */
        Route::get ('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
        Route::post('/password/change', [AuthController::class, 'changePassword'])    ->name('password.update');

        /*
        |----------------------------------------------------------------------
        | SWITCH
        |----------------------------------------------------------------------
        */
        Route::prefix('switch')->name('switch.')->group(function () {
            Route::get('/',            [SwitchController::class, 'index'])      ->name('index');
            Route::get('/create',      [SwitchController::class, 'create'])     ->name('create');
            Route::post('/',           [SwitchController::class, 'store'])      ->name('store');
            Route::get('/{id}',        [SwitchController::class, 'show'])       ->name('show');
            Route::put('/{id}',        [SwitchController::class, 'update'])     ->name('update');
            Route::delete('/{id}',     [SwitchController::class, 'destroy'])    ->name('destroy');
            Route::post('/{id}/ping',  [SwitchController::class, 'ping'])       ->name('ping');
            Route::get('/{id}/detail', [SwitchController::class, 'detailAjax'])->name('detail.ajax');
            Route::get('/export/csv',  [SwitchController::class, 'exportCsv']) ->name('export.csv');
            Route::get('/export/sql',  [SwitchController::class, 'exportSql']) ->name('export.sql');
            Route::patch('/{id}/toggle-active', [SwitchController::class, 'toggleActive'])
                ->name('toggle-active');
        });

        /*
        |----------------------------------------------------------------------
        | MONITORING
        |----------------------------------------------------------------------
        */
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('/export/csv', [MonitoringExportController::class, 'exportCsv'])->name('export.csv');
            Route::get('/export/sql', [MonitoringExportController::class, 'exportSql'])->name('export.sql');

          Route::get('/switch/{id}/detail', [MonitoringController::class, 'switchDetailAjax'])->name('switch.detail.ajax');


        });

        /*
        |----------------------------------------------------------------------
        | LOCATION
        |----------------------------------------------------------------------
        */
        Route::prefix('location')->name('location.')->group(function () {
            Route::get   ('/',           [LocationsController::class, 'index'])    ->name('index');
            Route::post  ('/',           [LocationsController::class, 'store'])    ->name('store');
            Route::put   ('/{id}',       [LocationsController::class, 'update'])   ->name('update');
            Route::post  ('/ajax',       [LocationsController::class, 'storeAjax'])->name('ajax');
            Route::get   ('/export/csv', [LocationsController::class, 'exportCsv'])->name('export.csv');
            Route::get   ('/export/sql', [LocationsController::class, 'exportSql'])->name('export.sql');
        });

        /*
        |----------------------------------------------------------------------
        | LOG
        |----------------------------------------------------------------------
        */
        Route::prefix('log')->name('log.')->group(function () {
            Route::get   ('/',          [SwitchLogController::class, 'index'])     ->name('index');
            Route::delete('/delete',    [SwitchLogController::class, 'destroy'])   ->name('destroy');
            Route::delete('/old',       [SwitchLogController::class, 'destroyOld'])->name('destroy.old');
            Route::get   ('/export/csv',[LogExportController::class, 'exportCsv']) ->name('export.csv');
            Route::get   ('/export/sql',[LogExportController::class, 'exportSql']) ->name('export.sql');
        });

        /*
        |----------------------------------------------------------------------
        | USER
        |----------------------------------------------------------------------
        */
        Route::prefix('user')->name('user.')->group(function () {
            Route::get   ('/',                   [UserController::class, 'create'])      ->name('create');
            Route::post  ('/',                   [UserController::class, 'store'])       ->name('store');
            Route::post  ('/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
            Route::put   ('/{id}',               [UserController::class, 'update'])      ->name('update');
            Route::delete('/{id}',               [UserController::class, 'destroy'])     ->name('destroy');
            Route::get   ('/export/csv',         [UserController::class, 'exportCsv'])   ->name('export.csv');
            Route::get   ('/export/sql',         [UserController::class, 'exportSql'])   ->name('export.sql');
        });
    });

/*
|--------------------------------------------------------------------------
| VIEWER
|--------------------------------------------------------------------------
*/
Route::prefix('viewer')->name('viewer.')->middleware(['auth'])->group(function () {
    Route::get('/monitoring',         [ViewerMonitoringController::class, 'index'])       ->name('monitoring.index');
    Route::get('/monitoring/json',    [ViewerMonitoringController::class, 'json'])        ->name('monitoring.json');
    Route::get('/switch/{id}/detail', [ViewerMonitoringController::class, 'switchDetail'])->name('switch.detail');

    // Password (modal AJAX)
    Route::post('/password/update', [AuthController::class, 'viewerChangePassword'])->name('password.update');
});

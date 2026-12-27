<?php

use App\Http\Controllers\Api\V1\ClaimController;
use App\Http\Controllers\Api\V1\DataObjectController;
use App\Http\Controllers\Api\V1\DataTypeController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Middleware\EnforceTokenScope;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Authenticated with a personal access token (created on the API tokens page,
| or with php artisan api:token <email>). Read-only tokens may only make GET
| requests. JSON
| responses and rate limiting are applied by the api middleware group in
| bootstrap/app.php, so they also cover failed authentication.
| Permissions match the web application: every endpoint needs the same
| permission as in the web interface. They are checked in route middleware, so a user without
| permission gets a 403 before the request body is validated.
|
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['auth:api', 'verified', EnforceTokenScope::class])
    ->group(function (): void {
        Route::get('datatypes', [DataTypeController::class, 'index'])
            ->middleware('can:datatype.read')->name('datatypes.index');
        Route::post('datatypes', [DataTypeController::class, 'store'])
            ->middleware('can:datatype.create')->name('datatypes.store');
        Route::get('datatypes/{datatype}', [DataTypeController::class, 'show'])
            ->middleware('can:datatype.read')->name('datatypes.show');
        Route::put('datatypes/{datatype}', [DataTypeController::class, 'update'])
            ->middleware('can:datatype.update')->name('datatypes.update');
        Route::delete('datatypes/{datatype}', [DataTypeController::class, 'destroy'])
            ->middleware('can:datatype.delete')->name('datatypes.destroy');

        Route::get('dataobjects', [DataObjectController::class, 'index'])
            ->middleware('can:dataobject.read')->name('dataobjects.index');
        Route::post('dataobjects', [DataObjectController::class, 'store'])
            ->middleware('can:dataobject.create')->name('dataobjects.store');
        Route::post('dataobjects/import', [DataObjectController::class, 'import'])
            ->middleware(['can:dataobject.create', 'throttle:api-import'])->name('dataobjects.import');
        Route::get('dataobjects/{dataObject}', [DataObjectController::class, 'show'])
            ->middleware('can:dataobject.read')->name('dataobjects.show');
        Route::put('dataobjects/{dataObject}', [DataObjectController::class, 'update'])
            ->middleware('can:dataobject.update')->name('dataobjects.update');

        Route::post('claims/next', [ClaimController::class, 'next'])
            ->middleware(['can:dataobject.search', 'can:dataobject.claim'])->name('claims.next');
        Route::post('dataobjects/{dataObject}/claim', [ClaimController::class, 'store'])
            ->middleware('can:dataobject.claim')->name('claims.store');
        Route::delete('dataobjects/{dataObject}/claim', [ClaimController::class, 'destroy'])->name('claims.destroy');

        Route::get('search', SearchController::class)
            ->middleware('can:dataobject.search')->name('search');
    });

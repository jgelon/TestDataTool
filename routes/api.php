<?php

use App\Http\Controllers\Api\V1\DataObjectController;
use App\Http\Controllers\Api\V1\DataTypeController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Middleware\LimitApiRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Authenticated with a bearer token (php artisan api:token <email>).
| Permissions match the web application: reading data types and searching
| is open to every user, everything else needs the same permission as in
| the web interface. They are checked in route middleware, so a user without
| permission gets a 403 before the request body is validated.
|
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['json', LimitApiRequests::class, 'auth:api', 'verified'])
    ->group(function (): void {
        Route::get('datatypes', [DataTypeController::class, 'index'])->name('datatypes.index');
        Route::post('datatypes', [DataTypeController::class, 'store'])
            ->middleware('can:datatype.create')->name('datatypes.store');
        Route::get('datatypes/{datatype}', [DataTypeController::class, 'show'])->name('datatypes.show');
        Route::put('datatypes/{datatype}', [DataTypeController::class, 'update'])
            ->middleware('can:datatype.edit')->name('datatypes.update');
        Route::delete('datatypes/{datatype}', [DataTypeController::class, 'destroy'])
            ->middleware('can:datatype.delete')->name('datatypes.destroy');

        Route::get('dataobjects', [DataObjectController::class, 'index'])->name('dataobjects.index');
        Route::post('dataobjects', [DataObjectController::class, 'store'])
            ->middleware('can:dataobject.create')->name('dataobjects.store');
        Route::get('dataobjects/{dataObject}', [DataObjectController::class, 'show'])
            ->middleware('can:dataobject.view')->name('dataobjects.show');
        Route::put('dataobjects/{dataObject}', [DataObjectController::class, 'update'])
            ->middleware('can:dataobject.edit')->name('dataobjects.update');

        Route::get('search', SearchController::class)->name('search');
    });

<?php

use App\Http\Controllers\AdminClaimController;
use App\Http\Controllers\AdminImportController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataObjectBulkController;
use App\Http\Controllers\DataObjectClaimController;
use App\Http\Controllers\DataObjectController;
use App\Http\Controllers\DataObjectImportController;
use App\Http\Controllers\DataTypeController;
use App\Http\Controllers\GeneratorController;
use App\Http\Controllers\MyDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserSource;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', function () {
    return view('welcome', [
        'dataTypeCount' => DataType::query()->count(),
        'dataTypePropertyCount' => DataTypeProperty::query()->count(),
        'dataObjectCount' => DataObject::query()->count(),
        'availableCount' => DataObject::query()->whereDoesntHave('claim')->count(),
    ]);
})->name('home');

Route::post('/language', function (Request $request): RedirectResponse {
    $validated = $request->validate([
        'locale' => ['required', 'string', Rule::in(config('app.available_locales'))],
    ]);

    $request->session()->put('locale', $validated['locale']);

    return back();
})->name('language.switch');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Creating API access is a sensitive step, so recent authentication is required.
Route::middleware(['auth', 'verified', 'password.confirm'])
    ->prefix('/profile/api-tokens')
    ->name('api-tokens.')
    ->group(function () {
        Route::get('/', [ApiTokenController::class, 'index'])->name('index');
        Route::post('/', [ApiTokenController::class, 'store'])->name('store');
        Route::delete('/{token}', [ApiTokenController::class, 'destroy'])->whereNumber('token')->name('destroy');
    });

Route::get('/dataobjects/list/{data_type}', [DataObjectController::class, 'list'])
    ->name('dataobjects.list')
    ->middleware(['auth', 'verified']);
// Mass import from a CSV file. Registered before the resource, so "import" is not read as an object id.
Route::middleware(['auth', 'verified'])
    ->prefix('/dataobjects/import')
    ->name('dataobjects.import.')
    ->group(function () {
        Route::get('/', [DataObjectImportController::class, 'create'])->name('create');
        Route::post('/', [DataObjectImportController::class, 'store'])->middleware('throttle:import-upload')->name('store');
        Route::get('/{import}/mapping', [DataObjectImportController::class, 'mapping'])->whereNumber('import')->name('mapping');
        Route::post('/{import}/mapping', [DataObjectImportController::class, 'saveMapping'])->whereNumber('import')->name('mapping.save');
        Route::get('/{import}', [DataObjectImportController::class, 'show'])->whereNumber('import')->name('show');
        Route::get('/{import}/skipped', [DataObjectImportController::class, 'skipped'])->whereNumber('import')->name('skipped');
        Route::get('/{import}/progress', [DataObjectImportController::class, 'progress'])->whereNumber('import')->name('progress');
        Route::post('/{import}/process', [DataObjectImportController::class, 'process'])->whereNumber('import')->name('process');
        Route::delete('/{import}/objects', [DataObjectImportController::class, 'destroyObjects'])->whereNumber('import')->middleware('throttle:bulk-actions')->name('objects.destroy');
    });
// Actions on several ticked objects of a list. Registered before the resource, like the import.
Route::middleware(['auth', 'verified', 'throttle:bulk-actions'])
    ->prefix('/dataobjects/bulk')
    ->name('dataobjects.bulk.')
    ->group(function () {
        Route::delete('/', [DataObjectBulkController::class, 'destroy'])->name('destroy');
        Route::post('/claim', [DataObjectBulkController::class, 'claim'])->name('claim');
    });
Route::resource('dataobjects', DataObjectController::class)
    ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
    ->parameters(['dataobjects' => 'dataObject'])
    ->middleware(['auth', 'verified']);
Route::resource('datatypes', DataTypeController::class)->except('show')->middleware(['auth', 'verified']);
Route::get('/search', [SearchController::class, 'index'])->name('search.index')->middleware(['auth', 'verified', 'can:dataobject.search']);
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions')->middleware(['auth', 'verified', 'can:dataobject.search', 'throttle:120,1']);
Route::get('/search/results', [SearchController::class, 'results'])->name('search.results')->middleware(['auth', 'verified', 'can:dataobject.search']);

// Looking at one (masked) object found by a search, and claiming it.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/search/objects/{dataObject}', [SearchController::class, 'show'])->whereNumber('dataObject')->name('search.show');
    Route::post('/search/objects/{dataObject}/claim', [DataObjectClaimController::class, 'store'])->whereNumber('dataObject')->middleware('can:dataobject.claim')->name('claims.store');
    Route::post('/search/objects/{dataObject}/unclaim-request', [DataObjectClaimController::class, 'requestRelease'])->whereNumber('dataObject')->middleware(['can:dataobject.search', 'throttle:5,1'])->name('claims.request-release');
    Route::delete('/claims/{claim}', [DataObjectClaimController::class, 'destroy'])->whereNumber('claim')->name('claims.destroy');

    Route::get('/admin/claims', [AdminClaimController::class, 'index'])->name('admin.claims.index');
    Route::delete('/admin/claims', [AdminClaimController::class, 'destroyMany'])->name('admin.claims.destroy-many');
    Route::delete('/admin/claims/{claim}', [AdminClaimController::class, 'destroy'])->whereNumber('claim')->name('admin.claims.destroy');

    Route::get('/admin/imports', [AdminImportController::class, 'index'])->name('admin.imports.index');
    Route::get('/admin/imports/{import}', [AdminImportController::class, 'show'])->whereNumber('import')->name('admin.imports.show');
    Route::post('/admin/imports/{import}/resume', [AdminImportController::class, 'resume'])->whereNumber('import')->name('admin.imports.resume');
    Route::delete('/admin/imports/{import}', [AdminImportController::class, 'destroy'])->whereNumber('import')->name('admin.imports.destroy');

    Route::get('/my-data', [MyDataController::class, 'index'])->name('my-data.index');
    Route::post('/my-data/unclaim', [MyDataController::class, 'release'])->name('my-data.unclaim');
    Route::post('/my-data/unclaim-all', [MyDataController::class, 'releaseAll'])->name('my-data.unclaim-all');
});

// Without generators.read there are no generators; creating and deleting need their own permission on top.
Route::middleware(['auth', 'verified', 'can:generators.read'])
    ->prefix('/generators')
    ->name('generators.')
    ->group(function () {
        Route::get('/', [GeneratorController::class, 'index'])->name('index');
        Route::get('/{generator}', [GeneratorController::class, 'show'])->name('show');
        Route::post('/{generator}', [GeneratorController::class, 'generate'])->name('generate');
        Route::delete('/history/{history}', [GeneratorController::class, 'destroy'])
            ->whereNumber('history')
            ->name('history.destroy');
    });

Route::resource('roles', RoleController::class)
    ->middleware(['auth', 'verified']);

// Creating and editing accounts is only possible while they are managed by this application
// (AUTH_USER_SOURCE=local). Registered first, so users/create is not read as a user id.
Route::resource('users', UserController::class)
    ->only(['create', 'store', 'edit', 'update'])
    ->middleware(['auth', 'verified', EnsureUserSource::class.':local']);

// Looking at accounts and removing old ones also works when an identity provider owns them.
Route::resource('users', UserController::class)
    ->only(['index', 'show', 'destroy'])
    ->middleware(['auth', 'verified']);

// Swagger UI for the REST API. The OpenAPI document it renders is generated by
// Scramble (see AppServiceProvider::configureApiDocumentation()).
Route::get('/admin/api-docs', fn () => view('admin.api-docs'))
    ->middleware(['auth', 'verified'])
    ->name('api-docs.index');

Route::get('/admin/audit', [AuditLogController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('audit.index');

require __DIR__.'/auth.php';

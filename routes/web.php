<?php

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\DataObjectController;
use App\Http\Controllers\DataTypeController;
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
    ]);
})->name('home');

Route::post('/language', function (Request $request): RedirectResponse {
    $validated = $request->validate([
        'locale' => ['required', 'string', Rule::in(config('app.available_locales'))],
    ]);

    $request->session()->put('locale', $validated['locale']);

    return back();
})->name('language.switch');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Creating API access is a sensitive step, so the password is confirmed first.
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
Route::resource('dataobjects', DataObjectController::class)
    ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
    ->parameters(['dataobjects' => 'dataObject'])
    ->middleware(['auth', 'verified']);
Route::resource('datatypes', DataTypeController::class)->middleware(['auth', 'verified']);
Route::get('/search', [SearchController::class, 'index'])->name('search.index')->middleware(['auth', 'verified']);
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions')->middleware(['auth', 'verified', 'throttle:120,1']);
Route::get('/search/results', [SearchController::class, 'results'])->name('search.results')->middleware(['auth', 'verified']);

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

require __DIR__.'/auth.php';

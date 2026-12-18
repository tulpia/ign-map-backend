<?php

use App\Http\Controllers\AvisController;
use App\Http\Controllers\GelController;
use App\Http\Controllers\TrailController;
use App\Http\Controllers\TrailListController;
use App\Http\Controllers\TrailListTrailController;
use App\Http\Controllers\UserTrailController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Loaded under the /api prefix by bootstrap/app.php.
|
*/

// Trails are publicly readable.
Route::apiResource('trails', TrailController::class)->only(['index', 'show']);
Route::get('trails/{trail}/gpx', [TrailController::class, 'gpx'])->name('trails.gpx');
Route::get('trails/{trail}/geojson', [TrailController::class, 'geojson'])->name('trails.geojson');

// Gel catalogue (carbs calculator)
Route::get('gels', [GelController::class, 'index'])->name('gels.index');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user())->name('user');
    Route::get('/user/trails', UserTrailController::class)->name('user.trails');

    Route::apiResource('trails', TrailController::class)->except(['index', 'show']);

    // Explicit parameter names: Laravel would otherwise singularize "avis" to {avi}
    // and "lists" to {list}, which breaks implicit binding on the controller arguments.
    // scoped(): {avis} must belong to {trail}, otherwise 404.
    Route::apiResource('trails.avis', AvisController::class)->only([
        'store', 'update', 'destroy',
    ])->parameters(['avis' => 'avis'])->scoped();

    Route::apiResource('lists', TrailListController::class)
        ->parameters(['lists' => 'trailList']);

    // Add or remove a single trail from a list.
    Route::post('lists/{trailList}/trails/{trail}', [TrailListTrailController::class, 'store'])
        ->name('lists.trails.store');
    Route::delete('lists/{trailList}/trails/{trail}', [TrailListTrailController::class, 'destroy'])
        ->name('lists.trails.destroy');
});

require __DIR__.'/auth.php';

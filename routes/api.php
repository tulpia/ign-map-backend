<?php

use App\Http\Controllers\AvisController;
use App\Http\Controllers\TrailController;
use App\Http\Controllers\TrailListController;
use App\Http\Controllers\TrailListTrailController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

// Trails (Publicly readable, write operations handled in controller/middleware)
Route::apiResource('trails', TrailController::class);

// Nested Avis/Reviews (Auth required)
Route::middleware('auth:sanctum')->group(function () {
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

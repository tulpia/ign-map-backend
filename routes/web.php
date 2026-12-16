<?php

use App\Http\Controllers\AvisController;
use App\Http\Controllers\GelController;
use App\Http\Controllers\TrailController;
use App\Http\Controllers\TrailListController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return ['Laravel' => app()->version()];
});

// Trails
Route::resource('trails', TrailController::class)->only([
    'index',
    'show',
    'store',
    'update',
    'destroy'
]);

Route::get('trails/{trail}/gpx', [TrailController::class, 'gpx'])->name('trails.gpx');

// Catalogue de gels (calculateur de glucides)
Route::get('gels', [GelController::class, 'index'])->name('gels.index');

Route::resource('trails.avis', AvisController::class)->only([
    'store',
    'update',
    'destroy'
])->middleware('auth:sanctum');

// Lists
Route::resource('lists', TrailListController::class)->only([
    'index',
    'show',
    'store',
    'update',
    'destroy'
])->middleware('auth:sanctum');

// User
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

require __DIR__.'/auth.php';

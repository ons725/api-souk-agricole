<?php

use App\Http\Controllers\Api\AnnonceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\RegionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return response()->json([
        'data' => [
            'id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
        ],
    ]);
})->middleware('auth:sanctum');

Route::name('api.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    // Lecture publique.
    Route::apiResource('regions', RegionController::class)->only(['index', 'show']);
    Route::apiResource('produits', ProduitController::class)->only(['index', 'show']);
    Route::apiResource('annonces', AnnonceController::class)->only(['index', 'show']);

    // Écriture réservée aux utilisateurs connectés par jeton Sanctum.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::apiResource('regions', RegionController::class)->except(['index', 'show']);
        Route::apiResource('produits', ProduitController::class)->except(['index', 'show']);
        Route::apiResource('annonces', AnnonceController::class)->except(['index', 'show']);
    });
});

<?php

use Illuminate\Support\Facades\Route;

// Projet API uniquement : la racine renvoie une réponse JSON simple (aucun front à compiler).
Route::get('/', function () {
    return response()->json([
        'name' => 'API Souk Agricole',
        'version' => '1.0',
        'status' => 'ok',
    ]);
});

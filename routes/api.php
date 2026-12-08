<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DecolectaController;
use App\Http\Controllers\UbigeoController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Endpoints internos para el sidecar de facturación (Rust -> Laravel/Greenter).
Route::prefix('internal/sunat')->group(function () {
    $controller = \App\Http\Controllers\Internal\SunatController::class;
    Route::post('{invoice}/send', [$controller, 'send']);
    Route::get('{invoice}/pdf', [$controller, 'pdf']);
    Route::get('{invoice}/xml', [$controller, 'xml']);
    Route::get('{invoice}/cdr', [$controller, 'cdr']);
});

// Rutas públicas para búsqueda - sin middleware de auth
Route::get('/decolecta/search', [DecolectaController::class, 'search']);
Route::get('/ubigeo/departamentos', [UbigeoController::class, 'getDepartamentos']);
Route::get('/ubigeo/provincias', [UbigeoController::class, 'getProvincias']);
Route::get('/ubigeo/distritos', [UbigeoController::class, 'getDistritos']);
Route::get('/ubigeo/by-codigo', [UbigeoController::class, 'getByUbigeo']);

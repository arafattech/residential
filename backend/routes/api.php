<?php

use App\Http\Controllers\Api\LayoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('/layout', [LayoutController::class, 'layout']);
    Route::get('/sliders/{key}', [LayoutController::class, 'slider']);
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'time' => now()->toIso8601String(),
    ]));
});

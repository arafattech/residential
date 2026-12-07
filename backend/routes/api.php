<?php

use App\Http\Controllers\Api\LayoutController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('/layout', [LayoutController::class, 'layout']);
    Route::get('/sliders/{key}', [LayoutController::class, 'slider']);
    Route::get('/home', [\App\Http\Controllers\Api\HomeController::class, 'show']);
    Route::get('/pages/{slug}', [\App\Http\Controllers\Api\PageController::class, 'show']);
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/filters', [ProjectController::class, 'filters']);
    Route::get('/projects-pins', [ProjectController::class, 'pins']);
    Route::get('/projects-slugs', [ProjectController::class, 'slugs']);
    Route::get('/projects/{slug}', [ProjectController::class, 'show']);
    Route::post('/projects/{slug}/inquiry', [ProjectController::class, 'inquiry'])->middleware('throttle:6,1');
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'time' => now()->toIso8601String(),
    ]));
});

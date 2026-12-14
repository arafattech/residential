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
    Route::get('/home', [\App\Http\Controllers\Api\HomeController::class, 'show']);
    Route::get('/brochure/download', [\App\Http\Controllers\Api\BrochureController::class, 'download'])->middleware('throttle:30,1');
    Route::get('/seo/sitemap', [\App\Http\Controllers\Api\SeoController::class, 'sitemap']);
    Route::get('/seo/paths', [\App\Http\Controllers\Api\SeoController::class, 'paths']);
    Route::get('/seo/off-paths', [\App\Http\Controllers\Api\SeoController::class, 'offPaths']);
    Route::get('/seo/robots', [\App\Http\Controllers\Api\SeoController::class, 'robots']);
    Route::get('/redirects', [\App\Http\Controllers\Api\SeoController::class, 'redirects']);
    Route::get('/pages-paths', [\App\Http\Controllers\Api\PageController::class, 'paths']);
    Route::get('/pages/{path}', [\App\Http\Controllers\Api\PageController::class, 'show'])->where('path', '.*');
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/filters', [ProjectController::class, 'filters']);
    Route::get('/projects-pins', [ProjectController::class, 'pins']);
    Route::get('/projects-slugs', [ProjectController::class, 'slugs']);
    Route::get('/projects/{slug}', [ProjectController::class, 'show']);
    Route::post('/projects/{slug}/inquiry', [ProjectController::class, 'inquiry'])->middleware('throttle:6,1');
    Route::get('/news', [\App\Http\Controllers\Api\NewsController::class, 'index']);
    Route::get('/news-slugs', [\App\Http\Controllers\Api\NewsController::class, 'slugs']);
    Route::get('/news/{slug}', [\App\Http\Controllers\Api\NewsController::class, 'show']);
    Route::get('/jobs', [\App\Http\Controllers\Api\JobController::class, 'index']);
    Route::get('/jobs-slugs', [\App\Http\Controllers\Api\JobController::class, 'slugs']);
    Route::get('/jobs/{slug}', [\App\Http\Controllers\Api\JobController::class, 'show']);
    Route::post('/jobs/{slug}/apply', [\App\Http\Controllers\Api\JobController::class, 'apply'])->middleware('throttle:5,1');
    Route::get('/forms/{key}', [\App\Http\Controllers\Api\FormController::class, 'show']);
    Route::post('/forms/{key}/submit', [\App\Http\Controllers\Api\FormController::class, 'submit'])->middleware('throttle:5,1');
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'time' => now()->toIso8601String(),
    ]));
});

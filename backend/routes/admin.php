<?php

use App\Admin\Http\Controllers\AuthController;
use App\Admin\Http\Controllers\DashboardController;
use App\Admin\Http\Controllers\NotificationController;
use App\Admin\Http\Controllers\SiteSettingsController;
use App\Admin\Http\Controllers\SlugController;
use App\Admin\Http\Controllers\UploadController;
use App\Admin\Http\Middleware\DecodeFormPayload;
use App\Admin\Registry;
use Illuminate\Support\Facades\Route;

/*
| The admin panel (/admin). Everything about records (list, create, edit, delete ...) is generated per resource by
| Registry::registerRoutes(), so only the pages that are not resources are listed here.
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'auth.session', DecodeFormPayload::class])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('site-settings', [SiteSettingsController::class, 'edit'])->name('site-settings');
        Route::put('site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');

        Route::post('uploads', UploadController::class)->name('uploads');
        Route::post('slug', SlugController::class)->name('slug');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
        Route::delete('notifications', [NotificationController::class, 'clear'])->name('notifications.clear');

        app(Registry::class)->registerRoutes();
    });
});

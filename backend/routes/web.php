<?php

use App\Models\JobApplication;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

// CVs are private: only signed-in admin users with a hiring role can open them.
Route::get('/admin/job-applications/{application}/cv', function (JobApplication $application) {
    abort_unless(auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor', 'Sales Manager']), 403);
    abort_unless(Storage::disk('local')->exists($application->cv_path), 404);

    return Storage::disk('local')->download($application->cv_path, $application->cv_name ?: basename($application->cv_path));
})->middleware(['web', \Filament\Http\Middleware\Authenticate::class])->name('admin.job-applications.cv');

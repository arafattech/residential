<?php

namespace App\Providers;

use App\Admin\Registry;
use App\Admin\Support\Toast;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Registry::class);
    }

    public function boot(): void
    {
        // every admin page gets the menu and the toasts waiting for it
        View::composer('admin.layouts.app', function ($view) {
            $view->with('navigation', app(Registry::class)->navigation(auth()->user()));
            $view->with('toasts', Toast::pull());
        });
    }
}

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Cloudflare / a load balancer that ends HTTPS, Laravel must trust the forwarded headers, otherwise
        // Filament builds http:// URLs and login / redirects break. Set TRUSTED_PROXIES to "*" or a comma list of IPs.
        $proxies = env('TRUSTED_PROXIES');
        if ($proxies) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A signed-in admin user who opens an admin page they have no access to (for example an old bookmark or the
        // page they were on before logging in as someone else) goes back to the dashboard with a message, not a bare 403.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 403 && $request->isMethod('GET') && $request->is('admin/*') && ! $request->hasHeader('X-Livewire') && ! $request->expectsJson() && auth()->check()) {
                \Filament\Notifications\Notification::make()->title('You do not have access to that page.')->warning()->send();

                return redirect('/admin');
            }
        });
    })->create();

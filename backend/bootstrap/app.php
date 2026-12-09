<?php

use App\Admin\Support\Toast;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // routes/admin.php holds the admin panel; Laravel loads it with the web middleware and caches it like any route file
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/admin.php'],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Cloudflare / a load balancer that ends HTTPS, Laravel must trust the forwarded headers, otherwise
        // the admin builds http:// URLs and login / redirects break. Set TRUSTED_PROXIES to "*" or a comma list of IPs.
        $proxies = env('TRUSTED_PROXIES');
        if ($proxies) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // The only thing a person can sign in to is the admin.
        $middleware->alias(['auth.session' => AuthenticateSession::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('admin.login'));
        $middleware->redirectUsersTo(fn (Request $request) => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A signed-in admin user who opens an admin page they have no access to (for example an old bookmark or the
        // page they were on before logging in as someone else) goes back to the dashboard with a message, not a bare 403.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 403 && $request->isMethod('GET') && $request->is('admin/*') && ! $request->expectsJson() && auth()->check()) {
                Toast::denied();

                return redirect()->route('admin.dashboard');
            }
        });
    })->create();

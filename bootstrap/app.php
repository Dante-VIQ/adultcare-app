<?php

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Application;
use Spatie\Permission\Middleware\RoleMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php', commands: __DIR__ . '/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\AgentDiscovery::class,
        ]);

        // These machine-to-machine endpoints do not include browser CSRF tokens.
        $middleware->validateCsrfTokens(except: ['mcp', 'csp-report']);

        // Set TRUSTED_PROXIES (comma separated IPs/CIDRs, or *) when running behind a load balancer
        // or reverse proxy so HTTPS detection and client IPs (rate limiting) are correct.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    // Authorization gates should be defined in app/Providers/AuthServiceProvider.php
    ->create();

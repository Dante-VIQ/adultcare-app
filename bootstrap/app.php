<?php

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Application;
use Spatie\Permission\Middleware\RoleMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php', commands: __DIR__ . '/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            VerifyCsrfToken::class,
        ]);

        // JSON-RPC endpoint for AI agents (read-only tools, no cookies/session involved)
        $middleware->validateCsrfTokens(except: ['mcp']);

        // Agent discovery: Link headers + Markdown content negotiation on public pages
        $middleware->web(append: [\App\Http\Middleware\AgentDiscovery::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    // Authorization gates should be defined in app/Providers/AuthServiceProvider.php
    ->create();

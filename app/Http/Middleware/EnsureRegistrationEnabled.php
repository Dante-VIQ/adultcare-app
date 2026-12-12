<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Public sign-up is off unless REGISTRATION_ENABLED=true. Staff accounts are created on purpose,
 * not by anyone who finds the /register page.
 */
class EnsureRegistrationEnabled
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('access.registration_enabled'), 404);

        return $next($request);
    }
}

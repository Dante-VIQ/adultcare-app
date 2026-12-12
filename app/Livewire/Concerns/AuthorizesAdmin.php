<?php

namespace App\Livewire\Concerns;

/**
 * Livewire components can be called directly via /livewire/update, so the route middleware is not
 * enough on its own. Using this trait makes the component re-check the staff role on the first
 * render AND on every later action (Livewire calls boot{TraitName}() on every request).
 */
trait AuthorizesAdmin
{
    public function bootAuthorizesAdmin(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->hasAnyRole(['master', 'engineer']), 403);
    }
}

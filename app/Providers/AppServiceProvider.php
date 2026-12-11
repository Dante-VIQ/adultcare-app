<?php

namespace App\Providers;

use App\Models\User;
use App\View\Components\Button;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Services\CalendarServiceManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CalendarServiceManager::class, function ($app) {
            return new CalendarServiceManager();
        });

        // Alias for convenience
        $this->app->alias(CalendarServiceManager::class, 'calendar');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        $this->configurePasswordRules();
        $this->configureRateLimiting();
        $this->configureAuthorization();

        // Create configured roles and assign the privileged ones. This touches the
        // database, so it must never take the whole app (or `artisan migrate`) down
        // when the tables do not exist yet or the database is unreachable.
        try {
            if (Schema::hasTable(config('permission.table_names.roles', 'roles'))) {
                foreach (config('access.roles') as $roleName) {
                    Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                }

                // Assign ENGINEER role to one specific email
                // Only a VERIFIED email can be promoted: otherwise anyone could register a privileged
                // address before its owner does and receive the role.
                if ($engineerEmail = config('access.engineer_email')) {
                    if ($user = User::where('email', $engineerEmail)->whereNotNull('email_verified_at')->first()) {
                        $user->syncRoles(['engineer']); // Priority role
                    }
                }

                // Assign master role to specific emails
                foreach (config('access.master_emails') as $email) {
                    if ($user = User::where('email', $email)->whereNotNull('email_verified_at')->first()) {
                        $user->syncRoles(['master']); // Always force them to be master
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Assign default user role to everyone else
        User::created(function ($user) {
            // Make sure the role exists so a fresh install or a missing MASTER_ROLES entry
            // cannot make registration fail with RoleDoesNotExist.
            $role = Role::firstOrCreate(['name' => config('access.default_role'), 'guard_name' => 'web']);

            $user->assignRole($role);
        });

        Blade::component('button', \App\View\Components\Button::class);
    }

    /**
     * Long passwords, not on known breach lists (checked via haveibeenpwned k-anonymity) in production.
     */
    private function configurePasswordRules(): void
    {
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers();

            return $this->app->environment('production') ? $rule->uncompromised() : $rule;
        });
    }

    private function configureRateLimiting(): void
    {
        $ip = fn (Request $request) => $request->ip();

        // Public contact / appointment-request form (sends email to staff)
        RateLimiter::for('contact', fn (Request $r) => [
            Limit::perMinute(3)->by($ip($r)),
            Limit::perHour(15)->by($ip($r)),
        ]);

        RateLimiter::for('booking-submit', fn (Request $r) => [
            Limit::perMinute(5)->by($ip($r)),
            Limit::perHour(30)->by($ip($r)),
        ]);

        RateLimiter::for('booking-availability', fn (Request $r) => Limit::perMinute(60)->by($ip($r)));

        RateLimiter::for('csp-report', fn (Request $r) => Limit::perMinute(30)->by($ip($r)));

        RateLimiter::for('testimonial', fn (Request $r) => [
            Limit::perMinute(2)->by($ip($r)),
            Limit::perHour(10)->by($ip($r)),
        ]);
    }

    private function configureAuthorization(): void
    {
        // Staff areas. Engineers are the top tier; masters manage day-to-day content.
        Gate::define('access-admin', fn (User $user) => $user->hasAnyRole(['master', 'engineer']));

        // Who may give which role: engineers may grant any role, masters only ordinary ones, and
        // nobody may change their own role (stops self-promotion).
        Gate::define('assign-role', function (User $actor, User $target, string $role) {
            if ($actor->is($target)) {
                return false;
            }

            if ($target->hasRole('engineer')) {
                return false;
            }

            if ($actor->hasRole('engineer')) {
                return true;
            }

            return $actor->hasRole('master') && ! in_array($role, ['engineer', 'master'], true);
        });

        // Livewire re-runs only some route middleware on its /livewire/update requests;
        // make sure the role checks are among them.
        Livewire::addPersistentMiddleware([
            RoleMiddleware::class,
            PermissionMiddleware::class,
            RoleOrPermissionMiddleware::class,
            \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        ]);
    }
}

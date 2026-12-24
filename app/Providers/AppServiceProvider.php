<?php

namespace App\Providers;

use App\Enums\AccessLevel;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('login', function (Request $request): array {
            $input = $request->input('email');
            $email = is_string($input) ? Str::lower(trim($input)) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(30)->by('ip:'.$ip),
                Limit::perMinute(5)->by('email-ip:'.$email.'|'.$ip),
            ];
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        Gate::define('access-admin', function (User|Staff $account): bool {
            return $account instanceof Staff && $account->is_active;
        });

        Gate::define('view-categories', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-categories', AccessLevel::VIEW);
        });

        Gate::define('manage-categories', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-categories', AccessLevel::EDIT);
        });

        Gate::define('view-products', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-products', AccessLevel::VIEW);
        });

        Gate::define('manage-products', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-products', AccessLevel::EDIT);
        });

        Gate::define('view-roles', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-roles', AccessLevel::VIEW);
        });

        Gate::define('manage-roles', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-roles', AccessLevel::EDIT);
        });

        Gate::define('update-role', function (User|Staff $account, Role $role): bool {
            if (! $account instanceof Staff || ! $account->is_active) {
                return false;
            }

            $account->loadMissing('role.permissions');

            $canManageRoles = $account->role->permissions->contains(
                fn ($permission) => $permission->name === 'manage-roles'
                    && $permission->access_level === AccessLevel::EDIT,
            );

            if (! $canManageRoles) {
                return false;
            }

            if ($account->role->slug === 'admin') {
                return true;
            }

            if ($role->slug === 'admin') {
                return false;
            }

            $role->loadMissing('permissions');

            return $account->canGrantPermissionLevels(
                $role->permissions->mapWithKeys(fn ($permission) => [
                    $permission->name => $permission->access_level->value,
                ])->all(),
            );
        });

        Gate::define('view-staff', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-staff', AccessLevel::VIEW);
        });

        Gate::define('manage-staff', function (User|Staff $account): bool {
            return $account instanceof Staff
                && $account->hasPermissionLevel('manage-staff', AccessLevel::EDIT);
        });

        Gate::define('assign-role', function (User|Staff $account, Role $role): bool {
            if (! $account instanceof Staff || ! $account->is_active) {
                return false;
            }

            $account->loadMissing('role.permissions');

            $actorLevels = $account->role->permissions->mapWithKeys(
                fn ($permission) => [
                    $permission->name => $permission->access_level->value,
                ],
            );

            if (
                $actorLevels->get('manage-staff', AccessLevel::NONE->value)
                < AccessLevel::EDIT->value
            ) {
                return false;
            }

            if ($account->role->slug === 'admin') {
                return true;
            }

            if ($role->slug === 'admin') {
                return false;
            }

            $role->loadMissing('permissions');

            foreach ($role->permissions as $permission) {
                $actorLevel = $actorLevels->get(
                    $permission->name,
                    AccessLevel::NONE->value,
                );

                if ($permission->access_level->value > $actorLevel) {
                    return false;
                }
            }

            return true;
        });

        Gate::define('update-staff', function (User|Staff $account, Staff $staff): bool {
            return $account instanceof Staff
                && $account->can('assign-role', $staff->role);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

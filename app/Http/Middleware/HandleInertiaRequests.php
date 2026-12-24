<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => function () use ($request): array {
                $account = $request->user('staff') ?? $request->user('web');

                return [
                    'user' => $account?->only(
                        'id',
                        'first_name',
                        'last_name',
                        'email',
                    ),
                    'isAuthenticated' => $account !== null,
                    'can' => [
                        'accessAdmin' => $account?->can('access-admin') ?? false,
                        'viewProducts' => $account?->can('view-products') ?? false,
                        'manageProducts' => $account?->can('manage-products') ?? false,
                        'viewCategories' => $account?->can('view-categories') ?? false,
                        'manageCategories' => $account?->can('manage-categories') ?? false,
                        'viewRoles' => $account?->can('view-roles') ?? false,
                        'manageRoles' => $account?->can('manage-roles') ?? false,
                        'viewStaff' => $account?->can('view-staff') ?? false,
                        'manageStaff' => $account?->can('manage-staff') ?? false,
                    ],
                ];
            },
        ];
    }
}

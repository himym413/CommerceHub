<?php

use App\Enums\AccessLevel;
use App\Models\Role;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;

test('default roles receive the expected permission levels without duplicate assignments', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);

    $expectedPermissions = [
        'admin' => [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::EDIT,
            'manage-stock' => AccessLevel::EDIT,
            'manage-prices' => AccessLevel::EDIT,
            'manage-orders' => AccessLevel::EDIT,
            'manage-customers' => AccessLevel::EDIT,
            'manage-staff' => AccessLevel::EDIT,
            'manage-roles' => AccessLevel::EDIT,
        ],
        'manager' => [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::EDIT,
            'manage-stock' => AccessLevel::EDIT,
            'manage-prices' => AccessLevel::EDIT,
            'manage-orders' => AccessLevel::EDIT,
            'manage-customers' => AccessLevel::VIEW,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::NONE,
        ],
        'employee' => [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::VIEW,
            'manage-stock' => AccessLevel::VIEW,
            'manage-prices' => AccessLevel::VIEW,
            'manage-orders' => AccessLevel::VIEW,
            'manage-customers' => AccessLevel::VIEW,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::NONE,
        ],
    ];

    for ($run = 0; $run < 2; $run++) {
        $this->seed(RolePermissionSeeder::class);

        foreach ($expectedPermissions as $roleSlug => $permissions) {
            $role = Role::where('slug', $roleSlug)->firstOrFail();

            expect($role->permissions()->count())->toBe(8);

            foreach ($permissions as $permissionName => $accessLevel) {
                $permission = $role->permissions()
                    ->where('permissions.name', $permissionName)
                    ->firstOrFail();

                expect($permission->access_level)->toBe($accessLevel);
            }
        }

        $this->assertDatabaseCount('permission_role', 24);
    }
});

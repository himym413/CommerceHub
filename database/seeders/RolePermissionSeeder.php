<?php

namespace Database\Seeders;

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Reset the default roles to the configured permission assignments.
 *
 * Existing assignments for these roles are replaced.
 * Run deliberately when initializing or resetting default role permissions.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rolePermissions = [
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

        DB::transaction(function () use ($rolePermissions) {
            foreach ($rolePermissions as $roleSlug => $permissions) {
                $role = Role::where('slug', $roleSlug)->firstOrFail();

                $permissionIds = [];

                foreach ($permissions as $permissionName => $accessLevel) {
                    $permission = Permission::where('name', $permissionName)
                        ->where('access_level', $accessLevel->value)
                        ->firstOrFail();

                    $permissionIds[] = $permission->id;
                }

                $role->permissions()->sync($permissionIds);
            }
        });
    }
}

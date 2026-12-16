<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('authorized staff receive roles with assigned permissions and staff counts', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles', 3)
            ->where('roles.0.slug', 'admin')
            ->where('roles.1.slug', 'manager')
            ->where('roles.2.slug', 'employee')
            ->has('roles.0.permissions', 8)
            ->has('roles.1.permissions', 8)
            ->has('roles.2.permissions', 8)
            ->where('roles.0.staff_count', 1)
            ->where('roles.1.staff_count', 0)
            ->where('roles.2.staff_count', 0)
            ->where('auth.can.viewRoles', true)
            ->where('auth.can.manageRoles', true)
        );
});

test('roles are ordered by combined access descending then name', function () {
    $this->seed(PermissionSeeder::class);

    $rolePermissions = [
        'Beta' => [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::VIEW,
            'manage-stock' => AccessLevel::NONE,
            'manage-prices' => AccessLevel::NONE,
            'manage-orders' => AccessLevel::NONE,
            'manage-customers' => AccessLevel::NONE,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::VIEW,
        ],
        'Alpha' => [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::NONE,
            'manage-stock' => AccessLevel::NONE,
            'manage-prices' => AccessLevel::NONE,
            'manage-orders' => AccessLevel::NONE,
            'manage-customers' => AccessLevel::NONE,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::VIEW,
        ],
        'Zulu' => [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::EDIT,
            'manage-stock' => AccessLevel::NONE,
            'manage-prices' => AccessLevel::NONE,
            'manage-orders' => AccessLevel::NONE,
            'manage-customers' => AccessLevel::NONE,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::VIEW,
        ],
    ];

    $roles = [];

    foreach ($rolePermissions as $roleName => $permissionLevels) {
        $role = Role::factory()->create([
            'name' => $roleName,
            'slug' => strtolower($roleName),
        ]);

        $permissionIds = [];

        foreach ($permissionLevels as $permissionName => $accessLevel) {
            $permissionIds[] = Permission::where('name', $permissionName)->where('access_level', $accessLevel->value)->firstOrFail()->id;
        }

        $role->permissions()->sync($permissionIds);

        $roles[$roleName] = $role;
    }

    $staffMember = Staff::factory()->for($roles['Alpha'])->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles', 3)
            ->where('roles.0.id', $roles['Zulu']->id)
            ->where('roles.1.id', $roles['Alpha']->id)
            ->where('roles.2.id', $roles['Beta']->id)
        );
});

test('staff with view-level role permission can view roles', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-roles',
        'access_level' => AccessLevel::VIEW,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->where('auth.user.id', $staffMember->id)
            ->where('auth.can.viewRoles', true)
            ->where('auth.can.manageRoles', false)
        );
});

test('staff with none-level role permission receive 403', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-roles',
        'access_level' => AccessLevel::NONE,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertForbidden();
});

test('staff without any role permission assigned receives 403', function () {
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertForbidden();
});

test('role id is used as tie-breaker if permission assignments and names are the same', function () {
    $this->seed(PermissionSeeder::class);

    $rolePermissions = [
        'Alpha' => [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::NONE,
            'manage-stock' => AccessLevel::NONE,
            'manage-prices' => AccessLevel::NONE,
            'manage-orders' => AccessLevel::NONE,
            'manage-customers' => AccessLevel::NONE,
            'manage-staff' => AccessLevel::NONE,
            'manage-roles' => AccessLevel::VIEW,
        ],
    ];

    $roles = [];

    for ($run = 0; $run < 2; $run++) {
        foreach ($rolePermissions as $roleName => $permissionLevels) {
            $role = Role::factory()->create([
                'name' => $roleName,
                'slug' => $roleName.$run,
            ]);

            $permissionIds = [];

            foreach ($permissionLevels as $name => $accessLevel) {
                $permissionIds[] = Permission::where('name', $name)->where('access_level', $accessLevel->value)->firstOrFail()->id;
            }

            $role->permissions()->sync($permissionIds);

            $roles[] = $role;
        }
    }

    $staffMember = Staff::factory()->for($roles[0])->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles', 2)
            ->where('roles.0.id', $roles[0]->id)
            ->where('roles.1.id', $roles[1]->id)
        );
});

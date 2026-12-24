<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();

    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);
});

test('an Admin receives all role options on the staff creation page', function (
    string $adminName,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $managerRole = Role::where('slug', 'manager')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $adminRole->update(['name' => $adminName]);

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.create'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/create')
                ->where('auth.can.manageStaff', true)
                ->where('roles', [
                    ['id' => $adminRole->id, 'name' => $adminName],
                    ['id' => $managerRole->id, 'name' => $managerRole->name],
                    ['id' => $employeeRole->id, 'name' => $employeeRole->name],
                ])
        );
})->with([
    'original Admin name' => ['Admin'],
    'renamed Admin role' => ['Store Owner'],
]);

test('non-admin role options respect individual permission levels', function (
    array $actorPermissions,
    array $targetPermissions,
    bool $assignable,
) {
    $actorRole = Role::factory()->create([
        'name' => 'Account Manager',
        'slug' => 'account-manager',
    ]);

    $targetRole = Role::factory()->create([
        'name' => 'Assignable Target',
        'slug' => 'assignable-target',
    ]);

    $assignPermissions = function (Role $role, array $levels): void {
        $permissionIds = [];

        foreach ($levels as $name => $level) {
            $permissionIds[] = Permission::where('name', $name)
                ->where('access_level', $level->value)
                ->firstOrFail()
                ->id;
        }

        $role->permissions()->sync($permissionIds);
    };

    $assignPermissions($actorRole, [
        'manage-staff' => AccessLevel::EDIT,
        ...$actorPermissions,
    ]);

    $assignPermissions($targetRole, $targetPermissions);

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $expectedRoles = [
        ['id' => $actorRole->id, 'name' => $actorRole->name],
    ];

    if ($assignable) {
        $expectedRoles[] = [
            'id' => $targetRole->id,
            'name' => $targetRole->name,
        ];
    }

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.create'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/create')
                ->where('auth.can.manageStaff', true)
                ->where('roles', $expectedRoles)
        );
})->with([
    'equal permissions' => [
        ['manage-products' => AccessLevel::VIEW],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::VIEW,
        ],
        true,
    ],
    'lower permission level' => [
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::VIEW],
        true,
    ],
    'missing actor permission matches target None' => [
        [],
        ['manage-stock' => AccessLevel::NONE],
        true,
    ],
    'target without assigned permissions' => [
        [],
        [],
        true,
    ],
    'higher permission level' => [
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::EDIT],
        false,
    ],
    'permission missing from actor role' => [
        [],
        ['manage-stock' => AccessLevel::VIEW],
        false,
    ],
    'equal totals with different permissions' => [
        [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        false,
    ],
    'lower total still contains a higher individual permission' => [
        [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
        ['manage-products' => AccessLevel::EDIT],
        false,
    ],
]);

test('a non-admin with every Edit permission still cannot see the Admin role option', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => 'Store Owner']);

    $actorRole = Role::factory()->create();

    $actorRole->permissions()->sync(
        $adminRole->permissions()->pluck('permissions.id')->all(),
    );

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.create'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->where('auth.can.manageStaff', true)
                ->where(
                    'roles',
                    fn ($roles) => ! collect($roles)
                        ->pluck('id')
                        ->contains($adminRole->id),
                )
        );
});

test('role options use combined access descending then name and id', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $managerRole = Role::where('slug', 'manager')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $permission = Permission::where('name', 'manage-products')
        ->where('access_level', AccessLevel::VIEW->value)
        ->firstOrFail();

    $beta = Role::factory()->create([
        'name' => 'Beta',
        'slug' => 'beta',
    ]);

    $firstAlpha = Role::factory()->create([
        'name' => 'Alpha',
        'slug' => 'alpha-first',
    ]);

    $secondAlpha = Role::factory()->create([
        'name' => 'Alpha',
        'slug' => 'alpha-second',
    ]);

    foreach ([$beta, $firstAlpha, $secondAlpha] as $role) {
        $role->permissions()->attach($permission);
    }

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.create'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->has('roles', 6)
                ->where('roles.0.id', $adminRole->id)
                ->where('roles.1.id', $managerRole->id)
                ->where('roles.2.id', $employeeRole->id)
                ->where('roles.3.id', $firstAlpha->id)
                ->where('roles.4.id', $secondAlpha->id)
                ->where('roles.5.id', $beta->id)
        );
});

test('staff without Edit permission cannot access staff creation', function (
    ?AccessLevel $accessLevel,
) {
    $role = Role::factory()->create();

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', $accessLevel->value)
            ->firstOrFail();

        $role->permissions()->attach($permission);
    }

    $actor = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.create'))
        ->assertForbidden();
})->with([
    'View permission' => [AccessLevel::VIEW],
    'None permission' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot access staff creation', function (
    string $accountType,
) {
    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create(), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]);

        $this->actingAs($actor, 'staff');
    }

    $response = $this->get(route('admin.staff.create'));

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive Admin' => ['inactive-staff'],
]);

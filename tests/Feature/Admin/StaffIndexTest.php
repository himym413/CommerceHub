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

test('authorized staff receive the staff listing with role information', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/index')
            ->has('staff.data', 1)
            ->where('staff.data.0.id', $staffMember->id)
            ->where('staff.data.0.first_name', $staffMember->first_name)
            ->where('staff.data.0.last_name', $staffMember->last_name)
            ->where('staff.data.0.email', $staffMember->email)
            ->where('staff.data.0.is_active', true)
            ->where('staff.data.0.role.id', $adminRole->id)
            ->where('staff.data.0.role.name', $adminRole->name)
            ->missing('staff.data.0.password')
            ->missing('staff.data.0.remember_token')
            ->where('staff.per_page', 10)
            ->where('staff.total', 1)
        );

});

test('staff with view-level staff permission can view the listing but cannot manage staff', function () {
    $viewStaffPermission = Permission::factory()->create([
        'name' => 'manage-staff',
        'access_level' => AccessLevel::VIEW->value,
    ]);

    $role = Role::factory()->create();

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($viewStaffPermission);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/index')
            ->where('auth.user.id', $staffMember->id)
            ->where('auth.can.viewStaff', true)
            ->where('auth.can.manageStaff', false)
        );
});

test('staff without viewing access cannot view the staff listing', function (?AccessLevel $accessLevel) {
    $role = Role::factory()->create();

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    if ($accessLevel !== null) {
        $viewStaffPermission = Permission::factory()->create([
            'name' => 'manage-staff',
            'access_level' => $accessLevel->value,
        ]);

        $staffMember->role->permissions()->attach($viewStaffPermission);
    }

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.staff'))
        ->assertForbidden();
})->with([
    'None access' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot view the staff listing', function (string $accountType) {
    if ($accountType === 'customer') {

        $this->actingAs(User::factory()->create(), 'web');

    } elseif ($accountType === 'inactive-staff') {
        $editStaffPermission = Permission::factory()->create([
            'name' => 'manage-staff',
            'access_level' => AccessLevel::EDIT->value,
        ]);

        $role = Role::factory()->create();

        $staffMember = Staff::factory()->for($role)->create([
            'is_active' => false,
        ]);

        $staffMember->role->permissions()->attach($editStaffPermission);

        $this->actingAs($staffMember, 'staff');
    }

    $response = $this->get(route('admin.staff'));

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }

})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive staff with Edit permission' => ['inactive-staff'],
]);

test("staff is ordered by the assigned role's combined access level", function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();
    $managerRole = Role::where('slug', 'manager')->firstOrFail();
    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $employeeStaff = Staff::factory()->for($employeeRole)->create([
        'last_name' => 'Alpha',
    ]);

    $managerStaff = Staff::factory()->for($managerRole)->create([
        'last_name' => 'Middle',
        'is_active' => false,
    ]);

    $adminStaff = Staff::factory()->for($adminRole)->create([
        'last_name' => 'Zulu',
        'is_active' => true,
    ]);

    $this->actingAs($adminStaff, 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/index')
            ->has('staff.data', 3)
            ->where('staff.data.0.id', $adminStaff->id)
            ->where('staff.data.1.id', $managerStaff->id)
            ->where('staff.data.2.id', $employeeStaff->id)
            ->where('staff.data.1.is_active', false)
        );
});

test('staff follow custom role access totals and role-name tie-breakers', function () {
    $this->seed(PermissionSeeder::class);

    $roleLevels = [
        'Beta' => [
            'manage-staff' => AccessLevel::VIEW,
            'manage-products' => AccessLevel::EDIT,
        ],
        'Alpha' => [
            'manage-staff' => AccessLevel::VIEW,
            'manage-products' => AccessLevel::EDIT,
        ],
        'Zulu' => [
            'manage-staff' => AccessLevel::VIEW,
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
    ];

    $permissionNames = Permission::distinct()->pluck('name');
    $roles = [];

    foreach ($roleLevels as $roleName => $levels) {
        $role = Role::factory()->create([
            'name' => $roleName,
            'slug' => strtolower($roleName),
        ]);

        $permissionIds = [];

        foreach ($permissionNames as $permissionName) {
            $accessLevel = $levels[$permissionName] ?? AccessLevel::NONE;

            $permissionIds[] = Permission::where('name', $permissionName)
                ->where('access_level', $accessLevel->value)
                ->firstOrFail()
                ->id;
        }

        $role->permissions()->sync($permissionIds);
        $roles[$roleName] = $role;
    }

    $members = [];

    foreach (['Zulu', 'Alpha', 'Beta'] as $roleName) {
        $members[$roleName] = Staff::factory()->for($roles[$roleName])->create([
            'first_name' => 'Test',
            'last_name' => 'Member',
            'is_active' => true,
        ]);
    }

    $this->actingAs($members['Alpha'], 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/index')
                ->has('staff.data', 3)
                ->where('staff.data.0.id', $members['Zulu']->id)
                ->where('staff.data.1.id', $members['Alpha']->id)
                ->where('staff.data.2.id', $members['Beta']->id)
        );
});

test('role ID resolves staff ordering when role scores and names match', function () {
    $this->seed(PermissionSeeder::class);

    $olderRole = Role::factory()->create([
        'name' => 'Support',
        'slug' => 'support-one',
    ]);

    $newerRole = Role::factory()->create([
        'name' => 'Support',
        'slug' => 'support-two',
    ]);

    $permissionIds = Permission::where('access_level', AccessLevel::NONE->value)
        ->where('name', '!=', 'manage-staff')
        ->pluck('id')
        ->all();

    $permissionIds[] = Permission::where('name', 'manage-staff')
        ->where('access_level', AccessLevel::VIEW->value)
        ->firstOrFail()
        ->id;

    $olderRole->permissions()->sync($permissionIds);
    $newerRole->permissions()->sync($permissionIds);

    // Staff creation and alphabetical order oppose the role-ID order.
    $newerRoleStaff = Staff::factory()->for($newerRole)->create([
        'first_name' => 'Aaron',
        'last_name' => 'Alpha',
        'is_active' => true,
    ]);

    $olderRoleStaff = Staff::factory()->for($olderRole)->create([
        'first_name' => 'Zoe',
        'last_name' => 'Zulu',
        'is_active' => true,
    ]);

    $this->actingAs($olderRoleStaff, 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/index')
                ->has('staff.data', 2)
                ->where('staff.data.0.id', $olderRoleStaff->id)
                ->where('staff.data.1.id', $newerRoleStaff->id)
        );
});

test('staff within the same role are ordered by last name then first name then ID', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $zuluStaff = Staff::factory()->for($adminRole)->create([
        'first_name' => 'Aaron',
        'last_name' => 'Zulu',
        'is_active' => true,
    ]);

    $alphaZoeStaff = Staff::factory()->for($adminRole)->create([
        'first_name' => 'Zoe',
        'last_name' => 'Alpha',
        'is_active' => true,
    ]);

    $firstAlphaAaronStaff = Staff::factory()->for($adminRole)->create([
        'first_name' => 'Aaron',
        'last_name' => 'Alpha',
        'is_active' => true,
    ]);

    $secondAlphaAaronStaff = Staff::factory()->for($adminRole)->create([
        'first_name' => 'Aaron',
        'last_name' => 'Alpha',
        'is_active' => true,
    ]);

    $this->actingAs($zuluStaff, 'staff');

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/index')
                ->has('staff.data', 4)
                ->where('staff.data.0.id', $firstAlphaAaronStaff->id)
                ->where('staff.data.1.id', $secondAlphaAaronStaff->id)
                ->where('staff.data.2.id', $alphaZoeStaff->id)
                ->where('staff.data.3.id', $zuluStaff->id)
        );
});

test('staff pagination preserves role and name ordering across pages', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();
    $managerRole = Role::where('slug', 'manager')->firstOrFail();
    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $employees = [];

    // Create employees in reverse alphabetical order.
    foreach (range(10, 1) as $number) {
        $employees[$number] = Staff::factory()->for($employeeRole)->create([
            'first_name' => 'Team',
            'last_name' => sprintf('Employee %02d', $number),
            'is_active' => true,
        ]);
    }

    $managerStaff = Staff::factory()->for($managerRole)->create([
        'first_name' => 'Manager',
        'last_name' => 'Zulu',
        'is_active' => true,
    ]);

    $adminStaff = Staff::factory()->for($adminRole)->create([
        'first_name' => 'Admin',
        'last_name' => 'Zulu',
        'is_active' => true,
    ]);

    $this->actingAs($adminStaff, 'staff');

    $employeeIds = array_map(
        fn (int $number) => $employees[$number]->id,
        range(1, 10),
    );

    $firstPageIds = [
        $adminStaff->id,
        $managerStaff->id,
        ...array_slice($employeeIds, 0, 8),
    ];

    $secondPageIds = array_slice($employeeIds, 8);

    $this->get(route('admin.staff'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/index')
                ->has('staff.data', 10)
                ->where(
                    'staff.data',
                    fn ($rows) => collect($rows)->pluck('id')->all() === $firstPageIds
                )
                ->where('staff.current_page', 1)
                ->where('staff.per_page', 10)
                ->where('staff.total', 12)
                ->where('staff.last_page', 2)
                ->where('staff.from', 1)
                ->where('staff.to', 10)
                ->where('staff.prev_page_url', null)
                ->where('staff.next_page_url', fn ($url) => is_string($url))
        );

    $this->get(route('admin.staff', ['page' => 2]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/index')
                ->has('staff.data', 2)
                ->where(
                    'staff.data',
                    fn ($rows) => collect($rows)->pluck('id')->all() === $secondPageIds
                )
                ->where('staff.current_page', 2)
                ->where('staff.per_page', 10)
                ->where('staff.total', 12)
                ->where('staff.last_page', 2)
                ->where('staff.from', 11)
                ->where('staff.to', 12)
                ->where('staff.prev_page_url', fn ($url) => is_string($url))
                ->where('staff.next_page_url', null)
        );
});

describe('staff listing filters', function () {
    beforeEach(function () {
        $this->seed(PermissionSeeder::class);

        $viewerRole = Role::factory()->create([
            'name' => 'Listing Reviewer',
            'slug' => 'staff-listing-viewer',
        ]);

        $viewStaffPermission = Permission::where('name', 'manage-staff')
            ->where('access_level', AccessLevel::VIEW->value)
            ->firstOrFail();

        $viewerRole->permissions()->attach($viewStaffPermission);

        $viewer = Staff::factory()->for($viewerRole)->create([
            'first_name' => 'Listing',
            'last_name' => 'Reviewer',
            'email' => 'listing-reviewer@example.test',
            'is_active' => true,
        ]);

        $this->actingAs($viewer, 'staff');
    });

    test('staff can be searched by first name, last name, or email', function (
        string $search,
        string $expectedSearch,
    ) {
        $role = Role::factory()->create();

        $matchingStaff = Staff::factory()->for($role)->create([
            'first_name' => 'Mila',
            'last_name' => 'Petrovic',
            'email' => 'warehouse-agent@example.test',
            'is_active' => true,
        ]);

        Staff::factory()->for($role)->create([
            'first_name' => 'David',
            'last_name' => 'Novak',
            'email' => 'david.novak@example.test',
            'is_active' => true,
        ]);

        $this->get(route('admin.staff', ['search' => $search]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('admin/staff/index')
                    ->has('staff.data', 1)
                    ->where('staff.data.0.id', $matchingStaff->id)
                    ->where('staff.total', 1)
                    ->where('filters.search', $expectedSearch)
                    ->where('filters.role', null)
                    ->where('filters.status', null)
            );
    })->with([
        'first name' => ['Mila', 'Mila'],
        'last name' => ['Petrovic', 'Petrovic'],
        'email' => ['warehouse-agent', 'warehouse-agent'],
        'surrounding whitespace' => ['  Mila  ', 'Mila'],
    ]);

    test('staff can be filtered by their assigned role', function () {
        $selectedRole = Role::factory()->create();
        $otherRole = Role::factory()->create();

        $matchingStaff = Staff::factory()->for($selectedRole)->create([
            'is_active' => true,
        ]);

        Staff::factory()->for($otherRole)->create([
            'is_active' => true,
        ]);

        $this->get(route('admin.staff', [
            'role' => $selectedRole->id,
        ]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 1)
                    ->where('staff.data.0.id', $matchingStaff->id)
                    ->where('staff.total', 1)
                    ->where('filters.search', '')
                    ->where('filters.role', (string) $selectedRole->id)
                    ->where('filters.status', null)
            );
    });

    test('staff can be filtered by active status', function (
        string $status,
        bool $expectedStatus,
    ) {
        $role = Role::factory()->create();

        $activeStaff = Staff::factory()->for($role)->create([
            'is_active' => true,
        ]);

        $inactiveStaff = Staff::factory()->for($role)->create([
            'is_active' => false,
        ]);

        // The authenticated viewer is also active.
        $expectedIds = $expectedStatus
            ? [auth('staff')->id(), $activeStaff->id]
            : [$inactiveStaff->id];

        sort($expectedIds);

        $this->get(route('admin.staff', ['status' => $status]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', count($expectedIds))
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)
                            ->pluck('id')
                            ->sort()
                            ->values()
                            ->all() === $expectedIds,
                    )
                    ->where('staff.total', count($expectedIds))
                    ->where('filters.status', $expectedStatus)
            );
    })->with([
        'active' => ['1', true],
        'inactive' => ['0', false],
    ]);

    test('search matches must also satisfy the role and status filters', function (
        string $matchingField,
    ) {
        $selectedRole = Role::factory()->create();
        $otherRole = Role::factory()->create();

        $matchingStaff = Staff::factory()->for($selectedRole)->create([
            'first_name' => 'Mila',
            'last_name' => 'Petrovic',
            'email' => 'mila.petrovic@example.test',
            $matchingField => $matchingField === 'email'
                ? 'warehouse@example.test'
                : 'Warehouse',
            'is_active' => true,
        ]);

        // These match each searchable field but have the wrong role.
        foreach (['first_name', 'last_name', 'email'] as $field) {
            Staff::factory()->for($otherRole)->create([
                $field => $field === 'email'
                    ? 'warehouse-other-role@example.test'
                    : 'Warehouse',
                'is_active' => true,
            ]);
        }

        // These match the search and role but have the wrong status.
        foreach (['first_name', 'last_name', 'email'] as $field) {
            Staff::factory()->for($selectedRole)->create([
                $field => $field === 'email'
                    ? 'warehouse-inactive@example.test'
                    : 'Warehouse',
                'is_active' => false,
            ]);
        }

        // Correct role and status, but no matching search term.
        Staff::factory()->for($selectedRole)->create([
            'first_name' => 'David',
            'last_name' => 'Novak',
            'email' => 'david.novak@example.test',
            'is_active' => true,
        ]);

        $this->get(route('admin.staff', [
            'search' => 'Warehouse',
            'role' => $selectedRole->id,
            'status' => '1',
        ]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 1)
                    ->where('staff.data.0.id', $matchingStaff->id)
                    ->where('staff.total', 1)
                    ->where('filters.search', 'Warehouse')
                    ->where('filters.role', (string) $selectedRole->id)
                    ->where('filters.status', true)
            );
    })->with([
        'first name match' => ['first_name'],
        'last name match' => ['last_name'],
        'email match' => ['email'],
    ]);

    test('a search without matches returns an empty staff listing', function () {
        $this->get(route('admin.staff', [
            'search' => 'no-matching-staff-member',
        ]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('admin/staff/index')
                    ->has('staff.data', 0)
                    ->where('staff.total', 0)
                    ->where('staff.from', null)
                    ->where('staff.to', null)
                    ->where('filters.search', 'no-matching-staff-member')
            );
    });

    test('omitted or empty filters return the unfiltered listing', function (
        array $filters,
    ) {
        $role = Role::factory()->create();

        Staff::factory()->for($role)->create([
            'is_active' => true,
        ]);

        Staff::factory()->for($role)->create([
            'is_active' => false,
        ]);

        $this->get(route('admin.staff', $filters))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 3)
                    ->where('staff.total', 3)
                    ->where('filters.search', '')
                    ->where('filters.role', null)
                    ->where('filters.status', null)
            );
    })->with([
        'omitted filters' => [[]],
        'empty filters' => [[
            'search' => '',
            'role' => '',
            'status' => '',
        ]],
        'whitespace search' => [[
            'search' => '   ',
        ]],
    ]);

    test('role options are ordered by combined access descending then name and id', function () {
        $viewerRole = Role::where('slug', 'staff-listing-viewer')
            ->firstOrFail();

        $createRole = function (
            string $name,
            string $slug,
            array $permissionLevels,
        ): Role {
            $role = Role::factory()->create([
                'name' => $name,
                'slug' => $slug,
            ]);

            $permissionIds = [];

            foreach ($permissionLevels as $permissionName => $accessLevel) {
                $permissionIds[] = Permission::where('name', $permissionName)
                    ->where('access_level', $accessLevel->value)
                    ->firstOrFail()
                    ->id;
            }

            $role->permissions()->sync($permissionIds);

            return $role;
        };

        // Beta and both Alpha roles each have a total access level of 3.
        $beta = $createRole('Beta', 'beta', [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ]);

        $firstAlpha = $createRole('Alpha', 'alpha-first', [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ]);

        $secondAlpha = $createRole('Alpha', 'alpha-second', [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ]);

        // Zulu has a total of 4; the viewer role has a total of 1.
        $zulu = $createRole('Zulu', 'zulu', [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::EDIT,
        ]);

        $this->get(route('admin.staff'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('roles', 5)
                    ->where('roles.0.id', $zulu->id)
                    ->where('roles.1.id', $firstAlpha->id)
                    ->where('roles.2.id', $secondAlpha->id)
                    ->where('roles.3.id', $beta->id)
                    ->where('roles.4.id', $viewerRole->id)
            );
    });

    test('pagination preserves all staff filters and only paginates matching staff', function () {
        $selectedRole = Role::factory()->create();
        $otherRole = Role::factory()->create();

        $matchingIds = [];

        for ($index = 1; $index <= 12; $index++) {
            $matchingIds[] = Staff::factory()->for($selectedRole)->create([
                'first_name' => 'Warehouse',
                'last_name' => sprintf('Member %02d', $index),
                'is_active' => true,
            ])->id;
        }

        Staff::factory()->for($selectedRole)->create([
            'first_name' => 'Warehouse',
            'is_active' => false,
        ]);

        Staff::factory()->for($otherRole)->create([
            'first_name' => 'Warehouse',
            'is_active' => true,
        ]);

        $response = $this->get(route('admin.staff', [
            'search' => 'Warehouse',
            'role' => $selectedRole->id,
            'status' => '1',
        ]));

        $response
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 10)
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)->pluck('id')->all()
                            === array_slice($matchingIds, 0, 10),
                    )
                    ->where('staff.total', 12)
                    ->where('staff.current_page', 1)
                    ->where('staff.last_page', 2)
            );

        $nextPageUrl = $response->viewData('page')['props']['staff']['next_page_url'];

        expect($nextPageUrl)->toBeString();

        parse_str(
            parse_url($nextPageUrl, PHP_URL_QUERY) ?? '',
            $nextPageQuery,
        );

        expect($nextPageQuery)
            ->toHaveKey('search', 'Warehouse')
            ->toHaveKey('role', (string) $selectedRole->id)
            ->toHaveKey('status', '1')
            ->toHaveKey('page', '2');

        $this->get($nextPageUrl)
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 2)
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)->pluck('id')->all()
                            === array_slice($matchingIds, 10),
                    )
                    ->where('staff.total', 12)
                    ->where('staff.current_page', 2)
                    ->where('staff.next_page_url', null)
                    ->where('filters.search', 'Warehouse')
                    ->where('filters.role', (string) $selectedRole->id)
                    ->where('filters.status', true)
            );
    });

    test('invalid staff filters are rejected', function (
        array $filters,
        string $errorKey,
    ) {
        $this->from(route('admin.staff'))
            ->get(route('admin.staff', $filters))
            ->assertRedirect(route('admin.staff'))
            ->assertSessionHasErrors($errorKey);
    })->with([
        'search exceeds maximum length' => [
            ['search' => str_repeat('a', 101)],
            'search',
        ],
        'search is an array' => [
            ['search' => ['Warehouse']],
            'search',
        ],
        'role is not an integer' => [
            ['role' => 'invalid-role'],
            'role',
        ],
        'role does not exist' => [
            ['role' => '999999999'],
            'role',
        ],
        'role is an array' => [
            ['role' => ['1']],
            'role',
        ],
        'role sentinel reaches the backend' => [
            ['role' => 'all'],
            'role',
        ],
        'status is outside the boolean values' => [
            ['status' => '2'],
            'status',
        ],
        'status is an array' => [
            ['status' => ['1']],
            'status',
        ],
        'status sentinel reaches the backend' => [
            ['status' => 'all'],
            'status',
        ],
    ]);
});

describe('staff listing edit permissions', function () {
    beforeEach(function () {
        $this->withoutVite();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    });

    test('an Admin receives edit permission for every listed staff account', function () {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $managerRole = Role::where('slug', 'manager')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        Staff::factory()->for($managerRole)->create([
            'is_active' => true,
        ]);

        Staff::factory()->for($employeeRole)->create([
            'is_active' => false,
        ]);

        $this->actingAs($actor, 'staff');

        $this->get(route('admin.staff'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 4)
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)->every(
                            fn ($row) => $row['can_update'] === true
                                && array_keys($row['role']) === ['id', 'name'],
                        ),
                    )
            );
    });

    test('delegated editors receive edit permission only for eligible accounts', function () {
        $actorRole = Role::factory()->create();

        $manageStaff = Permission::where('name', 'manage-staff')
            ->where('access_level', AccessLevel::EDIT->value)
            ->firstOrFail();

        $viewProducts = Permission::where('name', 'manage-products')
            ->where('access_level', AccessLevel::VIEW->value)
            ->firstOrFail();

        $editProducts = Permission::where('name', 'manage-products')
            ->where('access_level', AccessLevel::EDIT->value)
            ->firstOrFail();

        $viewStock = Permission::where('name', 'manage-stock')
            ->where('access_level', AccessLevel::VIEW->value)
            ->firstOrFail();

        $actorRole->permissions()->attach([
            $manageStaff->id,
            $viewProducts->id,
        ]);

        $lowerRole = Role::factory()->create();
        $lowerRole->permissions()->attach($viewProducts);

        $higherRole = Role::factory()->create();
        $higherRole->permissions()->attach($editProducts);

        $unrelatedRole = Role::factory()->create();
        $unrelatedRole->permissions()->attach($viewStock);

        $actor = Staff::factory()->for($actorRole)->create([
            'is_active' => true,
        ]);

        $lowerTarget = Staff::factory()->for($lowerRole)->create();
        $higherTarget = Staff::factory()->for($higherRole)->create();
        $unrelatedTarget = Staff::factory()->for($unrelatedRole)->create();

        $adminTarget = Staff::factory()
            ->for(Role::where('slug', 'admin')->firstOrFail())
            ->create();

        $expectedFlags = collect([
            $actor->id => true,
            $lowerTarget->id => true,
            $higherTarget->id => false,
            $unrelatedTarget->id => false,
            $adminTarget->id => false,
        ])->sortKeys()->all();

        $this->actingAs($actor, 'staff');

        $this->get(route('admin.staff'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 5)
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)
                            ->mapWithKeys(fn ($row) => [
                                $row['id'] => $row['can_update'],
                            ])
                            ->sortKeys()
                            ->all() === $expectedFlags,
                    )
            );
    });

    test('the Admin edit flag stays false for a non-admin with every Edit permission', function () {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $adminRole->update(['name' => 'Store Owner']);

        $actorRole = Role::factory()->create();

        $actorRole->permissions()->sync(
            $adminRole->permissions()->pluck('permissions.id')->all(),
        );

        $actor = Staff::factory()->for($actorRole)->create([
            'is_active' => true,
        ]);

        $adminTarget = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $expectedFlags = collect([
            $actor->id => true,
            $adminTarget->id => false,
        ])->sortKeys()->all();

        $this->actingAs($actor, 'staff');

        $this->get(route('admin.staff'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 2)
                    ->where(
                        'staff.data',
                        fn ($rows) => collect($rows)
                            ->mapWithKeys(fn ($row) => [
                                $row['id'] => $row['can_update'],
                            ])
                            ->sortKeys()
                            ->all() === $expectedFlags,
                    )
            );
    });

    test('staff with View permission receive false edit flags', function () {
        $role = Role::factory()->create();

        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', AccessLevel::VIEW->value)
            ->firstOrFail();

        $role->permissions()->attach($permission);

        $actor = Staff::factory()->for($role)->create([
            'is_active' => true,
        ]);

        $this->actingAs($actor, 'staff');

        $this->get(route('admin.staff'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->has('staff.data', 1)
                    ->where('staff.data.0.id', $actor->id)
                    ->where('staff.data.0.can_update', false)
                    ->where('auth.can.manageStaff', false)
            );
    });
});

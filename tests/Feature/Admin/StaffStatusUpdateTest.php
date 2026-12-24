<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;

test("an Admin can update a non-admin staff member's status", function (
    bool $initialStatus,
    bool $requestedStatus,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $adminStaffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($adminStaffMember, 'staff');

    $employeeStaffMember = Staff::factory()->for($employeeRole)->create([
        'is_active' => $initialStatus,
    ]);

    $this->patch(route('admin.staff.status.update', ['staff' => $employeeStaffMember->id]), [
        'is_active' => $requestedStatus,
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $this->assertDatabaseHas('staff', [
        'id' => $employeeStaffMember->id,
        'is_active' => $requestedStatus,
        'role_id' => $employeeRole->id,
    ]);

})->with([
    'deactivate' => [true, false],
    'reactivate' => [false, true],
]);

test("staff with Edit permission can update a non-admin account's status", function (
    bool $initialStatus,
    bool $requestedStatus,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);

    $manageStaffPermission = Permission::where('name', 'manage-staff')->where('access_level', AccessLevel::EDIT->value)->firstOrFail();

    $role = Role::factory()->create([
        'name' => 'Account Manager',
        'slug' => 'account-manager',
    ]);

    $role->permissions()->attach($manageStaffPermission);

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();
    $employeeStaffMember = Staff::factory()->for($employeeRole)->create([
        'is_active' => $initialStatus,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->patch(route('admin.staff.status.update', ['staff' => $employeeStaffMember->id]), [
        'is_active' => $requestedStatus,
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $this->assertDatabaseHas('staff', [
        'id' => $employeeStaffMember->id,
        'is_active' => $requestedStatus,
        'role_id' => $employeeRole->id,
    ]);

})->with([
    'deactivate' => [true, false],
    'reactivate' => [false, true],
]);

test('staff without Edit permission cannot update staff status', function (
    ?AccessLevel $accessLevel,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);

    $role = Role::where('slug', 'manager')->firstOrFail();

    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-staff')->where('access_level', $accessLevel->value)->firstOrFail();
        $role->permissions()->attach($permission);
    }

    $actor = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $targetStaff = Staff::factory()->for($targetRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->patch(route('admin.staff.status.update', ['staff' => $targetStaff->id]), [
        'is_active' => false,
    ])->assertForbidden();

    $this->assertDatabaseHas('staff', [
        'id' => $targetStaff->id,
        'is_active' => true,
    ]);

})->with([
    'View permission' => [AccessLevel::VIEW],
    'None permission' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('staff cannot deactivate their own account even when another active Admin exists', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $otherAdmin = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.status.update', ['staff' => $actor->id]),
        ['is_active' => false],
    )->assertSessionHasErrors([
        'is_active' => 'You are not allowed to deactivate your own account.',
    ]);

    $this->assertDatabaseHas('staff', [
        'id' => $actor->id,
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('staff', [
        'id' => $otherAdmin->id,
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);
});

describe('staff status protections', function () {
    beforeEach(function () {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    });

    test('an Admin can update another Admin account regardless of the role display name', function (
        bool $initialStatus,
        bool $requestedStatus,
        string $roleName,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $adminRole->update(['name' => $roleName]);

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($adminRole)->create([
            'is_active' => $initialStatus,
        ]);

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            ['is_active' => $requestedStatus],
        )
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $adminRole->id,
            'is_active' => $requestedStatus,
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        expect(
            Staff::where('role_id', $adminRole->id)
                ->where('is_active', true)
                ->count(),
        )->toBe($requestedStatus ? 2 : 1);
    })->with([
        'deactivate Admin' => [true, false, 'Admin'],
        'reactivate Admin' => [false, true, 'Admin'],
        'deactivate renamed Admin' => [true, false, 'Store Owner'],
        'reactivate renamed Admin' => [false, true, 'Store Owner'],
    ]);

    test('non-admin staff with Edit permission cannot change an Admin account status', function (
        bool $initialStatus,
        bool $requestedStatus,
        string $roleName,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $adminRole->update(['name' => $roleName]);

        $actorRole = Role::factory()->create();

        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', AccessLevel::EDIT->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);

        $actor = Staff::factory()->for($actorRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($adminRole)->create([
            'is_active' => $initialStatus,
        ]);

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            ['is_active' => $requestedStatus],
        )->assertForbidden();

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $adminRole->id,
            'is_active' => $initialStatus,
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'role_id' => $actorRole->id,
            'is_active' => true,
        ]);
    })->with([
        'deactivate Admin' => [true, false, 'Admin'],
        'reactivate Admin' => [false, true, 'Admin'],
        'deactivate renamed Admin' => [true, false, 'Store Owner'],
        'reactivate renamed Admin' => [false, true, 'Store Owner'],
    ]);

    test('non-admin staff with Edit permission cannot deactivate themselves', function () {
        $actorRole = Role::factory()->create();

        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', AccessLevel::EDIT->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);

        $actor = Staff::factory()->for($actorRole)->create([
            'is_active' => true,
        ]);

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $actor->id]),
            ['is_active' => false],
        )->assertSessionHasErrors([
            'is_active' => 'You are not allowed to deactivate your own account.',
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'role_id' => $actorRole->id,
            'is_active' => true,
        ]);
    });

    test('the sole active Admin cannot deactivate their account', function () {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        // An inactive Admin does not provide an alternative active account.
        $inactiveAdmin = Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]);

        expect(
            Staff::where('role_id', $adminRole->id)
                ->where('is_active', true)
                ->count(),
        )->toBe(1);

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $actor->id]),
            ['is_active' => false],
        )->assertSessionHasErrors([
            'is_active' => 'You are not allowed to deactivate your own account.',
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $inactiveAdmin->id,
            'is_active' => false,
        ]);

        expect(
            Staff::where('role_id', $adminRole->id)
                ->where('is_active', true)
                ->count(),
        )->toBe(1);
    });

    test('unauthorized accounts cannot update staff status', function (
        string $accountType,
        bool $requestedStatus,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $initialStatus = ! $requestedStatus;

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => $initialStatus,
        ]);

        if ($accountType === 'customer') {
            $this->actingAs(User::factory()->create(), 'web');
        } elseif ($accountType === 'inactive-staff') {
            $actor = Staff::factory()->for($adminRole)->create([
                'is_active' => false,
            ]);

            $this->actingAs($actor, 'staff');
        }

        $response = $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            ['is_active' => $requestedStatus],
        );

        if ($accountType === 'guest') {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $employeeRole->id,
            'is_active' => $initialStatus,
        ]);
    })->with([
        'guest deactivation' => ['guest', false],
        'guest reactivation' => ['guest', true],
        'customer deactivation' => ['customer', false],
        'customer reactivation' => ['customer', true],
        'inactive staff deactivation' => ['inactive-staff', false],
        'inactive staff reactivation' => ['inactive-staff', true],
    ]);

    test('invalid status values are rejected without changing the account', function (
        array $payload,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => true,
        ]);

        $this->actingAs($actor, 'staff');

        $this->from(route('admin.staff'))
            ->patch(
                route('admin.staff.status.update', ['staff' => $target->id]),
                $payload,
            )
            ->assertRedirect(route('admin.staff'))
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $employeeRole->id,
            'is_active' => true,
        ]);
    })->with([
        'missing status' => [[]],
        'null status' => [['is_active' => null]],
        'empty status' => [['is_active' => '']],
        'string true' => [['is_active' => 'true']],
        'string false' => [['is_active' => 'false']],
        'unsupported integer' => [['is_active' => 2]],
        'negative integer' => [['is_active' => -1]],
        'array status' => [['is_active' => [false]]],
    ]);

    test('accepted numeric boolean values are stored as the requested status', function (
        mixed $submittedStatus,
        bool $expectedStatus,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => ! $expectedStatus,
        ]);

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            ['is_active' => $submittedStatus],
        )
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        expect($target->fresh()->is_active)->toBe($expectedStatus);

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $employeeRole->id,
            'is_active' => $expectedStatus,
        ]);
    })->with([
        'integer zero' => [0, false],
        'string zero' => ['0', false],
        'integer one' => [1, true],
        'string one' => ['1', true],
    ]);

    test('repeating a status request preserves the requested status', function (
        bool $requestedStatus,
    ) {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => ! $requestedStatus,
        ]);

        $this->actingAs($actor, 'staff');

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->patch(
                route('admin.staff.status.update', ['staff' => $target->id]),
                ['is_active' => $requestedStatus],
            )
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('admin.staff'));
        }

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'role_id' => $employeeRole->id,
            'is_active' => $requestedStatus,
        ]);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'is_active' => true,
        ]);
    })->with([
        'repeat deactivation' => [false],
        'repeat reactivation' => [true],
    ]);

    test('status updates ignore unrelated account fields and preserve role permissions', function () {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => true,
        ]);

        $target->refresh();

        $originalAttributes = collect($target->getAttributes())
            ->except(['is_active', 'updated_at'])
            ->all();

        $originalPermissionIds = $employeeRole->permissions()
            ->orderBy('permissions.id')
            ->pluck('permissions.id')
            ->all();

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            [
                'is_active' => false,
                'role_id' => $adminRole->id,
                'first_name' => 'Changed',
                'last_name' => 'Account',
                'email' => 'changed-account@example.test',
                'password' => 'unwanted-password-change',
                'must_change_password' => false,
            ],
        )
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        $updatedTarget = $target->fresh();

        expect($updatedTarget->is_active)->toBeFalse();

        expect(
            collect($updatedTarget->getAttributes())
                ->except(['is_active', 'updated_at'])
                ->all(),
        )->toBe($originalAttributes);

        expect(
            $employeeRole->permissions()
                ->orderBy('permissions.id')
                ->pluck('permissions.id')
                ->all(),
        )->toBe($originalPermissionIds);
    });

    test('updating a missing staff account returns 404', function () {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $originalStaffCount = Staff::count();

        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => 999999999]),
            ['is_active' => false],
        )->assertNotFound();

        $this->assertDatabaseCount('staff', $originalStaffCount);

        $this->assertDatabaseHas('staff', [
            'id' => $actor->id,
            'is_active' => true,
        ]);
    });

    test('deactivation blocks the next admin request from an existing staff session', function () {
        $this->withoutVite();

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => true,
        ]);

        $target = Staff::factory()->for($employeeRole)->create([
            'is_active' => true,
        ]);

        $staffSessionKey = auth('staff')->getName();

        // Represent the target's existing authenticated session.
        $this->withSession([
            $staffSessionKey => $target->id,
        ])
            ->get(route('admin.dashboard'))
            ->assertOk();

        // The Admin deactivates the target account.
        $this->actingAs($actor, 'staff');

        $this->patch(
            route('admin.staff.status.update', ['staff' => $target->id]),
            ['is_active' => false],
        )
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        // Reload authentication from the session rather than a cached model.
        app('auth')->forgetGuards();

        $this->withSession([
            $staffSessionKey => $target->id,
        ])
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'is_active' => false,
        ]);
    });
});

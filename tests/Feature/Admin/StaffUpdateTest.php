<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;

function staffUpdateRoleFixture(string $name, array $levels = []): Role
{
    $role = Role::factory()->create([
        'name' => $name,
        'slug' => Str::slug($name),
    ]);

    $permissionIds = [];

    foreach ($levels as $permissionName => $level) {
        $permissionIds[] = Permission::where('name', $permissionName)
            ->where('access_level', $level->value)
            ->firstOrFail()
            ->id;
    }

    $role->permissions()->sync($permissionIds);

    return $role;
}

function staffUpdatePayload(Staff $staff, array $overrides = []): array
{
    return array_replace([
        'first_name' => 'Updated',
        'last_name' => 'Staff',
        'email' => $staff->email,
        'role_id' => (string) $staff->role_id,
    ], $overrides);
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);
});

test('an Admin can update staff details and role while preserving other account fields', function (
    string $currentSlug,
    string $newSlug,
    bool $targetActive,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $currentRole = Role::where('slug', $currentSlug)->firstOrFail();
    $newRole = Role::where('slug', $newSlug)->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($currentRole)->create([
        'first_name' => 'Original',
        'last_name' => 'Member',
        'is_active' => $targetActive,
        'must_change_password' => true,
        'email_verified_at' => now()->subDay(),
    ]);

    $peer = Staff::factory()->for($currentRole)->create([
        'is_active' => true,
    ]);

    $originalPeerAttributes = $peer->fresh()->getAttributes();

    $preservedAttributes = collect($target->fresh()->getAttributes())
        ->except([
            'first_name',
            'last_name',
            'email',
            'role_id',
            'updated_at',
        ])
        ->all();

    $originalStaffCount = Staff::count();

    $payload = staffUpdatePayload($target, [
        'role_id' => (string) $newRole->id,
    ]);

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $updated = $target->fresh();

    $this->assertDatabaseHas('staff', [
        'id' => $target->id,
        'first_name' => $payload['first_name'],
        'last_name' => $payload['last_name'],
        'email' => $payload['email'],
        'role_id' => $newRole->id,
        'is_active' => $targetActive,
    ]);

    expect(
        collect($updated->getAttributes())
            ->except([
                'first_name',
                'last_name',
                'email',
                'role_id',
                'updated_at',
            ])
            ->all(),
    )->toBe($preservedAttributes);

    expect($peer->fresh()->getAttributes())->toBe($originalPeerAttributes);

    expect($updated->can('manage-products'))
        ->toBe($targetActive && $newSlug !== 'employee');

    $this->assertDatabaseCount('staff', $originalStaffCount);

    $this->assertDatabaseHas('staff', [
        'id' => $actor->id,
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);
})->with([
    'Employee to Manager' => ['employee', 'manager', true],
    'Manager to Employee' => ['manager', 'employee', true],
    'Employee to Admin' => ['employee', 'admin', true],
    'another Admin to Employee' => ['admin', 'employee', true],
    'inactive Admin to Employee' => ['admin', 'employee', false],
    'unchanged Admin role' => ['admin', 'admin', true],
    'unchanged Employee role' => ['employee', 'employee', true],
]);

test('delegated updates check both current and proposed role permissions', function (
    array $actorPermissions,
    array $currentPermissions,
    array $newPermissions,
    string $outcome,
) {
    $actorRole = staffUpdateRoleFixture('Delegated Editor', [
        'manage-staff' => AccessLevel::EDIT,
        ...$actorPermissions,
    ]);

    $currentRole = staffUpdateRoleFixture('Current Access', $currentPermissions);
    $newRole = staffUpdateRoleFixture('Proposed Access', $newPermissions);

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($currentRole)->create([
        'is_active' => true,
    ]);

    $originalAttributes = $target->fresh()->getAttributes();
    $originalStaffCount = Staff::count();

    $payload = staffUpdatePayload($target, [
        'role_id' => (string) $newRole->id,
    ]);

    $this->actingAs($actor, 'staff');

    $response = $this->from(
        route('admin.staff.edit', ['staff' => $target->id]),
    )->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        $payload,
    );

    if ($outcome === 'allowed') {
        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        $this->assertDatabaseHas('staff', [
            'id' => $target->id,
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'role_id' => $newRole->id,
        ]);
    } else {
        if ($outcome === 'forbidden') {
            $response->assertForbidden();
        } else {
            $response->assertSessionHasErrors([
                'role_id' => 'You are not allowed to assign this role.',
            ]);
        }

        expect($target->fresh()->getAttributes())
            ->toBe($originalAttributes);
    }

    $this->assertDatabaseCount('staff', $originalStaffCount);
})->with([
    'assign an equal permission level' => [
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::VIEW],
        'allowed',
    ],
    'assign a lower permission level' => [
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::VIEW],
        'allowed',
    ],
    'assign a higher level within actor authority' => [
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::EDIT],
        'allowed',
    ],
    'missing actor permission permits target None' => [
        [],
        [],
        ['manage-stock' => AccessLevel::NONE],
        'allowed',
    ],
    'cannot downgrade an account whose current role exceeds actor authority' => [
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::NONE],
        'forbidden',
    ],
    'current role grants a permission missing from actor' => [
        [],
        ['manage-stock' => AccessLevel::VIEW],
        [],
        'forbidden',
    ],
    'current role has equal total but greater individual access' => [
        [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        [],
        'forbidden',
    ],
    'new role exceeds actor permission level' => [
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::EDIT],
        'role-error',
    ],
    'new role grants a permission missing from actor' => [
        [],
        [],
        ['manage-stock' => AccessLevel::VIEW],
        'role-error',
    ],
    'new role has equal total but greater individual access' => [
        [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
        ['manage-products' => AccessLevel::VIEW],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        'role-error',
    ],
]);

test('non-admins with every Edit permission cannot edit or assign the Admin role', function (
    string $adminName,
    bool $adminIsCurrentRole,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => $adminName]);

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();
    $actorRole = Role::factory()->create();

    $actorRole->permissions()->sync(
        $adminRole->permissions()->pluck('permissions.id')->all(),
    );

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $currentRole = $adminIsCurrentRole ? $adminRole : $employeeRole;
    $newRole = $adminIsCurrentRole ? $employeeRole : $adminRole;

    $target = Staff::factory()->for($currentRole)->create([
        'is_active' => true,
    ]);

    $originalAttributes = $target->fresh()->getAttributes();

    $this->actingAs($actor, 'staff');

    $response = $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        staffUpdatePayload($target, [
            'role_id' => (string) $newRole->id,
        ]),
    );

    if ($adminIsCurrentRole) {
        $response->assertForbidden();
    } else {
        $response->assertSessionHasErrors([
            'role_id' => 'You are not allowed to assign this role.',
        ]);
    }

    expect($target->fresh()->getAttributes())->toBe($originalAttributes);
})->with([
    'edit Admin' => ['Admin', true],
    'assign Admin' => ['Admin', false],
    'edit renamed Admin' => ['Store Owner', true],
    'assign renamed Admin' => ['Store Owner', false],
]);

test('staff can update their own details while retaining their role', function (
    string $actorType,
) {
    $role = $actorType === 'admin'
        ? Role::where('slug', 'admin')->firstOrFail()
        : staffUpdateRoleFixture('Staff Editor', [
            'manage-staff' => AccessLevel::EDIT,
        ]);

    $actor = Staff::factory()->for($role)->create([
        'is_active' => true,
        'email_verified_at' => now()->subDay(),
    ]);

    $originalPassword = $actor->password;

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $actor->id]),
        staffUpdatePayload($actor, [
            'email' => 'updated-profile@example.test',
        ]),
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $updated = $actor->fresh();

    expect($updated->first_name)->toBe('Updated');
    expect($updated->last_name)->toBe('Staff');
    expect($updated->email)->toBe('updated-profile@example.test');
    expect($updated->role_id)->toBe($role->id);
    expect($updated->password)->toBe($originalPassword);
    expect($updated->is_active)->toBeTrue();
    expect($updated->email_verified_at)->toBeNull();
})->with([
    'Admin' => ['admin'],
    'delegated editor' => ['delegated'],
]);

test('staff cannot change their own role even when the proposed role is assignable', function (
    string $actorType,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $actorRole = $actorType === 'admin'
        ? $adminRole
        : staffUpdateRoleFixture('Staff Editor', [
            'manage-staff' => AccessLevel::EDIT,
        ]);

    $newRole = staffUpdateRoleFixture('No Access');

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $otherAdmin = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $originalAttributes = $actor->fresh()->getAttributes();

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $actor->id]),
        staffUpdatePayload($actor, [
            'role_id' => (string) $newRole->id,
        ]),
    )->assertSessionHasErrors([
        'role_id' => 'You are not allowed to change your own role.',
    ]);

    expect($actor->fresh()->getAttributes())->toBe($originalAttributes);

    $this->assertDatabaseHas('staff', [
        'id' => $otherAdmin->id,
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);
})->with([
    'Admin' => ['admin'],
    'delegated editor' => ['delegated'],
]);

test('the sole active Admin cannot reassign their account', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $inactiveAdmin = Staff::factory()->for($adminRole)->create([
        'is_active' => false,
    ]);

    $originalAttributes = $actor->fresh()->getAttributes();

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $actor->id]),
        staffUpdatePayload($actor, [
            'role_id' => (string) $employeeRole->id,
        ]),
    )->assertSessionHasErrors([
        'role_id' => 'You are not allowed to change your own role.',
    ]);

    expect($actor->fresh()->getAttributes())->toBe($originalAttributes);

    expect(
        Staff::where('role_id', $adminRole->id)
            ->where('is_active', true)
            ->count(),
    )->toBe(1);

    $this->assertDatabaseHas('staff', [
        'id' => $inactiveAdmin->id,
        'role_id' => $adminRole->id,
        'is_active' => false,
    ]);
});

test('staff without Edit permission cannot update staff accounts', function (
    ?AccessLevel $accessLevel,
) {
    $actorRole = Role::factory()->create();

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', $accessLevel->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);
    }

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    $originalAttributes = $target->fresh()->getAttributes();

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        staffUpdatePayload($target),
    )->assertForbidden();

    expect($target->fresh()->getAttributes())->toBe($originalAttributes);
})->with([
    'View permission' => [AccessLevel::VIEW],
    'None permission' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot update staff', function (
    string $accountType,
) {
    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create(), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $actor = Staff::factory()
            ->for(Role::where('slug', 'admin')->firstOrFail())
            ->create(['is_active' => false]);

        $this->actingAs($actor, 'staff');
    }

    $originalAttributes = $target->fresh()->getAttributes();
    $originalStaffCount = Staff::count();

    $response = $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        staffUpdatePayload($target),
    );

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }

    expect($target->fresh()->getAttributes())->toBe($originalAttributes);

    $this->assertDatabaseCount('staff', $originalStaffCount);
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive Admin' => ['inactive-staff'],
]);

test('staff updates require every editable field', function (string $missingField) {
    $actor = Staff::factory()
        ->for(Role::where('slug', 'admin')->firstOrFail())
        ->create(['is_active' => true]);

    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    $originalAttributes = $target->fresh()->getAttributes();

    $payload = staffUpdatePayload($target);
    unset($payload[$missingField]);

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.edit', ['staff' => $target->id]))
        ->patch(
            route('admin.staff.update', ['staff' => $target->id]),
            $payload,
        )
        ->assertRedirect(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertSessionHasErrors($missingField);

    expect($target->fresh()->getAttributes())->toBe($originalAttributes);
})->with([
    'first name' => ['first_name'],
    'last name' => ['last_name'],
    'email' => ['email'],
    'role' => ['role_id'],
]);

test('invalid update data leaves the staff account unchanged', function (
    array $overrides,
    string $errorKey,
) {
    $actor = Staff::factory()
        ->for(Role::where('slug', 'admin')->firstOrFail())
        ->create(['is_active' => true]);

    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    $originalAttributes = $target->fresh()->getAttributes();

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.edit', ['staff' => $target->id]))
        ->patch(
            route('admin.staff.update', ['staff' => $target->id]),
            staffUpdatePayload($target, $overrides),
        )
        ->assertRedirect(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertSessionHasErrors($errorKey);

    expect($target->fresh()->getAttributes())->toBe($originalAttributes);
})->with([
    'blank first name' => [
        ['first_name' => '   '],
        'first_name',
    ],
    'first name is an array' => [
        ['first_name' => ['Updated']],
        'first_name',
    ],
    'first name is too long' => [
        ['first_name' => str_repeat('a', 101)],
        'first_name',
    ],
    'blank last name' => [
        ['last_name' => '   '],
        'last_name',
    ],
    'last name is an array' => [
        ['last_name' => ['Staff']],
        'last_name',
    ],
    'last name is too long' => [
        ['last_name' => str_repeat('a', 101)],
        'last_name',
    ],
    'invalid email' => [
        ['email' => 'not-an-email'],
        'email',
    ],
    'email is an array' => [
        ['email' => ['updated@example.test']],
        'email',
    ],
    'email is too long' => [
        ['email' => str_repeat('a', 256).'@example.test'],
        'email',
    ],
    'role is not an integer' => [
        ['role_id' => 'employee'],
        'role_id',
    ],
    'role does not exist' => [
        ['role_id' => '999999999'],
        'role_id',
    ],
    'role is an array' => [
        ['role_id' => ['1']],
        'role_id',
    ],
]);

test('existing customer and other staff emails cannot be assigned to the target', function (
    string $accountType,
    bool $existingAccountActive,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($employeeRole)->create([
        'is_active' => true,
    ]);

    $email = 'existing-account@example.test';

    if ($accountType === 'customer') {
        // Matching numeric IDs must not exempt a customer from uniqueness.
        $existing = User::factory()->create([
            'id' => $target->id,
            'email' => $email,
            'is_active' => $existingAccountActive,
        ]);
    } else {
        $existing = Staff::factory()->for($employeeRole)->create([
            'email' => $email,
            'is_active' => $existingAccountActive,
        ]);
    }

    $originalTargetAttributes = $target->fresh()->getAttributes();
    $originalExistingAttributes = $existing->fresh()->getAttributes();
    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.edit', ['staff' => $target->id]))
        ->patch(
            route('admin.staff.update', ['staff' => $target->id]),
            staffUpdatePayload($target, [
                'email' => $email,
                'id' => $existing->id,
            ]),
        )
        ->assertRedirect(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertSessionHasErrors('email');

    expect($target->fresh()->getAttributes())
        ->toBe($originalTargetAttributes);

    expect($existing->fresh()->getAttributes())
        ->toBe($originalExistingAttributes);

    $this->assertDatabaseCount('staff', $originalStaffCount);
})->with([
    'active customer' => ['customer', true],
    'inactive customer' => ['customer', false],
    'active staff' => ['staff', true],
    'inactive staff' => ['staff', false],
]);

test('changing an email clears its verification status', function (
    bool $initiallyVerified,
) {
    $actor = Staff::factory()
        ->for(Role::where('slug', 'admin')->firstOrFail())
        ->create(['is_active' => true]);

    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create([
            'is_active' => true,
            'email_verified_at' => $initiallyVerified ? now()->subDay() : null,
        ]);

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        staffUpdatePayload($target, [
            'email' => 'changed-address@example.test',
        ]),
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $updated = $target->fresh();

    expect($updated->email)->toBe('changed-address@example.test');
    expect($updated->email_verified_at)->toBeNull();
})->with([
    'previously verified email' => [true],
    'previously unverified email' => [false],
]);

test('submitted protected fields cannot alter credentials or account status', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($employeeRole)->create([
        'is_active' => false,
        'must_change_password' => true,
        'email_verified_at' => now()->subDay(),
    ]);

    $originalActorAttributes = $actor->fresh()->getAttributes();

    $preservedAttributes = collect($target->fresh()->getAttributes())
        ->except(['first_name', 'last_name', 'updated_at'])
        ->all();

    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => $target->id]),
        staffUpdatePayload($target, [
            'id' => $actor->id,
            'password' => 'Unwanted-password-change!2026',
            'password_confirmation' => 'Unwanted-password-change!2026',
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => 'client-controlled-token',
            'email_verified_at' => '2000-01-01 00:00:00',
        ]),
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $updated = $target->fresh();

    expect($updated->first_name)->toBe('Updated');
    expect($updated->last_name)->toBe('Staff');

    expect(
        collect($updated->getAttributes())
            ->except(['first_name', 'last_name', 'updated_at'])
            ->all(),
    )->toBe($preservedAttributes);

    expect($actor->fresh()->getAttributes())
        ->toBe($originalActorAttributes);

    $this->assertDatabaseCount('staff', $originalStaffCount);
});

test('updating a missing staff account returns 404', function () {
    $actor = Staff::factory()
        ->for(Role::where('slug', 'admin')->firstOrFail())
        ->create(['is_active' => true]);

    $originalAttributes = $actor->fresh()->getAttributes();
    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.staff.update', ['staff' => 999999999]),
        staffUpdatePayload($actor),
    )->assertNotFound();

    expect($actor->fresh()->getAttributes())->toBe($originalAttributes);

    $this->assertDatabaseCount('staff', $originalStaffCount);
});

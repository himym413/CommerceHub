<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

function staffCreationPayload(Role $role, array $overrides = []): array
{
    $password = 'N7!qR4@vL9#tK2$mP8&z';

    return array_replace([
        'first_name' => 'Taylor',
        'last_name' => 'Morgan',
        'email' => 'taylor.morgan@example.test',
        'role_id' => (string) $role->id,
        'password' => $password,
        'password_confirmation' => $password,
    ], $overrides);
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);
});

test('an Admin can create staff with an assigned role and hashed password', function (
    string $targetSlug,
    string $adminName,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => $adminName]);

    $targetRole = Role::where('slug', $targetSlug)->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $originalStaffCount = Staff::count();
    $originalRoleCount = Role::count();
    $originalPermissionCount = Permission::count();

    $originalPermissionIds = $targetRole->permissions()
        ->orderBy('permissions.id')
        ->pluck('permissions.id')
        ->all();

    $payload = staffCreationPayload($targetRole);

    $this->actingAs($actor, 'staff');

    $this->post(route('admin.staff.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $created = Staff::where('email', $payload['email'])->firstOrFail();

    $this->assertDatabaseCount('staff', $originalStaffCount + 1);
    $this->assertDatabaseCount('roles', $originalRoleCount);
    $this->assertDatabaseCount('permissions', $originalPermissionCount);

    $this->assertDatabaseHas('staff', [
        'id' => $created->id,
        'first_name' => $payload['first_name'],
        'last_name' => $payload['last_name'],
        'email' => $payload['email'],
        'role_id' => $targetRole->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    expect($created->password)->not->toBe($payload['password']);
    expect(Hash::check($payload['password'], $created->password))->toBeTrue();
    expect($created->email_verified_at)->toBeNull();
    expect($created->remember_token)->toBeNull();

    expect(
        $targetRole->permissions()
            ->orderBy('permissions.id')
            ->pluck('permissions.id')
            ->all(),
    )->toBe($originalPermissionIds);

    expect(Auth::guard('staff')->validate([
        'email' => $payload['email'],
        'password' => $payload['password'],
        'is_active' => true,
    ]))->toBeTrue();

    $this->assertAuthenticatedAs($actor, 'staff');
})->with([
    'assign Admin' => ['admin', 'Admin'],
    'assign Manager' => ['manager', 'Admin'],
    'assign Employee' => ['employee', 'Admin'],
    'renamed Admin can assign Admin' => ['admin', 'Store Owner'],
]);

test('non-admin staff creation respects individual role permission levels', function (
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

    $originalStaffCount = Staff::count();
    $payload = staffCreationPayload($targetRole);

    $this->actingAs($actor, 'staff');

    $response = $this->from(route('admin.staff.create'))
        ->post(route('admin.staff.store'), $payload);

    if ($assignable) {
        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.staff'));

        $this->assertDatabaseCount('staff', $originalStaffCount + 1);

        $this->assertDatabaseHas('staff', [
            'email' => $payload['email'],
            'role_id' => $targetRole->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    } else {
        $response
            ->assertRedirect(route('admin.staff.create'))
            ->assertSessionHasErrors([
                'role_id' => 'You are not allowed to assign this role.',
            ]);

        $this->assertDatabaseCount('staff', $originalStaffCount);

        $this->assertDatabaseMissing('staff', [
            'email' => $payload['email'],
        ]);
    }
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

test('a non-admin with every Edit permission cannot create an Admin account', function (
    string $adminName,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => $adminName]);

    $actorRole = Role::factory()->create([
        'name' => 'Operations Lead',
        'slug' => 'operations-lead',
    ]);

    $actorRole->permissions()->sync(
        $adminRole->permissions()->pluck('permissions.id')->all(),
    );

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $originalStaffCount = Staff::count();
    $payload = staffCreationPayload($adminRole);

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.create'))
        ->post(route('admin.staff.store'), $payload)
        ->assertRedirect(route('admin.staff.create'))
        ->assertSessionHasErrors([
            'role_id' => 'You are not allowed to assign this role.',
        ]);

    $this->assertDatabaseCount('staff', $originalStaffCount);

    $this->assertDatabaseMissing('staff', [
        'email' => $payload['email'],
    ]);
})->with([
    'original Admin name' => ['Admin'],
    'renamed Admin role' => ['Store Owner'],
]);

test('staff without Edit permission cannot create staff accounts', function (
    ?AccessLevel $accessLevel,
) {
    $actorRole = Role::factory()->create();
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', $accessLevel->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);
    }

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $payload = staffCreationPayload($targetRole);
    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->post(route('admin.staff.store'), $payload)
        ->assertForbidden();

    $this->assertDatabaseCount('staff', $originalStaffCount);

    $this->assertDatabaseMissing('staff', [
        'email' => $payload['email'],
    ]);
})->with([
    'View permission' => [AccessLevel::VIEW],
    'None permission' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot create staff', function (
    string $accountType,
) {
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create(), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $actor = Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]);

        $this->actingAs($actor, 'staff');
    }

    $payload = staffCreationPayload($targetRole);
    $originalStaffCount = Staff::count();

    $response = $this->post(route('admin.staff.store'), $payload);

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }

    $this->assertDatabaseCount('staff', $originalStaffCount);

    $this->assertDatabaseMissing('staff', [
        'email' => $payload['email'],
    ]);
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive Admin' => ['inactive-staff'],
]);

test('staff creation requires all form fields', function (string $missingField) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $payload = staffCreationPayload($targetRole);
    unset($payload[$missingField]);

    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.create'))
        ->post(route('admin.staff.store'), $payload)
        ->assertRedirect(route('admin.staff.create'))
        ->assertSessionHasErrors($missingField);

    $this->assertDatabaseCount('staff', $originalStaffCount);

    $this->assertDatabaseMissing('staff', [
        'email' => 'taylor.morgan@example.test',
    ]);
})->with([
    'first name' => ['first_name'],
    'last name' => ['last_name'],
    'email' => ['email'],
    'role' => ['role_id'],
    'password' => ['password'],
    'password confirmation' => ['password_confirmation'],
]);

test('invalid staff creation data is rejected without creating an account', function (
    array $overrides,
    string $errorKey,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $payload = staffCreationPayload($targetRole, $overrides);
    $originalStaffCount = Staff::count();

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.create'))
        ->post(route('admin.staff.store'), $payload)
        ->assertRedirect(route('admin.staff.create'))
        ->assertSessionHasErrors($errorKey)
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');

    $this->assertDatabaseCount('staff', $originalStaffCount);
})->with([
    'blank first name' => [
        ['first_name' => '   '],
        'first_name',
    ],
    'first name is an array' => [
        ['first_name' => ['Taylor']],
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
        ['last_name' => ['Morgan']],
        'last_name',
    ],
    'last name is too long' => [
        ['last_name' => str_repeat('a', 101)],
        'last_name',
    ],
    'invalid email format' => [
        ['email' => 'not-an-email'],
        'email',
    ],
    'email is an array' => [
        ['email' => ['taylor@example.test']],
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
    'empty password' => [
        ['password' => '', 'password_confirmation' => ''],
        'password',
    ],
    'password is an array' => [
        ['password' => ['invalid']],
        'password',
    ],
    'password confirmation does not match' => [
        ['password_confirmation' => 'Different-password!2026'],
        'password',
    ],
    'password confirmation is an array' => [
        ['password_confirmation' => ['invalid']],
        'password_confirmation',
    ],
]);

test('emails belonging to existing customer or staff accounts cannot be reused', function (
    string $accountType,
    bool $existingAccountActive,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $payload = staffCreationPayload($targetRole);

    if ($accountType === 'customer') {
        $existingAccount = User::factory()->create([
            'email' => $payload['email'],
            'is_active' => $existingAccountActive,
        ]);
    } else {
        $existingAccount = Staff::factory()->for($targetRole)->create([
            'email' => $payload['email'],
            'is_active' => $existingAccountActive,
        ]);
    }

    $originalAttributes = $existingAccount->fresh()->getAttributes();
    $originalStaffCount = Staff::count();
    $originalUserCount = User::count();

    $this->actingAs($actor, 'staff');

    $this->from(route('admin.staff.create'))
        ->post(route('admin.staff.store'), $payload)
        ->assertRedirect(route('admin.staff.create'))
        ->assertSessionHasErrors('email');

    $this->assertDatabaseCount('staff', $originalStaffCount);
    $this->assertDatabaseCount('users', $originalUserCount);

    expect($existingAccount->fresh()->getAttributes())
        ->toBe($originalAttributes);
})->with([
    'active customer email' => ['customer', true],
    'inactive customer email' => ['customer', false],
    'active staff email' => ['staff', true],
    'inactive staff email' => ['staff', false],
]);

test('submitted account flags cannot override server-controlled staff fields', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $targetRole = Role::where('slug', 'employee')->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $originalActorAttributes = $actor->fresh()->getAttributes();
    $originalStaffCount = Staff::count();

    $payload = staffCreationPayload($targetRole, [
        'id' => $actor->id,
        'is_active' => false,
        'must_change_password' => true,
        'email_verified_at' => now()->toDateTimeString(),
        'remember_token' => 'client-controlled-token',
    ]);

    $this->actingAs($actor, 'staff');

    $this->post(route('admin.staff.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.staff'));

    $created = Staff::where('email', $payload['email'])->firstOrFail();

    expect($created->id)->not->toBe($actor->id);
    expect($created->is_active)->toBeTrue();
    expect($created->must_change_password)->toBeFalse();
    expect($created->email_verified_at)->toBeNull();
    expect($created->remember_token)->toBeNull();

    $this->assertDatabaseHas('staff', [
        'id' => $created->id,
        'role_id' => $targetRole->id,
    ]);

    $this->assertDatabaseCount('staff', $originalStaffCount + 1);

    expect($actor->fresh()->getAttributes())
        ->toBe($originalActorAttributes);
});

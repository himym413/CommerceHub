<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

test('authorized staff can delete an unused role and its permission assignments', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $originalPermissions = Permission::orderBy('id')->get()->toArray();

    $this->delete(route('admin.roles.destroy', ['role' => $employeeRole]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseMissing('roles', [
        'id' => $employeeRole->id,
    ]);

    $this->assertDatabaseMissing('permission_role', [
        'role_id' => $employeeRole->id,
    ]);

    expect(Permission::orderBy('id')->get()->toArray())
        ->toBe($originalPermissions);
});

test('the Admin role cannot be deleted even when no staff are assigned', function (string $roleName) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $permission = Permission::where('name', 'manage-roles')->where('access_level', AccessLevel::EDIT->value)->firstOrFail();

    $role = Role::factory()->create();

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $adminRolePermissionIds = $adminRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($adminRole->staff()->exists())->toBeFalse();

    $adminRole->update(['name' => $roleName]);

    $this->delete(route('admin.roles.destroy', ['role' => $adminRole]))
        ->assertSessionHasErrors([
            'role' => 'The Admin role cannot be deleted.',
        ]);

    $this->assertDatabaseHas('roles', [
        'id' => $adminRole->id,
        'name' => $roleName,
        'slug' => 'admin',
    ]);

    $currentPermissionIds = $adminRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($adminRolePermissionIds);
})->with([
    'original name' => ['Admin'],
    'renamed Admin' => ['Administrator'],
]);

test('roles with assigned staff cannot be deleted', function (bool $isActive) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $adminStaff = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($adminStaff, 'staff');

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $assignedStaff = Staff::factory()->for($employeeRole)->create([
        'is_active' => $isActive,
    ]);

    $originalDetails = $employeeRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $this->from(route('admin.roles'))
        ->delete(route('admin.roles.destroy', ['role' => $employeeRole]))
        ->assertRedirect(route('admin.roles'))
        ->assertSessionHasErrors([
            'role' => 'This role cannot be deleted while staff members are assigned to it.',
        ]);

    $this->assertDatabaseHas('roles', $originalDetails);

    $this->assertDatabaseHas('staff', [
        'id' => $assignedStaff->id,
        'role_id' => $employeeRole->id,
        'is_active' => $isActive,
    ]);

    $currentPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'active staff assigned' => [true],
    'inactive staff assigned' => [false],
]);

test('staff without Edit-level role access cannot delete roles', function (
    ?AccessLevel $accessLevel,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $actorRole = Role::factory()->create();

    $staffMember = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-roles')
            ->where('access_level', $accessLevel->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);
    }

    $this->actingAs($staffMember, 'staff');

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $originalDetails = $employeeRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $this->delete(route('admin.roles.destroy', ['role' => $employeeRole]))
        ->assertForbidden();

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'View access' => [AccessLevel::VIEW],
    'None access' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot delete roles', function (string $accountType) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create([
            'is_active' => true,
        ]), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $staffMember = Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]);

        $this->actingAs($staffMember, 'staff');
    }

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $originalDetails = $employeeRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $response = $this->delete(
        route('admin.roles.destroy', ['role' => $employeeRole]),
    );

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $employeeRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive staff with Edit permission' => ['inactive-staff'],
]);

test('deleting a missing role returns 404', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $initialRoleCount = Role::count();
    $missingRoleId = (int) Role::max('id') + 1;

    $this->delete(route('admin.roles.destroy', ['role' => $missingRoleId]))
        ->assertNotFound();

    $this->assertDatabaseCount('roles', $initialRoleCount);
});

test('role deletion rolls back when saving fails after the delete query', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $employeeRole = Role::where('slug', 'employee')->firstOrFail();

    $originalDetails = $employeeRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $initialRoleCount = Role::count();

    $originalAssignments = DB::table('permission_role')
        ->orderBy('role_id')
        ->orderBy('permission_id')
        ->get()
        ->map(fn ($assignment) => (array) $assignment)
        ->all();

    $originalPermissions = Permission::orderBy('id')->get()->toArray();

    DB::listen(function (QueryExecuted $query): void {
        $sql = strtolower(str_replace(['`', '"'], '', $query->sql));

        if (str_starts_with($sql, 'delete from roles ')) {
            throw new RuntimeException('Simulated role deletion failure.');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->delete(
        route('admin.roles.destroy', ['role' => $employeeRole]),
    ))->toThrow(
        RuntimeException::class,
        'Simulated role deletion failure.',
    );

    $this->assertDatabaseCount('roles', $initialRoleCount);
    $this->assertDatabaseHas('roles', $originalDetails);

    $currentAssignments = DB::table('permission_role')
        ->orderBy('role_id')
        ->orderBy('permission_id')
        ->get()
        ->map(fn ($assignment) => (array) $assignment)
        ->all();

    expect($currentAssignments)->toBe($originalAssignments);

    expect(Permission::orderBy('id')->get()->toArray())
        ->toBe($originalPermissions);
});

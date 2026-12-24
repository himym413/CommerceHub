<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function delegatedRoleFixture(string $name, array $levels): Role
{
    $role = Role::factory()->create([
        'name' => $name,
        'slug' => Str::slug($name),
    ]);

    $permissions = Permission::all()->filter(
        fn (Permission $permission) => $permission->access_level
            === ($levels[$permission->name] ?? AccessLevel::NONE),
    );

    $role->permissions()->sync($permissions->modelKeys());

    return $role->load('permissions');
}

function delegatedRolePayload(Role $role, array $levels = []): array
{
    return [
        'name' => $role->name,
        'description' => 'Updated by a delegated role manager',
        'permissions' => $role->permissions
            ->sortBy('name')
            ->values()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => ($levels[$permission->name]
                    ?? $permission->access_level)->value,
            ])
            ->all(),
    ];
}

function delegatedRoleState(Role $role): array
{
    return [
        'attributes' => $role->fresh()->getAttributes(),
        'permissions' => $role->permissions()
            ->orderBy('permissions.id')
            ->pluck('permissions.id')
            ->all(),
    ];
}

beforeEach(function () {
    $this->withoutVite();

    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);
});

test('delegated managers cannot increase permissions on their own role', function (
    array $levels,
    string $errorName,
) {
    $role = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-staff' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::VIEW,
        'manage-categories' => AccessLevel::EDIT,
    ]);

    $actor = Staff::factory()->for($role)->create(['is_active' => true]);
    $original = delegatedRoleState($role);
    $payload = delegatedRolePayload($role, $levels);
    $index = array_search($errorName, array_column($payload['permissions'], 'name'), true);

    expect($index)->not->toBeFalse();

    $this->actingAs($actor, 'staff');

    $this->patch(route('admin.roles.update', ['role' => $role]), $payload)
        ->assertSessionHasErrors("permissions.{$index}.access_level");

    expect(delegatedRoleState($role))->toBe($original);
    expect($actor->fresh()->can('manage-products'))->toBeFalse();
})->with([
    'View to Edit' => [
        ['manage-products' => AccessLevel::EDIT],
        'manage-products',
    ],
    'None to View' => [
        ['manage-stock' => AccessLevel::VIEW],
        'manage-stock',
    ],
    'same total with a higher individual permission' => [
        [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        'manage-products',
    ],
]);

test('delegated managers cannot create roles above their authority', function (
    array $levels,
    string $errorName,
) {
    $role = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::VIEW,
        'manage-categories' => AccessLevel::EDIT,
    ]);

    $actor = Staff::factory()->for($role)->create(['is_active' => true]);
    $payload = delegatedRolePayload($role, $levels);
    $payload['name'] = 'Attempted Elevated Role';
    $originalCount = Role::count();
    $index = array_search($errorName, array_column($payload['permissions'], 'name'), true);

    expect($index)->not->toBeFalse();

    $this->actingAs($actor, 'staff');

    $this->post(route('admin.roles.store'), $payload)
        ->assertSessionHasErrors("permissions.{$index}.access_level");

    $this->assertDatabaseCount('roles', $originalCount);
    $this->assertDatabaseMissing('roles', ['slug' => 'attempted-elevated-role']);
})->with([
    'View to Edit' => [
        ['manage-products' => AccessLevel::EDIT],
        'manage-products',
    ],
    'missing access to View' => [
        ['manage-stock' => AccessLevel::VIEW],
        'manage-stock',
    ],
    'same total with a higher individual permission' => [
        [
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        'manage-products',
    ],
]);

test('delegated managers retain role creation within their authority', function (
    AccessLevel $productLevel,
) {
    $role = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::EDIT,
    ]);

    $actor = Staff::factory()->for($role)->create(['is_active' => true]);
    $payload = delegatedRolePayload($role, ['manage-products' => $productLevel]);
    $payload['name'] = 'Limited Catalog';
    $originalCount = Role::count();

    $this->actingAs($actor, 'staff');

    $this->post(route('admin.roles.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $created = Role::where('slug', 'limited-catalog')->firstOrFail();

    $this->assertDatabaseCount('roles', $originalCount + 1);

    expect($created->permissions()->count())->toBe(8);
    expect($created->permissions()->where('name', 'manage-products')->firstOrFail()->access_level)
        ->toBe($productLevel);
})->with([
    'equal access' => [AccessLevel::EDIT],
    'lower access' => [AccessLevel::VIEW],
    'no access' => [AccessLevel::NONE],
]);

test('delegated managers retain editing for eligible roles', function (
    bool $ownRole,
    AccessLevel $newLevel,
) {
    $actorRole = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::EDIT,
    ]);

    $target = $ownRole ? $actorRole : delegatedRoleFixture('Catalog Viewer', [
        'manage-products' => AccessLevel::VIEW,
    ]);

    $actor = Staff::factory()->for($actorRole)->create(['is_active' => true]);
    $payload = delegatedRolePayload($target, ['manage-products' => $newLevel]);

    $this->actingAs($actor, 'staff');

    $this->patch(route('admin.roles.update', ['role' => $target]), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    expect($target->permissions()->where('name', 'manage-products')->firstOrFail()->access_level)
        ->toBe($newLevel);
})->with([
    'keep own level' => [true, AccessLevel::EDIT],
    'reduce own level' => [true, AccessLevel::VIEW],
    'grant another role within authority' => [false, AccessLevel::EDIT],
    'reduce another role' => [false, AccessLevel::NONE],
]);

test('delegated managers cannot modify roles outside their current authority', function () {
    $actorRole = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::VIEW,
    ]);

    $target = delegatedRoleFixture('Product Editor', [
        'manage-products' => AccessLevel::EDIT,
    ]);

    $actor = Staff::factory()->for($actorRole)->create(['is_active' => true]);
    $original = delegatedRoleState($target);

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.roles.update', ['role' => $target]),
        delegatedRolePayload($target, ['manage-products' => AccessLevel::NONE]),
    )->assertForbidden();

    expect(delegatedRoleState($target))->toBe($original);
});

test('delegated managers cannot edit the protected Admin role even with every Edit permission', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => 'Store Owner']);

    $actorRole = Role::factory()->create();
    $actorRole->permissions()->sync($adminRole->permissions()->pluck('permissions.id')->all());

    $actor = Staff::factory()->for($actorRole)->create(['is_active' => true]);
    $original = delegatedRoleState($adminRole);

    $this->actingAs($actor, 'staff');

    $this->patch(
        route('admin.roles.update', ['role' => $adminRole]),
        delegatedRolePayload($adminRole),
    )->assertForbidden();

    expect(delegatedRoleState($adminRole))->toBe($original);
});

test('role listings expose target-specific update permissions', function () {
    $actorRole = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::VIEW,
    ]);

    $lowerRole = delegatedRoleFixture('Catalog Viewer', [
        'manage-products' => AccessLevel::VIEW,
    ]);

    $higherRole = delegatedRoleFixture('Catalog Editor', [
        'manage-products' => AccessLevel::EDIT,
    ]);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $actor = Staff::factory()->for($actorRole)->create(['is_active' => true]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.roles'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.manageRoles', true)
            ->where('roles', function ($rows) use ($actorRole, $lowerRole, $higherRole, $adminRole): bool {
                $roles = collect($rows)->keyBy('id');

                return $roles[$actorRole->id]['can_update'] === true
                    && $roles[$lowerRole->id]['can_update'] === true
                    && $roles[$higherRole->id]['can_update'] === false
                    && $roles[$adminRole->id]['can_update'] === false;
            })
        );
});

test('role writes recheck a permission ceiling after initial validation', function (string $operation) {
    $actorRole = delegatedRoleFixture('Delegated Manager', [
        'manage-roles' => AccessLevel::EDIT,
        'manage-products' => AccessLevel::EDIT,
    ]);

    $target = delegatedRoleFixture('Catalog Viewer', []);
    $actor = Staff::factory()->for($actorRole)->create(['is_active' => true]);
    $payload = delegatedRolePayload($target, ['manage-products' => AccessLevel::EDIT]);
    $payload['name'] = 'After Validation';
    $original = delegatedRoleState($target);
    $originalCount = Role::count();

    $editPermission = Permission::where('name', 'manage-products')
        ->where('access_level', AccessLevel::EDIT->value)->firstOrFail();
    $viewPermission = Permission::where('name', 'manage-products')
        ->where('access_level', AccessLevel::VIEW->value)->firstOrFail();

    $changed = false;

    // Simulate changed authority at the transaction boundary, not a parallel connection.
    DB::listen(function (QueryExecuted $query) use (&$changed, $actorRole, $editPermission, $viewPermission): void {
        $sql = strtolower(str_replace(['`', '"'], '', $query->sql));

        if ($changed || $query->bindings !== ['admin'] || ! str_contains($sql, 'from roles where slug =')) {
            return;
        }

        $changed = true;

        DB::table('permission_role')
            ->where('role_id', $actorRole->id)
            ->where('permission_id', $editPermission->id)
            ->update(['permission_id' => $viewPermission->id]);
    });

    $this->actingAs($actor, 'staff');

    $response = $operation === 'create'
        ? $this->post(route('admin.roles.store'), $payload)
        : $this->patch(route('admin.roles.update', ['role' => $target]), $payload);

    $index = array_search('manage-products', array_column($payload['permissions'], 'name'), true);

    $response->assertSessionHasErrors("permissions.{$index}.access_level");

    expect($changed)->toBeTrue();
    expect(delegatedRoleState($target))->toBe($original);
    $this->assertDatabaseCount('roles', $originalCount);
})->with(['create', 'update']);

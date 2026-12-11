<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use Database\Seeders\PermissionSeeder;

test('seeding permissions repeatedly avoids duplicates and preserves edited labels', function () {
    $this->seed(PermissionSeeder::class);

    $manageStockPermission = Permission::where('name', 'manage-stock')
        ->where('access_level', AccessLevel::EDIT->value)
        ->firstOrFail();

    $manageStockPermission->update(['label' => 'Manage inventory']);

    $this->seed(PermissionSeeder::class);

    $this->assertDatabaseHas('permissions', [
        'id' => $manageStockPermission->id,
        'name' => 'manage-stock',
        'label' => 'Manage inventory',
        'access_level' => AccessLevel::EDIT->value,
    ]);

    $permissionsNames = ['manage-products', 'manage-categories', 'manage-stock', 'manage-prices', 'manage-orders', 'manage-customers', 'manage-staff', 'manage-roles'];

    foreach ($permissionsNames as $name) {
        expect(Permission::where('name', $name)->count())->toBe(3);
        expect(Permission::where('name', $name)->where('access_level', AccessLevel::NONE->value)->count())->toBe(1);
        expect(Permission::where('name', $name)->where('access_level', AccessLevel::VIEW->value)->count())->toBe(1);
        expect(Permission::where('name', $name)->where('access_level', AccessLevel::EDIT->value)->count())->toBe(1);
    }

    $this->assertDatabaseCount('permissions', 24);
});

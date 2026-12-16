<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::select('id', 'name', 'slug', 'description')
            ->with('permissions:id,name,label,description,access_level')
            ->withCount('staff')
            ->withSum('permissions as total_access_level', 'access_level')
            ->orderByDesc('total_access_level')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($role, $validated) {
            $lockedRole = Role::whereKey($role->id)
                ->lockForUpdate()
                ->firstOrFail();

            $permissionIds = [];

            foreach ($validated['permissions'] as $permission) {
                $permissionIds[] = Permission::where('name', $permission['name'])
                    ->where('access_level', $permission['access_level'])
                    ->firstOrFail()
                    ->id;
            }

            $lockedRole->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $lockedRole->permissions()->sync($permissionIds);
        });

        return $request->user()?->can('view-roles')
            ? redirect()->route('admin.roles')
            : redirect()->route('admin.dashboard');
    }
}

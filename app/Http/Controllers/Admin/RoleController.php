<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

    public function create(): Response
    {
        $permissions = Permission::where('access_level', AccessLevel::NONE->value)
            ->orderBy('name')
            ->get(['name', 'label', 'description', 'access_level']);

        return Inertia::render('admin/roles/create', [
            'permissions' => $permissions,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $slug = Str::slug($validated['name']);

        if ($slug === '') {
            $slug = 'role';
        }

        $slug = Str::substr($slug, 0, 100);
        $slug = rtrim($slug, '-');

        if ($slug === 'admin') {
            throw ValidationException::withMessages([
                'name' => 'This role name is reserved.',
            ]);
        }

        DB::transaction(function () use ($slug, $validated) {
            try {
                $role = Role::create([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'slug' => $slug,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'name' => 'A role with the same generated slug already exists. Please choose a different name.',
                ]);
            }

            $permissionIds = [];

            foreach ($validated['permissions'] as $permission) {
                $permissionIds[] = Permission::where('name', $permission['name'])
                    ->where('access_level', $permission['access_level'])
                    ->firstOrFail()
                    ->id;
            }

            $role->permissions()->sync($permissionIds);
        });

        return redirect()->route('admin.roles');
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

    public function destroy(Role $role): RedirectResponse
    {
        DB::transaction(function () use ($role) {
            $lockedRole = Role::whereKey($role->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRole->slug === 'admin') {
                throw ValidationException::withMessages([
                    'role' => 'The Admin role cannot be deleted.',
                ]);
            }

            if ($lockedRole->staff()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'This role cannot be deleted while staff members are assigned to it.',
                ]);
            }

            $lockedRole->delete();
        });

        return redirect(route('admin.roles'));
    }
}

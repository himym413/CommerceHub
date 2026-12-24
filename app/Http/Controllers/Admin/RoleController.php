<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        $roles = Role::select('id', 'name', 'slug', 'description')
            ->with('permissions:id,name,label,description,access_level')
            ->withCount('staff')
            ->withSum('permissions as total_access_level', 'access_level')
            ->orderByDesc('total_access_level')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roles->each(fn (Role $role) => $role->setAttribute(
            'can_update',
            $request->user()->can('update-role', $role),
        ));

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

        DB::transaction(function () use ($request, $slug, $validated) {
            Role::where('slug', 'admin')->lockForUpdate()->firstOrFail();

            $actor = Staff::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $actorRole = Role::whereKey($actor->role_id)
                ->lockForUpdate()
                ->with('permissions:id,name,access_level')
                ->firstOrFail();

            $actor->setRelation('role', $actorRole);

            abort_unless($actor->can('manage-roles'), 403);

            $this->ensurePermissionLevelsAllowed($actor, $validated['permissions']);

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

        DB::transaction(function () use ($request, $role, $validated) {
            Role::where('slug', 'admin')->lockForUpdate()->firstOrFail();

            $actor = Staff::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRoles = Role::whereIn('id', [$actor->role_id, $role->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->with('permissions:id,name,access_level')
                ->get()
                ->keyBy('id');

            $actorRole = $lockedRoles->get($actor->role_id);
            $lockedRole = $lockedRoles->get($role->id);

            abort_unless($actorRole instanceof Role, 403);
            abort_unless($lockedRole instanceof Role, 404);

            $actor->setRelation('role', $actorRole);

            abort_unless($actor->can('update-role', $lockedRole), 403);

            $this->ensurePermissionLevelsAllowed($actor, $validated['permissions'], $lockedRole);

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

    /** @param array<int, array{name: string, access_level: int|string}> $permissions */
    private function ensurePermissionLevelsAllowed(Staff $actor, array $permissions, ?Role $role = null): void
    {
        $errors = [];

        foreach ($permissions as $index => $permission) {
            $level = (int) $permission['access_level'];

            if ($role?->slug === 'admin' && $level !== AccessLevel::EDIT->value) {
                $errors["permissions.{$index}.access_level"] = 'The Admin role must retain Edit access for every permission.';
            } elseif (! $actor->canGrantPermissionLevels([$permission['name'] => $level])) {
                $errors["permissions.{$index}.access_level"] = 'You cannot grant an access level higher than your own.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}

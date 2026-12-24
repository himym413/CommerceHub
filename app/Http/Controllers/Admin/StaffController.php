<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Http\Requests\Admin\UpdateStaffStatusRequest;
use App\Models\Role;
use App\Models\Staff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'role' => 'nullable|integer|exists:roles,id',
            'status' => 'nullable|boolean',
        ]);

        $searchQuery = trim($validated['search'] ?? '');
        $roleQuery = $validated['role'] ?? null;
        $statusQuery = $validated['status'] ?? null;

        $roles = Role::select('id', 'name')
            ->withSum('permissions as total_access_level', 'access_level')
            ->orderByDesc('total_access_level')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roleAccess = Role::select('id', 'name')
            ->withSum('permissions as total_access_level', 'access_level');

        $staff = Staff::select(
            'staff.id',
            'staff.role_id',
            'staff.first_name',
            'staff.last_name',
            'staff.email',
            'staff.is_active',
        )
            ->joinSub(
                $roleAccess,
                'role_access',
                'role_access.id',
                '=',
                'staff.role_id',
            )
            ->with([
                'role:id,name,slug',
                'role.permissions:id,name,access_level',
            ])
            ->when(
                $searchQuery !== '',
                fn ($query) => $query
                    ->where(
                        fn ($search) => $search
                            ->where('staff.first_name', 'like', "%{$searchQuery}%")
                            ->orWhere('staff.last_name', 'like', "%{$searchQuery}%")
                            ->orWhere('staff.email', 'like', "%{$searchQuery}%")
                    )
            )
            ->when(
                $roleQuery !== null,
                fn ($query) => $query
                    ->where('staff.role_id', $roleQuery)
            )
            ->when(
                $statusQuery !== null,
                fn ($query) => $query
                    ->where('staff.is_active', $statusQuery)
            )
            ->orderByDesc('role_access.total_access_level')
            ->orderBy('role_access.name')
            ->orderBy('role_access.id')
            ->orderBy('staff.last_name')
            ->orderBy('staff.first_name')
            ->orderBy('staff.id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Staff $member) => [
                ...$member->only([
                    'id',
                    'role_id',
                    'first_name',
                    'last_name',
                    'email',
                    'is_active',
                ]),
                'role' => $member->role->only(['id', 'name']),
                'can_update' => $request->user()->can('update-staff', $member),
            ]);

        return Inertia::render('admin/staff/index', [
            'staff' => $staff,
            'roles' => $roles,
            'filters' => [
                'search' => $searchQuery,
                'role' => $roleQuery !== null ? (string) $roleQuery : null,
                'status' => $statusQuery !== null ? (bool) $statusQuery : null,
            ],
        ]);
    }

    public function updateStatus(UpdateStaffStatusRequest $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $staff, $validated) {
            $adminRole = Role::where('slug', 'admin')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedStaff = Staff::whereKey($staff->id)
                ->lockForUpdate()
                ->firstOrFail();

            $actor = Staff::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($actor->can('manage-staff'), 403);

            if ($actor->id === $lockedStaff->id && ! (bool) $validated['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => 'You are not allowed to deactivate your own account.',
                ]);
            }

            if ($lockedStaff->role_id === $adminRole->id && $actor->role_id !== $adminRole->id) {
                abort(403);
            }

            if ($lockedStaff->role_id === $adminRole->id && $lockedStaff->is_active && ! (bool) $validated['is_active']) {
                $activeAdminCount = Staff::where('role_id', $adminRole->id)
                    ->where('is_active', true)
                    ->count();

                if ($activeAdminCount <= 1) {
                    throw ValidationException::withMessages([
                        'is_active' => 'At least one Admin account must remain active.',
                    ]);
                }
            }

            $lockedStaff->is_active = (bool) $validated['is_active'];
            $lockedStaff->save();
        });

        return redirect()->route('admin.staff');
    }

    public function create(Request $request): Response
    {
        $roles = Role::select('id', 'name', 'slug')
            ->with('permissions:id,name,access_level')
            ->withSum('permissions as total_access_level', 'access_level')
            ->orderByDesc('total_access_level')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roles = $roles->filter(fn (Role $role) => $request->user()->can('assign-role', $role))
            ->values()
            ->map(fn (Role $role) => $role->only(['id', 'name']));

        return Inertia::render('admin/staff/create', [
            'roles' => $roles,
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            Role::where('slug', 'admin')
                ->lockForUpdate()
                ->firstOrFail();

            $actor = Staff::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $relevantRoles = Role::whereIn('id', [$actor->role_id, $validated['role_id']])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless($actor->can('manage-staff'), 403);

            $role = $relevantRoles->firstWhere(
                'id',
                (int) $validated['role_id'],
            );

            if (! $role || ! $actor->can('assign-role', $role)) {
                throw ValidationException::withMessages([
                    'role_id' => 'You are not allowed to assign this role.',
                ]);
            }

            $staff = new Staff([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $staff->role()->associate($role);
            $staff->is_active = true;
            $staff->must_change_password = false;

            try {
                $staff->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'email' => 'This email address is already in use.',
                ]);
            }
        });

        return redirect()->route('admin.staff');
    }

    public function edit(Request $request, Staff $staff): Response
    {
        $roles = Role::select('id', 'name', 'slug')
            ->with('permissions:id,name,access_level')
            ->withSum('permissions as total_access_level', 'access_level')
            ->orderByDesc('total_access_level')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roles = $roles
            ->filter(
                fn (Role $role) => $request->user()->can('assign-role', $role),
            )
            ->values()
            ->map(fn (Role $role) => $role->only(['id', 'name']));

        return Inertia::render('admin/staff/edit', [
            'staff' => $staff->only([
                'id',
                'first_name',
                'last_name',
                'email',
                'role_id',
            ]),
            'roles' => $roles,
            'canChangeRole' => $request->user()->id !== $staff->id,
        ]);
    }

    public function update(
        UpdateStaffRequest $request,
        Staff $staff,
    ): RedirectResponse {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $staff, $validated) {
            $adminRole = Role::where('slug', 'admin')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAccounts = Staff::whereIn('id', [
                $request->user()->id,
                $staff->id,
            ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $actor = $lockedAccounts->get($request->user()->id);
            $lockedStaff = $lockedAccounts->get($staff->id);

            abort_unless($actor instanceof Staff, 403);
            abort_unless($lockedStaff instanceof Staff, 404);

            $newRoleId = (int) $validated['role_id'];

            $lockedRoles = Role::whereIn('id', [
                $actor->role_id,
                $lockedStaff->role_id,
                $newRoleId,
            ])
                ->orderBy('id')
                ->lockForUpdate()
                ->with('permissions:id,name,access_level')
                ->get()
                ->keyBy('id');

            $actorRole = $lockedRoles->get($actor->role_id);
            $currentRole = $lockedRoles->get($lockedStaff->role_id);
            $newRole = $lockedRoles->get($newRoleId);

            abort_unless(
                $actorRole instanceof Role && $currentRole instanceof Role,
                403,
            );

            // Ensure authorization uses the freshly locked role models.
            $actor->setRelation('role', $actorRole);
            $lockedStaff->setRelation('role', $currentRole);

            abort_unless($actor->can('update-staff', $lockedStaff), 403);

            if (
                $actor->id === $lockedStaff->id
                && $newRoleId !== $lockedStaff->role_id
            ) {
                throw ValidationException::withMessages([
                    'role_id' => 'You are not allowed to change your own role.',
                ]);
            }

            if (! $newRole instanceof Role || ! $actor->can('assign-role', $newRole)) {
                throw ValidationException::withMessages([
                    'role_id' => 'You are not allowed to assign this role.',
                ]);
            }

            if (
                $lockedStaff->role_id === $adminRole->id
                && $lockedStaff->is_active
                && $newRole->id !== $adminRole->id
            ) {
                $activeAdminCount = Staff::where('role_id', $adminRole->id)
                    ->where('is_active', true)
                    ->count();

                if ($activeAdminCount <= 1) {
                    throw ValidationException::withMessages([
                        'role_id' => 'At least one Admin account must remain active.',
                    ]);
                }
            }

            $lockedStaff->first_name = $validated['first_name'];
            $lockedStaff->last_name = $validated['last_name'];
            $lockedStaff->email = $validated['email'];

            if ($lockedStaff->isDirty('email')) {
                $lockedStaff->email_verified_at = null;
            }

            $lockedStaff->role()->associate($newRole);

            try {
                $lockedStaff->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'email' => 'This email address is already in use.',
                ]);
            }
        });

        return redirect()->route('admin.staff');
    }
}

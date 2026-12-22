<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStaffStatusRequest;
use App\Models\Role;
use App\Models\Staff;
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
            ->with('role:id,name')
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
            ->withQueryString();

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
}

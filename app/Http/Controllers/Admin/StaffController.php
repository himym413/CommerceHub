<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Staff;
use Illuminate\Http\Request;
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
}

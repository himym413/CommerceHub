import RoleDetails from '@/components/admin/roles/role-details';
import RoleList from '@/components/admin/roles/role-list';
import RolesEmptyState from '@/components/admin/roles/roles-empty-state';
import AdminLayout from '@/layouts/admin-layout';
import type { Role } from '@/types/role';
import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';

type RolesProps = {
    roles: Role[];
};

export default function Roles({ roles }: RolesProps) {
    const { auth } = usePage().props;
    const canManageRoles = auth.can.manageRoles;

    const [selectedRoleId, setSelectedRoleId] = useState<number | null>(
        roles[0]?.id ?? null,
    );

    const selectedRole =
        roles.find((role) => role.id === selectedRoleId) ?? roles[0] ?? null;

    return (
        <AdminLayout
            title="Roles"
            subtitle="Manage roles and what each role can access."
            actions={
                canManageRoles && (
                    <Link
                        href="/admin/roles/create"
                        className="inline-flex items-center gap-2 rounded-lg bg-storefront-brand px-4 py-2 text-sm font-medium text-storefront-canvas hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Create role
                    </Link>
                )
            }
        >
            {selectedRole ? (
                <section
                    aria-label="Role overview"
                    className="grid gap-4 lg:grid-cols-[minmax(18rem,2fr)_minmax(0,4fr)]"
                >
                    <RoleList
                        roles={roles}
                        selectedRoleId={selectedRole.id}
                        onSelectRole={setSelectedRoleId}
                    />

                    <RoleDetails key={selectedRole.id} role={selectedRole} />
                </section>
            ) : (
                <RolesEmptyState />
            )}
        </AdminLayout>
    );
}

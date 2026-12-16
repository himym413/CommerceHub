import RoleDetails from '@/components/admin/roles/role-details';
import RoleList from '@/components/admin/roles/role-list';
import RolesEmptyState from '@/components/admin/roles/roles-empty-state';
import AdminLayout from '@/layouts/admin-layout';
import type { Role } from '@/types/role';
import { useState } from 'react';

type RolesProps = {
    roles: Role[];
};

export default function Roles({ roles }: RolesProps) {
    const [selectedRoleId, setSelectedRoleId] = useState<number | null>(
        roles[0]?.id ?? null,
    );

    const selectedRole =
        roles.find((role) => role.id === selectedRoleId) ?? roles[0] ?? null;

    return (
        <AdminLayout
            title="Roles"
            subtitle="Manage roles and what each role can access."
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

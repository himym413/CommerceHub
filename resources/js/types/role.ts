export type RolePermission = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    access_level: 0 | 1 | 2;
};

export type Role = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    staff_count: number;
    can_update: boolean;

    permissions: RolePermission[];
};

export type CreateRolePermission = Omit<RolePermission, 'id'>;

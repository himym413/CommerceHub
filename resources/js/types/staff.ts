export type StaffMember = {
    id: number;
    role_id: number;
    first_name: string;
    last_name: string;
    email: string;
    is_active: boolean;
    can_update: boolean;

    role: {
        id: number;
        name: string;
    };
};

export type User = {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
};

export type AuthAbilities = {
    accessAdmin: boolean;
    viewProducts: boolean;
    manageProducts: boolean;
    viewCategories: boolean;
    manageCategories: boolean;
    viewRoles: boolean;
    manageRoles: boolean;
    viewStaff: boolean;
    manageStaff: boolean;
};

export type Auth = {
    user: Pick<User, 'id' | 'first_name' | 'last_name' | 'email'> | null;
    isAuthenticated: boolean;
    can: AuthAbilities;
};

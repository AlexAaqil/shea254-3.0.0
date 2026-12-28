export type User = {
    id: number;
    first_name: string;
    last_name: string;
    full_name: string;
    name: string;
    email: string;
    phone_number: string | null;
    phone?: string | null;
    user_level: number | null;
    role_label: string | null;
    status_label: string;
    is_active: boolean;
    is_admin: boolean;
    is_super_admin: boolean;
    is_cashier: boolean;
    email_verified: boolean;
    email_verified_at: string | null;
    avatar?: string | null;
    image_url?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type Auth = {
    user: User | null;
};

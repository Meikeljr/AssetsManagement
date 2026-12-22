export type Role = 'admin' | 'technician' | 'viewer';

export type AuthAccount = {
    id: number;
    username: string;
    email: string;
    role: Role;
    role_label: string;
    can: Record<string, boolean>;
};

export type Auth = {
    account: AuthAccount | null;
};

export type Flash = {
    success?: string | null;
    error?: string | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type QueryFilters = Record<string, string | number | null | undefined>;

export type SelectOption = {
    id: number;
    name: string;
    code?: string;
    is_active?: boolean;
};

export type User = AuthAccount;

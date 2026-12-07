export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    is_active?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}
export type PaginatedUsers = Paginated<User>;

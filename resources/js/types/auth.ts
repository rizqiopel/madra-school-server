export type UserRole =
    | 'super_admin'
    | 'headmaster'
    | 'operator'
    | 'head_of_administration'
    | 'teacher'
    | 'treasurer'
    | 'staff'
    | 'siswa';

export type User = {
    id: number;
    username: string;
    name: string;
    email: string | null;
    role: UserRole;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type SchoolSummary = {
    nama_sekolah: string;
    nsm: string | null;
    npsn: string;
    jenjang: string;
    status_madrasah: string;
    nama_kepala_madrasah: string | null;
    timezone: string;
    logo_url: string | null;
};

export type Auth = {
    user: User;
    roles?: UserRole[];
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

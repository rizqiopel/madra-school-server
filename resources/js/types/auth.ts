export type UserRole =
    | 'admin'
    | 'kepala_sekolah'
    | 'guru'
    | 'staf_tu'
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
    npsn: string;
    jenjang: string;
    timezone: string;
};

export type Auth = {
    user: User;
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

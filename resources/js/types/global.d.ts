import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

export type SharedSchool = {
    nama_sekolah: string;
    nsm: string | null;
    npsn: string;
    jenjang: string;
    akreditasi: string | null;
    status_madrasah: string;
    nama_kepala_madrasah: string | null;
    alamat_lengkap: string | null;
    telepon: string | null;
    email: string | null;
    timezone: string;
    logo_url: string | null;
};

export type SharedActivePeriod = {
    tahun_ajaran: string;
    semester: string;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            school: SharedSchool | null;
            activePeriod: SharedActivePeriod | null;
            auth: Auth;
            roles: string[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

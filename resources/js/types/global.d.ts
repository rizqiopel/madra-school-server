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
    status_madrasah: string;
    nama_kepala_madrasah: string | null;
    timezone: string;
    logo_url: string | null;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            school: SharedSchool | null;
            auth: Auth;
            roles: string[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

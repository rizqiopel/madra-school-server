import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    Database,
    FileSpreadsheet,
    FolderArchive,
    ShieldCheck,
    Wifi,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
import { index as setupIndex } from '@/routes/setup';

const features = [
    {
        icon: Wifi,
        title: 'Offline-First & Server LAN',
        description:
            'Berjalan lokal di PC server madrasah via Wi-Fi LAN tanpa ketergantungan internet maupun biaya VPS bulanan.',
    },
    {
        icon: FileSpreadsheet,
        title: 'Impor Langsung EMIS 4.0',
        description:
            'Unggah file export EMIS GTK & Siswa multi-sheet untuk pengisian data master, rombel, dan orang tua/wali.',
    },
    {
        icon: FolderArchive,
        title: 'Arsip Digital & Multi-Role',
        description:
            'Mendukung 8 peran staf madrasah dengan pencatatan audit log dan penyimpanan dokumen terstruktur.',
    },
    {
        icon: Database,
        title: 'Backup & Restore Mandiri',
        description:
            'Cadangkan dan pulihkan database serta berkas madrasah kapan saja dalam satu arsip ZIP lokal.',
    },
];

export default function Welcome() {
    const { auth, name, school } = usePage().props;
    const isConfigured = school !== null;

    return (
        <>
            <Head
                title={
                    isConfigured
                        ? school.nama_sekolah
                        : 'MADRA — Madrasah Management System'
                }
            />
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            {school?.logo_url ? (
                                <img
                                    src={school.logo_url}
                                    alt={name}
                                    className="size-9 rounded-lg border object-contain p-0.5"
                                />
                            ) : (
                                <div className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                    <AppLogoIcon className="size-5 fill-current" />
                                </div>
                            )}
                            <div>
                                <p className="text-sm leading-tight font-semibold">
                                    {isConfigured
                                        ? school.nama_sekolah
                                        : 'MADRA'}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {isConfigured
                                        ? `${school.jenjang} • ${school.status_madrasah}`
                                        : 'Madrasah Management System'}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            {!isConfigured ? (
                                <Button asChild size="sm">
                                    <Link href={setupIndex()}>
                                        Mulai Setup
                                        <ArrowRight className="ml-1.5 h-4 w-4" />
                                    </Link>
                                </Button>
                            ) : auth.user ? (
                                <Button asChild size="sm">
                                    <Link href={dashboard()}>
                                        Buka Dashboard
                                        <ArrowRight className="ml-1.5 h-4 w-4" />
                                    </Link>
                                </Button>
                            ) : (
                                <Button asChild size="sm">
                                    <Link href={login()}>
                                        Masuk
                                        <ArrowRight className="ml-1.5 h-4 w-4" />
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 py-12 sm:px-6">
                    {isConfigured ? (
                        <div className="mx-auto flex max-w-2xl flex-col items-center text-center">
                            {school.logo_url ? (
                                <div className="mb-6 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl border bg-card p-2 shadow-sm">
                                    <img
                                        src={school.logo_url}
                                        alt={school.nama_sekolah}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                            ) : (
                                <div className="mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                                    <Building2 className="h-8 w-8" />
                                </div>
                            )}

                            <div className="mb-3 flex flex-wrap items-center justify-center gap-2">
                                <Badge variant="secondary">
                                    {school.jenjang} ({school.status_madrasah})
                                </Badge>
                                {school.nsm && (
                                    <Badge
                                        variant="outline"
                                        className="font-mono"
                                    >
                                        NSM: {school.nsm}
                                    </Badge>
                                )}
                                {school.npsn && (
                                    <Badge
                                        variant="outline"
                                        className="font-mono"
                                    >
                                        NPSN: {school.npsn}
                                    </Badge>
                                )}
                            </div>

                            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                                {school.nama_sekolah}
                            </h1>
                            <p className="mt-3 max-w-xl text-sm text-muted-foreground sm:text-base">
                                Portal Sistem Manajemen Madrasah Lokal. Masuk
                                menggunakan akun resmi madrasah untuk mengelola
                                data master, akademik, dan arsip digital.
                            </p>

                            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                                {auth.user ? (
                                    <Button asChild size="lg">
                                        <Link href={dashboard()}>
                                            Buka Dashboard
                                            <ArrowRight className="ml-2 h-4 w-4" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <Button asChild size="lg">
                                        <Link href={login()}>
                                            Masuk ke Sistem
                                            <ArrowRight className="ml-2 h-4 w-4" />
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="space-y-12">
                            <div className="mx-auto max-w-2xl text-center">
                                <Badge variant="secondary" className="mb-4">
                                    <ShieldCheck className="mr-1.5 h-3.5 w-3.5" />
                                    Local-First School Server
                                </Badge>
                                <h1 className="text-3xl font-bold tracking-tight sm:text-5xl">
                                    MADRA — Madrasah Management System
                                </h1>
                                <p className="mt-4 text-base text-muted-foreground sm:text-lg">
                                    <em>Manage Smarter. Educate Better.</em>{' '}
                                    Sistem administrasi, data master, dan arsip
                                    madrasah yang berjalan lokal, ringan, dan
                                    siap diakses melalui jaringan Wi-Fi LAN.
                                </p>
                                <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                                    <Button asChild size="lg">
                                        <Link href={setupIndex()}>
                                            Mulai Pengaturan Madrasah
                                            <ArrowRight className="ml-2 h-4 w-4" />
                                        </Link>
                                    </Button>
                                </div>
                                <p className="mt-3 text-xs text-muted-foreground">
                                    Langkah awal: isi identitas madrasah, unggah
                                    logo madrasah, dan buat akun Super Admin
                                    pertama.
                                </p>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                {features.map((item) => (
                                    <div
                                        key={item.title}
                                        className="rounded-xl border bg-card p-5"
                                    >
                                        <div className="mb-3 flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                            <item.icon className="h-5 w-5" />
                                        </div>
                                        <h2 className="text-sm font-semibold">
                                            {item.title}
                                        </h2>
                                        <p className="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                                            {item.description}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                </main>

                <footer className="border-t py-4 text-center text-xs text-muted-foreground">
                    {isConfigured
                        ? `${school.nama_sekolah} — Didukung oleh MADRA • Dari Operator untuk Madrasah Indonesia`
                        : 'MADRA — Madrasah Management System • Dari Operator untuk Madrasah Indonesia'}
                </footer>
            </div>
        </>
    );
}

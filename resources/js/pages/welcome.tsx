import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    Database,
    FileSpreadsheet,
    FolderArchive,
    ShieldCheck,
    UserCog,
    Wifi,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import PortalLoginView from '@/components/school/portal-login-view';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as setupIndex } from '@/routes/setup';

type Props = {
    status?: string;
};

const setupSteps = [
    {
        step: '01',
        icon: Building2,
        title: 'Identitas & Logo Madrasah',
        description:
            'Lengkapi NSM/NPSN, jenjang, alamat, dan unggah logo resmi untuk kop surat serta portal madrasah.',
    },
    {
        step: '02',
        icon: UserCog,
        title: 'Akun Super Admin Pertama',
        description:
            'Buat akun pengelola utama berbasis username untuk masuk tanpa bergantung pada email/SMTP.',
    },
    {
        step: '03',
        icon: Wifi,
        title: 'Aktifkan Akses Wi-Fi LAN',
        description:
            'Jalankan server lokal agar guru, staf TU, dan siswa bisa langsung mengakses portal dari HP atau laptop.',
    },
];

const capabilities = [
    {
        icon: Wifi,
        title: 'Offline-First & Server LAN',
        description:
            'Berjalan lokal di PC server madrasah tanpa biaya VPS bulanan maupun ketergantungan internet.',
    },
    {
        icon: FileSpreadsheet,
        title: 'Impor Langsung EMIS 4.0',
        description:
            'Unggah file export EMIS GTK & Siswa multi-sheet untuk mengisi data master, rombel, dan wali.',
    },
    {
        icon: FolderArchive,
        title: 'Akademik, TU, Keuangan & Arsip',
        description:
            'Mendukung 8 peran staf madrasah lengkap dengan presensi QR, CBT, rapor PDF, persuratan, dan kas.',
    },
    {
        icon: Database,
        title: 'Backup & Restore Mandiri',
        description:
            'Cadangkan dan pulihkan database SQLite serta berkas madrasah kapan saja dalam satu arsip ZIP.',
    },
];

export default function Welcome({ status }: Props) {
    const { school } = usePage().props;

    if (school !== null) {
        return (
            <PortalLoginView status={status} pageTitle={school.nama_sekolah} />
        );
    }

    return (
        <>
            <Head title="MADRA — Madrasah Management System" />

            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="border-b bg-card/80">
                    <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-5 fill-current" />
                            </div>
                            <div>
                                <p className="text-sm leading-tight font-semibold">
                                    MADRA
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Madrasah Management System
                                </p>
                            </div>
                        </div>

                        <Button asChild size="sm">
                            <Link href={setupIndex()}>
                                Mulai Setup
                                <ArrowRight className="ml-1.5 h-4 w-4" />
                            </Link>
                        </Button>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center gap-12 px-4 py-10 sm:px-6 lg:py-14">
                    <section className="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                        <div className="space-y-5 lg:col-span-7">
                            <Badge variant="secondary" className="gap-1.5">
                                <ShieldCheck className="h-3.5 w-3.5 text-primary" />
                                Local-First School Server
                            </Badge>

                            <h1 className="text-3xl leading-tight font-bold tracking-tight sm:text-4xl lg:text-5xl">
                                Server Administrasi & Akademik Madrasah dalam
                                Satu Aplikasi Lokal
                            </h1>

                            <p className="max-w-xl text-sm leading-relaxed text-muted-foreground sm:text-base">
                                <em>Manage Smarter. Educate Better.</em> Siapkan
                                portal resmi madrasah Anda dalam hitungan
                                menit—ringan, berjalan lokal melalui Wi-Fi LAN,
                                dan tetap dapat diakses meski tanpa koneksi
                                internet.
                            </p>

                            <div className="flex flex-wrap items-center gap-3 pt-1">
                                <Button asChild size="lg">
                                    <Link href={setupIndex()}>
                                        Mulai Pengaturan Madrasah
                                        <ArrowRight className="ml-2 h-4 w-4" />
                                    </Link>
                                </Button>
                            </div>
                        </div>

                        <div className="rounded-2xl border bg-card p-6 shadow-sm lg:col-span-5">
                            <div className="mb-5 border-b pb-4">
                                <p className="text-xs font-semibold tracking-wider text-primary uppercase">
                                    Persiapan Awal
                                </p>
                                <h2 className="mt-1 text-base font-semibold">
                                    3 Langkah Menuju Portal Aktif
                                </h2>
                            </div>

                            <ol className="space-y-4">
                                {setupSteps.map((item) => (
                                    <li
                                        key={item.step}
                                        className="flex items-start gap-3.5"
                                    >
                                        <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 font-mono text-xs font-semibold text-primary">
                                            {item.step}
                                        </div>
                                        <div>
                                            <p className="text-sm font-semibold">
                                                {item.title}
                                            </p>
                                            <p className="mt-0.5 text-xs leading-relaxed text-muted-foreground">
                                                {item.description}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    <section className="grid gap-4 border-t pt-8 sm:grid-cols-2 lg:grid-cols-4">
                        {capabilities.map((item) => (
                            <div
                                key={item.title}
                                className="rounded-xl border bg-card p-4"
                            >
                                <div className="mb-3 flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <item.icon className="h-4 w-4" />
                                </div>
                                <h3 className="text-sm font-semibold">
                                    {item.title}
                                </h3>
                                <p className="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                                    {item.description}
                                </p>
                            </div>
                        ))}
                    </section>
                </main>

                <footer className="border-t py-4 text-center text-xs text-muted-foreground">
                    MADRA — Madrasah Management System • Dari Operator untuk
                    Madrasah Indonesia
                </footer>
            </div>
        </>
    );
}

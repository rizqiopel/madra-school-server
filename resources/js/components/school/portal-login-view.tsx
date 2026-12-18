import { Form, Head, usePage } from '@inertiajs/react';
import {
    Award,
    Building2,
    Calendar,
    HelpCircle,
    Mail,
    MapPin,
    Phone,
    ShieldCheck,
    UserCheck,
} from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

type PortalLoginViewProps = {
    status?: string;
    pageTitle?: string;
};

export default function PortalLoginView({
    status,
    pageTitle,
}: PortalLoginViewProps) {
    const { school, activePeriod, name } = usePage().props;

    const schoolName = school?.nama_sekolah ?? name ?? 'MADRA';
    const title = pageTitle ?? `Masuk — ${schoolName}`;

    const infoItems = [
        school?.nama_kepala_madrasah
            ? {
                  icon: UserCheck,
                  label: 'Kepala Madrasah',
                  value: school.nama_kepala_madrasah,
                  fullWidth: false,
              }
            : null,
        activePeriod
            ? {
                  icon: Calendar,
                  label: 'Periode Akademik Aktif',
                  value: `${activePeriod.tahun_ajaran} • Semester ${activePeriod.semester}`,
                  fullWidth: false,
              }
            : null,
        school?.alamat_lengkap
            ? {
                  icon: MapPin,
                  label: 'Alamat Madrasah',
                  value: school.alamat_lengkap,
                  fullWidth: true,
              }
            : null,
    ].filter((item): item is NonNullable<typeof item> => item !== null);

    return (
        <>
            <Head title={title} />

            <div className="grid min-h-screen bg-background text-foreground lg:grid-cols-12">
                {/* Panel Kiri: Identitas Resmi Instansi (Desktop) */}
                <aside className="relative hidden flex-col justify-between overflow-hidden bg-emerald-950 px-10 py-10 text-emerald-50 lg:col-span-7 lg:flex xl:px-14">
                    {/* Motif geometris halus khas institusi */}
                    <svg
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0 h-full w-full opacity-[0.055]"
                    >
                        <defs>
                            <pattern
                                id="madra-geo"
                                width="64"
                                height="64"
                                patternUnits="userSpaceOnUse"
                            >
                                <path
                                    d="M32 4 L60 32 L32 60 L4 32 Z M32 16 L48 32 L32 48 L16 32 Z"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1"
                                />
                            </pattern>
                        </defs>
                        <rect
                            width="100%"
                            height="100%"
                            fill="url(#madra-geo)"
                        />
                    </svg>

                    {/* Garis aksen emas resmi di sisi atas */}
                    <div className="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 via-amber-400/80 to-emerald-600" />

                    {/* Baris Atas */}
                    <div className="relative z-10 flex items-center justify-between gap-4 border-b border-white/10 pb-6">
                        <div className="flex items-center gap-2.5 text-xs font-medium tracking-wider text-emerald-200/90 uppercase">
                            <ShieldCheck className="h-4 w-4 text-amber-300" />
                            <span>Portal Resmi Layanan Madrasah</span>
                        </div>

                        {activePeriod && (
                            <span className="inline-flex items-center gap-2 rounded-md border border-emerald-400/25 bg-emerald-900/60 px-3 py-1 text-xs font-medium text-emerald-100">
                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                                TA {activePeriod.tahun_ajaran} (
                                {activePeriod.semester})
                            </span>
                        )}
                    </div>

                    {/* Identitas Utama Madrasah */}
                    <div className="relative z-10 my-auto py-8">
                        <div className="mb-6 flex items-center gap-5">
                            {school?.logo_url ? (
                                <div className="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-white/20 bg-white p-2 shadow-sm">
                                    <img
                                        src={school.logo_url}
                                        alt={schoolName}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                            ) : (
                                <div className="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-emerald-400/25 bg-emerald-900/70 text-emerald-100">
                                    <Building2 className="h-9 w-9" />
                                </div>
                            )}

                            <div className="space-y-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    {school && (
                                        <span className="inline-flex items-center rounded-md bg-amber-400/15 px-2.5 py-0.5 text-xs font-semibold text-amber-200 ring-1 ring-amber-400/30">
                                            {school.jenjang} •{' '}
                                            {school.status_madrasah}
                                        </span>
                                    )}
                                    {school?.akreditasi && (
                                        <span className="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-0.5 text-xs font-medium text-emerald-100">
                                            <Award className="h-3.5 w-3.5 text-amber-300" />
                                            Akreditasi {school.akreditasi}
                                        </span>
                                    )}
                                </div>

                                {(school?.nsm || school?.npsn) && (
                                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-xs text-emerald-200/85">
                                        {school.nsm && (
                                            <span>NSM: {school.nsm}</span>
                                        )}
                                        {school.npsn && (
                                            <span>NPSN: {school.npsn}</span>
                                        )}
                                    </div>
                                )}
                            </div>
                        </div>

                        <h1 className="max-w-2xl text-3xl leading-tight font-bold tracking-tight text-white xl:text-4xl">
                            {schoolName}
                        </h1>
                        <p className="mt-3 max-w-xl text-sm leading-relaxed text-emerald-100/80 xl:text-base">
                            Sistem informasi terpadu untuk layanan akademik,
                            presensi, ujian CBT, tata usaha, keuangan, dan arsip
                            digital madrasah berbasis jaringan lokal.
                        </p>

                        {infoItems.length > 0 && (
                            <div className="mt-8 grid gap-3 sm:grid-cols-2">
                                {infoItems.map((item) => (
                                    <div
                                        key={item.label}
                                        className={`rounded-lg border border-white/12 bg-white/[0.04] px-4 py-3 ${
                                            item.fullWidth
                                                ? 'sm:col-span-2'
                                                : ''
                                        }`}
                                    >
                                        <div className="flex items-center gap-2 text-xs text-emerald-200/75">
                                            <item.icon className="h-3.5 w-3.5 text-amber-300/90" />
                                            <span>{item.label}</span>
                                        </div>
                                        <p className="mt-1 text-sm font-medium text-white">
                                            {item.value}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Footer Panel Kiri */}
                    <div className="relative z-10 flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-5 text-xs text-emerald-200/75">
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                            {school?.telepon && (
                                <span className="inline-flex items-center gap-1.5">
                                    <Phone className="h-3.5 w-3.5" />
                                    {school.telepon}
                                </span>
                            )}
                            {school?.email && (
                                <span className="inline-flex items-center gap-1.5">
                                    <Mail className="h-3.5 w-3.5" />
                                    {school.email}
                                </span>
                            )}
                        </div>
                        <span>
                            Didukung oleh{' '}
                            <strong className="font-semibold text-emerald-100">
                                MADRA
                            </strong>
                        </span>
                    </div>
                </aside>

                {/* Panel Kanan: Form Login (Desktop & Mobile) */}
                <main className="flex flex-col justify-between px-5 py-6 sm:px-8 lg:col-span-5 lg:px-10 lg:py-10 xl:px-14">
                    {/* Header Ringkas Khusus Mobile */}
                    <div className="mb-6 rounded-xl border border-emerald-900/15 bg-emerald-950 p-4 text-emerald-50 lg:hidden">
                        <div className="flex items-center gap-3.5">
                            {school?.logo_url ? (
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-1.5">
                                    <img
                                        src={school.logo_url}
                                        alt={schoolName}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                            ) : (
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-emerald-900 text-emerald-100">
                                    <Building2 className="h-6 w-6" />
                                </div>
                            )}
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold text-white">
                                    {schoolName}
                                </p>
                                <div className="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-emerald-200/90">
                                    {school && (
                                        <span>
                                            {school.jenjang} •{' '}
                                            {school.status_madrasah}
                                        </span>
                                    )}
                                    {activePeriod && (
                                        <span>
                                            • TA {activePeriod.tahun_ajaran} (
                                            {activePeriod.semester})
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Area Form Login */}
                    <div className="mx-auto my-auto w-full max-w-sm">
                        <div className="mb-7 space-y-2">
                            <div className="hidden items-center gap-2 lg:flex">
                                <Badge
                                    variant="secondary"
                                    className="font-medium"
                                >
                                    Akses Pengguna
                                </Badge>
                            </div>
                            <h2 className="text-2xl font-bold tracking-tight text-foreground">
                                Masuk ke Sistem
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Masukkan username, NISN, atau NIP beserta kata
                                sandi akun madrasah Anda.
                            </p>
                        </div>

                        {status && (
                            <div className="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                                {status}
                            </div>
                        )}

                        <Form
                            {...store.form()}
                            resetOnSuccess={['password']}
                            className="flex flex-col gap-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="username">
                                            Username / NISN / NIP
                                        </Label>
                                        <Input
                                            id="username"
                                            type="text"
                                            name="username"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="username"
                                            placeholder="Masukkan username, NISN, atau NIP"
                                            className="h-10"
                                        />
                                        <InputError message={errors.username} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            Kata Sandi
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Masukkan kata sandi"
                                            className="h-10"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center space-x-2.5">
                                        <Checkbox
                                            id="remember"
                                            name="remember"
                                            tabIndex={3}
                                        />
                                        <Label
                                            htmlFor="remember"
                                            className="cursor-pointer text-sm font-normal text-muted-foreground"
                                        >
                                            Ingat sesi saya di perangkat ini
                                        </Label>
                                    </div>

                                    <Button
                                        type="submit"
                                        className="mt-1 h-10 w-full font-medium"
                                        tabIndex={4}
                                        disabled={processing}
                                        data-test="login-button"
                                    >
                                        {processing && <Spinner />}
                                        Masuk
                                    </Button>
                                </>
                            )}
                        </Form>

                        <div className="mt-6 flex items-start gap-2.5 rounded-lg border bg-muted/40 px-3.5 py-3 text-xs leading-relaxed text-muted-foreground">
                            <HelpCircle className="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                            <p>
                                Lupa kata sandi atau belum memiliki akun?
                                Hubungi{' '}
                                <strong>Admin / Operator Madrasah</strong> untuk
                                reset atau pembuatan akun.
                            </p>
                        </div>
                    </div>

                    {/* Footer Mobile & Desktop Kanan */}
                    <footer className="mt-8 border-t pt-4 text-center text-xs text-muted-foreground lg:text-left">
                        <p>{schoolName} • Portal Jaringan Lokal Madrasah</p>
                    </footer>
                </main>
            </div>
        </>
    );
}

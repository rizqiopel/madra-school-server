import { Head, Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    CalendarRange,
    ClipboardList,
    DatabaseBackup,
    FileCheck2,
    GraduationCap,
    Mail,
    Receipt,
    School,
    Send,
    Server,
    Users,
    Wallet,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as periodsIndex } from '@/routes/master/academic-periods';
import { index as classesIndex } from '@/routes/master/classes';
import { index as studentsIndex } from '@/routes/master/students';
import { index as subjectsIndex } from '@/routes/master/subjects';
import { index as teachersIndex } from '@/routes/master/teachers';
import { index as backupsIndex } from '@/routes/system/backups';
import { index as serverIndex } from '@/routes/system/server';
import type { Auth, BreadcrumbItem } from '@/types';

type Props = {
    school: {
        nama_sekolah: string;
        nsm?: string | null;
        npsn: string;
        jenjang: string;
        akreditasi: string | null;
        timezone: string;
        logo_url?: string | null;
    } | null;
    activePeriod: {
        tahun_ajaran: string;
        semester: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    } | null;
    stats: {
        teachers: number;
        students: number;
        classes: number;
        subjects: number;
        documents?: number;
        active_users: number;
    } | null;
    capabilities: {
        global_stats: boolean;
        master_actions: boolean;
        administration: boolean;
        attendance_summary: boolean;
        finance: boolean;
    };
    teacherSummary?: {
        classes_count: number;
        subjects_count: number;
        students_count: number;
        homeroom_class: string | null;
    } | null;
    studentSummary?: {
        class_name: string | null;
        attendance: {
            hadir: number;
            terlambat: number;
            sakit: number;
            izin: number;
            alpa: number;
        };
        unpaid_bills_count: number;
        unpaid_bills_amount: number;
    } | null;
    lan: {
        running: boolean;
        binary_available: boolean;
        url: string;
        port: number;
    } | null;
    financeSummary?: {
        total_balance: number;
        funds_count: number;
        unpaid_bills_count: number;
        unpaid_bills_amount: number;
    } | null;
    administrationStats?: {
        incoming_month: number;
        outgoing_month: number;
        pending_dispositions: number;
        pending_requests: number;
    };
    attendanceToday?: {
        students_present: number;
        students_late: number;
        teachers_present: number;
        teachers_late: number;
    };
    upcomingAgendas?: {
        id: number;
        title: string;
        category: string;
        start_display: string;
        location: string | null;
    }[];
    recentActivities?: {
        id: number;
        action: string;
        module: string;
        user_name: string;
        created_at: string;
    }[];
    status?: string;
};

export default function Dashboard({
    school,
    activePeriod,
    stats,
    capabilities,
    teacherSummary,
    studentSummary,
    lan,
    financeSummary,
    attendanceToday,
    administrationStats,
    upcomingAgendas = [],
    recentActivities = [],
    status,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const roles = auth?.roles ?? (auth?.user?.role ? [auth.user.role] : []);
    const isAdmin = roles.includes('super_admin') || roles.includes('operator');
    const canManageMaster = capabilities?.master_actions ?? false;

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Dashboard" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-3">
                    {school?.logo_url && (
                        <img
                            src={school.logo_url}
                            alt={school.nama_sekolah}
                            className="mt-1 size-12 shrink-0 rounded-md border bg-background object-contain p-1"
                        />
                    )}
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {school?.nama_sekolah ?? 'MADRA School Server'}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {school
                                ? `${school.nsm ? `NSM ${school.nsm} • ` : ''}NPSN ${school.npsn} • Jenjang ${school.jenjang}${school.akreditasi ? ` • Akreditasi ${school.akreditasi}` : ''} • Zona ${school.timezone}`
                                : 'Ringkasan operasional MADRA — Madrasah Management System.'}
                        </p>
                    </div>
                </div>

                {activePeriod ? (
                    <Badge variant="secondary" className="w-fit px-3 py-1">
                        <CalendarRange className="mr-1.5 h-3.5 w-3.5" />
                        {activePeriod.tahun_ajaran} ({activePeriod.semester})
                    </Badge>
                ) : (
                    <Badge variant="outline" className="w-fit px-3 py-1">
                        Belum ada periode akademik aktif
                    </Badge>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            {stats && (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Siswa Aktif
                            </CardTitle>
                            <GraduationCap className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.students}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Terdaftar di data master
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Guru &amp; Tendik
                            </CardTitle>
                            <Users className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.teachers}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Status aktif
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Kelas / Rombel
                            </CardTitle>
                            <School className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.classes}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {activePeriod
                                    ? `Periode ${activePeriod.tahun_ajaran}`
                                    : 'Total semua periode'}
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Mata Pelajaran
                            </CardTitle>
                            <BookOpen className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.subjects}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {stats.active_users} akun pengguna aktif
                            </p>
                        </CardContent>
                    </Card>
                </div>
            )}

            {teacherSummary && (
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <BookOpen className="h-4 w-4 text-primary" />
                            Ringkasan Mengajar Saya
                        </CardTitle>
                        <CardDescription>
                            Beban mengajar pada periode akademik aktif.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Kelas Diampu
                            </div>
                            <div className="text-2xl font-bold">
                                {teacherSummary.classes_count}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Mata Pelajaran
                            </div>
                            <div className="text-2xl font-bold">
                                {teacherSummary.subjects_count}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Siswa Terdampak
                            </div>
                            <div className="text-2xl font-bold">
                                {teacherSummary.students_count}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Wali Kelas
                            </div>
                            <div className="text-lg font-semibold">
                                {teacherSummary.homeroom_class ?? '—'}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            )}

            {studentSummary && (
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <GraduationCap className="h-4 w-4 text-primary" />
                            Ringkasan Siswa
                        </CardTitle>
                        <CardDescription>
                            {studentSummary.class_name
                                ? `Kelas ${studentSummary.class_name} • rekap bulan ini`
                                : 'Rekap kehadiran dan tagihan bulan ini'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Hadir
                            </div>
                            <div className="text-2xl font-bold text-emerald-600">
                                {studentSummary.attendance.hadir}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Terlambat
                            </div>
                            <div className="text-2xl font-bold text-amber-600">
                                {studentSummary.attendance.terlambat}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Tagihan Belum Lunas
                            </div>
                            <div className="text-2xl font-bold">
                                {studentSummary.unpaid_bills_count}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Sisa Tagihan
                            </div>
                            <div className="text-lg font-bold text-amber-600">
                                {new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    maximumFractionDigits: 0,
                                }).format(studentSummary.unpaid_bills_amount)}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                {canManageMaster && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Aksi Cepat Data Master</CardTitle>
                            <CardDescription>
                                Kelola data inti sekolah sebelum memulai
                                operasional harian.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <Link href={periodsIndex()}>
                                    Periode Akademik
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={teachersIndex()}>Data Guru</Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={studentsIndex()}>Data Siswa</Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={classesIndex()}>
                                    Kelas &amp; Penempatan
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={subjectsIndex()}>
                                    Mata Pelajaran
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                )}

                {isAdmin && lan && (
                    <Card>
                        <CardHeader>
                            <div className="flex items-center justify-between gap-2">
                                <CardTitle>Server LAN &amp; Cadangan</CardTitle>
                                <Badge
                                    variant={
                                        lan.running ? 'default' : 'secondary'
                                    }
                                >
                                    {lan.running ? 'LAN Aktif' : 'LAN Berhenti'}
                                </Badge>
                            </div>
                            <CardDescription>
                                Alamat akses Wi-Fi sekolah:{' '}
                                <code className="font-mono">{lan.url}</code>
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            <Button size="sm" asChild>
                                <Link href={serverIndex()}>
                                    <Server className="mr-2 h-4 w-4" />
                                    Buka Panel Server LAN
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={backupsIndex()}>
                                    <DatabaseBackup className="mr-2 h-4 w-4" />
                                    Backup &amp; Restore
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                )}
            </div>

            {financeSummary && (
                <Card>
                    <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <Wallet className="h-4 w-4 text-emerald-600" />
                                Ringkasan Keuangan Madrasah
                            </CardTitle>
                            <CardDescription>
                                Total saldo dari {financeSummary.funds_count}{' '}
                                akun kas aktif dan rekap tunggakan tagihan
                                siswa.
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" asChild>
                                <Link href="/finance/cashbook">
                                    <Wallet className="mr-1.5 h-3.5 w-3.5" />
                                    Buku Kas
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/finance/bills">
                                    <Receipt className="mr-1.5 h-3.5 w-3.5" />
                                    Tagihan &amp; SPP
                                </Link>
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Total Saldo Kas (BOS / Komite / Operasional)
                            </div>
                            <div className="text-xl font-bold text-emerald-600">
                                {new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    maximumFractionDigits: 0,
                                }).format(financeSummary.total_balance)}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Tagihan Belum Lunas
                            </div>
                            <div className="text-xl font-bold">
                                {financeSummary.unpaid_bills_count} tagihan
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Total Sisa Piutang SPP/Iuran
                            </div>
                            <div className="text-xl font-bold text-amber-600">
                                {new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    maximumFractionDigits: 0,
                                }).format(financeSummary.unpaid_bills_amount)}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            )}

            {attendanceToday && (
                <Card>
                    <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle>Ringkasan Kehadiran Hari Ini</CardTitle>
                            <CardDescription>
                                Rekap presensi QR &amp; harian Siswa dan GTK
                                hari ini.
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" asChild>
                                <Link href="/attendance/scanner">
                                    Scan Presensi QR
                                </Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/attendance/daily">
                                    Presensi Harian
                                </Link>
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Siswa Hadir
                            </div>
                            <div className="text-2xl font-bold text-emerald-600">
                                {attendanceToday.students_present}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Siswa Terlambat
                            </div>
                            <div className="text-2xl font-bold text-amber-600">
                                {attendanceToday.students_late}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                GTK Hadir
                            </div>
                            <div className="text-2xl font-bold text-emerald-600">
                                {attendanceToday.teachers_present}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                GTK Terlambat
                            </div>
                            <div className="text-2xl font-bold text-amber-600">
                                {attendanceToday.teachers_late}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                {administrationStats && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Mail className="h-4 w-4 text-primary" />
                                Ringkasan Persuratan TU
                            </CardTitle>
                            <CardDescription>
                                Aktivitas surat bulan ini serta disposisi dan
                                layanan menunggu tindak lanjut.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div className="rounded-lg border p-2.5">
                                    <div className="text-xs text-muted-foreground">
                                        Surat Masuk
                                    </div>
                                    <div className="text-xl font-bold">
                                        {administrationStats.incoming_month}
                                    </div>
                                </div>
                                <div className="rounded-lg border p-2.5">
                                    <div className="text-xs text-muted-foreground">
                                        Surat Keluar
                                    </div>
                                    <div className="text-xl font-bold">
                                        {administrationStats.outgoing_month}
                                    </div>
                                </div>
                                <div className="rounded-lg border p-2.5">
                                    <div className="text-xs text-muted-foreground">
                                        Disposisi Saya
                                    </div>
                                    <div className="text-xl font-bold">
                                        {
                                            administrationStats.pending_dispositions
                                        }
                                    </div>
                                </div>
                                <div className="rounded-lg border p-2.5">
                                    <div className="text-xs text-muted-foreground">
                                        Layanan Baru
                                    </div>
                                    <div className="text-xl font-bold">
                                        {administrationStats.pending_requests}
                                    </div>
                                </div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button variant="outline" size="sm" asChild>
                                    <Link href="/administration/dispositions">
                                        <ClipboardList className="mr-1.5 h-3.5 w-3.5" />
                                        Disposisi
                                    </Link>
                                </Button>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href="/administration/letter-requests">
                                        <FileCheck2 className="mr-1.5 h-3.5 w-3.5" />
                                        Layanan Surat
                                    </Link>
                                </Button>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href="/administration/outgoing-letters">
                                        <Send className="mr-1.5 h-3.5 w-3.5" />
                                        Surat Keluar
                                    </Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarDays className="h-4 w-4 text-primary" />
                                Agenda Mendatang
                            </CardTitle>
                            <CardDescription>
                                Jadwal kegiatan madrasah terdekat sesuai hak
                                akses Anda.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/administration/agendas">
                                Lihat Semua
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcomingAgendas.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada agenda kegiatan mendatang.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {upcomingAgendas.map((agenda) => (
                                    <div
                                        key={agenda.id}
                                        className="flex items-center justify-between gap-3 py-2 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {agenda.title}
                                            </div>
                                            {agenda.location && (
                                                <div className="text-xs text-muted-foreground">
                                                    {agenda.location}
                                                </div>
                                            )}
                                        </div>
                                        <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                            {agenda.start_display}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {recentActivities.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle>Aktivitas Terbaru (Audit Log)</CardTitle>
                        <CardDescription>
                            5 aktivitas terakhir yang tercatat di sistem MADRA.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="divide-y">
                        {recentActivities.map((act) => (
                            <div
                                key={act.id}
                                className="flex items-center justify-between py-2 text-sm"
                            >
                                <div>
                                    <span className="font-medium">
                                        {act.user_name}
                                    </span>{' '}
                                    <Badge variant="secondary" className="mx-1">
                                        {act.action}
                                    </Badge>
                                    <span className="text-muted-foreground">
                                        pada modul {act.module}
                                    </span>
                                </div>
                                <span className="font-mono text-xs text-muted-foreground">
                                    {act.created_at}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}
        </div>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ] satisfies BreadcrumbItem[],
};

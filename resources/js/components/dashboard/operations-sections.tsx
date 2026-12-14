import { Link } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    BellRing,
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
import {
    AttendanceTrendChart,
    CashflowChart,
} from '@/components/dashboard/charts';
import type {
    AttendanceTrendPoint,
    CashflowPoint,
} from '@/components/dashboard/charts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index as periodsIndex } from '@/routes/master/academic-periods';
import { index as classesIndex } from '@/routes/master/classes';
import { index as studentsIndex } from '@/routes/master/students';
import { index as subjectsIndex } from '@/routes/master/subjects';
import { index as teachersIndex } from '@/routes/master/teachers';
import { index as backupsIndex } from '@/routes/system/backups';
import { index as serverIndex } from '@/routes/system/server';
import type {
    AdministrationStats,
    ApprovalsSummary,
    AttendanceToday,
    BackupArchiveInfo,
    DashboardPeriod,
    DashboardSchool,
    DashboardStats,
    FinanceSummary,
    LanInfo,
    RecentActivity,
    RecentTransaction,
    UpcomingAgenda,
} from './types';
import { formatIdr } from './types';

export function DashboardHeader({
    greeting,
    todayLabel,
    userName,
    roleLabels,
    school,
    activePeriod,
}: {
    greeting: string;
    todayLabel: string;
    userName?: string;
    roleLabels: string[];
    school: DashboardSchool | null;
    activePeriod: DashboardPeriod | null;
}) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div className="flex items-start gap-3">
                {school?.logo_url && (
                    <img
                        src={school.logo_url}
                        alt={school.nama_sekolah}
                        className="mt-1 size-12 shrink-0 rounded-md border bg-background object-contain p-1"
                    />
                )}
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {userName
                                ? `${greeting}, ${userName}`
                                : (school?.nama_sekolah ??
                                  'MADRA School Server')}
                        </h1>
                        {roleLabels.map((label) => (
                            <Badge key={label} variant="outline">
                                {label}
                            </Badge>
                        ))}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {school
                            ? `${school.nama_sekolah}${school.nsm ? ` • NSM ${school.nsm}` : ''} • Jenjang ${school.jenjang}${school.akreditasi ? ` • Akreditasi ${school.akreditasi}` : ''} • ${todayLabel}`
                            : `${todayLabel} • MADRA — Madrasah Management System`}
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
    );
}

export function LeaderApprovalsCard({
    approvals,
}: {
    approvals: ApprovalsSummary;
}) {
    const totalPending =
        approvals.pending_leaves +
        approvals.pending_dispositions +
        approvals.pending_letter_requests;

    return (
        <Card className={totalPending > 0 ? 'border-amber-500/40' : undefined}>
            <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <CardTitle className="flex items-center gap-2">
                        <BellRing className="h-4 w-4 text-amber-600" />
                        Perlu Tindak Lanjut &amp; Persetujuan
                    </CardTitle>
                    <CardDescription>
                        Ringkasan item operasional yang menunggu keputusan atau
                        proses.
                    </CardDescription>
                </div>
                <Badge variant={totalPending > 0 ? 'default' : 'secondary'}>
                    {totalPending > 0
                        ? `${totalPending} item menunggu`
                        : 'Semua beres'}
                </Badge>
            </CardHeader>
            <CardContent className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <Link
                    href="/hr/leaves"
                    className="rounded-lg border p-3 transition hover:bg-muted/50"
                >
                    <div className="text-xs text-muted-foreground">
                        Pengajuan Cuti / Izin GTK
                    </div>
                    <div className="mt-1 text-2xl font-bold text-amber-600">
                        {approvals.pending_leaves}
                    </div>
                </Link>
                <Link
                    href="/administration/dispositions"
                    className="rounded-lg border p-3 transition hover:bg-muted/50"
                >
                    <div className="text-xs text-muted-foreground">
                        Disposisi Menunggu Saya
                    </div>
                    <div className="mt-1 text-2xl font-bold">
                        {approvals.pending_dispositions}
                    </div>
                </Link>
                <Link
                    href="/administration/letter-requests"
                    className="rounded-lg border p-3 transition hover:bg-muted/50"
                >
                    <div className="text-xs text-muted-foreground">
                        Layanan Surat Baru
                    </div>
                    <div className="mt-1 text-2xl font-bold">
                        {approvals.pending_letter_requests}
                    </div>
                </Link>
            </CardContent>
        </Card>
    );
}

export function MasterStatsSection({
    stats,
    activePeriod,
}: {
    stats: DashboardStats;
    activePeriod: DashboardPeriod | null;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader className="flex flex-row items-center justify-between pb-2">
                    <CardTitle className="text-sm font-medium">
                        Siswa Aktif
                    </CardTitle>
                    <GraduationCap className="h-4 w-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div className="text-2xl font-bold">{stats.students}</div>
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
                    <div className="text-2xl font-bold">{stats.teachers}</div>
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
                    <div className="text-2xl font-bold">{stats.classes}</div>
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
                    <div className="text-2xl font-bold">{stats.subjects}</div>
                    <p className="text-xs text-muted-foreground">
                        {stats.active_users} akun pengguna aktif
                    </p>
                </CardContent>
            </Card>
        </div>
    );
}

export function ServerAndMasterRow({
    canManageMaster,
    lan,
    latestBackup,
}: {
    canManageMaster: boolean;
    lan: LanInfo | null;
    latestBackup?: BackupArchiveInfo | null;
}) {
    if (!canManageMaster && !lan) {
        return null;
    }

    return (
        <div className="grid gap-6 lg:grid-cols-2">
            {lan && (
                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between gap-2">
                            <CardTitle>Server LAN &amp; Cadangan</CardTitle>
                            <Badge
                                variant={lan.running ? 'default' : 'secondary'}
                            >
                                {lan.running ? 'LAN Aktif' : 'LAN Berhenti'}
                            </Badge>
                        </div>
                        <CardDescription>
                            Alamat akses Wi-Fi sekolah:{' '}
                            <code className="font-mono">{lan.url}</code>
                            {latestBackup
                                ? ` • Backup terakhir: ${latestBackup.modified_at} (${latestBackup.size_human})`
                                : ' • Belum ada arsip backup'}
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

            {canManageMaster && (
                <Card>
                    <CardHeader>
                        <CardTitle>Aksi Cepat Data Master</CardTitle>
                        <CardDescription>
                            Kelola data inti madrasah sebelum memulai
                            operasional harian.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={periodsIndex()}>Periode Akademik</Link>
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
                            <Link href={subjectsIndex()}>Mata Pelajaran</Link>
                        </Button>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}

export function AttendanceSection({
    today,
    trend = [],
}: {
    today: AttendanceToday;
    trend?: AttendanceTrendPoint[];
}) {
    return (
        <Card>
            <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <CardTitle>Kehadiran Hari Ini &amp; Tren 7 Hari</CardTitle>
                    <CardDescription>
                        Rekap presensi QR &amp; harian Siswa dan GTK serta tren
                        kehadiran siswa sepekan terakhir.
                    </CardDescription>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" asChild>
                        <Link href="/attendance/scanner">Scan Presensi QR</Link>
                    </Button>
                    <Button variant="outline" size="sm" asChild>
                        <Link href="/attendance/daily">Presensi Harian</Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent className="space-y-5">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Siswa Hadir
                        </div>
                        <div className="text-2xl font-bold text-emerald-600">
                            {today.students_present}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Siswa Terlambat
                        </div>
                        <div className="text-2xl font-bold text-amber-600">
                            {today.students_late}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            GTK Hadir
                        </div>
                        <div className="text-2xl font-bold text-emerald-600">
                            {today.teachers_present}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            GTK Terlambat
                        </div>
                        <div className="text-2xl font-bold text-amber-600">
                            {today.teachers_late}
                        </div>
                    </div>
                </div>

                {trend.length > 0 && <AttendanceTrendChart data={trend} />}
            </CardContent>
        </Card>
    );
}

export function FinanceSection({
    summary,
    cashflow = [],
    recentTransactions = [],
    detailed = false,
}: {
    summary: FinanceSummary;
    cashflow?: CashflowPoint[];
    recentTransactions?: RecentTransaction[];
    detailed?: boolean;
}) {
    return (
        <div className="space-y-6">
            <Card>
                <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2">
                            <Wallet className="h-4 w-4 text-emerald-600" />
                            Ringkasan Keuangan Madrasah
                        </CardTitle>
                        <CardDescription>
                            Total saldo dari {summary.funds_count} akun kas
                            aktif dan rekap tunggakan tagihan siswa.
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
                <CardContent className="space-y-5">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Total Saldo Kas (BOS / Komite / Operasional)
                            </div>
                            <div className="text-xl font-bold text-emerald-600">
                                {formatIdr(summary.total_balance)}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Tagihan Belum Lunas
                            </div>
                            <div className="text-xl font-bold">
                                {summary.unpaid_bills_count} tagihan
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Total Sisa Piutang SPP/Iuran
                            </div>
                            <div className="text-xl font-bold text-amber-600">
                                {formatIdr(summary.unpaid_bills_amount)}
                            </div>
                        </div>
                    </div>

                    {detailed && summary.funds && summary.funds.length > 0 && (
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            {summary.funds.map((fund) => (
                                <div
                                    key={fund.id}
                                    className="rounded-lg bg-muted/40 p-3"
                                >
                                    <div className="flex items-center justify-between text-xs text-muted-foreground">
                                        <span>{fund.name}</span>
                                        <Badge
                                            variant="outline"
                                            className="text-[10px]"
                                        >
                                            {fund.code}
                                        </Badge>
                                    </div>
                                    <div className="mt-1 text-base font-semibold">
                                        {formatIdr(fund.balance)}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}

                    {cashflow.length > 0 && (
                        <div className="space-y-2">
                            <div className="text-xs font-medium text-muted-foreground">
                                Arus Kas 6 Bulan Terakhir (Pemasukan vs
                                Pengeluaran)
                            </div>
                            <CashflowChart data={cashflow} />
                        </div>
                    )}
                </CardContent>
            </Card>

            {detailed && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="text-base">
                                5 Transaksi Kas Terakhir
                            </CardTitle>
                            <CardDescription>
                                Catatan terbaru pada buku kas madrasah.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/finance/cashbook">Lihat Semua</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {recentTransactions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada transaksi kas tercatat.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {recentTransactions.map((tx) => (
                                    <div
                                        key={tx.id}
                                        className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                    >
                                        <div className="flex items-center gap-2.5">
                                            {tx.type === 'income' ? (
                                                <ArrowUpRight className="h-4 w-4 shrink-0 text-emerald-600" />
                                            ) : (
                                                <ArrowDownRight className="h-4 w-4 shrink-0 text-rose-600" />
                                            )}
                                            <div>
                                                <div className="font-medium">
                                                    {tx.category}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {tx.fund_name} • {tx.date}
                                                </div>
                                            </div>
                                        </div>
                                        <span
                                            className={`shrink-0 font-semibold ${
                                                tx.type === 'income'
                                                    ? 'text-emerald-600'
                                                    : 'text-rose-600'
                                            }`}
                                        >
                                            {tx.type === 'income' ? '+' : '-'}
                                            {formatIdr(tx.amount)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}
        </div>
    );
}

export function AdministrationSection({
    stats,
}: {
    stats: AdministrationStats;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Mail className="h-4 w-4 text-primary" />
                    Ringkasan Persuratan TU
                </CardTitle>
                <CardDescription>
                    Aktivitas surat bulan ini serta disposisi dan layanan
                    menunggu tindak lanjut.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div className="rounded-lg border p-2.5">
                        <div className="text-xs text-muted-foreground">
                            Surat Masuk
                        </div>
                        <div className="text-xl font-bold">
                            {stats.incoming_month}
                        </div>
                    </div>
                    <div className="rounded-lg border p-2.5">
                        <div className="text-xs text-muted-foreground">
                            Surat Keluar
                        </div>
                        <div className="text-xl font-bold">
                            {stats.outgoing_month}
                        </div>
                    </div>
                    <div className="rounded-lg border p-2.5">
                        <div className="text-xs text-muted-foreground">
                            Disposisi Saya
                        </div>
                        <div className="text-xl font-bold">
                            {stats.pending_dispositions}
                        </div>
                    </div>
                    <div className="rounded-lg border p-2.5">
                        <div className="text-xs text-muted-foreground">
                            Layanan Baru
                        </div>
                        <div className="text-xl font-bold">
                            {stats.pending_requests}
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
    );
}

export function AgendaCard({ agendas }: { agendas: UpcomingAgenda[] }) {
    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between gap-2">
                <div>
                    <CardTitle className="flex items-center gap-2">
                        <CalendarDays className="h-4 w-4 text-primary" />
                        Agenda Mendatang
                    </CardTitle>
                    <CardDescription>
                        Jadwal kegiatan madrasah terdekat sesuai hak akses Anda.
                    </CardDescription>
                </div>
                <Button variant="outline" size="sm" asChild>
                    <Link href="/administration/agendas">Lihat Semua</Link>
                </Button>
            </CardHeader>
            <CardContent>
                {agendas.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada agenda kegiatan mendatang.
                    </p>
                ) : (
                    <div className="divide-y">
                        {agendas.map((agenda) => (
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
    );
}

export function RecentActivitiesCard({
    activities,
}: {
    activities: RecentActivity[];
}) {
    if (activities.length === 0) {
        return null;
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Aktivitas Terbaru (Audit Log)</CardTitle>
                <CardDescription>
                    5 aktivitas terakhir yang tercatat di sistem MADRA.
                </CardDescription>
            </CardHeader>
            <CardContent className="divide-y">
                {activities.map((act) => (
                    <div
                        key={act.id}
                        className="flex items-center justify-between py-2 text-sm"
                    >
                        <div>
                            <span className="font-medium">{act.user_name}</span>{' '}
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
    );
}

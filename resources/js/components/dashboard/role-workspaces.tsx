import { Link } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    FileCheck2,
    FileText,
    GraduationCap,
    Laptop,
    Receipt,
    Send,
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
import type {
    StudentSummary,
    StudentWorkspace,
    TeacherSummary,
    TeacherWorkspace,
} from './types';
import { formatIdr } from './types';

export function TeacherWorkspaceSection({
    summary,
    workspace,
}: {
    summary: TeacherSummary;
    workspace?: TeacherWorkspace | null;
}) {
    const schedules = workspace?.today_schedules ?? [];
    const exams = workspace?.active_exams ?? [];

    return (
        <div className="space-y-6">
            <Card>
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2">
                            <BookOpen className="h-4 w-4 text-primary" />
                            Ringkasan Mengajar Saya
                        </CardTitle>
                        <CardDescription>
                            Beban mengajar pada periode akademik aktif beserta
                            aksi cepat harian.
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button size="sm" asChild>
                            <Link href="/academic/grades">
                                <Award className="mr-1.5 h-3.5 w-3.5" />
                                Penilaian
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/attendance/daily">Presensi</Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/cbt/exams">Ujian CBT</Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/lms/assignments">Tugas LMS</Link>
                        </Button>
                        {summary.homeroom_class && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/academic/report-cards">
                                    Rapor PDF
                                </Link>
                            </Button>
                        )}
                    </div>
                </CardHeader>
                <CardContent className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Kelas Diampu
                        </div>
                        <div className="text-2xl font-bold">
                            {summary.classes_count}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Mata Pelajaran
                        </div>
                        <div className="text-2xl font-bold">
                            {summary.subjects_count}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Siswa Diampu
                        </div>
                        <div className="text-2xl font-bold">
                            {summary.students_count}
                        </div>
                    </div>
                    <div className="rounded-lg border p-3">
                        <div className="text-xs text-muted-foreground">
                            Wali Kelas
                        </div>
                        <div className="text-lg font-semibold">
                            {summary.homeroom_class ?? '—'}
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Clock className="h-4 w-4 text-primary" />
                                Jadwal Mengajar Hari Ini
                            </CardTitle>
                            <CardDescription>
                                Jam mengajar sesuai jadwal pelajaran aktif.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/academic/schedules">Jadwal Penuh</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {schedules.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Tidak ada jadwal mengajar hari ini.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {schedules.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {item.subject_name}{' '}
                                                <Badge
                                                    variant="secondary"
                                                    className="ml-1"
                                                >
                                                    {item.class_name}
                                                </Badge>
                                            </div>
                                            {item.room && (
                                                <div className="text-xs text-muted-foreground">
                                                    Ruang {item.room}
                                                </div>
                                            )}
                                        </div>
                                        <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                            Jam {item.period_number} •{' '}
                                            {item.start_time}–{item.end_time}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Laptop className="h-4 w-4 text-primary" />
                                Ujian CBT &amp; Tindak Lanjut
                            </CardTitle>
                            <CardDescription>
                                Ujian aktif di kelas yang diampu serta disposisi
                                &amp; cuti.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/cbt/exams">Kelola CBT</Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {exams.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Tidak ada ujian CBT aktif atau terjadwal saat
                                ini.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {exams.map((exam) => (
                                    <div
                                        key={exam.id}
                                        className="flex items-center justify-between gap-3 py-2 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {exam.title}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {exam.subject_name} •{' '}
                                                {exam.class_name}
                                                {exam.token
                                                    ? ` • Token: ${exam.token}`
                                                    : ''}
                                            </div>
                                        </div>
                                        <Badge
                                            variant={
                                                exam.status === 'active'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {exam.status === 'active'
                                                ? 'Berlangsung'
                                                : 'Terjadwal'}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}

                        {workspace &&
                            (workspace.pending_dispositions > 0 ||
                                workspace.pending_leaves > 0) && (
                                <div className="flex flex-wrap gap-2 border-t pt-3">
                                    {workspace.pending_dispositions > 0 && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href="/administration/dispositions">
                                                {workspace.pending_dispositions}{' '}
                                                Disposisi Menunggu
                                            </Link>
                                        </Button>
                                    )}
                                    {workspace.pending_leaves > 0 && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href="/hr/leaves">
                                                {workspace.pending_leaves}{' '}
                                                Pengajuan Cuti Pending
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                            )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

export function StudentWorkspaceSection({
    summary,
    workspace,
}: {
    summary: StudentSummary;
    workspace?: StudentWorkspace | null;
}) {
    const schedules = workspace?.today_schedules ?? [];
    const exams = workspace?.active_exams ?? [];
    const assignments = workspace?.upcoming_assignments ?? [];

    const totalAttendance =
        summary.attendance.hadir +
        summary.attendance.terlambat +
        summary.attendance.sakit +
        summary.attendance.izin +
        summary.attendance.alpa;
    const presentPercent =
        totalAttendance > 0
            ? Math.round(
                  ((summary.attendance.hadir + summary.attendance.terlambat) /
                      totalAttendance) *
                      100,
              )
            : 100;

    return (
        <div className="space-y-6">
            {exams.length > 0 && (
                <Card className="border-primary/40 bg-primary/5">
                    <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <Laptop className="h-4 w-4 text-primary" />
                                Ujian CBT Aktif &amp; Terjadwal
                            </CardTitle>
                            <CardDescription>
                                Langsung masuk ke halaman ujian CBT kelas Anda.
                            </CardDescription>
                        </div>
                        <Button size="sm" asChild>
                            <Link href="/cbt/exams">Buka Halaman CBT</Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="grid gap-3 sm:grid-cols-2">
                        {exams.map((exam) => (
                            <div
                                key={exam.id}
                                className="flex items-center justify-between gap-3 rounded-lg border bg-background p-3"
                            >
                                <div>
                                    <div className="font-medium">
                                        {exam.title}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {exam.subject_name} •{' '}
                                        {exam.duration_minutes} menit
                                        {exam.start_display
                                            ? ` • ${exam.start_display}`
                                            : ''}
                                    </div>
                                </div>
                                <Badge
                                    variant={
                                        exam.status === 'active'
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {exam.status === 'active'
                                        ? 'Aktif'
                                        : 'Terjadwal'}
                                </Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Clock className="h-4 w-4 text-primary" />
                                Jadwal Pelajaran Hari Ini
                            </CardTitle>
                            <CardDescription>
                                {summary.class_name
                                    ? `Kelas ${summary.class_name}`
                                    : 'Jadwal kelas aktif'}
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/academic/schedules">Semua Jadwal</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {schedules.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Tidak ada jadwal pelajaran hari ini.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {schedules.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {item.subject_name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {item.teacher_name}
                                                {item.room
                                                    ? ` • Ruang ${item.room}`
                                                    : ''}
                                            </div>
                                        </div>
                                        <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                            {item.start_time}–{item.end_time}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <div>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ClipboardCheck className="h-4 w-4 text-primary" />
                                Tugas LMS Mendatang
                            </CardTitle>
                            <CardDescription>
                                Daftar tugas aktif beserta status pengumpulan.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/lms/assignments">Semua Tugas</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {assignments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Belum ada tugas LMS untuk kelas Anda.
                            </p>
                        ) : (
                            <div className="divide-y">
                                {assignments.map((task) => (
                                    <div
                                        key={task.id}
                                        className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {task.title}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {task.subject_name}
                                                {task.due_display
                                                    ? ` • Tenggat ${task.due_display}`
                                                    : ''}
                                            </div>
                                        </div>
                                        {task.submitted ? (
                                            <Badge
                                                variant="secondary"
                                                className="text-emerald-700 dark:text-emerald-400"
                                            >
                                                <CheckCircle2 className="mr-1 h-3 w-3" />
                                                Terkumpul
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline">
                                                Belum Kumpul
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2">
                            <GraduationCap className="h-4 w-4 text-primary" />
                            Ringkasan Kehadiran &amp; Tagihan
                        </CardTitle>
                        <CardDescription>
                            {summary.class_name
                                ? `Kelas ${summary.class_name} • rekap bulan ini`
                                : 'Rekap kehadiran dan tagihan bulan ini'}
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/lms/materials">
                                <FileText className="mr-1.5 h-3.5 w-3.5" />
                                Materi
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/finance/bills">
                                <Receipt className="mr-1.5 h-3.5 w-3.5" />
                                Tagihan SPP
                            </Link>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/administration/letter-requests">
                                <Send className="mr-1.5 h-3.5 w-3.5" />
                                Ajukan Surat
                            </Link>
                        </Button>
                    </div>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="space-y-1.5">
                        <div className="flex items-center justify-between text-xs">
                            <span className="text-muted-foreground">
                                Tingkat Kehadiran Bulan Ini
                            </span>
                            <span className="font-semibold text-emerald-600">
                                {totalAttendance > 0
                                    ? `${presentPercent}% (${summary.attendance.hadir + summary.attendance.terlambat}/${totalAttendance} hari)`
                                    : 'Belum ada catatan bulan ini'}
                            </span>
                        </div>
                        <div className="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full rounded-full bg-emerald-500 transition-all"
                                style={{
                                    width: `${totalAttendance > 0 ? presentPercent : 0}%`,
                                }}
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Hadir
                            </div>
                            <div className="text-2xl font-bold text-emerald-600">
                                {summary.attendance.hadir}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Terlambat
                            </div>
                            <div className="text-2xl font-bold text-amber-600">
                                {summary.attendance.terlambat}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Sakit / Izin / Alpa
                            </div>
                            <div className="text-lg font-semibold">
                                {summary.attendance.sakit} /{' '}
                                {summary.attendance.izin} /{' '}
                                {summary.attendance.alpa}
                            </div>
                        </div>
                        <div className="rounded-lg border p-3">
                            <div className="text-xs text-muted-foreground">
                                Sisa Tagihan ({summary.unpaid_bills_count})
                            </div>
                            <div className="text-lg font-bold text-amber-600">
                                {formatIdr(summary.unpaid_bills_amount)}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}

export function StudentQuickEmptyNotice() {
    return (
        <Card>
            <CardContent className="flex flex-col items-start justify-between gap-3 py-4 sm:flex-row sm:items-center">
                <div className="text-sm text-muted-foreground">
                    Akun siswa Anda belum ditautkan ke data siswa aktif. Hubungi
                    Operator Madrasah untuk menautkan akun.
                </div>
                <Button variant="outline" size="sm" asChild>
                    <Link href="/administration/letter-requests">
                        <FileCheck2 className="mr-1.5 h-3.5 w-3.5" />
                        Layanan Surat
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

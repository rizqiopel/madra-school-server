import { Head, router } from '@inertiajs/react';
import { ClipboardCheck, Save } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type StudentEntry = {
    student_id: number;
    name: string;
    identifier: string;
    status: string;
    recorded: boolean;
    check_in: string | null;
    check_out: string | null;
    method: string | null;
    note: string;
};

type TeacherEntry = {
    teacher_id: number;
    name: string;
    identifier: string;
    jabatan: string;
    status: string;
    recorded: boolean;
    check_in: string | null;
    check_out: string | null;
    method: string | null;
    note: string;
};

type HistoryRow = {
    id: number;
    date: string;
    status: string;
    check_in: string | null;
    check_out: string | null;
    method: string;
    note: string | null;
};

type ClassOption = { id: number; nama: string; tingkat: string };

type Props = {
    isStudent: boolean;
    myHistory: HistoryRow[];
    date: string;
    tab: 'students' | 'teachers';
    classes: ClassOption[];
    selectedClassId: number | null;
    studentRows: StudentEntry[];
    teacherRows: TeacherEntry[];
    canEditStudents: boolean;
    canEditTeachers: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/attendance/daily' },
    { title: 'Presensi Harian', href: '/attendance/daily' },
];

export default function DailyAttendancePage({
    isStudent,
    myHistory,
    date,
    tab,
    classes,
    selectedClassId,
    studentRows: initialStudents,
    teacherRows: initialTeachers,
    canEditStudents,
    canEditTeachers,
    status,
}: Props) {
    const [students, setStudents] = useState<StudentEntry[]>(initialStudents);
    const [teachers, setTeachers] = useState<TeacherEntry[]>(initialTeachers);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setStudents(initialStudents);
    }, [initialStudents]);

    useEffect(() => {
        setTeachers(initialTeachers);
    }, [initialTeachers]);

    const navigate = (
        nextDate: string,
        nextTab: string,
        nextClassId: string,
    ) => {
        router.get(
            '/attendance/daily',
            {
                date: nextDate,
                tab: nextTab,
                ...(nextClassId ? { class_id: nextClassId } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const handleSaveStudents = () => {
        if (!selectedClassId || students.length === 0) return;
        setSaving(true);
        router.post(
            '/attendance/daily/students',
            {
                date,
                class_id: selectedClassId,
                entries: students.map((s) => ({
                    student_id: s.student_id,
                    status: s.status,
                    note: s.note || null,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleSaveTeachers = () => {
        if (teachers.length === 0) return;
        setSaving(true);
        router.post(
            '/attendance/daily/teachers',
            {
                date,
                entries: teachers.map((t) => ({
                    teacher_id: t.teacher_id,
                    status: t.status,
                    note: t.note || null,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    if (isStudent) {
        return (
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Head title="Riwayat Kehadiran Saya" />
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ClipboardCheck className="h-6 w-6 text-primary" />
                        Riwayat Kehadiran Saya
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        30 catatan kehadiran terakhir Anda.
                    </p>
                </div>
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Tanggal</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Masuk</th>
                                <th className="p-3">Pulang</th>
                                <th className="p-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {myHistory.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada riwayat presensi.
                                    </td>
                                </tr>
                            ) : (
                                myHistory.map((h) => (
                                    <tr key={h.id}>
                                        <td className="p-3 font-mono text-xs">
                                            {h.date}
                                        </td>
                                        <td className="p-3">
                                            <Badge variant="outline">
                                                {h.status}
                                            </Badge>
                                        </td>
                                        <td className="p-3 font-mono text-xs">
                                            {h.check_in ?? '—'}
                                        </td>
                                        <td className="p-3 font-mono text-xs">
                                            {h.check_out ?? '—'}
                                        </td>
                                        <td className="p-3 text-xs text-muted-foreground">
                                            {h.note ?? '—'}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Presensi Harian — Akademik & Presensi" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ClipboardCheck className="h-6 w-6 text-primary" />
                        Presensi Harian (Siswa &amp; GTK)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Input cepat atau koreksi status kehadiran harian (Hadir,
                        Terlambat, Sakit, Izin, Alpa).
                    </p>
                </div>
                {tab === 'students' &&
                    canEditStudents &&
                    students.length > 0 && (
                        <Button onClick={handleSaveStudents} disabled={saving}>
                            <Save className="mr-2 h-4 w-4" />
                            {saving ? 'Menyimpan...' : 'Simpan Presensi Kelas'}
                        </Button>
                    )}
                {tab === 'teachers' &&
                    canEditTeachers &&
                    teachers.length > 0 && (
                        <Button onClick={handleSaveTeachers} disabled={saving}>
                            <Save className="mr-2 h-4 w-4" />
                            {saving ? 'Menyimpan...' : 'Simpan Presensi GTK'}
                        </Button>
                    )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <div className="flex gap-1 rounded-lg border p-1">
                    <Button
                        size="sm"
                        variant={tab === 'students' ? 'default' : 'ghost'}
                        onClick={() =>
                            navigate(
                                date,
                                'students',
                                selectedClassId ? String(selectedClassId) : '',
                            )
                        }
                    >
                        Presensi Siswa
                    </Button>
                    <Button
                        size="sm"
                        variant={tab === 'teachers' ? 'default' : 'ghost'}
                        onClick={() =>
                            navigate(
                                date,
                                'teachers',
                                selectedClassId ? String(selectedClassId) : '',
                            )
                        }
                    >
                        Presensi GTK
                    </Button>
                </div>

                <Input
                    type="date"
                    value={date}
                    onChange={(e) =>
                        navigate(
                            e.target.value,
                            tab,
                            selectedClassId ? String(selectedClassId) : '',
                        )
                    }
                    className="w-[170px]"
                />

                {tab === 'students' && (
                    <Select
                        value={selectedClassId ? String(selectedClassId) : ''}
                        onValueChange={(val) => navigate(date, 'students', val)}
                    >
                        <SelectTrigger className="w-[200px]">
                            <SelectValue placeholder="Pilih Kelas" />
                        </SelectTrigger>
                        <SelectContent>
                            {classes.map((c) => (
                                <SelectItem key={c.id} value={String(c.id)}>
                                    Kelas {c.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </div>

            {tab === 'students' ? (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Nama Siswa</th>
                                <th className="p-3">Jam QR</th>
                                <th className="w-[170px] p-3">Status</th>
                                <th className="p-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {students.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Tidak ada siswa terdaftar pada kelas
                                        ini.
                                    </td>
                                </tr>
                            ) : (
                                students.map((row, idx) => (
                                    <tr key={row.student_id}>
                                        <td className="p-3">
                                            <div className="font-medium">
                                                {row.name}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {row.identifier}
                                            </div>
                                        </td>
                                        <td className="p-3 font-mono text-xs text-muted-foreground">
                                            {row.check_in ?? '—'}
                                            {row.check_out
                                                ? ` / ${row.check_out}`
                                                : ''}
                                        </td>
                                        <td className="p-3">
                                            <Select
                                                value={row.status}
                                                disabled={!canEditStudents}
                                                onValueChange={(val) =>
                                                    setStudents((prev) =>
                                                        prev.map((item, i) =>
                                                            i === idx
                                                                ? {
                                                                      ...item,
                                                                      status: val,
                                                                  }
                                                                : item,
                                                        ),
                                                    )
                                                }
                                            >
                                                <SelectTrigger className="w-full">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="hadir">
                                                        Hadir
                                                    </SelectItem>
                                                    <SelectItem value="terlambat">
                                                        Terlambat
                                                    </SelectItem>
                                                    <SelectItem value="sakit">
                                                        Sakit
                                                    </SelectItem>
                                                    <SelectItem value="izin">
                                                        Izin
                                                    </SelectItem>
                                                    <SelectItem value="alpa">
                                                        Alpa
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </td>
                                        <td className="p-3">
                                            <Input
                                                value={row.note}
                                                disabled={!canEditStudents}
                                                onChange={(e) =>
                                                    setStudents((prev) =>
                                                        prev.map((item, i) =>
                                                            i === idx
                                                                ? {
                                                                      ...item,
                                                                      note: e
                                                                          .target
                                                                          .value,
                                                                  }
                                                                : item,
                                                        ),
                                                    )
                                                }
                                                placeholder="Keterangan opsional..."
                                            />
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Nama GTK</th>
                                <th className="p-3">Jam QR</th>
                                <th className="w-[170px] p-3">Status</th>
                                <th className="p-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {teachers.map((row, idx) => (
                                <tr key={row.teacher_id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {row.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {row.jabatan}
                                        </div>
                                    </td>
                                    <td className="p-3 font-mono text-xs text-muted-foreground">
                                        {row.check_in ?? '—'}
                                        {row.check_out
                                            ? ` / ${row.check_out}`
                                            : ''}
                                    </td>
                                    <td className="p-3">
                                        <Select
                                            value={row.status}
                                            disabled={!canEditTeachers}
                                            onValueChange={(val) =>
                                                setTeachers((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  status: val,
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        >
                                            <SelectTrigger className="w-full">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="hadir">
                                                    Hadir
                                                </SelectItem>
                                                <SelectItem value="terlambat">
                                                    Terlambat
                                                </SelectItem>
                                                <SelectItem value="dinas_luar">
                                                    Dinas Luar
                                                </SelectItem>
                                                <SelectItem value="sakit">
                                                    Sakit
                                                </SelectItem>
                                                <SelectItem value="izin">
                                                    Izin
                                                </SelectItem>
                                                <SelectItem value="alpa">
                                                    Alpa
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </td>
                                    <td className="p-3">
                                        <Input
                                            value={row.note}
                                            disabled={!canEditTeachers}
                                            onChange={(e) =>
                                                setTeachers((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  note: e.target
                                                                      .value,
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                            placeholder="Keterangan opsional..."
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

DailyAttendancePage.layout = {
    breadcrumbs,
};

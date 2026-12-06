import { Head, router } from '@inertiajs/react';
import { CalendarClock, Plus, Printer, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type ScheduleRow = {
    id: number;
    class_id: number;
    class_name: string;
    subject_id: number;
    subject_name: string;
    subject_code: string;
    teacher_id: number;
    teacher_name: string;
    day_of_week: number;
    day_label: string;
    period_number: number;
    start_time: string;
    end_time: string;
    room: string | null;
};

type DayOption = { value: number; label: string };
type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
};
type ClassOption = { id: number; nama: string; tingkat: string };
type SubjectOption = { id: number; kode: string; nama: string };
type TeacherOption = { id: number; nama: string };
type AssignmentOption = {
    id: number;
    class_id: number;
    subject_id: number;
    teacher_id: number;
    label: string;
};

type Props = {
    schedules: ScheduleRow[];
    days: DayOption[];
    periods: PeriodOption[];
    selectedPeriodId: number | null;
    selectedClassId: number | null;
    selectedTeacherId: number | null;
    classes: ClassOption[];
    subjects: SubjectOption[];
    teachers: TeacherOption[];
    assignments: AssignmentOption[];
    canManage: boolean;
    isStudent: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/schedules' },
    { title: 'Jadwal Pelajaran', href: '/academic/schedules' },
];

export default function LessonSchedulesPage({
    schedules,
    days,
    periods,
    selectedPeriodId,
    selectedClassId,
    selectedTeacherId,
    classes,
    subjects,
    teachers,
    assignments,
    canManage,
    isStudent,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [assignmentId, setAssignmentId] = useState('none');
    const [classId, setClassId] = useState(
        selectedClassId
            ? String(selectedClassId)
            : classes[0]
              ? String(classes[0].id)
              : '',
    );
    const [subjectId, setSubjectId] = useState(
        subjects[0] ? String(subjects[0].id) : '',
    );
    const [teacherId, setTeacherId] = useState(
        teachers[0] ? String(teachers[0].id) : '',
    );
    const [dayOfWeek, setDayOfWeek] = useState('1');
    const [periodNumber, setPeriodNumber] = useState('1');
    const [startTime, setStartTime] = useState('07:30');
    const [endTime, setEndTime] = useState('08:15');
    const [room, setRoom] = useState('');

    const applyFilter = (
        nextPeriod: string,
        nextClass: string,
        nextTeacher: string,
    ) => {
        router.get(
            '/academic/schedules',
            {
                ...(nextPeriod ? { period_id: nextPeriod } : {}),
                ...(nextClass && nextClass !== 'all'
                    ? { class_id: nextClass }
                    : {}),
                ...(nextTeacher && nextTeacher !== 'all'
                    ? { teacher_id: nextTeacher }
                    : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const handleAssignmentChange = (val: string) => {
        setAssignmentId(val);
        if (val === 'none') return;
        const found = assignments.find((a) => String(a.id) === val);
        if (!found) return;
        setClassId(String(found.class_id));
        setSubjectId(String(found.subject_id));
        setTeacherId(String(found.teacher_id));
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedPeriodId) return;
        setSubmitting(true);
        setErrors({});

        router.post(
            '/academic/schedules',
            {
                academic_period_id: selectedPeriodId,
                teaching_assignment_id:
                    assignmentId !== 'none' ? Number(assignmentId) : null,
                class_id: Number(classId),
                subject_id: Number(subjectId),
                teacher_id: Number(teacherId),
                day_of_week: Number(dayOfWeek),
                period_number: Number(periodNumber),
                start_time: startTime,
                end_time: endTime,
                room: room || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setOpen(false),
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const printUrl = `/academic/schedules/print?period_id=${selectedPeriodId ?? ''}${selectedClassId ? `&class_id=${selectedClassId}` : ''}${selectedTeacherId ? `&teacher_id=${selectedTeacherId}` : ''}`;

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Jadwal Pelajaran — Akademik" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <CalendarClock className="h-6 w-6 text-primary" />
                        Jadwal Pelajaran Mingguan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Susun jadwal per kelas & guru dengan deteksi bentrok
                        waktu otomatis.
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <a href={printUrl} target="_blank" rel="noreferrer">
                            <Printer className="mr-2 h-4 w-4" />
                            Cetak Jadwal
                        </a>
                    </Button>
                    {canManage && selectedPeriodId && (
                        <Button
                            onClick={() => {
                                setErrors({});
                                setOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" />
                            Tambah Slot Jadwal
                        </Button>
                    )}
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {!isStudent && (
                <div className="flex flex-wrap items-center gap-3">
                    <Select
                        value={selectedPeriodId ? String(selectedPeriodId) : ''}
                        onValueChange={(val) =>
                            applyFilter(
                                val,
                                selectedClassId
                                    ? String(selectedClassId)
                                    : 'all',
                                selectedTeacherId
                                    ? String(selectedTeacherId)
                                    : 'all',
                            )
                        }
                    >
                        <SelectTrigger className="w-[220px]">
                            <SelectValue placeholder="Periode Akademik" />
                        </SelectTrigger>
                        <SelectContent>
                            {periods.map((p) => (
                                <SelectItem key={p.id} value={String(p.id)}>
                                    {p.tahun_ajaran} ({p.semester})
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={
                            selectedClassId ? String(selectedClassId) : 'all'
                        }
                        onValueChange={(val) =>
                            applyFilter(
                                selectedPeriodId
                                    ? String(selectedPeriodId)
                                    : '',
                                val,
                                selectedTeacherId
                                    ? String(selectedTeacherId)
                                    : 'all',
                            )
                        }
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Kelas" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kelas</SelectItem>
                            {classes.map((c) => (
                                <SelectItem key={c.id} value={String(c.id)}>
                                    {c.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={
                            selectedTeacherId
                                ? String(selectedTeacherId)
                                : 'all'
                        }
                        onValueChange={(val) =>
                            applyFilter(
                                selectedPeriodId
                                    ? String(selectedPeriodId)
                                    : '',
                                selectedClassId
                                    ? String(selectedClassId)
                                    : 'all',
                                val,
                            )
                        }
                    >
                        <SelectTrigger className="w-[220px]">
                            <SelectValue placeholder="Semua Guru" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Guru</SelectItem>
                            {teachers.map((t) => (
                                <SelectItem key={t.id} value={String(t.id)}>
                                    {t.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}

            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {days.map((day) => {
                    const items = schedules.filter(
                        (s) => s.day_of_week === day.value,
                    );
                    return (
                        <div
                            key={day.value}
                            className="flex flex-col rounded-xl border bg-card"
                        >
                            <div className="flex items-center justify-between border-b bg-muted/40 px-4 py-2.5">
                                <span className="font-semibold">
                                    {day.label}
                                </span>
                                <Badge variant="secondary">
                                    {items.length} slot
                                </Badge>
                            </div>
                            <div className="divide-y p-2">
                                {items.length === 0 ? (
                                    <div className="py-6 text-center text-xs text-muted-foreground">
                                        Belum ada jadwal
                                    </div>
                                ) : (
                                    items.map((item) => (
                                        <div
                                            key={item.id}
                                            className="flex items-start justify-between gap-2 p-2 text-sm"
                                        >
                                            <div className="min-w-0 space-y-0.5">
                                                <div className="flex items-center gap-1.5">
                                                    <span className="font-mono text-xs font-semibold text-primary">
                                                        {item.start_time}–
                                                        {item.end_time}
                                                    </span>
                                                    <Badge
                                                        variant="outline"
                                                        className="text-[10px]"
                                                    >
                                                        Jam {item.period_number}
                                                    </Badge>
                                                </div>
                                                <div className="font-medium">
                                                    {item.subject_name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {item.class_name} •{' '}
                                                    {item.teacher_name}
                                                    {item.room
                                                        ? ` • ${item.room}`
                                                        : ''}
                                                </div>
                                            </div>
                                            {canManage && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                'Hapus slot jadwal ini?',
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/academic/schedules/${item.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Tambah Slot Jadwal Pelajaran</DialogTitle>
                        <DialogDescription>
                            Sistem otomatis menolak jika guru atau kelas bentrok
                            di jam yang sama.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {assignments.length > 0 && (
                            <div className="space-y-1.5">
                                <Label>Isi Cepat dari Tugas Mengajar</Label>
                                <Select
                                    value={assignmentId}
                                    onValueChange={handleAssignmentChange}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih dari Tugas Mengajar" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Pilih manual —
                                        </SelectItem>
                                        {assignments.map((a) => (
                                            <SelectItem
                                                key={a.id}
                                                value={String(a.id)}
                                            >
                                                {a.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kelas *</Label>
                                <Select
                                    value={classId}
                                    onValueChange={setClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih Kelas" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {classes.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {c.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Mata Pelajaran *</Label>
                                <Select
                                    value={subjectId}
                                    onValueChange={setSubjectId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih Mapel" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {subjects.map((s) => (
                                            <SelectItem
                                                key={s.id}
                                                value={String(s.id)}
                                            >
                                                {s.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Guru Pengampu *</Label>
                            <Select
                                value={teacherId}
                                onValueChange={setTeacherId}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Guru" />
                                </SelectTrigger>
                                <SelectContent>
                                    {teachers.map((t) => (
                                        <SelectItem
                                            key={t.id}
                                            value={String(t.id)}
                                        >
                                            {t.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Hari *</Label>
                                <Select
                                    value={dayOfWeek}
                                    onValueChange={setDayOfWeek}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {days.map((d) => (
                                            <SelectItem
                                                key={d.value}
                                                value={String(d.value)}
                                            >
                                                {d.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jam Ke- *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={12}
                                    value={periodNumber}
                                    onChange={(e) =>
                                        setPeriodNumber(e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Mulai *</Label>
                                <Input
                                    type="time"
                                    value={startTime}
                                    onChange={(e) =>
                                        setStartTime(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Selesai *</Label>
                                <Input
                                    type="time"
                                    value={endTime}
                                    onChange={(e) => setEndTime(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Ruang</Label>
                                <Input
                                    value={room}
                                    onChange={(e) => setRoom(e.target.value)}
                                    placeholder="R.01 / Lab"
                                />
                            </div>
                        </div>

                        <InputError
                            message={errors.start_time || errors.end_time}
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Simpan Jadwal'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

LessonSchedulesPage.layout = {
    breadcrumbs,
};

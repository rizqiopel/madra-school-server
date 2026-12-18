import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarClock,
    Clock,
    Grid3X3,
    LayoutList,
    Pencil,
    Plus,
    Printer,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    AutoGenerateScheduleDialog,
    TimeSlotSettingsDialog,
} from '@/components/school/schedule-modals';
import type {
    ScheduleSlotDef,
    ScheduleTimeSlotsConfig,
} from '@/components/school/schedule-modals';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
    teaching_assignment_id: number | null;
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

type OccupancyRow = {
    id: number;
    class_id: number;
    class_name: string;
    subject_name: string;
    teacher_id: number;
    day_of_week: number;
    period_number: number;
    start_time: string;
    end_time: string;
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
type TeacherOption = {
    id: number;
    nama: string;
    available_days: number[];
};
type AssignmentOption = {
    id: number;
    class_id: number;
    subject_id: number;
    teacher_id: number;
    hours_per_week: number;
    scheduled_hours: number;
    label: string;
};

type GenerationResult = {
    placed_slots: number;
    total_required_slots: number;
    unplaced: {
        class_name: string;
        subject_name: string;
        teacher_name: string;
        remaining_jp: number;
        reason: string;
    }[];
};

type Props = {
    schedules: ScheduleRow[];
    occupancy: OccupancyRow[];
    timeSlotsConfig: ScheduleTimeSlotsConfig;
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
    generationResult?: GenerationResult | null;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/schedules' },
    { title: 'Jadwal Pelajaran', href: '/academic/schedules' },
];

export default function LessonSchedulesPage({
    schedules,
    occupancy,
    timeSlotsConfig,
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
    generationResult,
}: Props) {
    const [viewMode, setViewMode] = useState<'grid' | 'cards'>(
        selectedClassId || selectedTeacherId || isStudent ? 'grid' : 'cards',
    );

    const [openTimeSlots, setOpenTimeSlots] = useState(false);
    const [openGenerate, setOpenGenerate] = useState(false);

    // Add / Edit slot dialog state
    const [openForm, setOpenForm] = useState(false);
    const [editing, setEditing] = useState<ScheduleRow | null>(null);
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
    const [dayOfWeek, setDayOfWeek] = useState(
        String(timeSlotsConfig.active_days[0] ?? 1),
    );
    const [selectedPeriods, setSelectedPeriods] = useState<number[]>([1]);
    const [periodNumber, setPeriodNumber] = useState('1');
    const [startTime, setStartTime] = useState('07:30');
    const [endTime, setEndTime] = useState('08:10');
    const [room, setRoom] = useState('');

    const activeDaysList = useMemo(
        () => days.filter((d) => timeSlotsConfig.active_days.includes(d.value)),
        [days, timeSlotsConfig.active_days],
    );

    const teacherMap = useMemo(() => {
        const map = new Map<number, TeacherOption>();
        for (const t of teachers) {
            map.set(t.id, t);
        }
        return map;
    }, [teachers]);

    const lessonSlotsForDay = (dayVal: number): ScheduleSlotDef[] => {
        const list =
            dayVal === 5
                ? timeSlotsConfig.friday_slots
                : timeSlotsConfig.regular_slots;
        return list.filter((s) => s.type === 'lesson');
    };

    const fridayLessonMap = useMemo(() => {
        const map = new Map<number, ScheduleSlotDef>();
        for (const slot of timeSlotsConfig.friday_slots) {
            if (slot.type === 'lesson' && slot.period_number !== null) {
                map.set(slot.period_number, slot);
            }
        }
        return map;
    }, [timeSlotsConfig.friday_slots]);

    const applyFilter = (
        nextPeriod: string,
        nextClass: string,
        nextTeacher: string,
    ) => {
        if (
            (nextClass && nextClass !== 'all') ||
            (nextTeacher && nextTeacher !== 'all')
        ) {
            setViewMode('grid');
        }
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

    const openCreateModal = (prefillDay?: number, prefillPeriod?: number) => {
        setEditing(null);
        setErrors({});
        setAssignmentId('none');

        const targetDay = prefillDay ?? timeSlotsConfig.active_days[0] ?? 1;
        const dayLessonSlots = lessonSlotsForDay(targetDay);
        const targetPeriod =
            prefillPeriod ?? dayLessonSlots[0]?.period_number ?? 1;
        const slotDef = dayLessonSlots.find(
            (s) => s.period_number === targetPeriod,
        );

        setClassId(
            selectedClassId
                ? String(selectedClassId)
                : classes[0]
                  ? String(classes[0].id)
                  : '',
        );
        setSubjectId(subjects[0] ? String(subjects[0].id) : '');
        setTeacherId(
            selectedTeacherId
                ? String(selectedTeacherId)
                : teachers[0]
                  ? String(teachers[0].id)
                  : '',
        );
        setDayOfWeek(String(targetDay));
        setSelectedPeriods([targetPeriod]);
        setPeriodNumber(String(targetPeriod));
        setStartTime(slotDef?.start_time ?? '07:30');
        setEndTime(slotDef?.end_time ?? '08:10');
        setRoom('');
        setOpenForm(true);
    };

    const openEditModal = (row: ScheduleRow) => {
        setEditing(row);
        setErrors({});
        setAssignmentId(
            row.teaching_assignment_id
                ? String(row.teaching_assignment_id)
                : 'none',
        );
        setClassId(String(row.class_id));
        setSubjectId(String(row.subject_id));
        setTeacherId(String(row.teacher_id));
        setDayOfWeek(String(row.day_of_week));
        setSelectedPeriods([row.period_number]);
        setPeriodNumber(String(row.period_number));
        setStartTime(row.start_time);
        setEndTime(row.end_time);
        setRoom(row.room ?? '');
        setOpenForm(true);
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

    const handleDayChange = (val: string) => {
        setDayOfWeek(val);
        const dayNum = Number(val);
        const slots = lessonSlotsForDay(dayNum);
        const validNums = slots
            .map((s) => s.period_number)
            .filter((n): n is number => n !== null);
        const filtered = selectedPeriods.filter((p) => validNums.includes(p));
        const nextPeriods =
            filtered.length > 0
                ? filtered
                : validNums[0]
                  ? [validNums[0]]
                  : [1];
        setSelectedPeriods(nextPeriods);
        const firstSlot = slots.find((s) => s.period_number === nextPeriods[0]);
        if (firstSlot) {
            setPeriodNumber(String(firstSlot.period_number ?? 1));
            setStartTime(firstSlot.start_time);
            setEndTime(firstSlot.end_time);
        }
    };

    const togglePeriodCheckbox = (pNum: number) => {
        setSelectedPeriods((prev) => {
            if (prev.includes(pNum)) {
                if (prev.length <= 1) return prev;
                return prev.filter((p) => p !== pNum);
            }
            return [...prev, pNum].sort((a, b) => a - b);
        });
    };

    // Real-time conflict & teacher availability check before saving
    const realtimeWarnings = useMemo(() => {
        const warnings: string[] = [];
        const dayNum = Number(dayOfWeek);
        const cId = Number(classId);
        const tId = Number(teacherId);
        const ignoreId = editing?.id ?? null;

        const teacher = teacherMap.get(tId);
        if (teacher && !teacher.available_days.includes(dayNum)) {
            const dayName =
                days.find((d) => d.value === dayNum)?.label ?? `Hari ${dayNum}`;
            warnings.push(
                `${teacher.nama} tidak tersedia mengajar pada hari ${dayName}.`,
            );
        }

        const slotsToCheck: {
            period_number: number;
            start_time: string;
            end_time: string;
        }[] = editing
            ? [
                  {
                      period_number: Number(periodNumber),
                      start_time: startTime,
                      end_time: endTime,
                  },
              ]
            : selectedPeriods
                  .map((p) => {
                      const def = lessonSlotsForDay(dayNum).find(
                          (s) => s.period_number === p,
                      );
                      return def
                          ? {
                                period_number: p,
                                start_time: def.start_time,
                                end_time: def.end_time,
                            }
                          : null;
                  })
                  .filter(
                      (
                          s,
                      ): s is {
                          period_number: number;
                          start_time: string;
                          end_time: string;
                      } => s !== null,
                  );

        for (const slot of slotsToCheck) {
            for (const occ of occupancy) {
                if (occ.id === ignoreId || occ.day_of_week !== dayNum) {
                    continue;
                }
                const overlaps =
                    occ.start_time < slot.end_time &&
                    occ.end_time > slot.start_time;
                if (!overlaps) continue;

                if (occ.class_id === cId) {
                    warnings.push(
                        `Bentrok kelas di Jam ke-${slot.period_number} (${slot.start_time}–${slot.end_time}): sudah ada ${occ.subject_name}.`,
                    );
                } else if (occ.teacher_id === tId) {
                    warnings.push(
                        `Bentrok guru di Jam ke-${slot.period_number} (${slot.start_time}–${slot.end_time}): guru sedang mengajar di ${occ.class_name}.`,
                    );
                }
            }
        }

        return Array.from(new Set(warnings));
    }, [
        dayOfWeek,
        classId,
        teacherId,
        editing,
        periodNumber,
        startTime,
        endTime,
        selectedPeriods,
        occupancy,
        teacherMap,
        days,
        timeSlotsConfig,
    ]);

    const handleSubmitForm = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedPeriodId) return;
        setSubmitting(true);
        setErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpenForm(false),
            onError: (errs: Record<string, string>) => setErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(
                `/academic/schedules/${editing.id}`,
                {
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
                options,
            );
            return;
        }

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
                period_numbers: selectedPeriods,
                room: room || null,
            },
            options,
        );
    };

    const filteredAssignmentsForModal = useMemo(() => {
        if (!selectedClassId) return assignments;
        const matching = assignments.filter(
            (a) => a.class_id === selectedClassId,
        );
        return matching.length > 0 ? matching : assignments;
    }, [assignments, selectedClassId]);

    const currentDayLessonSlots = lessonSlotsForDay(Number(dayOfWeek));

    // Map schedules by "day:period" for quick matrix lookup
    const schedulesByDayPeriod = useMemo(() => {
        const map = new Map<string, ScheduleRow[]>();
        for (const s of schedules) {
            const key = `${s.day_of_week}:${s.period_number}`;
            const list = map.get(key) ?? [];
            list.push(s);
            map.set(key, list);
        }
        return map;
    }, [schedules]);

    const printUrl = `/academic/schedules/print?period_id=${selectedPeriodId ?? ''}${selectedClassId ? `&class_id=${selectedClassId}` : ''}${selectedTeacherId ? `&teacher_id=${selectedTeacherId}` : ''}`;

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Jadwal Pelajaran — Akademik" />

            <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <CalendarClock className="h-6 w-6 text-primary" />
                        Jadwal Pelajaran Mingguan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Susun jadwal otomatis anti-bentrok atau klik langsung
                        pada grid matriks (termasuk profil jam khusus hari
                        Jumat).
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <a href={printUrl} target="_blank" rel="noreferrer">
                            <Printer className="mr-1.5 h-4 w-4" />
                            Cetak
                        </a>
                    </Button>
                    {canManage && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setOpenTimeSlots(true)}
                        >
                            <Clock className="mr-1.5 h-4 w-4" />
                            Slot Jam
                        </Button>
                    )}
                    {canManage && selectedPeriodId && (
                        <>
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => setOpenGenerate(true)}
                                disabled={assignments.length === 0}
                            >
                                <Sparkles className="mr-1.5 h-4 w-4 text-primary" />
                                Generate Otomatis
                            </Button>
                            <Button size="sm" onClick={() => openCreateModal()}>
                                <Plus className="mr-1.5 h-4 w-4" />
                                Tambah Slot
                            </Button>
                        </>
                    )}
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {generationResult && generationResult.unplaced.length > 0 && (
                <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-200">
                    <div className="mb-2 flex items-center gap-2 font-semibold">
                        <AlertTriangle className="h-4 w-4" />
                        Sisa JTM yang Belum Terplot Otomatis (
                        {generationResult.unplaced.length} Tugas Mengajar)
                    </div>
                    <ul className="list-disc space-y-1 pl-6">
                        {generationResult.unplaced.map((item, idx) => (
                            <li key={idx}>
                                <strong>
                                    {item.class_name} — {item.subject_name}
                                </strong>{' '}
                                ({item.teacher_name}): sisa{' '}
                                <strong>{item.remaining_jp} JP</strong> —{' '}
                                {item.reason}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {/* Baris Filter + Switcher Mode Tampilan */}
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                {!isStudent ? (
                    <div className="flex flex-wrap items-center gap-2.5">
                        <Select
                            value={
                                selectedPeriodId ? String(selectedPeriodId) : ''
                            }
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
                            <SelectTrigger className="w-[210px]">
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
                                selectedClassId
                                    ? String(selectedClassId)
                                    : 'all'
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
                            <SelectTrigger className="w-[170px]">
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
                            <SelectTrigger className="w-[200px]">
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
                ) : (
                    <div className="text-sm text-muted-foreground">
                        Jadwal pelajaran kelas Anda pada periode aktif.
                    </div>
                )}

                <div className="inline-flex self-start rounded-lg border bg-muted/40 p-1">
                    <button
                        type="button"
                        onClick={() => setViewMode('grid')}
                        className={`inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors ${
                            viewMode === 'grid'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <Grid3X3 className="h-3.5 w-3.5" />
                        Grid Matriks
                    </button>
                    <button
                        type="button"
                        onClick={() => setViewMode('cards')}
                        className={`inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors ${
                            viewMode === 'cards'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <LayoutList className="h-3.5 w-3.5" />
                        Kartu Harian
                    </button>
                </div>
            </div>

            {/* Mode 1: Grid Matriks Interaktif */}
            {viewMode === 'grid' && (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full min-w-[780px] border-collapse text-xs">
                        <thead>
                            <tr className="border-b bg-muted/60">
                                <th className="w-36 border-r px-3 py-2.5 text-left font-semibold">
                                    Jam / Waktu
                                </th>
                                {activeDaysList.map((day) => (
                                    <th
                                        key={day.value}
                                        className="border-r px-3 py-2.5 text-left font-semibold last:border-r-0"
                                    >
                                        <div className="flex items-center justify-between gap-1">
                                            <span>{day.label}</span>
                                            {day.value === 5 && (
                                                <Badge
                                                    variant="outline"
                                                    className="text-[10px] font-normal"
                                                >
                                                    Pendek
                                                </Badge>
                                            )}
                                        </div>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {timeSlotsConfig.regular_slots.map((slot, idx) => {
                                if (slot.type !== 'lesson') {
                                    return (
                                        <tr
                                            key={`non-${idx}`}
                                            className="bg-muted/35"
                                        >
                                            <td className="border-r px-3 py-2 font-medium text-muted-foreground">
                                                <div>{slot.label}</div>
                                                <div className="font-mono text-[10px]">
                                                    {slot.start_time}–
                                                    {slot.end_time}
                                                </div>
                                            </td>
                                            <td
                                                colSpan={activeDaysList.length}
                                                className="px-3 py-2 text-center text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                                            >
                                                {slot.label}
                                            </td>
                                        </tr>
                                    );
                                }

                                const pNum = slot.period_number ?? 1;

                                return (
                                    <tr key={`p-${pNum}`} className="align-top">
                                        <td className="border-r bg-muted/15 px-3 py-2.5">
                                            <div className="font-semibold text-foreground">
                                                {slot.label}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {slot.start_time}–
                                                {slot.end_time}
                                            </div>
                                        </td>

                                        {activeDaysList.map((day) => {
                                            const isFriday = day.value === 5;
                                            const fridaySlot = isFriday
                                                ? fridayLessonMap.get(pNum)
                                                : null;

                                            if (isFriday && !fridaySlot) {
                                                return (
                                                    <td
                                                        key={day.value}
                                                        className="border-r bg-muted/25 px-2.5 py-2.5 text-center text-[11px] text-muted-foreground/70 italic last:border-r-0"
                                                    >
                                                        Selesai (Jumat)
                                                    </td>
                                                );
                                            }

                                            const cellItems =
                                                schedulesByDayPeriod.get(
                                                    `${day.value}:${pNum}`,
                                                ) ?? [];

                                            return (
                                                <td
                                                    key={day.value}
                                                    className="group relative border-r p-1.5 last:border-r-0"
                                                >
                                                    {cellItems.length > 0 ? (
                                                        <div className="space-y-1.5">
                                                            {cellItems.map(
                                                                (item) => (
                                                                    <div
                                                                        key={
                                                                            item.id
                                                                        }
                                                                        className="rounded-lg border border-primary/20 bg-primary/[0.04] p-2 transition-colors hover:border-primary/40"
                                                                    >
                                                                        <div className="flex items-start justify-between gap-1">
                                                                            <p className="font-semibold text-foreground">
                                                                                {
                                                                                    item.subject_name
                                                                                }
                                                                            </p>
                                                                            {canManage && (
                                                                                <div className="flex shrink-0 items-center gap-0.5">
                                                                                    <button
                                                                                        type="button"
                                                                                        title="Edit slot"
                                                                                        onClick={() =>
                                                                                            openEditModal(
                                                                                                item,
                                                                                            )
                                                                                        }
                                                                                        className="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                                                                                    >
                                                                                        <Pencil className="h-3 w-3" />
                                                                                    </button>
                                                                                    <button
                                                                                        type="button"
                                                                                        title="Hapus slot"
                                                                                        onClick={() => {
                                                                                            if (
                                                                                                confirm(
                                                                                                    `Hapus jadwal ${item.subject_name} (${item.class_name})?`,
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
                                                                                        className="rounded p-0.5 text-destructive/80 hover:bg-destructive/10 hover:text-destructive"
                                                                                    >
                                                                                        <Trash2 className="h-3 w-3" />
                                                                                    </button>
                                                                                </div>
                                                                            )}
                                                                        </div>
                                                                        <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                                            {selectedClassId
                                                                                ? item.teacher_name
                                                                                : selectedTeacherId
                                                                                  ? `Kelas ${item.class_name}`
                                                                                  : `${item.class_name} • ${item.teacher_name}`}
                                                                        </p>
                                                                        <div className="mt-1 flex items-center justify-between gap-1 font-mono text-[10px] text-muted-foreground/85">
                                                                            <span>
                                                                                {
                                                                                    item.start_time
                                                                                }
                                                                                –
                                                                                {
                                                                                    item.end_time
                                                                                }
                                                                            </span>
                                                                            {item.room && (
                                                                                <span>
                                                                                    {
                                                                                        item.room
                                                                                    }
                                                                                </span>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                ),
                                                            )}
                                                        </div>
                                                    ) : canManage ? (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                openCreateModal(
                                                                    day.value,
                                                                    pNum,
                                                                )
                                                            }
                                                            className="flex min-h-[54px] w-full flex-col items-center justify-center rounded-md border border-dashed border-transparent text-muted-foreground/50 transition-colors hover:border-primary/40 hover:bg-primary/5 hover:text-primary"
                                                        >
                                                            <Plus className="h-3.5 w-3.5 opacity-0 transition-opacity group-hover:opacity-100" />
                                                            {isFriday &&
                                                                fridaySlot && (
                                                                    <span className="font-mono text-[10px] opacity-60">
                                                                        {
                                                                            fridaySlot.start_time
                                                                        }
                                                                        –
                                                                        {
                                                                            fridaySlot.end_time
                                                                        }
                                                                    </span>
                                                                )}
                                                        </button>
                                                    ) : (
                                                        <div className="min-h-[44px]" />
                                                    )}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Mode 2: Kartu per Hari */}
            {viewMode === 'cards' && (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {activeDaysList.map((day) => {
                        const dayItems = schedules.filter(
                            (s) => s.day_of_week === day.value,
                        );
                        return (
                            <div
                                key={day.value}
                                className="flex flex-col rounded-xl border bg-card"
                            >
                                <div className="flex items-center justify-between border-b px-4 py-3">
                                    <h2 className="font-semibold">
                                        {day.label}
                                    </h2>
                                    <Badge variant="outline">
                                        {dayItems.length} slot
                                    </Badge>
                                </div>
                                <div className="divide-y">
                                    {dayItems.length === 0 ? (
                                        <p className="px-4 py-6 text-center text-xs text-muted-foreground">
                                            Belum ada jadwal pada hari{' '}
                                            {day.label}.
                                        </p>
                                    ) : (
                                        dayItems.map((item) => (
                                            <div
                                                key={item.id}
                                                className="flex items-start justify-between gap-2 px-4 py-3"
                                            >
                                                <div className="space-y-0.5 text-sm">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <Badge
                                                            variant="secondary"
                                                            className="font-mono text-xs"
                                                        >
                                                            {item.start_time}–
                                                            {item.end_time}
                                                        </Badge>
                                                        <span className="text-xs text-muted-foreground">
                                                            Jam ke-
                                                            {item.period_number}
                                                        </span>
                                                        <Badge
                                                            variant="outline"
                                                            className="text-xs"
                                                        >
                                                            {item.class_name}
                                                        </Badge>
                                                    </div>
                                                    <p className="font-medium">
                                                        {item.subject_name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {item.teacher_name}
                                                        {item.room
                                                            ? ` • ${item.room}`
                                                            : ''}
                                                    </p>
                                                </div>
                                                {canManage && (
                                                    <div className="flex items-center gap-0.5">
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-8 w-8"
                                                            onClick={() =>
                                                                openEditModal(
                                                                    item,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-8 w-8"
                                                            onClick={() => {
                                                                if (
                                                                    confirm(
                                                                        `Hapus jadwal ${item.subject_name} (${item.class_name})?`,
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
                                                    </div>
                                                )}
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            {/* Modal Tambah / Edit Slot Jadwal */}
            <Dialog open={openForm} onOpenChange={setOpenForm}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Slot Jadwal Pelajaran'
                                : 'Tambah Slot Jadwal Pelajaran'}
                        </DialogTitle>
                        <DialogDescription>
                            Pilih tugas mengajar (menampilkan sisa JTM) lalu
                            tentukan hari dan jam pelajaran. Bentrok kelas,
                            guru, dan ketersediaan hari dicek otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmitForm} className="space-y-4">
                        {filteredAssignmentsForModal.length > 0 && (
                            <div className="space-y-1.5">
                                <Label>
                                    Ambil dari Tugas Mengajar (Disarankan)
                                </Label>
                                <Select
                                    value={assignmentId}
                                    onValueChange={handleAssignmentChange}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih tugas mengajar..." />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Input Manual —
                                        </SelectItem>
                                        {filteredAssignmentsForModal.map(
                                            (a) => {
                                                const remaining = Math.max(
                                                    0,
                                                    a.hours_per_week -
                                                        a.scheduled_hours,
                                                );
                                                return (
                                                    <SelectItem
                                                        key={a.id}
                                                        value={String(a.id)}
                                                    >
                                                        {a.label} [
                                                        {a.scheduled_hours}/
                                                        {a.hours_per_week} JP
                                                        {remaining === 0
                                                            ? ' ✓'
                                                            : ` • sisa ${remaining}`}
                                                        ]
                                                    </SelectItem>
                                                );
                                            },
                                        )}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kelas</Label>
                                <Select
                                    value={classId}
                                    onValueChange={setClassId}
                                >
                                    <SelectTrigger>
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

                            <div className="space-y-1.5">
                                <Label>Mata Pelajaran</Label>
                                <Select
                                    value={subjectId}
                                    onValueChange={setSubjectId}
                                >
                                    <SelectTrigger>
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

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Guru Pengampu</Label>
                                <Select
                                    value={teacherId}
                                    onValueChange={setTeacherId}
                                >
                                    <SelectTrigger>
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
                                <InputError message={errors.teacher_id} />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Hari</Label>
                                <Select
                                    value={dayOfWeek}
                                    onValueChange={handleDayChange}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {activeDaysList.map((d) => (
                                            <SelectItem
                                                key={d.value}
                                                value={String(d.value)}
                                            >
                                                {d.label}
                                                {d.value === 5
                                                    ? ' (Jadwal Pendek)'
                                                    : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {!editing ? (
                            <div className="space-y-2">
                                <Label>
                                    Pilih Jam Pelajaran (bisa centang beberapa
                                    JP sekaligus)
                                </Label>
                                <div className="grid max-h-40 grid-cols-2 gap-1.5 overflow-y-auto rounded-lg border p-2">
                                    {currentDayLessonSlots.map((slot) => {
                                        const pNum = slot.period_number ?? 1;
                                        const checked =
                                            selectedPeriods.includes(pNum);
                                        return (
                                            <label
                                                key={pNum}
                                                className={`flex cursor-pointer items-center justify-between gap-2 rounded-md border px-2.5 py-1.5 text-xs ${
                                                    checked
                                                        ? 'border-primary bg-primary/10 text-primary'
                                                        : 'border-border hover:bg-muted/50'
                                                }`}
                                            >
                                                <span className="flex items-center gap-2 font-medium">
                                                    <Checkbox
                                                        checked={checked}
                                                        onCheckedChange={() =>
                                                            togglePeriodCheckbox(
                                                                pNum,
                                                            )
                                                        }
                                                    />
                                                    {slot.label}
                                                </span>
                                                <span className="font-mono text-[10px] text-muted-foreground">
                                                    {slot.start_time}–
                                                    {slot.end_time}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                                <InputError message={errors.period_numbers} />
                                <InputError message={errors.start_time} />
                            </div>
                        ) : (
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="edit_period">Jam Ke-</Label>
                                    <Input
                                        id="edit_period"
                                        type="number"
                                        min={1}
                                        max={16}
                                        value={periodNumber}
                                        onChange={(e) =>
                                            setPeriodNumber(e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="edit_start">Mulai</Label>
                                    <Input
                                        id="edit_start"
                                        type="time"
                                        value={startTime}
                                        onChange={(e) =>
                                            setStartTime(e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="edit_end">Selesai</Label>
                                    <Input
                                        id="edit_end"
                                        type="time"
                                        value={endTime}
                                        onChange={(e) =>
                                            setEndTime(e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div className="sm:col-span-3">
                                    <InputError message={errors.start_time} />
                                    <InputError message={errors.end_time} />
                                </div>
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="room">Ruangan (Opsional)</Label>
                            <Input
                                id="room"
                                value={room}
                                onChange={(e) => setRoom(e.target.value)}
                                placeholder="Misal: R. 7A / Lab IPA"
                            />
                        </div>

                        {realtimeWarnings.length > 0 && (
                            <div className="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive">
                                <p className="mb-1 flex items-center gap-1.5 font-semibold">
                                    <AlertTriangle className="h-4 w-4" />
                                    Peringatan Bentrok / Ketersediaan:
                                </p>
                                <ul className="list-disc space-y-0.5 pl-5">
                                    {realtimeWarnings.map((w, idx) => (
                                        <li key={idx}>{w}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpenForm(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    submitting || realtimeWarnings.length > 0
                                }
                            >
                                {submitting
                                    ? 'Menyimpan...'
                                    : editing
                                      ? 'Simpan Perubahan'
                                      : `Simpan (${selectedPeriods.length} JP)`}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Pengaturan Slot Jam */}
            <TimeSlotSettingsDialog
                open={openTimeSlots}
                onOpenChange={setOpenTimeSlots}
                config={timeSlotsConfig}
                days={days}
            />

            {/* Modal Generate Otomatis */}
            {selectedPeriodId && (
                <AutoGenerateScheduleDialog
                    open={openGenerate}
                    onOpenChange={setOpenGenerate}
                    periodId={selectedPeriodId}
                    assignmentsCount={assignments.length}
                    existingSchedulesCount={occupancy.length}
                />
            )}
        </div>
    );
}

LessonSchedulesPage.layout = { breadcrumbs };

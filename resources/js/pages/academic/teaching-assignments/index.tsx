import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    BookOpenCheck,
    CalendarCheck,
    Copy,
    Download,
    FileSpreadsheet,
    Grid3X3,
    Layers,
    Pencil,
    Plus,
    Save,
    Trash2,
    Upload,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import InputError from '@/components/input-error';
import { DataTable } from '@/components/school/data-table';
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

type AssignmentRow = {
    id: number;
    academic_period_id: number;
    class_id: number;
    class_name: string;
    subject_id: number;
    subject_name: string;
    subject_code: string;
    teacher_id: number;
    teacher_name: string;
    hours_per_week: number;
    notes: string | null;
};

type JtmRow = {
    teacher_id: number;
    teacher_name: string;
    total_hours: number;
    classes_count: number;
};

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
    nip: string | null;
    available_days: number[];
};
type DayOption = { value: number; label: string };

type ExcelPreviewRow = {
    class_id: number;
    class_name: string;
    subject_id: number;
    subject_code: string;
    subject_name: string;
    teacher_id: number;
    teacher_name: string;
    hours_per_week: number;
    notes: string | null;
    action: 'create' | 'update';
};

type ExcelPreviewResponse = {
    total: number;
    valid_count: number;
    error_count: number;
    valid_rows: ExcelPreviewRow[];
    error_rows: {
        row: number;
        errors: string[];
        raw: Record<string, string>;
    }[];
};

type Props = {
    assignments: AssignmentRow[];
    jtmSummary: JtmRow[];
    periods: PeriodOption[];
    selectedPeriodId: number | null;
    classes: ClassOption[];
    subjects: SubjectOption[];
    teachers: TeacherOption[];
    days: DayOption[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/teaching-assignments' },
    { title: 'Tugas Mengajar', href: '/academic/teaching-assignments' },
];

const SHORT_DAY_LABELS: Record<number, string> = {
    1: 'Sen',
    2: 'Sel',
    3: 'Rab',
    4: 'Kam',
    5: 'Jum',
    6: 'Sab',
};

function getCsrfToken(): string {
    return (
        document
            .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? ''
    );
}

export default function TeachingAssignmentsPage({
    assignments,
    jtmSummary,
    periods,
    selectedPeriodId,
    classes,
    subjects,
    teachers,
    days,
    canManage,
    status,
}: Props) {
    const [activeTab, setActiveTab] = useState<
        'assignments' | 'jtm' | 'availability'
    >('assignments');

    // Filter state
    const [filterClassId, setFilterClassId] = useState<string>('all');
    const [filterTeacherId, setFilterTeacherId] = useState<string>('all');

    // Create/Edit/Bulk modal
    const [openForm, setOpenForm] = useState(false);
    const [editing, setEditing] = useState<AssignmentRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [selectedClassIds, setSelectedClassIds] = useState<number[]>([]);
    const [subjectId, setSubjectId] = useState(
        subjects[0] ? String(subjects[0].id) : '',
    );
    const [teacherId, setTeacherId] = useState(
        teachers[0] ? String(teachers[0].id) : '',
    );
    const [hours, setHours] = useState('2');
    const [notes, setNotes] = useState('');
    const [overwriteBulk, setOverwriteBulk] = useState(false);

    // Batch matrix per kelas modal
    const [openMatrix, setOpenMatrix] = useState(false);
    const [matrixClassId, setMatrixClassId] = useState(
        classes[0] ? String(classes[0].id) : '',
    );
    const [matrixRows, setMatrixRows] = useState<
        Record<number, { teacher_id: string; hours_per_week: string }>
    >({});
    const [matrixSubmitting, setMatrixSubmitting] = useState(false);

    // Copy period modal
    const [openCopy, setOpenCopy] = useState(false);
    const [sourcePeriodId, setSourcePeriodId] = useState('');
    const [copyOverwrite, setCopyOverwrite] = useState(false);
    const [copySubmitting, setCopySubmitting] = useState(false);

    // Excel modal
    const [openExcel, setOpenExcel] = useState(false);
    const [excelLoading, setExcelLoading] = useState(false);
    const [excelCommitting, setExcelCommitting] = useState(false);
    const [excelError, setExcelError] = useState<string | null>(null);
    const [excelMessage, setExcelMessage] = useState<string | null>(null);
    const [excelPreview, setExcelPreview] =
        useState<ExcelPreviewResponse | null>(null);

    // Teacher availability local draft state
    const [availabilityDrafts, setAvailabilityDrafts] = useState<
        Record<number, number[]>
    >({});
    const [savingAvailabilityId, setSavingAvailabilityId] = useState<
        number | null
    >(null);

    const uniqueTingkat = useMemo(
        () => Array.from(new Set(classes.map((c) => c.tingkat))),
        [classes],
    );

    const teacherMap = useMemo(() => {
        const map = new Map<number, TeacherOption>();
        for (const t of teachers) {
            map.set(t.id, t);
        }
        return map;
    }, [teachers]);

    const filteredAssignments = useMemo(() => {
        return assignments.filter((row) => {
            if (
                filterClassId !== 'all' &&
                String(row.class_id) !== filterClassId
            ) {
                return false;
            }
            if (
                filterTeacherId !== 'all' &&
                String(row.teacher_id) !== filterTeacherId
            ) {
                return false;
            }
            return true;
        });
    }, [assignments, filterClassId, filterTeacherId]);

    const openCreateBulk = () => {
        setEditing(null);
        setSelectedClassIds(classes[0] ? [classes[0].id] : []);
        setSubjectId(subjects[0] ? String(subjects[0].id) : '');
        setTeacherId(teachers[0] ? String(teachers[0].id) : '');
        setHours('2');
        setNotes('');
        setOverwriteBulk(false);
        setErrors({});
        setOpenForm(true);
    };

    const openEdit = (row: AssignmentRow) => {
        setEditing(row);
        setSelectedClassIds([row.class_id]);
        setSubjectId(String(row.subject_id));
        setTeacherId(String(row.teacher_id));
        setHours(String(row.hours_per_week));
        setNotes(row.notes ?? '');
        setErrors({});
        setOpenForm(true);
    };

    const toggleClassSelection = (id: number) => {
        setSelectedClassIds((prev) =>
            prev.includes(id)
                ? prev.filter((item) => item !== id)
                : [...prev, id],
        );
    };

    const selectAllClasses = () => {
        setSelectedClassIds(classes.map((c) => c.id));
    };

    const selectByTingkat = (tingkat: string) => {
        const ids = classes
            .filter((c) => c.tingkat === tingkat)
            .map((c) => c.id);
        setSelectedClassIds((prev) => {
            const allSelected = ids.every((id) => prev.includes(id));
            if (allSelected) {
                return prev.filter((id) => !ids.includes(id));
            }
            return Array.from(new Set([...prev, ...ids]));
        });
    };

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
                `/academic/teaching-assignments/${editing.id}`,
                {
                    teacher_id: Number(teacherId),
                    hours_per_week: Number(hours),
                    notes: notes || null,
                },
                options,
            );
            return;
        }

        if (selectedClassIds.length === 1 && !overwriteBulk) {
            router.post(
                '/academic/teaching-assignments',
                {
                    academic_period_id: selectedPeriodId,
                    class_id: selectedClassIds[0],
                    subject_id: Number(subjectId),
                    teacher_id: Number(teacherId),
                    hours_per_week: Number(hours),
                    notes: notes || null,
                },
                options,
            );
            return;
        }

        router.post(
            '/academic/teaching-assignments/bulk',
            {
                academic_period_id: selectedPeriodId,
                class_ids: selectedClassIds,
                subject_id: Number(subjectId),
                teacher_id: Number(teacherId),
                hours_per_week: Number(hours),
                notes: notes || null,
                overwrite: overwriteBulk,
            },
            options,
        );
    };

    const hydrateMatrixForClass = (clsIdStr: string) => {
        const clsId = Number(clsIdStr);
        const existingMap = new Map<number, AssignmentRow>();
        for (const a of assignments) {
            if (a.class_id === clsId) {
                existingMap.set(a.subject_id, a);
            }
        }

        const next: Record<
            number,
            { teacher_id: string; hours_per_week: string }
        > = {};
        for (const s of subjects) {
            const found = existingMap.get(s.id);
            next[s.id] = {
                teacher_id: found ? String(found.teacher_id) : 'none',
                hours_per_week: found ? String(found.hours_per_week) : '2',
            };
        }
        setMatrixRows(next);
    };

    const openClassMatrixModal = () => {
        const defaultClass =
            filterClassId !== 'all'
                ? filterClassId
                : classes[0]
                  ? String(classes[0].id)
                  : '';
        setMatrixClassId(defaultClass);
        if (defaultClass) {
            hydrateMatrixForClass(defaultClass);
        }
        setOpenMatrix(true);
    };

    const handleSubmitMatrix = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedPeriodId || !matrixClassId) return;

        const items = subjects
            .map((s) => {
                const row = matrixRows[s.id];
                const tId =
                    row && row.teacher_id !== 'none'
                        ? Number(row.teacher_id)
                        : null;
                return {
                    subject_id: s.id,
                    teacher_id: tId,
                    hours_per_week: row ? Number(row.hours_per_week) || 2 : 2,
                };
            })
            .filter((item) => item.teacher_id !== null);

        if (items.length === 0) {
            return;
        }

        setMatrixSubmitting(true);
        router.post(
            '/academic/teaching-assignments/class-matrix',
            {
                academic_period_id: selectedPeriodId,
                class_id: Number(matrixClassId),
                items,
            },
            {
                preserveScroll: true,
                onSuccess: () => setOpenMatrix(false),
                onFinish: () => setMatrixSubmitting(false),
            },
        );
    };

    const otherPeriods = useMemo(
        () => periods.filter((p) => p.id !== selectedPeriodId),
        [periods, selectedPeriodId],
    );

    const openCopyModal = () => {
        setSourcePeriodId(otherPeriods[0] ? String(otherPeriods[0].id) : '');
        setCopyOverwrite(false);
        setOpenCopy(true);
    };

    const handleSubmitCopy = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedPeriodId || !sourcePeriodId) return;

        setCopySubmitting(true);
        router.post(
            '/academic/teaching-assignments/copy-period',
            {
                source_period_id: Number(sourcePeriodId),
                target_period_id: selectedPeriodId,
                overwrite: copyOverwrite,
            },
            {
                preserveScroll: true,
                onSuccess: () => setOpenCopy(false),
                onFinish: () => setCopySubmitting(false),
            },
        );
    };

    const handleExcelFileChange = async (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file || !selectedPeriodId) return;

        setExcelLoading(true);
        setExcelError(null);
        setExcelMessage(null);
        setExcelPreview(null);

        try {
            const formData = new FormData();
            formData.append('period_id', String(selectedPeriodId));
            formData.append('file', file);

            const res = await fetch(
                '/academic/teaching-assignments/excel/preview',
                {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: formData,
                },
            );

            if (!res.ok) {
                const payload = await res.json().catch(() => null);
                setExcelError(
                    payload?.message ??
                        'Gagal membaca file Excel. Pastikan format .xlsx valid.',
                );
                return;
            }

            const json = (await res.json()) as ExcelPreviewResponse;
            setExcelPreview(json);
        } catch {
            setExcelError('Terjadi kesalahan jaringan saat membaca file.');
        } finally {
            setExcelLoading(false);
            e.target.value = '';
        }
    };

    const handleExcelCommit = async () => {
        if (
            !selectedPeriodId ||
            !excelPreview ||
            excelPreview.valid_rows.length === 0
        ) {
            return;
        }

        setExcelCommitting(true);
        setExcelError(null);

        try {
            const res = await fetch(
                '/academic/teaching-assignments/excel/commit',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        period_id: selectedPeriodId,
                        rows: excelPreview.valid_rows,
                    }),
                },
            );

            if (!res.ok) {
                const payload = await res.json().catch(() => null);
                setExcelError(
                    payload?.message ?? 'Gagal menyimpan data impor Excel.',
                );
                return;
            }

            const json = (await res.json()) as { message: string };
            setExcelMessage(json.message);
            setExcelPreview(null);
            router.reload({ only: ['assignments', 'jtmSummary'] });
        } catch {
            setExcelError('Terjadi kesalahan jaringan saat menyimpan impor.');
        } finally {
            setExcelCommitting(false);
        }
    };

    const getTeacherDays = (teacher: TeacherOption): number[] => {
        return availabilityDrafts[teacher.id] ?? teacher.available_days;
    };

    const toggleTeacherDay = (teacher: TeacherOption, dayValue: number) => {
        const current = getTeacherDays(teacher);
        const exists = current.includes(dayValue);
        if (exists && current.length <= 1) {
            return;
        }
        const next = exists
            ? current.filter((d) => d !== dayValue)
            : [...current, dayValue].sort((a, b) => a - b);

        setAvailabilityDrafts((prev) => ({
            ...prev,
            [teacher.id]: next,
        }));
    };

    const isAvailabilityDirty = (teacher: TeacherOption): boolean => {
        const draft = availabilityDrafts[teacher.id];
        if (!draft) return false;
        if (draft.length !== teacher.available_days.length) return true;
        return draft.some((d, idx) => d !== teacher.available_days[idx]);
    };

    const saveTeacherAvailability = (teacher: TeacherOption) => {
        const draft = getTeacherDays(teacher);
        setSavingAvailabilityId(teacher.id);
        router.put(
            `/academic/teaching-assignments/teacher-availability/${teacher.id}`,
            { available_days: draft },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setAvailabilityDrafts((prev) => {
                        const copy = { ...prev };
                        delete copy[teacher.id];
                        return copy;
                    });
                },
                onFinish: () => setSavingAvailabilityId(null),
            },
        );
    };

    const columns: ColumnDef<AssignmentRow>[] = [
        {
            accessorKey: 'class_name',
            header: 'Kelas / Rombel',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.class_name}</Badge>
            ),
        },
        {
            accessorKey: 'subject_name',
            header: 'Mata Pelajaran',
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">
                        {row.original.subject_name}
                    </div>
                    <div className="font-mono text-xs text-muted-foreground">
                        {row.original.subject_code}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'teacher_name',
            header: 'Guru Pengampu',
            cell: ({ row }) => {
                const t = teacherMap.get(row.original.teacher_id);
                const limitedDays =
                    t && t.available_days.length < days.length
                        ? t.available_days
                              .map((d) => SHORT_DAY_LABELS[d] ?? d)
                              .join(', ')
                        : null;
                return (
                    <div>
                        <div className="font-medium">
                            {row.original.teacher_name}
                        </div>
                        {limitedDays && (
                            <div className="text-xs text-amber-700 dark:text-amber-400">
                                Tersedia: {limitedDays}
                            </div>
                        )}
                    </div>
                );
            },
        },
        {
            accessorKey: 'hours_per_week',
            header: 'JTM / Minggu',
            cell: ({ row }) => (
                <Badge variant="secondary">
                    {row.original.hours_per_week} JP
                </Badge>
            ),
        },
        ...(canManage
            ? [
                  {
                      id: 'actions',
                      header: 'Aksi',
                      cell: ({ row }: { row: { original: AssignmentRow } }) => (
                          <div className="flex items-center gap-1">
                              <Button
                                  size="icon"
                                  variant="ghost"
                                  onClick={() => openEdit(row.original)}
                              >
                                  <Pencil className="h-4 w-4" />
                              </Button>
                              <Button
                                  size="icon"
                                  variant="ghost"
                                  onClick={() => {
                                      if (
                                          confirm(
                                              `Hapus tugas mengajar ${row.original.subject_name} di ${row.original.class_name}?`,
                                          )
                                      ) {
                                          router.delete(
                                              `/academic/teaching-assignments/${row.original.id}`,
                                              { preserveScroll: true },
                                          );
                                      }
                                  }}
                              >
                                  <Trash2 className="h-4 w-4 text-destructive" />
                              </Button>
                          </div>
                      ),
                  } satisfies ColumnDef<AssignmentRow>,
              ]
            : []),
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Pembagian Tugas Mengajar — Akademik" />

            <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BookOpenCheck className="h-6 w-6 text-primary" />
                        Pembagian Tugas Mengajar (JTM)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Tetapkan guru pengampu per kelas secara massal, impor
                        Excel, salin periode, dan atur hari ketersediaan guru.
                    </p>
                </div>

                {canManage && selectedPeriodId && (
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => {
                                setExcelError(null);
                                setExcelMessage(null);
                                setExcelPreview(null);
                                setOpenExcel(true);
                            }}
                        >
                            <FileSpreadsheet className="mr-1.5 h-4 w-4" />
                            Excel
                        </Button>
                        {otherPeriods.length > 0 && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={openCopyModal}
                            >
                                <Copy className="mr-1.5 h-4 w-4" />
                                Salin Periode
                            </Button>
                        )}
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={openClassMatrixModal}
                            disabled={
                                classes.length === 0 || subjects.length === 0
                            }
                        >
                            <Grid3X3 className="mr-1.5 h-4 w-4" />
                            Isi per Kelas
                        </Button>
                        <Button
                            size="sm"
                            onClick={openCreateBulk}
                            disabled={
                                classes.length === 0 ||
                                subjects.length === 0 ||
                                teachers.length === 0
                            }
                        >
                            <Plus className="mr-1.5 h-4 w-4" />
                            Tambah / Multi-Kelas
                        </Button>
                    </div>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {/* Baris Filter Periode + Switcher Tab */}
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div className="inline-flex rounded-lg border bg-muted/40 p-1">
                    <button
                        type="button"
                        onClick={() => setActiveTab('assignments')}
                        className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                            activeTab === 'assignments'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <Layers className="h-4 w-4" />
                        Daftar Tugas ({assignments.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('jtm')}
                        className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                            activeTab === 'jtm'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <BookOpenCheck className="h-4 w-4" />
                        Rekap JTM ({jtmSummary.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('availability')}
                        className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
                            activeTab === 'availability'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        <CalendarCheck className="h-4 w-4" />
                        Ketersediaan Guru
                    </button>
                </div>

                <Select
                    value={selectedPeriodId ? String(selectedPeriodId) : ''}
                    onValueChange={(val) =>
                        router.get(
                            '/academic/teaching-assignments',
                            { period_id: val },
                            { preserveState: true, replace: true },
                        )
                    }
                >
                    <SelectTrigger className="w-full sm:w-[240px]">
                        <SelectValue placeholder="Pilih Periode Akademik" />
                    </SelectTrigger>
                    <SelectContent>
                        {periods.map((p) => (
                            <SelectItem key={p.id} value={String(p.id)}>
                                {p.tahun_ajaran} ({p.semester})
                                {p.is_active ? ' ★' : ''}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            {/* Tab 1: Daftar Tugas Mengajar */}
            {activeTab === 'assignments' && (
                <div className="space-y-4">
                    <div className="flex flex-wrap items-center gap-3">
                        <Select
                            value={filterClassId}
                            onValueChange={setFilterClassId}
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
                            value={filterTeacherId}
                            onValueChange={setFilterTeacherId}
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

                        {(filterClassId !== 'all' ||
                            filterTeacherId !== 'all') && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => {
                                    setFilterClassId('all');
                                    setFilterTeacherId('all');
                                }}
                            >
                                Reset Filter
                            </Button>
                        )}
                    </div>

                    <DataTable
                        columns={columns}
                        data={filteredAssignments}
                        searchPlaceholder="Cari kelas, mapel, atau guru..."
                    />
                </div>
            )}

            {/* Tab 2: Rekap JTM Lengkap */}
            {activeTab === 'jtm' && (
                <div className="space-y-4">
                    {jtmSummary.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            Belum ada pembagian tugas mengajar pada periode ini.
                        </div>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {jtmSummary.map((row) => {
                                const t = teacherMap.get(row.teacher_id);
                                return (
                                    <div
                                        key={row.teacher_id}
                                        className="rounded-xl border bg-card p-4"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <p className="truncate text-sm font-semibold">
                                                {row.teacher_name}
                                            </p>
                                            <Badge variant="secondary">
                                                {row.total_hours} JP
                                            </Badge>
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Mengampu {row.classes_count} kelas
                                        </p>
                                        {t && (
                                            <div className="mt-3 flex flex-wrap gap-1">
                                                {days.map((d) => {
                                                    const avail =
                                                        t.available_days.includes(
                                                            d.value,
                                                        );
                                                    return (
                                                        <span
                                                            key={d.value}
                                                            className={`rounded px-1.5 py-0.5 text-[10px] font-medium ${
                                                                avail
                                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                                                    : 'bg-muted text-muted-foreground/50 line-through'
                                                            }`}
                                                        >
                                                            {SHORT_DAY_LABELS[
                                                                d.value
                                                            ] ?? d.label}
                                                        </span>
                                                    );
                                                })}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            )}

            {/* Tab 3: Hari Ketersediaan Guru */}
            {activeTab === 'availability' && (
                <div className="rounded-xl border bg-card">
                    <div className="border-b px-4 py-3">
                        <h2 className="text-sm font-semibold">
                            Hari Ketersediaan Mengajar Guru
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            Tandai hari guru bisa hadir mengajar (sangat berguna
                            untuk guru tidak tetap/honorer). Generator Jadwal
                            Otomatis tidak akan menempatkan guru di hari yang
                            dinonaktifkan.
                        </p>
                    </div>
                    <div className="divide-y">
                        {teachers.map((teacher) => {
                            const currentDays = getTeacherDays(teacher);
                            const dirty = isAvailabilityDirty(teacher);
                            const saving = savingAvailabilityId === teacher.id;

                            return (
                                <div
                                    key={teacher.id}
                                    className="flex flex-col justify-between gap-3 px-4 py-3 sm:flex-row sm:items-center"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {teacher.nama}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {currentDays.length === days.length
                                                ? 'Tersedia semua hari aktif'
                                                : `Tersedia ${currentDays.length} hari/minggu`}
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        <div className="flex flex-wrap gap-1">
                                            {days.map((d) => {
                                                const active =
                                                    currentDays.includes(
                                                        d.value,
                                                    );
                                                return (
                                                    <button
                                                        key={d.value}
                                                        type="button"
                                                        disabled={!canManage}
                                                        onClick={() =>
                                                            toggleTeacherDay(
                                                                teacher,
                                                                d.value,
                                                            )
                                                        }
                                                        className={`rounded-md border px-2.5 py-1 text-xs font-medium transition-colors ${
                                                            active
                                                                ? 'border-primary bg-primary text-primary-foreground'
                                                                : 'border-border bg-background text-muted-foreground hover:bg-muted'
                                                        } disabled:cursor-default disabled:opacity-75`}
                                                    >
                                                        {SHORT_DAY_LABELS[
                                                            d.value
                                                        ] ?? d.label}
                                                    </button>
                                                );
                                            })}
                                        </div>

                                        {canManage && (
                                            <Button
                                                size="sm"
                                                variant={
                                                    dirty
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                disabled={!dirty || saving}
                                                onClick={() =>
                                                    saveTeacherAvailability(
                                                        teacher,
                                                    )
                                                }
                                            >
                                                <Save className="mr-1 h-3.5 w-3.5" />
                                                {saving
                                                    ? 'Menyimpan...'
                                                    : 'Simpan'}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* Modal 1: Tambah Multi-Kelas / Edit Tugas Mengajar */}
            <Dialog open={openForm} onOpenChange={setOpenForm}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Tugas Mengajar'
                                : 'Tambah Tugas Mengajar (Multi-Kelas)'}
                        </DialogTitle>
                        <DialogDescription>
                            {editing
                                ? `Ubah guru pengampu atau JTM untuk ${editing.subject_name} di kelas ${editing.class_name}.`
                                : 'Pilih 1 mata pelajaran, guru pengampu, JTM, lalu centang satu atau banyak kelas sekaligus.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmitForm} className="space-y-4">
                        {!editing && (
                            <div className="space-y-2">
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
                                                {s.nama} ({s.kode})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.subject_id} />
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-2 sm:col-span-2">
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

                            <div className="space-y-2">
                                <Label htmlFor="hours_per_week">
                                    JTM / Minggu
                                </Label>
                                <Input
                                    id="hours_per_week"
                                    type="number"
                                    min={1}
                                    max={40}
                                    value={hours}
                                    onChange={(e) => setHours(e.target.value)}
                                    required
                                />
                                <InputError message={errors.hours_per_week} />
                            </div>
                        </div>

                        {!editing && (
                            <div className="space-y-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <Label>
                                        Pilih Kelas ({selectedClassIds.length}{' '}
                                        dipilih)
                                    </Label>
                                    <div className="flex flex-wrap gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="h-6 px-2 text-xs"
                                            onClick={selectAllClasses}
                                        >
                                            Semua
                                        </Button>
                                        {uniqueTingkat.map((t) => (
                                            <Button
                                                key={t}
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                className="h-6 px-2 text-xs"
                                                onClick={() =>
                                                    selectByTingkat(t)
                                                }
                                            >
                                                Tingkat {t}
                                            </Button>
                                        ))}
                                        {selectedClassIds.length > 0 && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                className="h-6 px-2 text-xs"
                                                onClick={() =>
                                                    setSelectedClassIds([])
                                                }
                                            >
                                                Kosongkan
                                            </Button>
                                        )}
                                    </div>
                                </div>

                                <div className="grid max-h-40 grid-cols-3 gap-2 overflow-y-auto rounded-lg border p-2.5 sm:grid-cols-4">
                                    {classes.map((c) => {
                                        const checked =
                                            selectedClassIds.includes(c.id);
                                        return (
                                            <label
                                                key={c.id}
                                                className={`flex cursor-pointer items-center gap-2 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors ${
                                                    checked
                                                        ? 'border-primary bg-primary/10 text-primary'
                                                        : 'border-border hover:bg-muted/50'
                                                }`}
                                            >
                                                <Checkbox
                                                    checked={checked}
                                                    onCheckedChange={() =>
                                                        toggleClassSelection(
                                                            c.id,
                                                        )
                                                    }
                                                />
                                                <span className="truncate">
                                                    {c.nama}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                                <InputError message={errors.class_ids} />

                                <label className="flex items-center gap-2 pt-1 text-xs text-muted-foreground">
                                    <Checkbox
                                        checked={overwriteBulk}
                                        onCheckedChange={(v) =>
                                            setOverwriteBulk(v === true)
                                        }
                                    />
                                    Timpa jika mapel sudah memiliki guru di
                                    kelas terpilih
                                </label>
                            </div>
                        )}

                        <div className="space-y-2">
                            <Label htmlFor="notes">Catatan (Opsional)</Label>
                            <Input
                                id="notes"
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                                placeholder="Misal: Kelas praktikum / paralel"
                            />
                        </div>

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
                                    submitting ||
                                    (!editing && selectedClassIds.length === 0)
                                }
                            >
                                {submitting
                                    ? 'Menyimpan...'
                                    : editing
                                      ? 'Simpan Perubahan'
                                      : `Simpan (${selectedClassIds.length} Kelas)`}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal 2: Isi Cepat Batch per Kelas */}
            <Dialog open={openMatrix} onOpenChange={setOpenMatrix}>
                <DialogContent className="max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>Isi Cepat per Kelas (Batch)</DialogTitle>
                        <DialogDescription>
                            Pilih satu kelas, tentukan guru pengampu & JTM untuk
                            semua mata pelajaran sekaligus, lalu simpan dalam
                            satu klik.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmitMatrix} className="space-y-4">
                        <div className="flex items-center gap-3">
                            <Label className="shrink-0">Kelas Tujuan:</Label>
                            <Select
                                value={matrixClassId}
                                onValueChange={(val) => {
                                    setMatrixClassId(val);
                                    hydrateMatrixForClass(val);
                                }}
                            >
                                <SelectTrigger className="w-[220px]">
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

                        <div className="max-h-[52vh] overflow-y-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="sticky top-0 bg-muted text-left text-xs uppercase">
                                    <tr>
                                        <th className="px-3 py-2">
                                            Mata Pelajaran
                                        </th>
                                        <th className="px-3 py-2">
                                            Guru Pengampu
                                        </th>
                                        <th className="w-24 px-3 py-2">JTM</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {subjects.map((subject) => {
                                        const row = matrixRows[subject.id] ?? {
                                            teacher_id: 'none',
                                            hours_per_week: '2',
                                        };
                                        return (
                                            <tr key={subject.id}>
                                                <td className="px-3 py-2">
                                                    <div className="font-medium">
                                                        {subject.nama}
                                                    </div>
                                                    <div className="font-mono text-[11px] text-muted-foreground">
                                                        {subject.kode}
                                                    </div>
                                                </td>
                                                <td className="px-3 py-2">
                                                    <Select
                                                        value={row.teacher_id}
                                                        onValueChange={(val) =>
                                                            setMatrixRows(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    [subject.id]:
                                                                        {
                                                                            ...row,
                                                                            teacher_id:
                                                                                val,
                                                                        },
                                                                }),
                                                            )
                                                        }
                                                    >
                                                        <SelectTrigger className="h-8 text-xs">
                                                            <SelectValue placeholder="— Belum diisi —" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="none">
                                                                — Lewati —
                                                            </SelectItem>
                                                            {teachers.map(
                                                                (t) => (
                                                                    <SelectItem
                                                                        key={
                                                                            t.id
                                                                        }
                                                                        value={String(
                                                                            t.id,
                                                                        )}
                                                                    >
                                                                        {t.nama}
                                                                    </SelectItem>
                                                                ),
                                                            )}
                                                        </SelectContent>
                                                    </Select>
                                                </td>
                                                <td className="px-3 py-2">
                                                    <Input
                                                        type="number"
                                                        min={1}
                                                        max={40}
                                                        className="h-8 text-xs"
                                                        value={
                                                            row.hours_per_week
                                                        }
                                                        disabled={
                                                            row.teacher_id ===
                                                            'none'
                                                        }
                                                        onChange={(e) =>
                                                            setMatrixRows(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    [subject.id]:
                                                                        {
                                                                            ...row,
                                                                            hours_per_week:
                                                                                e
                                                                                    .target
                                                                                    .value,
                                                                        },
                                                                }),
                                                            )
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpenMatrix(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={matrixSubmitting}>
                                {matrixSubmitting
                                    ? 'Menyimpan...'
                                    : 'Simpan Batch Kelas'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal 3: Salin dari Periode Sebelumnya */}
            <Dialog open={openCopy} onOpenChange={setOpenCopy}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Salin dari Periode Sebelumnya</DialogTitle>
                        <DialogDescription>
                            Salin seluruh pembagian tugas mengajar dari periode
                            lain ke periode yang sedang dipilih (dicocokkan
                            berdasarkan nama kelas).
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmitCopy} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Periode Asal</Label>
                            <Select
                                value={sourcePeriodId}
                                onValueChange={setSourcePeriodId}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih Periode Asal" />
                                </SelectTrigger>
                                <SelectContent>
                                    {otherPeriods.map((p) => (
                                        <SelectItem
                                            key={p.id}
                                            value={String(p.id)}
                                        >
                                            {p.tahun_ajaran} ({p.semester})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <label className="flex items-center gap-2 text-xs text-muted-foreground">
                            <Checkbox
                                checked={copyOverwrite}
                                onCheckedChange={(v) =>
                                    setCopyOverwrite(v === true)
                                }
                            />
                            Timpa tugas mengajar yang sudah ada di periode
                            tujuan
                        </label>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpenCopy(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={copySubmitting || !sourcePeriodId}
                            >
                                {copySubmitting
                                    ? 'Menyalin...'
                                    : 'Salin Sekarang'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal 4: Impor & Ekspor Excel */}
            <Dialog open={openExcel} onOpenChange={setOpenExcel}>
                <DialogContent className="max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            Impor & Ekspor Excel Tugas Mengajar
                        </DialogTitle>
                        <DialogDescription>
                            Unduh template .xlsx, isi data pembagian tugas
                            mengajar di Excel, lalu unggah untuk validasi dan
                            impor massal.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-4">
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={`/academic/teaching-assignments/excel/template?period_id=${selectedPeriodId ?? ''}`}
                                >
                                    <Download className="mr-1.5 h-4 w-4" />
                                    Unduh Template (.xlsx)
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={`/academic/teaching-assignments/excel/export?period_id=${selectedPeriodId ?? ''}`}
                                >
                                    <FileSpreadsheet className="mr-1.5 h-4 w-4" />
                                    Ekspor Data Saat Ini (.xlsx)
                                </a>
                            </Button>
                        </div>

                        <div className="rounded-lg border border-dashed p-4">
                            <Label
                                htmlFor="ta-excel-upload"
                                className="flex cursor-pointer flex-col items-center justify-center gap-2 text-center"
                            >
                                <Upload className="h-6 w-6 text-primary" />
                                <span className="text-sm font-medium">
                                    {excelLoading
                                        ? 'Memvalidasi file Excel...'
                                        : 'Pilih file .xlsx untuk pratinjau impor'}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    Kolom: kelas, kode_mapel / nama_mapel,
                                    nip_guru / nama_guru, jtm, catatan
                                </span>
                            </Label>
                            <input
                                id="ta-excel-upload"
                                type="file"
                                accept=".xlsx"
                                className="hidden"
                                disabled={excelLoading}
                                onChange={handleExcelFileChange}
                            />
                        </div>

                        {excelError && (
                            <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-3.5 py-2.5 text-xs text-destructive">
                                {excelError}
                            </div>
                        )}

                        {excelMessage && (
                            <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                                {excelMessage}
                            </div>
                        )}

                        {excelPreview && (
                            <div className="space-y-3">
                                <div className="flex flex-wrap gap-2 text-xs">
                                    <Badge variant="outline">
                                        Total Baris: {excelPreview.total}
                                    </Badge>
                                    <Badge variant="secondary">
                                        Valid: {excelPreview.valid_count}
                                    </Badge>
                                    {excelPreview.error_count > 0 && (
                                        <Badge variant="destructive">
                                            Error: {excelPreview.error_count}
                                        </Badge>
                                    )}
                                </div>

                                {excelPreview.error_rows.length > 0 && (
                                    <div className="max-h-36 overflow-y-auto rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-xs">
                                        <p className="mb-1.5 font-semibold text-destructive">
                                            Baris Bermasalah (tidak akan
                                            diimpor):
                                        </p>
                                        <ul className="space-y-1 text-destructive/90">
                                            {excelPreview.error_rows.map(
                                                (err) => (
                                                    <li key={err.row}>
                                                        <strong>
                                                            Baris {err.row}:
                                                        </strong>{' '}
                                                        {err.errors.join(' ')}
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    </div>
                                )}

                                {excelPreview.valid_rows.length > 0 && (
                                    <div className="max-h-44 overflow-y-auto rounded-lg border">
                                        <table className="w-full text-xs">
                                            <thead className="sticky top-0 bg-muted text-left">
                                                <tr>
                                                    <th className="px-2.5 py-1.5">
                                                        Kelas
                                                    </th>
                                                    <th className="px-2.5 py-1.5">
                                                        Mapel
                                                    </th>
                                                    <th className="px-2.5 py-1.5">
                                                        Guru
                                                    </th>
                                                    <th className="px-2.5 py-1.5">
                                                        JTM
                                                    </th>
                                                    <th className="px-2.5 py-1.5">
                                                        Status
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {excelPreview.valid_rows.map(
                                                    (r, idx) => (
                                                        <tr key={idx}>
                                                            <td className="px-2.5 py-1.5 font-medium">
                                                                {r.class_name}
                                                            </td>
                                                            <td className="px-2.5 py-1.5">
                                                                {r.subject_name}
                                                            </td>
                                                            <td className="px-2.5 py-1.5">
                                                                {r.teacher_name}
                                                            </td>
                                                            <td className="px-2.5 py-1.5">
                                                                {
                                                                    r.hours_per_week
                                                                }{' '}
                                                                JP
                                                            </td>
                                                            <td className="px-2.5 py-1.5">
                                                                <Badge
                                                                    variant={
                                                                        r.action ===
                                                                        'update'
                                                                            ? 'outline'
                                                                            : 'secondary'
                                                                    }
                                                                    className="text-[10px]"
                                                                >
                                                                    {r.action ===
                                                                    'update'
                                                                        ? 'Perbarui'
                                                                        : 'Baru'}
                                                                </Badge>
                                                            </td>
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpenExcel(false)}
                        >
                            Tutup
                        </Button>
                        {excelPreview && excelPreview.valid_rows.length > 0 && (
                            <Button
                                type="button"
                                disabled={excelCommitting}
                                onClick={handleExcelCommit}
                            >
                                {excelCommitting
                                    ? 'Mengimpor...'
                                    : `Impor ${excelPreview.valid_rows.length} Baris Valid`}
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

TeachingAssignmentsPage.layout = { breadcrumbs };

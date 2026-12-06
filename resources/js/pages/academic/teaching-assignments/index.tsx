import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { BookOpenCheck, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { DataTable } from '@/components/school/data-table';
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
type TeacherOption = { id: number; nama: string; nip: string | null };

type Props = {
    assignments: AssignmentRow[];
    jtmSummary: JtmRow[];
    periods: PeriodOption[];
    selectedPeriodId: number | null;
    classes: ClassOption[];
    subjects: SubjectOption[];
    teachers: TeacherOption[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/teaching-assignments' },
    { title: 'Tugas Mengajar', href: '/academic/teaching-assignments' },
];

export default function TeachingAssignmentsPage({
    assignments,
    jtmSummary,
    periods,
    selectedPeriodId,
    classes,
    subjects,
    teachers,
    canManage,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<AssignmentRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [classId, setClassId] = useState(
        classes[0] ? String(classes[0].id) : '',
    );
    const [subjectId, setSubjectId] = useState(
        subjects[0] ? String(subjects[0].id) : '',
    );
    const [teacherId, setTeacherId] = useState(
        teachers[0] ? String(teachers[0].id) : '',
    );
    const [hours, setHours] = useState('2');
    const [notes, setNotes] = useState('');

    const openCreate = () => {
        setEditing(null);
        setClassId(classes[0] ? String(classes[0].id) : '');
        setSubjectId(subjects[0] ? String(subjects[0].id) : '');
        setTeacherId(teachers[0] ? String(teachers[0].id) : '');
        setHours('2');
        setNotes('');
        setErrors({});
        setOpen(true);
    };

    const openEdit = (row: AssignmentRow) => {
        setEditing(row);
        setClassId(String(row.class_id));
        setSubjectId(String(row.subject_id));
        setTeacherId(String(row.teacher_id));
        setHours(String(row.hours_per_week));
        setNotes(row.notes ?? '');
        setErrors({});
        setOpen(true);
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedPeriodId) return;
        setSubmitting(true);
        setErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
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
        } else {
            router.post(
                '/academic/teaching-assignments',
                {
                    academic_period_id: selectedPeriodId,
                    class_id: Number(classId),
                    subject_id: Number(subjectId),
                    teacher_id: Number(teacherId),
                    hours_per_week: Number(hours),
                    notes: notes || null,
                },
                options,
            );
        }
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

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BookOpenCheck className="h-6 w-6 text-primary" />
                        Pembagian Tugas Mengajar (JTM)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Tetapkan guru pengampu mata pelajaran per kelas dan
                        pantau beban jam tatap muka mingguan.
                    </p>
                </div>
                {canManage && selectedPeriodId && (
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Tugas Mengajar
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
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
                    <SelectTrigger className="w-[240px]">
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

            {jtmSummary.length > 0 && (
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {jtmSummary.slice(0, 8).map((row) => (
                        <div
                            key={row.teacher_id}
                            className="rounded-xl border bg-card p-3.5"
                        >
                            <div className="truncate text-sm font-medium">
                                {row.teacher_name}
                            </div>
                            <div className="mt-1 flex items-center justify-between text-xs text-muted-foreground">
                                <span>{row.classes_count} kelas</span>
                                <Badge variant="secondary">
                                    {row.total_hours} JP / minggu
                                </Badge>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <DataTable
                columns={columns}
                data={assignments}
                searchPlaceholder="Cari mapel, kelas, atau guru..."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Tugas Mengajar'
                                : 'Tambah Tugas Mengajar'}
                        </DialogTitle>
                        <DialogDescription>
                            Satu mata pelajaran hanya memiliki satu guru
                            pengampu per kelas.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {!editing && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="min-w-0 space-y-1.5">
                                    <Label>Kelas / Rombel *</Label>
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
                                    <InputError message={errors.class_id} />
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
                                    <InputError message={errors.subject_id} />
                                </div>
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="min-w-0 space-y-1.5 sm:col-span-2">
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
                                <InputError message={errors.teacher_id} />
                            </div>
                            <div className="space-y-1.5">
                                <Label>JP / Minggu *</Label>
                                <Input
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

                        <div className="space-y-1.5">
                            <Label>Catatan (Opsional)</Label>
                            <Input
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

TeachingAssignmentsPage.layout = {
    breadcrumbs,
};

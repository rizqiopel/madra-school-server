import { zodResolver } from '@hookform/resolvers/zod';
import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { CheckCircle2, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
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
import {
    activate as activatePeriod,
    destroy as destroyPeriod,
    index as periodsIndex,
    store as storePeriod,
    update as updatePeriod,
} from '@/routes/master/academic-periods';
import type { BreadcrumbItem } from '@/types';

type AcademicPeriodItem = {
    id: number;
    tahun_ajaran: string;
    semester: 'Ganjil' | 'Genap';
    tanggal_mulai: string;
    tanggal_selesai: string;
    is_active: boolean;
    classes_count: number;
    enrollments_count: number;
};

type Props = {
    periods: AcademicPeriodItem[];
    status?: string;
};

const periodSchema = z.object({
    tahun_ajaran: z
        .string()
        .min(4, 'Tahun ajaran wajib diisi (mis. 2026/2027)'),
    semester: z.enum(['Ganjil', 'Genap']),
    tanggal_mulai: z.string().min(1, 'Tanggal mulai wajib diisi'),
    tanggal_selesai: z.string().min(1, 'Tanggal selesai wajib diisi'),
});

type PeriodFormValues = z.infer<typeof periodSchema>;

export default function AcademicPeriodsIndex({ periods, status }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<AcademicPeriodItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<PeriodFormValues>({
        resolver: zodResolver(periodSchema),
        defaultValues: {
            tahun_ajaran: '2026/2027',
            semester: 'Ganjil',
            tanggal_mulai: '2026-07-13',
            tanggal_selesai: '2026-12-19',
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({
            tahun_ajaran: '2026/2027',
            semester: 'Ganjil',
            tanggal_mulai: '2026-07-13',
            tanggal_selesai: '2026-12-19',
        });
        setOpen(true);
    };

    const openEdit = (item: AcademicPeriodItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            tahun_ajaran: item.tahun_ajaran,
            semester: item.semester,
            tanggal_mulai: item.tanggal_mulai,
            tanggal_selesai: item.tanggal_selesai,
        });
        setOpen(true);
    };

    const onSubmit = (values: PeriodFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updatePeriod.url(editing.id), values, options);
        } else {
            router.post(storePeriod.url(), values, options);
        }
    };

    const handleActivate = (item: AcademicPeriodItem) => {
        router.post(activatePeriod.url(item.id), {}, { preserveScroll: true });
    };

    const handleDelete = (item: AcademicPeriodItem) => {
        if (
            !window.confirm(
                `Hapus periode ${item.tahun_ajaran} (${item.semester})?`,
            )
        ) {
            return;
        }
        router.delete(destroyPeriod.url(item.id), { preserveScroll: true });
    };

    const columns: ColumnDef<AcademicPeriodItem>[] = [
        {
            accessorKey: 'tahun_ajaran',
            header: 'Tahun Ajaran',
            cell: ({ row }) => (
                <span className="font-medium">{row.original.tahun_ajaran}</span>
            ),
        },
        {
            accessorKey: 'semester',
            header: 'Semester',
        },
        {
            id: 'rentang',
            header: 'Rentang Tanggal',
            enableSorting: false,
            cell: ({ row }) => (
                <span className="font-mono text-xs text-muted-foreground">
                    {row.original.tanggal_mulai} s.d.{' '}
                    {row.original.tanggal_selesai}
                </span>
            ),
        },
        {
            accessorKey: 'classes_count',
            header: 'Kelas',
        },
        {
            accessorKey: 'is_active',
            header: 'Status',
            cell: ({ row }) =>
                row.original.is_active ? (
                    <Badge>Aktif</Badge>
                ) : (
                    <Badge variant="secondary">Nonaktif</Badge>
                ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    {!row.original.is_active && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => handleActivate(row.original)}
                        >
                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                            Aktifkan
                        </Button>
                    )}
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => openEdit(row.original)}
                        aria-label="Ubah"
                    >
                        <Pencil className="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => handleDelete(row.original)}
                        aria-label="Hapus"
                    >
                        <Trash2 className="h-4 w-4 text-destructive" />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Periode Akademik" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Periode Akademik
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola tahun ajaran &amp; semester aktif sekolah.
                    </p>
                </div>
                <Button onClick={openCreate}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah Periode
                </Button>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <DataTable
                columns={columns}
                data={periods}
                searchPlaceholder="Cari tahun ajaran atau semester..."
                emptyMessage="Belum ada periode akademik. Klik Tambah Periode untuk memulai."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Ubah Periode Akademik'
                                : 'Tambah Periode Akademik'}
                        </DialogTitle>
                        <DialogDescription>
                            Tentukan tahun ajaran, semester, dan rentang tanggal
                            efektif.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="tahun_ajaran">Tahun Ajaran *</Label>
                            <Input
                                id="tahun_ajaran"
                                placeholder="2026/2027"
                                {...register('tahun_ajaran')}
                            />
                            <InputError
                                message={
                                    errors.tahun_ajaran?.message ??
                                    serverErrors.tahun_ajaran
                                }
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="semester">Semester *</Label>
                            <Select
                                value={watch('semester')}
                                onValueChange={(v) =>
                                    setValue(
                                        'semester',
                                        v as 'Ganjil' | 'Genap',
                                    )
                                }
                            >
                                <SelectTrigger id="semester">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Ganjil">
                                        Ganjil
                                    </SelectItem>
                                    <SelectItem value="Genap">Genap</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                message={
                                    errors.semester?.message ??
                                    serverErrors.semester
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_mulai">
                                    Tanggal Mulai *
                                </Label>
                                <Input
                                    id="tanggal_mulai"
                                    type="date"
                                    {...register('tanggal_mulai')}
                                />
                                <InputError
                                    message={
                                        errors.tanggal_mulai?.message ??
                                        serverErrors.tanggal_mulai
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_selesai">
                                    Tanggal Selesai *
                                </Label>
                                <Input
                                    id="tanggal_selesai"
                                    type="date"
                                    {...register('tanggal_selesai')}
                                />
                                <InputError
                                    message={
                                        errors.tanggal_selesai?.message ??
                                        serverErrors.tanggal_selesai
                                    }
                                />
                            </div>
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
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

AcademicPeriodsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Periode Akademik',
            href: periodsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};

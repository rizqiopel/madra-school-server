import { zodResolver } from '@hookform/resolvers/zod';
import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2, Users } from 'lucide-react';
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
    destroy as destroyClass,
    enrollments as classEnrollments,
    index as classesIndex,
    store as storeClass,
    update as updateClass,
} from '@/routes/master/classes';
import type { BreadcrumbItem } from '@/types';

type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
};

type TeacherOption = {
    id: number;
    nama: string;
};

type SchoolClassItem = {
    id: number;
    academic_period_id: number;
    period_label: string;
    nama: string;
    tingkat: string;
    jurusan: string | null;
    wali_kelas_id: number | null;
    wali_kelas_nama: string | null;
    enrollments_count: number;
};

type Props = {
    classes: SchoolClassItem[];
    periods: PeriodOption[];
    selectedPeriodId: number | null;
    teachers: TeacherOption[];
    jenjang: string;
    tingkatOptions: string[];
    status?: string;
};

const classSchema = z.object({
    academic_period_id: z.string().min(1, 'Periode akademik wajib dipilih'),
    nama: z.string().min(1, 'Nama kelas wajib diisi').max(64),
    tingkat: z.string().min(1, 'Tingkat wajib diisi').max(16),
    jurusan: z.string().max(64).optional(),
    wali_kelas_id: z.string().optional(),
});

type ClassFormValues = z.infer<typeof classSchema>;

export default function SchoolClassesIndex({
    classes,
    periods,
    selectedPeriodId,
    teachers,
    jenjang,
    tingkatOptions,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<SchoolClassItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const defaultPeriod = selectedPeriodId ? String(selectedPeriodId) : '';
    const defaultTingkat = tingkatOptions[0] ?? 'Kelas 7';

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<ClassFormValues>({
        resolver: zodResolver(classSchema),
        defaultValues: {
            academic_period_id: defaultPeriod,
            nama: '',
            tingkat: defaultTingkat,
            jurusan: '',
            wali_kelas_id: '',
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({
            academic_period_id: defaultPeriod,
            nama: '',
            tingkat: defaultTingkat,
            jurusan: '',
            wali_kelas_id: '',
        });
        setOpen(true);
    };

    const currentTingkat = watch('tingkat');
    const availableTingkatOptions =
        currentTingkat && !tingkatOptions.includes(currentTingkat)
            ? [currentTingkat, ...tingkatOptions]
            : tingkatOptions;

    const openEdit = (item: SchoolClassItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            academic_period_id: String(item.academic_period_id),
            nama: item.nama,
            tingkat: item.tingkat,
            jurusan: item.jurusan ?? '',
            wali_kelas_id: item.wali_kelas_id ? String(item.wali_kelas_id) : '',
        });
        setOpen(true);
    };

    const onSubmit = (values: ClassFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const payload = {
            academic_period_id: Number(values.academic_period_id),
            nama: values.nama,
            tingkat: values.tingkat,
            jurusan: values.jurusan || null,
            wali_kelas_id:
                values.wali_kelas_id && values.wali_kelas_id !== 'none'
                    ? Number(values.wali_kelas_id)
                    : null,
        };

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updateClass.url(editing.id), payload, options);
        } else {
            router.post(storeClass.url(), payload, options);
        }
    };

    const columns: ColumnDef<SchoolClassItem>[] = [
        {
            accessorKey: 'nama',
            header: 'Nama Kelas',
            cell: ({ row }) => (
                <span className="font-medium">{row.original.nama}</span>
            ),
        },
        {
            accessorKey: 'tingkat',
            header: 'Tingkat',
        },
        {
            accessorKey: 'jurusan',
            header: 'Jurusan',
            cell: ({ row }) => row.original.jurusan ?? '—',
        },
        {
            accessorKey: 'wali_kelas_nama',
            header: 'Wali Kelas',
            cell: ({ row }) => row.original.wali_kelas_nama ?? 'Belum diatur',
        },
        {
            accessorKey: 'enrollments_count',
            header: 'Siswa',
            cell: ({ row }) => (
                <Badge variant="secondary">
                    {row.original.enrollments_count} siswa
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={classEnrollments(row.original.id)}>
                            <Users className="mr-1 h-3.5 w-3.5" />
                            Penempatan
                        </Link>
                    </Button>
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
                        onClick={() => {
                            if (
                                window.confirm(
                                    `Hapus kelas ${row.original.nama}?`,
                                )
                            ) {
                                router.delete(
                                    destroyClass.url(row.original.id),
                                    { preserveScroll: true },
                                );
                            }
                        }}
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
            <Head title="Kelas & Rombel" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Kelas &amp; Rombongan Belajar
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola rombel per periode akademik, wali kelas, dan
                        penempatan siswa.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {periods.length > 0 && (
                        <Select
                            value={defaultPeriod}
                            onValueChange={(value) =>
                                router.get(
                                    classesIndex.url(),
                                    { academic_period_id: value },
                                    { preserveState: true },
                                )
                            }
                        >
                            <SelectTrigger className="w-[220px]">
                                <SelectValue placeholder="Pilih periode" />
                            </SelectTrigger>
                            <SelectContent>
                                {periods.map((p) => (
                                    <SelectItem key={p.id} value={String(p.id)}>
                                        {p.tahun_ajaran} ({p.semester})
                                        {p.is_active ? ' • Aktif' : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    <Button
                        onClick={openCreate}
                        disabled={periods.length === 0}
                    >
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Kelas
                    </Button>
                </div>
            </div>

            {periods.length === 0 && (
                <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                    Tambahkan minimal satu <strong>Periode Akademik</strong>{' '}
                    terlebih dahulu sebelum membuat kelas.
                </div>
            )}

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <DataTable
                columns={columns}
                data={classes}
                searchPlaceholder="Cari nama kelas, tingkat, atau wali kelas..."
                emptyMessage="Belum ada kelas pada periode akademik ini."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Ubah Kelas' : 'Tambah Kelas'}
                        </DialogTitle>
                        <DialogDescription>
                            Nama kelas unik pada setiap periode akademik.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="academic_period_id">
                                Periode Akademik *
                            </Label>
                            <Select
                                value={watch('academic_period_id')}
                                onValueChange={(v) =>
                                    setValue('academic_period_id', v)
                                }
                            >
                                <SelectTrigger id="academic_period_id">
                                    <SelectValue placeholder="Pilih periode" />
                                </SelectTrigger>
                                <SelectContent>
                                    {periods.map((p) => (
                                        <SelectItem
                                            key={p.id}
                                            value={String(p.id)}
                                        >
                                            {p.tahun_ajaran} ({p.semester})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError
                                message={
                                    errors.academic_period_id?.message ??
                                    serverErrors.academic_period_id
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="nama">Nama Kelas *</Label>
                                <Input
                                    id="nama"
                                    placeholder="X-IPA-1"
                                    {...register('nama')}
                                />
                                <InputError
                                    message={
                                        errors.nama?.message ??
                                        serverErrors.nama
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tingkat">
                                    Tingkat ({jenjang}) *
                                </Label>
                                <Select
                                    value={watch('tingkat')}
                                    onValueChange={(v) =>
                                        setValue('tingkat', v)
                                    }
                                >
                                    <SelectTrigger id="tingkat">
                                        <SelectValue placeholder="Pilih tingkat" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {availableTingkatOptions.map((opt) => (
                                            <SelectItem key={opt} value={opt}>
                                                {opt}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    message={
                                        errors.tingkat?.message ??
                                        serverErrors.tingkat
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="jurusan">Jurusan</Label>
                                <Input
                                    id="jurusan"
                                    placeholder="IPA / IPS / Umum"
                                    {...register('jurusan')}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="wali_kelas_id">
                                    Wali Kelas
                                </Label>
                                <Select
                                    value={watch('wali_kelas_id') || 'none'}
                                    onValueChange={(v) =>
                                        setValue(
                                            'wali_kelas_id',
                                            v === 'none' ? '' : v,
                                        )
                                    }
                                >
                                    <SelectTrigger id="wali_kelas_id">
                                        <SelectValue placeholder="Belum diatur" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Belum diatur —
                                        </SelectItem>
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

SchoolClassesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Kelas & Rombel',
            href: classesIndex(),
        },
    ] satisfies BreadcrumbItem[],
};

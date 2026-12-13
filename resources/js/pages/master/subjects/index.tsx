import { zodResolver } from '@hookform/resolvers/zod';
import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Sparkles, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import InputError from '@/components/input-error';
import { DataTable } from '@/components/school/data-table';
import { ExcelImporter } from '@/components/school/excel-importer';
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
    destroy as destroySubject,
    index as subjectsIndex,
    store as storeSubject,
    update as updateSubject,
} from '@/routes/master/subjects';
import type { BreadcrumbItem } from '@/types';

type SubjectItem = {
    id: number;
    kode: string;
    nama: string;
    kelompok: string | null;
    kkm: number;
};

type Props = {
    subjects: SubjectItem[];
    jenjang: string;
    kelompokOptions: string[];
    status?: string;
};

const subjectSchema = z.object({
    kode: z.string().min(1, 'Kode mata pelajaran wajib diisi').max(32),
    nama: z.string().min(1, 'Nama mata pelajaran wajib diisi').max(150),
    kelompok: z.string().max(64).optional(),
    kkm: z
        .number()
        .int()
        .min(0, 'KKM / KKTP minimal 0')
        .max(100, 'KKM / KKTP maksimal 100'),
});

type SubjectFormValues = z.infer<typeof subjectSchema>;

export default function SubjectsIndex({
    subjects,
    jenjang,
    kelompokOptions,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<SubjectItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const defaultKelompok = kelompokOptions[0] ?? 'PAI & Bahasa Arab';

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<SubjectFormValues>({
        resolver: zodResolver(subjectSchema),
        defaultValues: {
            kode: '',
            nama: '',
            kelompok: defaultKelompok,
            kkm: 75,
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({ kode: '', nama: '', kelompok: defaultKelompok, kkm: 75 });
        setOpen(true);
    };

    const currentKelompok = watch('kelompok') ?? '';
    const availableKelompokOptions =
        currentKelompok && !kelompokOptions.includes(currentKelompok)
            ? [currentKelompok, ...kelompokOptions]
            : kelompokOptions;

    const openEdit = (item: SubjectItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            kode: item.kode,
            nama: item.nama,
            kelompok: item.kelompok ?? '',
            kkm: item.kkm,
        });
        setOpen(true);
    };

    const onSubmit = (values: SubjectFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updateSubject.url(editing.id), values, options);
        } else {
            router.post(storeSubject.url(), values, options);
        }
    };

    const handleDelete = (item: SubjectItem) => {
        if (!window.confirm(`Hapus mata pelajaran ${item.nama}?`)) {
            return;
        }
        router.delete(destroySubject.url(item.id), { preserveScroll: true });
    };

    const columns: ColumnDef<SubjectItem>[] = [
        {
            accessorKey: 'kode',
            header: 'Kode',
            cell: ({ row }) => (
                <span className="font-mono font-medium">
                    {row.original.kode}
                </span>
            ),
        },
        {
            accessorKey: 'nama',
            header: 'Mata Pelajaran',
        },
        {
            accessorKey: 'kelompok',
            header: 'Kelompok',
            cell: ({ row }) =>
                row.original.kelompok ? (
                    <Badge variant="secondary">{row.original.kelompok}</Badge>
                ) : (
                    <span className="text-muted-foreground">—</span>
                ),
        },
        {
            accessorKey: 'kkm',
            header: 'KKM / KKTP',
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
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
            <Head title="Mata Pelajaran" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Mata Pelajaran
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola daftar mata pelajaran kurikulum madrasah (KMA
                        450/2024 &amp; 1503/2025), kelompok, dan nilai KKM /
                        KKTP.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                '/master/subjects/seed-defaults',
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Sparkles className="mr-2 h-4 w-4" />
                        Muat Mapel Standar ({jenjang})
                    </Button>
                    <ExcelImporter type="subjects" label="Mata Pelajaran" />
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Mapel
                    </Button>
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <DataTable
                columns={columns}
                data={subjects}
                searchPlaceholder="Cari kode atau nama mata pelajaran..."
                emptyMessage="Belum ada data mata pelajaran."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Ubah Mata Pelajaran'
                                : 'Tambah Mata Pelajaran'}
                        </DialogTitle>
                        <DialogDescription>
                            Kode mata pelajaran harus unik (contoh: MTK, BIN).
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="kode">Kode *</Label>
                                <Input
                                    id="kode"
                                    placeholder="MTK"
                                    {...register('kode')}
                                />
                                <InputError
                                    message={
                                        errors.kode?.message ??
                                        serverErrors.kode
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="kkm">KKM / KKTP *</Label>
                                <Input
                                    id="kkm"
                                    type="number"
                                    min={0}
                                    max={100}
                                    {...register('kkm', {
                                        valueAsNumber: true,
                                    })}
                                />
                                <InputError
                                    message={
                                        errors.kkm?.message ?? serverErrors.kkm
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="nama">Nama Mata Pelajaran *</Label>
                            <Input
                                id="nama"
                                placeholder="Fikih / Matematika"
                                {...register('nama')}
                            />
                            <InputError
                                message={
                                    errors.nama?.message ?? serverErrors.nama
                                }
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="kelompok">
                                Kelompok Kurikulum Madrasah
                            </Label>
                            <Select
                                value={watch('kelompok') || defaultKelompok}
                                onValueChange={(v) => setValue('kelompok', v)}
                            >
                                <SelectTrigger id="kelompok">
                                    <SelectValue placeholder="Pilih kelompok mapel" />
                                </SelectTrigger>
                                <SelectContent>
                                    {availableKelompokOptions.map((opt) => (
                                        <SelectItem key={opt} value={opt}>
                                            {opt}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError
                                message={
                                    errors.kelompok?.message ??
                                    serverErrors.kelompok
                                }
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
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

SubjectsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Mata Pelajaran',
            href: subjectsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};

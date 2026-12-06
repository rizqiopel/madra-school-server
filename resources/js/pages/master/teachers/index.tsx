import { zodResolver } from '@hookform/resolvers/zod';
import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { KeyRound, Pencil, Plus, Trash2, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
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
    destroy as destroyTeacher,
    generateAccount as generateTeacherAccount,
    generateAllAccounts as generateAllTeacherAccounts,
    index as teachersIndex,
    resetPassword as resetTeacherPassword,
    store as storeTeacher,
    update as updateTeacher,
} from '@/routes/master/teachers';
import type { BreadcrumbItem } from '@/types';

type TeacherItem = {
    id: number;
    nip: string | null;
    nuptk: string | null;
    nama: string;
    telepon: string | null;
    status: 'aktif' | 'nonaktif';
    user_id: number | null;
    username: string | null;
};

type Props = {
    teachers: TeacherItem[];
    status?: string;
};

const teacherSchema = z.object({
    nip: z.string().max(32).optional(),
    nuptk: z.string().max(32).optional(),
    nama: z.string().min(1, 'Nama guru wajib diisi').max(150),
    telepon: z.string().max(32).optional(),
    status: z.enum(['aktif', 'nonaktif']),
});

type TeacherFormValues = z.infer<typeof teacherSchema>;

export default function TeachersIndex({ teachers, status }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<TeacherItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>({});

    const [resetTarget, setResetTarget] = useState<TeacherItem | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [resetError, setResetError] = useState<string | undefined>();

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<TeacherFormValues>({
        resolver: zodResolver(teacherSchema),
        defaultValues: {
            nip: '',
            nuptk: '',
            nama: '',
            telepon: '',
            status: 'aktif',
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({ nip: '', nuptk: '', nama: '', telepon: '', status: 'aktif' });
        setOpen(true);
    };

    const openEdit = (item: TeacherItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            nip: item.nip ?? '',
            nuptk: item.nuptk ?? '',
            nama: item.nama,
            telepon: item.telepon ?? '',
            status: item.status,
        });
        setOpen(true);
    };

    const onSubmit = (values: TeacherFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updateTeacher.url(editing.id), values, options);
        } else {
            router.post(storeTeacher.url(), values, options);
        }
    };

    const handleResetPassword = () => {
        if (!resetTarget) return;
        setResetError(undefined);
        router.post(
            resetTeacherPassword.url(resetTarget.id),
            { password: newPassword },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setResetTarget(null);
                    setNewPassword('');
                },
                onError: (errs) => setResetError(errs.password),
            },
        );
    };

    const columns: ColumnDef<TeacherItem>[] = [
        {
            accessorKey: 'nama',
            header: 'Nama Guru',
            cell: ({ row }) => (
                <div>
                    <p className="font-medium">{row.original.nama}</p>
                    {row.original.telepon && (
                        <p className="text-xs text-muted-foreground">
                            {row.original.telepon}
                        </p>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'nip',
            header: 'NIP / NUPTK',
            cell: ({ row }) => (
                <div className="font-mono text-xs">
                    <p>{row.original.nip ?? '—'}</p>
                    {row.original.nuptk && (
                        <p className="text-muted-foreground">
                            {row.original.nuptk}
                        </p>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'username',
            header: 'Akun Login',
            cell: ({ row }) =>
                row.original.username ? (
                    <Badge variant="outline" className="font-mono">
                        {row.original.username}
                    </Badge>
                ) : (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(
                                generateTeacherAccount.url(row.original.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <UserPlus className="mr-1 h-3.5 w-3.5" />
                        Buat Akun
                    </Button>
                ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.status === 'aktif'
                            ? 'default'
                            : 'secondary'
                    }
                >
                    {row.original.status === 'aktif' ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    {row.original.user_id && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => {
                                setResetTarget(row.original);
                                setNewPassword('');
                                setResetError(undefined);
                            }}
                            title="Reset Kata Sandi"
                        >
                            <KeyRound className="h-4 w-4" />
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
                        onClick={() => {
                            if (
                                window.confirm(
                                    `Hapus data guru ${row.original.nama}?`,
                                )
                            ) {
                                router.delete(
                                    destroyTeacher.url(row.original.id),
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
            <Head title="Data Guru" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Data Guru &amp; Tendik
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola master guru, akun login offline, dan reset kata
                        sandi.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <ExcelImporter type="teachers" label="Guru" />
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                generateAllTeacherAccounts.url(),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Users className="mr-2 h-4 w-4" />
                        Generate Akun Massal
                    </Button>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Guru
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
                data={teachers}
                searchPlaceholder="Cari nama, NIP, atau NUPTK..."
                emptyMessage="Belum ada data guru."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Ubah Data Guru' : 'Tambah Data Guru'}
                        </DialogTitle>
                        <DialogDescription>
                            Lengkapi identitas guru atau tenaga kependidikan.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="nama">Nama Lengkap *</Label>
                            <Input id="nama" {...register('nama')} />
                            <InputError
                                message={
                                    errors.nama?.message ?? serverErrors.nama
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="nip">NIP</Label>
                                <Input id="nip" {...register('nip')} />
                                <InputError
                                    message={
                                        errors.nip?.message ?? serverErrors.nip
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="nuptk">NUPTK</Label>
                                <Input id="nuptk" {...register('nuptk')} />
                                <InputError
                                    message={
                                        errors.nuptk?.message ??
                                        serverErrors.nuptk
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="telepon">Nomor Telepon</Label>
                                <Input id="telepon" {...register('telepon')} />
                                <InputError
                                    message={
                                        errors.telepon?.message ??
                                        serverErrors.telepon
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status *</Label>
                                <Select
                                    value={watch('status')}
                                    onValueChange={(v) =>
                                        setValue(
                                            'status',
                                            v as 'aktif' | 'nonaktif',
                                        )
                                    }
                                >
                                    <SelectTrigger id="status">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="aktif">
                                            Aktif
                                        </SelectItem>
                                        <SelectItem value="nonaktif">
                                            Nonaktif
                                        </SelectItem>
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

            <Dialog
                open={resetTarget !== null}
                onOpenChange={(v) => !v && setResetTarget(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reset Kata Sandi Guru</DialogTitle>
                        <DialogDescription>
                            Masukkan kata sandi baru untuk{' '}
                            <strong>{resetTarget?.nama}</strong> (username:{' '}
                            <code className="font-mono">
                                {resetTarget?.username}
                            </code>
                            ).
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="new_password">
                            Kata Sandi Baru (min. 8 karakter)
                        </Label>
                        <PasswordInput
                            id="new_password"
                            value={newPassword}
                            onChange={(e) => setNewPassword(e.target.value)}
                            placeholder="Minimal 8 karakter"
                        />
                        <InputError message={resetError} />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setResetTarget(null)}
                        >
                            Batal
                        </Button>
                        <Button type="button" onClick={handleResetPassword}>
                            Simpan Kata Sandi
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

TeachersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Data Guru',
            href: teachersIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
